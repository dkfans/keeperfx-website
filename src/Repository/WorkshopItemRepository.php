<?php

namespace App\Repository;

use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\OffsetPaginator;
use Doctrine\ORM\Tools\Pagination\Window;
use Doctrine\ORM\Tools\Pagination\WindowPage;

class WorkshopItemRepository extends EntityRepository
{
    public function findPaginatedForBrowse(array $filters, int $page, int $limit = 50): WindowPage
    {
        $qb = $this->createQueryBuilder('item')
            ->leftJoin('item.submitter', 'submitter')
            ->addSelect('submitter')
            ->where('item.is_published = 1');

        $this->applySorting($qb, $filters['order_by'] ?? 'latest');

        if (!empty($filters['search'])) {
            foreach (\explode(' ', \trim($filters['search'])) as $i => $term) {
                $qb->andWhere($qb->expr()->orX(
                    $qb->expr()->like('item.name', ':search_' . $i),
                    $qb->expr()->like('item.original_author', ':search_' . $i),
                    $qb->expr()->like('item.map_number', ':search_' . $i),
                    $qb->expr()->like('submitter.username', ':search_' . $i),
                ))->setParameter('search_' . $i, '%' . $term . '%');
            }
        }

        if (isset($filters['category'])) {
            $qb->andWhere('item.category = :category')
               ->setParameter('category', $filters['category']);
        }

        if (isset($filters['user'])) {
            if ($filters['user'] === 'keeperfx-team') {
                $qb->andWhere('item.submitter IS NULL');
            } else {
                $qb->andWhere('item.submitter = :submitter')
                   ->andWhere('item.original_author IS NULL')
                   ->setParameter('submitter', $filters['user']);
            }
        } elseif (!empty($filters['original_author'])) {
            $qb->andWhere('item.original_author = :original_author')
               ->setParameter('original_author', $filters['original_author']);
        }

        $query = $qb
                ->getQuery()
                ->enableResultCache();

        return (new OffsetPaginator())->paginate(
            $query,
            Window::fromPageNumberAndSize($page, $limit),
        );
    }

    private function applySorting(QueryBuilder $qb, string $order_by): void
    {
        match (\strtolower($order_by)) {
            'name'                 => $qb->orderBy('item.name', 'ASC'),
            'most-downloaded'      => $qb->orderBy('item.download_count', 'DESC'),
            'least-downloaded'     => $qb->orderBy('item.download_count', 'ASC'),
            'highest-rated-simple' => $qb->orderBy('item.rating_score', 'DESC')->andWhere('item.rating_score IS NOT NULL'),
            'lowest-rated-simple'  => $qb->orderBy('item.rating_score', 'ASC')->andWhere('item.rating_score IS NOT NULL'),
            'most-difficult'       => $qb->orderBy('item.difficulty_rating_score', 'DESC')->andWhere('item.difficulty_rating_score IS NOT NULL')->andWhere('item.difficulty_rating_enabled = 1'),
            'least-difficult'      => $qb->orderBy('item.difficulty_rating_score', 'ASC')->andWhere('item.difficulty_rating_score IS NOT NULL')->andWhere('item.difficulty_rating_enabled = 1'),
            'oldest'               => $qb->orderBy('item.creation_orderby_timestamp', 'ASC'),
            'last-updated'         => $qb->orderBy('CASE WHEN item.updated_timestamp > item.creation_orderby_timestamp THEN item.updated_timestamp ELSE item.creation_orderby_timestamp END', 'DESC'),
            'highest-rated'        => $this->applyWilsonRatingSort($qb),
            default                => $qb->orderBy('item.creation_orderby_timestamp', 'DESC'),
        };
    }

    private function applyWilsonRatingSort(QueryBuilder $qb): void
    {
        $z  = 1.96;
        $z2 = $z * $z;

        $qb->leftJoin('item.ratings', 'r')
            ->groupBy('item.id')
            ->addGroupBy('submitter.id')
            ->addSelect(
                "COALESCE(
                    (
                        (
                            (AVG(r.score) / 5) + ($z2 / NULLIF(2 * COUNT(r.id), 0))
                            - $z * SQRT(
                                (
                                    (AVG(r.score) / 5) * (1 - (AVG(r.score) / 5))
                                    + ($z2 / NULLIF(4 * COUNT(r.id) * COUNT(r.id), 0))
                                ) / NULLIF(COUNT(r.id), 0)
                            )
                        ) / (1 + ($z2 / NULLIF(COUNT(r.id), 0)))
                    ) * 5,
                    0
                ) AS HIDDEN wilson_score"
            )
            ->orderBy('wilson_score', 'DESC');
    }
}
