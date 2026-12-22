<?php

namespace Wexample\SymfonyContent\Entity\Traits;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Clock\Clock;
use Wexample\SymfonyContent\Enum\PublicationState;

/**
 * What makes an entity publishable (PublishableEntityInterface): the date it
 * is read from, and its state read from that date. « Now » is Symfony's
 * clock, which a test moves to see a scheduled entity come out.
 *
 * An entity listed by date declares the index itself, a trait having no say
 * on its table: `#[ORM\Index(columns: ['date_published'])]`.
 */
trait PublishableEntityTrait
{
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    protected ?DateTimeImmutable $datePublished = null;

    public function getDatePublished(): ?DateTimeImmutable
    {
        return $this->datePublished;
    }

    public function setDatePublished(?DateTimeImmutable $datePublished): static
    {
        $this->datePublished = $datePublished;

        return $this;
    }

    public function getPublicationState(?DateTimeImmutable $at = null): PublicationState
    {
        if (null === $this->datePublished) {
            return PublicationState::Draft;
        }

        return $this->datePublished <= ($at ?? Clock::get()->now())
            ? PublicationState::Published
            : PublicationState::Scheduled;
    }

    public function isPublished(?DateTimeImmutable $at = null): bool
    {
        return PublicationState::Published === $this->getPublicationState($at);
    }

    /**
     * Published from now on. What is already out keeps the date it came out
     * at: publishing twice does not make an old article a new one.
     */
    public function publish(): static
    {
        if (! $this->isPublished()) {
            $this->datePublished = Clock::get()->now();
        }

        return $this;
    }

    /** Back to a draft, its date forgotten. */
    public function unpublish(): static
    {
        $this->datePublished = null;

        return $this;
    }
}
