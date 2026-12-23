<?php

namespace Wexample\SymfonyContent\Tests\Integration;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Wexample\SymfonyContent\Tests\Fixtures\App\Entity\Note;

/**
 * Written on 3 April 2026, changed later.
 */
class AbstractWritingEntityTest extends KernelTestCase
{
    use ClockSensitiveTrait;

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        self::mockTime('2026-04-03 10:00:00');

        $this->entityManager = self::getContainer()->get('doctrine')->getManager();
        (new SchemaTool($this->entityManager))->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());
    }

    public function testDatedWhenWrittenNotYetChanged(): void
    {
        $note = $this->saved();

        $this->assertEquals(new DateTimeImmutable('2026-04-03 10:00:00'), $note->getDateCreated());
        $this->assertNull($note->getDateModified());
    }

    public function testASaveWithAChangeDatesIt(): void
    {
        $note = $this->saved();
        self::mockTime('2026-05-01 09:00:00');

        $note->setTitle('Changed');
        $this->entityManager->flush();
        $this->entityManager->clear();

        $reloaded = $this->entityManager->find(Note::class, $note->getId());
        $this->assertEquals(new DateTimeImmutable('2026-05-01 09:00:00'), $reloaded->getDateModified());
        $this->assertEquals(new DateTimeImmutable('2026-04-03 10:00:00'), $reloaded->getDateCreated());
    }

    public function testADateSetWithTheChangeIsKept(): void
    {
        $note = $this->saved();
        self::mockTime('2026-05-01 09:00:00');

        $note->setTitle('Imported again')->setDateModified(new DateTimeImmutable('2025-06-01 08:00:00'));
        $this->entityManager->flush();
        $this->entityManager->clear();

        $this->assertEquals(new DateTimeImmutable('2025-06-01 08:00:00'), $this->entityManager->find(Note::class, $note->getId())->getDateModified());
    }

    private function saved(): Note
    {
        $note = (new Note())->setTitle('Written');
        $this->entityManager->persist($note);
        $this->entityManager->flush();

        return $note;
    }
}
