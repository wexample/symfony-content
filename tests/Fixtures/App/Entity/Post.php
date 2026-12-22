<?php

namespace Wexample\SymfonyContent\Tests\Fixtures\App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Wexample\SymfonyContent\Entity\Traits\PublishableEntityTrait;
use Wexample\SymfonyContent\Interface\PublishableEntityInterface;
use Wexample\SymfonyContent\Tests\Fixtures\App\Repository\PostRepository;
use Wexample\SymfonyHelpers\Entity\AbstractEntity;

/**
 * A publishable entity as an application writes one: the trait, the
 * interface, and nothing about dates of its own.
 */
#[ORM\Entity(repositoryClass: PostRepository::class)]
#[ORM\Index(columns: ['date_published'])]
class Post extends AbstractEntity implements PublishableEntityInterface
{
    use PublishableEntityTrait;

    #[ORM\Column(type: Types::STRING, length: 255)]
    protected string $title;

    public function __construct(string $title)
    {
        parent::__construct();
        $this->title = $title;
    }

    public function getTitle(): string
    {
        return $this->title;
    }
}
