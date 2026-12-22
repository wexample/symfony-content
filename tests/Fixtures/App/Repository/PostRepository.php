<?php

namespace Wexample\SymfonyContent\Tests\Fixtures\App\Repository;

use Wexample\SymfonyContent\Repository\Traits\PublishableRepositoryTrait;
use Wexample\SymfonyContent\Tests\Fixtures\App\Entity\Post;
use Wexample\SymfonyHelpers\Repository\AbstractRepository;

/**
 * @method Post saveNewPost(string $title)
 */
class PostRepository extends AbstractRepository
{
    use PublishableRepositoryTrait;

    public static function getEntityClassName(): string
    {
        return Post::class;
    }

    public function createNewPost(string $title): Post
    {
        return new Post($title);
    }
}
