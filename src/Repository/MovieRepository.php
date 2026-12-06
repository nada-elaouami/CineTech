<?php

namespace App\Repository;

use App\Entity\Movie;
use App\Entity\Review;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Movie> */
class MovieRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry) { parent::__construct($registry, Movie::class); }

    /** @return list<Movie> */
    public function findForCatalogue(?string $search = null, ?int $categoryId = null): array
    {
        $qb = $this->createQueryBuilder('m')
            ->leftJoin('m.category', 'c')->addSelect('c')
            ->leftJoin('m.reviews', 'r')->addSelect('r')
            ->orderBy('m.title', 'ASC')->distinct();
        if ($search !== null && trim($search) !== '') {
            $qb->andWhere('LOWER(m.title) LIKE :search')->setParameter('search', '%'.mb_strtolower(trim($search)).'%');
        }
        if ($categoryId !== null) {
            $qb->andWhere('c.id = :categoryId')->setParameter('categoryId', $categoryId);
        }

        return $qb->getQuery()->getResult();
    }

    /** @return list<Movie> */
    public function findPopularForHome(int $limit = 4): array
    {
        $reviewCount = sprintf('(SELECT COUNT(r.id) FROM %s r WHERE r.movie = m)', Review::class);

        return $this->createQueryBuilder('m')
            ->leftJoin('m.category', 'c')->addSelect('c')
            ->addSelect($reviewCount.' AS HIDDEN reviewCount')
            ->orderBy('reviewCount', 'DESC')
            ->addOrderBy('m.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /** @return list<Movie> */
    public function findRecentlyAddedForHome(int $limit = 4): array
    {
        return $this->createQueryBuilder('m')
            ->leftJoin('m.category', 'c')->addSelect('c')
            ->orderBy('m.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
