<?php

namespace App\Entity;

use App\Enum\ChoixControle;
use App\Enum\StatutVerification;
use App\Repository\DecisionControleRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Trace d'une décision prise sur le contrôle « Peut-on faire confiance à ce statut ? ».
 * Une ligne = un utilisateur a vu le résultat initial et le résultat corrigé, puis a choisi.
 */
#[ORM\Entity(repositoryClass: DecisionControleRepository::class)]
#[ORM\Table(name: 'decision_controle')]
#[ORM\Index(columns: ['cree_le'])]
class DecisionControle
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Carte $carte;

    /** Scénario rejoué : reel, manquante, doublon, incoherente */
    #[ORM\Column(length: 30)]
    private string $scenario;

    /** true = décision prise sur une simulation : la carte n'a pas été modifiée */
    #[ORM\Column]
    private bool $simulation;

    /** Statut affiché avant la décision (règle actuelle) */
    #[ORM\Column(length: 20, enumType: StatutVerification::class)]
    private StatutVerification $statutInitial;

    /** Statut estimé après correction (règle corrigée) */
    #[ORM\Column(length: 20, enumType: StatutVerification::class)]
    private StatutVerification $statutEstime;

    #[ORM\Column(length: 30, enumType: ChoixControle::class)]
    private ChoixControle $choix;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank]
    #[Assert\Length(min: 10, max: 1000)]
    private string $motif;

    /** Résumé chiffré de la preuve au moment de la décision (sources comptées, écartées et pourquoi) */
    #[ORM\Column(type: 'json')]
    private array $preuve = [];

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $auteur = null;

    #[ORM\Column]
    private \DateTimeImmutable $creeLe;

    public function __construct(
        Carte $carte,
        string $scenario,
        bool $simulation,
        StatutVerification $statutInitial,
        StatutVerification $statutEstime,
        ChoixControle $choix,
        string $motif,
        array $preuve,
        ?User $auteur,
    ) {
        $this->carte = $carte;
        $this->scenario = $scenario;
        $this->simulation = $simulation;
        $this->statutInitial = $statutInitial;
        $this->statutEstime = $statutEstime;
        $this->choix = $choix;
        $this->motif = $motif;
        $this->preuve = $preuve;
        $this->auteur = $auteur;
        $this->creeLe = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCarte(): Carte
    {
        return $this->carte;
    }

    public function getScenario(): string
    {
        return $this->scenario;
    }

    public function isSimulation(): bool
    {
        return $this->simulation;
    }

    public function getStatutInitial(): StatutVerification
    {
        return $this->statutInitial;
    }

    public function getStatutEstime(): StatutVerification
    {
        return $this->statutEstime;
    }

    public function getChoix(): ChoixControle
    {
        return $this->choix;
    }

    public function getMotif(): string
    {
        return $this->motif;
    }

    public function getPreuve(): array
    {
        return $this->preuve;
    }

    public function getAuteur(): ?User
    {
        return $this->auteur;
    }

    public function getCreeLe(): \DateTimeImmutable
    {
        return $this->creeLe;
    }
}
