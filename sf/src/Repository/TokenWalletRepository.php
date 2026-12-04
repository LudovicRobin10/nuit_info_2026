<?php

namespace App\Repository;

use App\Entity\TokenWallet;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TokenWallet>
 */
class TokenWalletRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TokenWallet::class);
    }

    public function findForUserIdentifier(string $identifier): ?TokenWallet
    {
        return $this->createQueryBuilder('wallet')
            ->join('wallet.user', 'user')
            ->where('user.email = :identifier')
            ->setParameter('identifier', $identifier)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findForUpdate(string $ownerIdentifier): ?TokenWallet
    {
        return $this->createQueryBuilder('wallet')
            ->join('wallet.user', 'user')
            ->where('user.email = :identifier')
            ->setParameter('identifier', $ownerIdentifier)
            ->getQuery()
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->getOneOrNullResult();
    }
}
