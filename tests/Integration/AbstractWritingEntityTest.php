<?php

namespace Wexample\SymfonyContent\Tests\Integration;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Wexample\SymfonyContent\Tests\Fixtures\App\Entity\Note;

/** A note written on 3 April 2026, changed two days later. */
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

    public function testItsColumnsAreItsChildsTable(): void
    {
        $columns = $this->entityManager->getClassMetadata(Note::class)->getColumnNames();

        foreach (['title', 'body', 'date_created', 'date_modified'] as $column) {
            $this->assertContains($column, $columns);
        }
    }

    public function testWrittenWhenMadeChangedWhenSavedWithAChange(): void
    {
        $note = new Note();
        $note->setTitle('Idea')->setBody('**Why** not.');
        $this->entityManager->persist($note);
        $this->entityManager->flush();

        $this->assertSame('2026-04-03 10:00:00', $note->getDateCreated()->format('Y-m-d H:i:s'));
        $this->assertNull($note->getDateModified());

        self::mockTime('2026-04-05 08:00:00');
        $note->setBody('**Why** not, after all.');
        $this->entityManager->flush();

        $this->assertSame('2026-04-05 08:00:00', $note->getDateModified()?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-04-03 10:00:00', $note->getDateCreated()->format('Y-m-d H:i:s'));
    }
}
