<?php

namespace Wexample\SymfonyContent\Tests\Integration;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Wexample\SymfonyContent\Service\PublicationAccessService;
use Wexample\SymfonyContent\Tests\Fixtures\App\Entity\Post;
use Wexample\SymfonyContent\Tests\Fixtures\App\Repository\PostRepository;

/**
 * A draft, two published posts and a scheduled one, read on 3 April 2026.
 */
class PublishableRepositoryTraitTest extends KernelTestCase
{
    use ClockSensitiveTrait;

    private EntityManagerInterface $entityManager;

    private PostRepository $repository;

    protected function setUp(): void
    {
        self::bootKernel();
        self::mockTime('2026-04-03 10:00:00');

        $this->entityManager = self::getContainer()->get('doctrine')->getManager();
        (new SchemaTool($this->entityManager))->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());
        $this->repository = self::getContainer()->get(PostRepository::class);

        $this->repository->saveNewPost('Draft');
        $this->entityManager->persist($this->repository->createNewPost('Older')->setDatePublished(new DateTimeImmutable('2026-03-01 09:00:00')));
        $this->entityManager->persist($this->repository->createNewPost('Latest')->setDatePublished(new DateTimeImmutable('2026-04-02 09:00:00')));
        $this->entityManager->persist($this->repository->createNewPost('Scheduled')->setDatePublished(new DateTimeImmutable('2026-04-05 08:00:00')));
        $this->entityManager->flush();
    }

    public function testThePublishedOnesAreFoundTheLatestFirst(): void
    {
        $this->assertSame(['Latest', 'Older'], $this->titles($this->repository->findPublished()));
        $this->assertSame(2, $this->repository->countPublished());
    }

    public function testWhatIsScheduledComesOutAtItsHour(): void
    {
        self::mockTime('2026-04-05 08:00:00');

        $this->assertSame(['Scheduled', 'Latest', 'Older'], $this->titles($this->repository->findPublished()));
        $this->assertSame(3, $this->repository->countPublished());
    }

    public function testAPageOfThem(): void
    {
        $this->assertSame(['Latest'], $this->titles($this->repository->findPublished(limit: 1)));
        $this->assertSame(['Older'], $this->titles($this->repository->findPublished(limit: 1, offset: 1)));
    }

    public function testTheConditionIsAddedToAnyQuery(): void
    {
        $builder = $this->repository->createQueryBuilder('post')->where('post.title LIKE :title')->setParameter('title', '%e%');

        $titles = $this->titles($this->repository->onlyPublished($builder, 'post')->orderBy('post.title')->getQuery()->getResult());

        $this->assertSame(['Latest', 'Older'], $titles);
    }

    public function testTheAccessServiceIsWiredWithItsDefaultRole(): void
    {
        /** @var PublicationAccessService $access */
        $access = self::getContainer()->get('test.publication_access');

        // Nobody signed in: the draft is the writers' alone.
        $this->assertFalse($access->canView($this->repository->findOneBy(['title' => 'Draft'])));
        $this->assertTrue($access->canView($this->repository->findOneBy(['title' => 'Latest'])));
    }

    /**
     * @param Post[] $posts
     *
     * @return string[]
     */
    private function titles(array $posts): array
    {
        return array_map(static fn (Post $post): string => $post->getTitle(), $posts);
    }
}
