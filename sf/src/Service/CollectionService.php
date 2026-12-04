<?php

namespace App\Service;

use App\Entity\AchatCarte;
use App\Entity\Carte;
use App\Entity\Collection;
use App\Entity\User;
use App\Repository\CollectionRepository;
use App\Repository\TokenWalletRepository;
use Doctrine\ORM\EntityManagerInterface;

class CollectionService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly TokenWalletRepository $wallets,
        private readonly CollectionRepository $collections,
    ) {
    }

    public function addCard(Collection $collection, Carte $carte): bool
    {
        $added = $collection->addCarte($carte);
        if ($added) {
            $this->entityManager->flush();
        }

        return $added;
    }

    public function removeCard(Collection $collection, Carte $carte): bool
    {
        $removed = $collection->removeCarte($carte);
        if ($removed) {
            $this->entityManager->flush();
        }

        return $removed;
    }

    public function buyCard(User $user, Carte $carte): AchatCarte
    {
        $collection = $user->getCollection();
        $price = $carte->getValeurJetons();
        if ($price < 0) {
            throw new \DomainException('The card price cannot be negative.');
        }

        $failure = null;
        $purchase = $this->entityManager->wrapInTransaction(function () use ($user, $carte, $collection, $price, &$failure): ?AchatCarte {
            $this->collections->lockForUpdate($collection);

            $alreadyOwned = $collection->getId() === null
                ? $collection->hasCarte($carte)
                : $this->collections->containsCard($collection, $carte);
            if ($alreadyOwned) {
                $failure = new \DomainException('This card is already in the collection.');

                return null;
            }

            $wallet = null;

            if ($price > 0) {
                $wallet = $this->wallets->findForUpdate($user->getUserIdentifier());
                if ($wallet === null) {
                    $failure = new \DomainException('Insufficient token balance.');

                    return null;
                }

                if ($wallet->getBalance() < $price) {
                    $failure = new \DomainException('Insufficient token balance.');

                    return null;
                }
            }

            if ($wallet !== null) {
                $wallet->removeTokens($price);
            }

            $collection->addCarte($carte);
            $purchase = new AchatCarte($user, $carte, $price);
            $this->entityManager->persist($purchase);

            return $purchase;
        });

        if ($failure !== null) {
            throw $failure;
        }

        if ($purchase === null) {
            throw new \LogicException('The card purchase did not produce a result.');
        }

        return $purchase;
    }
}
