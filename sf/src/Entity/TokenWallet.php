<?php

namespace App\Entity;

use App\Repository\TokenWalletRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TokenWalletRepository::class)]
class TokenWallet
{
    #[ORM\Id]
    #[ORM\Column(length: 255)]
    private string $ownerIdentifier;

    #[ORM\Column]
    private int $balance = 0;

    public function __construct(string $ownerIdentifier)
    {
        $this->ownerIdentifier = $ownerIdentifier;
    }

    public function getOwnerIdentifier(): string
    {
        return $this->ownerIdentifier;
    }

    public function getBalance(): int
    {
        return $this->balance;
    }

    public function addTokens(int $amount): void
    {
        if ($amount <= 0 || $amount > PHP_INT_MAX - $this->balance) {
            throw new \InvalidArgumentException('The token amount is invalid.');
        }

        $this->balance += $amount;
    }

    public function removeTokens(int $amount): void
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('The token amount must be greater than zero.');
        }

        if ($amount > $this->balance) {
            throw new \DomainException('Insufficient token balance.');
        }

        $this->balance -= $amount;
    }
}
