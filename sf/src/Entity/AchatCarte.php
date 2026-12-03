<?php

namespace App\Entity;

use App\Repository\AchatCarteRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AchatCarteRepository::class)]
#[ORM\Table(name: 'achat_carte')]
class AchatCarte
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Carte $carte;

    #[ORM\Column(length: 255)]
    private string $carteTitre;

    #[ORM\Column]
    private int $prixJetons;

    #[ORM\Column]
    private \DateTimeImmutable $acheteLe;

    public function __construct(User $user, Carte $carte, int $prixJetons)
    {
        if ($prixJetons < 0) {
            throw new \InvalidArgumentException('A card purchase price cannot be negative.');
        }

        $this->user = $user;
        $this->carte = $carte;
        $this->carteTitre = $carte->getTitre();
        $this->prixJetons = $prixJetons;
        $this->acheteLe = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getCarte(): ?Carte
    {
        return $this->carte;
    }

    public function getCarteTitre(): string
    {
        return $this->carteTitre;
    }

    public function getPrixJetons(): int
    {
        return $this->prixJetons;
    }

    public function getAcheteLe(): \DateTimeImmutable
    {
        return $this->acheteLe;
    }
}
