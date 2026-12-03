<?php

namespace App\Entity;

use App\Repository\TokenWalletRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TokenWalletRepository::class)]
class TokenWallet
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'tokenWallet')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column]
    private int $balance = 0;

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

    public function getUser(): User
    {
        return $this->user;
    }

    public function setUser(User $user): void
    {
        $this->user = $user;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }
}
