<?php

namespace App\Service;

use App\Entity\TokenWallet;
use App\Entity\User;
use App\Repository\TokenWalletRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\User\UserInterface;

class TokenService
{
    private const SESSION_KEY = 'token_balance';

    public function __construct(
        private readonly Security $security,
        private readonly RequestStack $requestStack,
        private readonly TokenWalletRepository $wallets,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function getBalance(): int
    {
        $user = $this->security->getUser();
        if ($user instanceof UserInterface) {
            return $this->wallets->findForUserIdentifier($user->getUserIdentifier())?->getBalance() ?? 0;
        }

        return $this->getSessionBalance();
    }

    public function addTokens(int $amount): int
    {
        $this->assertValidAmount($amount);

        $user = $this->security->getUser();
        if ($user instanceof UserInterface) {
            $wallet = $this->getOrCreateWallet($user);
            if ($amount > PHP_INT_MAX - $wallet->getBalance()) {
                throw new \InvalidArgumentException('The resulting token balance is too large.');
            }

            $wallet->addTokens($amount);
            $this->entityManager->flush();

            return $wallet->getBalance();
        }

        $balance = $this->getSessionBalance();
        if ($amount > PHP_INT_MAX - $balance) {
            throw new \InvalidArgumentException('The resulting token balance is too large.');
        }

        $balance += $amount;
        $this->getSession()->set(self::SESSION_KEY, $balance);

        return $balance;
    }

    public function removeTokens(int $amount): int
    {
        $this->assertValidAmount($amount);

        $user = $this->security->getUser();
        if ($user instanceof UserInterface) {
            $wallet = $this->wallets->findForUserIdentifier($user->getUserIdentifier());
            if ($wallet === null) {
                throw new \DomainException('Insufficient token balance.');
            }

            $wallet->removeTokens($amount);
            $this->entityManager->flush();

            return $wallet->getBalance();
        }

        $balance = $this->getSessionBalance();
        if ($amount > $balance) {
            throw new \DomainException('Insufficient token balance.');
        }

        $balance -= $amount;
        $this->getSession()->set(self::SESSION_KEY, $balance);

        return $balance;
    }

    private function getOrCreateWallet(UserInterface $user): TokenWallet
    {
        if (!$user instanceof User) {
            throw new \LogicException('The authenticated user must be an App\Entity\User.');
        }

        $wallet = $user->getTokenWallet() ?? $this->wallets->findForUserIdentifier($user->getUserIdentifier());

        if ($wallet === null) {
            $wallet = new TokenWallet();
            $this->entityManager->persist($wallet);
        }
        $user->setTokenWallet($wallet);

        return $wallet;
    }

    public function transferSessionBalanceToUser(User $user): void
    {
        $session = $this->getSession();
        $balance = $this->getSessionBalance();
        if ($balance === 0) {
            return;
        }

        $this->entityManager->wrapInTransaction(function () use ($user, $balance): void {
            $wallet = $this->wallets->findForUpdate($user->getUserIdentifier()) ?? $user->getTokenWallet();
            if ($wallet === null) {
                $wallet = new TokenWallet();
                $this->entityManager->persist($wallet);
            }

            $user->setTokenWallet($wallet);
            $wallet->addTokens($balance);
        });

        $session->remove(self::SESSION_KEY);
    }

    private function getSessionBalance(): int
    {
        $balance = $this->getSession()->get(self::SESSION_KEY, 0);
        if (!is_int($balance) || $balance < 0) {
            throw new \UnexpectedValueException('The session token balance is invalid.');
        }

        return $balance;
    }

    private function getSession(): \Symfony\Component\HttpFoundation\Session\SessionInterface
    {
        return $this->requestStack->getSession();
    }

    private function assertValidAmount(int $amount): void
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('The token amount must be greater than zero.');
        }
    }
}
