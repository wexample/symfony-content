<?php

namespace Wexample\SymfonyContent\Interface;

/**
 * The repository of a slugged entity (SluggedRepositoryTrait): what
 * SlugService asks to keep its slugs unique.
 */
interface SluggedRepositoryInterface
{
    public function findOneBySlug(string $slug): ?SluggedEntityInterface;

    /**
     * @return list<string> the slugs taken that open on `$base`
     */
    public function findSlugsStartingWith(string $base): array;
}
