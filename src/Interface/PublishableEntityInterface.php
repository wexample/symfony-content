<?php

namespace Wexample\SymfonyContent\Interface;

use DateTimeImmutable;
use Wexample\SymfonyContent\Enum\PublicationState;

/**
 * An entity the public reads from a date on (PublishableEntityTrait): an
 * article, a project, a tool. One date says it all — none, a draft; one to
 * come, scheduled; one reached, published.
 */
interface PublishableEntityInterface
{
    public function getDatePublished(): ?DateTimeImmutable;

    public function setDatePublished(?DateTimeImmutable $datePublished): static;

    /**
     * @param DateTimeImmutable|null $at the moment asked about; now if omitted
     */
    public function getPublicationState(?DateTimeImmutable $at = null): PublicationState;

    /**
     * @param DateTimeImmutable|null $at the moment asked about; now if omitted
     */
    public function isPublished(?DateTimeImmutable $at = null): bool;
}
