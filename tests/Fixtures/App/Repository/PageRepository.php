<?php

namespace Wexample\SymfonyContent\Tests\Fixtures\App\Repository;

use Wexample\SymfonyContent\Interface\SluggedRepositoryInterface;
use Wexample\SymfonyContent\Repository\Traits\SluggedRepositoryTrait;
use Wexample\SymfonyContent\Tests\Fixtures\App\Entity\Page;
use Wexample\SymfonyHelpers\Repository\AbstractRepository;

/**
 * @method Page saveNewPage(string $title, string $slug)
 */
class PageRepository extends AbstractRepository implements SluggedRepositoryInterface
{
    use SluggedRepositoryTrait;

    public static function getEntityClassName(): string
    {
        return Page::class;
    }

    public function createNewPage(
        string $title,
        string $slug
    ): Page {
        return new Page($title, $slug);
    }
}
