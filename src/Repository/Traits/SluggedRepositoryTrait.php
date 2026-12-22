<?php

namespace Wexample\SymfonyContent\Repository\Traits;

use Wexample\SymfonyContent\Interface\SluggedEntityInterface;

/**
 * A slugged entity found by its address, in its repository
 * (SluggedRepositoryInterface).
 */
trait SluggedRepositoryTrait
{
    public function findOneBySlug(string $slug): ?SluggedEntityInterface
    {
        return $this->findOneBy(['slug' => $slug]);
    }

    public function findSlugsStartingWith(string $base): array
    {
        return $this->createQueryBuilder('slugged')
            ->select('slugged.slug')
            ->where('slugged.slug LIKE :base')
            ->setParameter('base', addcslashes($base, '%_').'%')
            ->getQuery()
            ->getSingleColumnResult();
    }
}
