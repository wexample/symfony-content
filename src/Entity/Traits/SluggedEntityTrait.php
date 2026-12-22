<?php

namespace Wexample\SymfonyContent\Entity\Traits;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * What gives an entity an address of its own (SluggedEntityInterface). The
 * slug is given by whoever creates the entity — SlugService makes one from a
 * title, unique among its kind —, and stays when the title changes: an
 * address already shared keeps leading where it led.
 */
trait SluggedEntityTrait
{
    #[ORM\Column(type: Types::STRING, length: 255, unique: true)]
    protected string $slug;

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }
}
