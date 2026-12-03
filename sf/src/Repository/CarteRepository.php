<?php

namespace App\Repository;

use App\Entity\Carte;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Carte>
 */
class CarteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Carte::class);
    }

    /** @return Carte[] Chronologie, filtrable par année et catégorie */
    public function findChronologie(?int $anneeMin = null, ?int $anneeMax = null, ?int $categorieId = null): array
    {
        $qb = $this->createQueryBuilder('c')
            ->addSelect('cat')
            ->join('c.categorie', 'cat')
            ->orderBy('c.annee', 'ASC')
            ->addOrderBy('c.dateEvenement', 'ASC');

        if ($anneeMin !== null) {
            $qb->andWhere('c.annee >= :min')->setParameter('min', $anneeMin);
        }
        if ($anneeMax !== null) {
            $qb->andWhere('c.annee <= :max')->setParameter('max', $anneeMax);
        }
        if ($categorieId !== null) {
            $qb->andWhere('cat.id = :cat')->setParameter('cat', $categorieId);
        }

        return $qb->getQuery()->getResult();
    }
}