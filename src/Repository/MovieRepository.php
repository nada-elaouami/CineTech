<?php

namespace App\Repository;

use App\Entity\Movie;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Movie> */
class MovieRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry) { parent::__construct($registry, Movie::class); }

    /** @return list<Movie> */
    public function findForCatalogue(?string $search = null): array
    {
        $qb = $this->createQueryBuilder('m')
            ->leftJoin('m.category', 'c')->addSelect('c')
            ->leftJoin('m.reviews', 'r')->addSelect('r')
            ->orderBy('m.title', 'ASC')->distinct();
        if ($search !== null && trim($search) !== '') {
            $qb->andWhere('LOWER(m.title) LIKE :search')->setParameter('search', '%'.mb_strtolower(trim($search)).'%');
        }
        return $qb->getQuery()->getResult();
    }
}
