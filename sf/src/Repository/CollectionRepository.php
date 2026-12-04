<?php

namespace App\Repository;

use App\Entity\Collection as UserCollection;
use App\Entity\Carte;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserCollection>
 */
class CollectionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserCollection::class);
    }

    public function containsCard(UserCollection $collection, Carte $carte): bool
    {
        if ($collection->getId() === null || $carte->getId() === null) {
            return false;
        }

        return (int) $this->createQueryBuilder('col')
            ->select('COUNT(card.id)')
            ->join('col.cartes', 'card')
            ->where('col.id = :collectionId')
            ->andWhere('card.id = :carteId')
            ->setParameter('collectionId', $collection->getId())
            ->setParameter('carteId', $carte->getId())
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }

    public function lockForUpdate(UserCollection $collection): void
    {
        if ($collection->getId() !== null) {
            $this->getEntityManager()->lock($collection, LockMode::PESSIMISTIC_WRITE);
        }
    }
}
