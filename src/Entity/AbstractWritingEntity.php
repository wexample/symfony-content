<?php

namespace Wexample\SymfonyContent\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Clock\Clock;
use Wexample\SymfonyHelpers\Entity\AbstractEntity;
use Wexample\SymfonyHelpers\Entity\Traits\HasBodyTrait;
use Wexample\SymfonyHelpers\Entity\Traits\HasTitleTrait;

/**
 * Something written, whatever it is: a title, a body in markdown — rendered
 * by the design system's `markdown_ds` —, when it was written and when it
 * was last changed. What each kind adds of its own — an article's authors
 * and section, a journal entry's subjects — lives on the entity extending
 * it, in its own table: this one maps no table, its columns are its
 * children's. Publication and slug stay traits, taken by the kinds that
 * have them (PublishableEntityTrait, SluggedEntityTrait).
 *
 * Its dates are its own: written when it is made, changed each time it is
 * saved with a change — Symfony's clock, which a test moves.
 */
#[ORM\MappedSuperclass]
#[ORM\HasLifecycleCallbacks]
abstract class AbstractWritingEntity extends AbstractEntity
{
    use HasBodyTrait;
    use HasTitleTrait;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    protected DateTimeImmutable $dateCreated;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    protected ?DateTimeImmutable $dateModified = null;

    public function __construct()
    {
        parent::__construct();
        $this->dateCreated = DateTimeImmutable::createFromInterface(Clock::get()->now());
    }

    public function getDateCreated(): DateTimeImmutable
    {
        return $this->dateCreated;
    }

    public function getDateModified(): ?DateTimeImmutable
    {
        return $this->dateModified;
    }

    #[ORM\PreUpdate]
    public function markModified(): void
    {
        $this->dateModified = DateTimeImmutable::createFromInterface(Clock::get()->now());
    }
}
