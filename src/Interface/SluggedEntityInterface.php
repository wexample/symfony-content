<?php

namespace Wexample\SymfonyContent\Interface;

/**
 * An entity read at an address of its own (SluggedEntityTrait): its slug, the
 * words of its title as a url holds them, unique among its kind.
 */
interface SluggedEntityInterface
{
    public function getSlug(): string;

    public function setSlug(string $slug): static;
}
