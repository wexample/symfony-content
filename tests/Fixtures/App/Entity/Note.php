<?php

namespace Wexample\SymfonyContent\Tests\Fixtures\App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Wexample\SymfonyContent\Entity\AbstractWritingEntity;

/** Something written as an application writes one: the base, and nothing of its own. */
#[ORM\Entity]
class Note extends AbstractWritingEntity
{
}
