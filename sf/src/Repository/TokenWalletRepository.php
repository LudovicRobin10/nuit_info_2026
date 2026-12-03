<?php

namespace App\Repository;

use App\Entity\TokenWallet;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\DBAL\LockMode;

/**
 * @extends ServiceEntityRepository<TokenWallet>
 */
class TokenWalletRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TokenWallet::class);
    }

    public function findForUpdate(string $ownerIdentifier): ?TokenWallet
    {
        return $this->find($ownerIdentifier, LockMode::PESSIMISTIC_WRITE);
    }
}
