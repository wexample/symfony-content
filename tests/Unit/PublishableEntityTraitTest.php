<?php

namespace Wexample\SymfonyContent\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\NativeClock;
use Wexample\SymfonyContent\Enum\PublicationState;
use Wexample\SymfonyContent\Tests\Fixtures\App\Entity\Post;

class PublishableEntityTraitTest extends TestCase
{
    private MockClock $clock;

    protected function setUp(): void
    {
        $this->clock = new MockClock('2026-04-03 10:00:00');
        Clock::set($this->clock);
    }

    protected function tearDown(): void
    {
        Clock::set(new NativeClock());
    }

    public function testWithoutADateItIsADraft(): void
    {
        $post = new Post('Draft');

        $this->assertSame(PublicationState::Draft, $post->getPublicationState());
        $this->assertFalse($post->isPublished());
    }

    public function testADateToComeIsScheduledAndComesOutByTheClockAlone(): void
    {
        $post = (new Post('Scheduled'))->setDatePublished(new DateTimeImmutable('2026-04-05 08:00:00'));

        $this->assertSame(PublicationState::Scheduled, $post->getPublicationState());
        $this->assertFalse($post->isPublished());

        $this->clock->modify('2026-04-05 08:00:00');

        $this->assertSame(PublicationState::Published, $post->getPublicationState());
        $this->assertTrue($post->isPublished());
    }

    public function testTheStateIsReadAtTheMomentAskedAbout(): void
    {
        $post = (new Post('Scheduled'))->setDatePublished(new DateTimeImmutable('2026-04-05 08:00:00'));

        $this->assertTrue($post->isPublished(new DateTimeImmutable('2026-05-01')));
        $this->assertFalse($post->isPublished(new DateTimeImmutable('2026-04-04')));
    }

    public function testPublishingSetsNowAndKeepsTheDateOfWhatIsAlreadyOut(): void
    {
        $post = (new Post('Out'))->publish();
        $this->assertEquals(new DateTimeImmutable('2026-04-03 10:00:00'), $post->getDatePublished());

        $this->clock->modify('2026-06-01 12:00:00');
        $post->publish();

        $this->assertEquals(new DateTimeImmutable('2026-04-03 10:00:00'), $post->getDatePublished());
    }

    public function testPublishingWhatIsScheduledBringsItOutNow(): void
    {
        $post = (new Post('Hurried'))->setDatePublished(new DateTimeImmutable('2026-04-05 08:00:00'));

        $post->publish();

        $this->assertEquals(new DateTimeImmutable('2026-04-03 10:00:00'), $post->getDatePublished());
    }

    public function testUnpublishingMakesItADraftAgain(): void
    {
        $post = (new Post('Withdrawn'))->publish()->unpublish();

        $this->assertNull($post->getDatePublished());
        $this->assertSame(PublicationState::Draft, $post->getPublicationState());
    }
}
