<?php

namespace Wexample\SymfonyContent\Repository\Traits;

use Doctrine\ORM\QueryBuilder;
use Symfony\Component\Clock\Clock;

/**
 * The published entities of a publishable entity's repository
 * (PublishableEntityInterface): those whose date is reached, at the moment
 * the query runs.
 */
trait PublishableRepositoryTrait
{
    /** The published ones alone: added to a query on `$alias`. */
    public function onlyPublished(QueryBuilder $builder, string $alias): QueryBuilder
    {
        // Named after the alias: two publishable entities joined in one query
        // each keep their own parameter.
        $parameter = $alias.'_published_at';

        return $builder
            ->andWhere($alias.'.datePublished IS NOT NULL')
            ->andWhere($alias.'.datePublished <= :'.$parameter)
            ->setParameter($parameter, Clock::get()->now());
    }

    /**
     * The published ones, the latest first.
     *
     * @return list<object>
     */
    public function findPublished(?int $limit = null, int $offset = 0): array
    {
        return $this->onlyPublished($this->createQueryBuilder('publishable'), 'publishable')
            ->orderBy('publishable.datePublished', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countPublished(): int
    {
        return (int) $this->onlyPublished($this->createQueryBuilder('publishable'), 'publishable')
            ->select('COUNT(publishable.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
