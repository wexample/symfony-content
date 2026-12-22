<?php

namespace Wexample\SymfonyContent\Tests\Fixtures\App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Wexample\SymfonyContent\Entity\Traits\SluggedEntityTrait;
use Wexample\SymfonyContent\Interface\SluggedEntityInterface;
use Wexample\SymfonyContent\Tests\Fixtures\App\Repository\PageRepository;
use Wexample\SymfonyHelpers\Entity\AbstractEntity;

/**
 * A slugged entity as an application writes one.
 */
#[ORM\Entity(repositoryClass: PageRepository::class)]
class Page extends AbstractEntity implements SluggedEntityInterface
{
    use SluggedEntityTrait;

    #[ORM\Column(type: Types::STRING, length: 255)]
    protected string $title;

    public function __construct(
        string $title,
        string $slug
    ) {
        parent::__construct();
        $this->title = $title;
        $this->slug = $slug;
    }
}
