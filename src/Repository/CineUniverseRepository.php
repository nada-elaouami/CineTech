<?php

namespace App\Repository;

use App\Entity\CineUniverse;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<CineUniverse> */
class CineUniverseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry) { parent::__construct($registry, CineUniverse::class); }

    /** @return list<CineUniverse> */
    public function findCommunityUniverses(): array
    {
        // Fetch-joining owner selects User.roles (JSON); SQL DISTINCT would require JSON equality on PostgreSQL.
        // Doctrine's object hydrator de-duplicates root entities by identifier while hydrating joined movies.
        return $this->createQueryBuilder('u')
            ->leftJoin('u.owner', 'owner')->addSelect('owner')
            ->leftJoin('u.movies', 'm')->addSelect('m')
            ->orderBy('u.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
