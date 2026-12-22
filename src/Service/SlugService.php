<?php

namespace Wexample\SymfonyContent\Service;

use Symfony\Component\String\Slugger\SluggerInterface;
use Wexample\SymfonyContent\Interface\SluggedRepositoryInterface;

/**
 * The address a title gets: its words in lowercase, without accents, joined
 * by dashes, and unique among the entities of its repository.
 */
class SlugService
{
    /** Short of the column's 255, room left for the suffix of a namesake. */
    final public const int MAX_LENGTH = 200;

    public function __construct(
        private readonly SluggerInterface $slugger,
    ) {
    }

    /**
     * `piloter-ou-subir`: what the title reads as in a url. A title holding no
     * letter nor digit has no words to keep: `untitled`.
     */
    public function createSlug(string $text): string
    {
        $slug = $this->slugger->slug($text)->lower()->truncate(self::MAX_LENGTH)->trim('-')->toString();

        return '' === $slug ? 'untitled' : $slug;
    }

    /**
     * `piloter-ou-subir`, then `piloter-ou-subir-2` for a second title reading
     * the same.
     *
     * Read from the database: two entities of the same title created in one
     * batch must be flushed in between, or they would get the same slug.
     */
    public function createUniqueSlug(
        SluggedRepositoryInterface $repository,
        string $text
    ): string {
        $base = $this->createSlug($text);
        $taken = array_flip($repository->findSlugsStartingWith($base));

        if (! isset($taken[$base])) {
            return $base;
        }

        for ($suffix = 2; isset($taken[$base.'-'.$suffix]); ++$suffix) {
        }

        return $base.'-'.$suffix;
    }
}
