<?php

namespace Wexample\SymfonyContent\Tests\Integration;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Wexample\SymfonyContent\Service\SlugService;
use Wexample\SymfonyContent\Tests\Fixtures\App\Repository\PageRepository;

class SlugServiceTest extends KernelTestCase
{
    private SlugService $slugs;

    private PageRepository $repository;

    protected function setUp(): void
    {
        self::bootKernel();

        /** @var EntityManagerInterface $entityManager */
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        (new SchemaTool($entityManager))->createSchema($entityManager->getMetadataFactory()->getAllMetadata());

        $this->slugs = self::getContainer()->get('test.slug_service');
        $this->repository = self::getContainer()->get(PageRepository::class);
    }

    public function testATitleReadsAsAUrlHoldsIt(): void
    {
        $this->assertSame('piloter-ou-subir', $this->slugs->createSlug('Piloter ou subir ?'));
        $this->assertSame('l-ia-en-entreprise-les-risques-sous-estimes', $this->slugs->createSlug('L’IA en entreprise : les risques sous-estimés'));
    }

    public function testATitleWithoutWordsStillHasAnAddress(): void
    {
        $this->assertSame('untitled', $this->slugs->createSlug('?!…'));
    }

    public function testALongTitleIsCutShortOfTheColumn(): void
    {
        $slug = $this->slugs->createSlug(str_repeat('mot ', 100));

        $this->assertLessThanOrEqual(SlugService::MAX_LENGTH, strlen($slug));
        $this->assertStringEndsNotWith('-', $slug);
    }

    public function testANamesakeGetsTheNextSuffix(): void
    {
        $this->assertSame('piloter-ou-subir', $this->slugs->createUniqueSlug($this->repository, 'Piloter ou subir ?'));

        $this->repository->saveNewPage('Piloter ou subir ?', 'piloter-ou-subir');
        $this->assertSame('piloter-ou-subir-2', $this->slugs->createUniqueSlug($this->repository, 'Piloter ou subir ?'));

        $this->repository->saveNewPage('Piloter ou subir ?', 'piloter-ou-subir-2');
        $this->assertSame('piloter-ou-subir-3', $this->slugs->createUniqueSlug($this->repository, 'Piloter ou subir ?'));
    }

    public function testAnAddressOpeningOnTheSameWordsIsNotANamesake(): void
    {
        $this->repository->saveNewPage('Piloter ou subir, la suite', 'piloter-ou-subir-la-suite');

        $this->assertSame('piloter-ou-subir', $this->slugs->createUniqueSlug($this->repository, 'Piloter ou subir ?'));
    }

    public function testAnEntityIsFoundByItsAddress(): void
    {
        $page = $this->repository->saveNewPage('Piloter ou subir ?', 'piloter-ou-subir');

        $this->assertSame($page, $this->repository->findOneBySlug('piloter-ou-subir'));
        $this->assertNull($this->repository->findOneBySlug('piloter'));
    }
}
