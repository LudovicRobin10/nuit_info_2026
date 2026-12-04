<?php

namespace App\Repository;

use App\Entity\Carte;
use App\Entity\DecisionControle;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<DecisionControle> */
class DecisionControleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DecisionControle::class);
    }

    /** @return DecisionControle[] */
    public function findPourCarte(Carte $carte): array
    {
        return $this->findBy(['carte' => $carte], ['creeLe' => 'DESC', 'id' => 'DESC']);
    }

    /** @return DecisionControle[] */
    public function findDernieres(int $limite = 50): array
    {
        return $this->createQueryBuilder('d')
            ->addSelect('c')
            ->join('d.carte', 'c')
            ->orderBy('d.creeLe', 'DESC')
            ->addOrderBy('d.id', 'DESC')
            ->setMaxResults($limite)
            ->getQuery()
            ->getResult();
    }
}
