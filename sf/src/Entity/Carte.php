<?php

namespace App\Entity;

use App\Enum\Rarete;
use App\Enum\StatutVerification;
use App\Repository\CarteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CarteRepository::class)]
#[ORM\Index(columns: ['annee'])]
class Carte
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    private string $titre;

    #[ORM\Column(length: 500)]
    #[Assert\NotBlank]
    private string $resume;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank]
    private string $description;

    #[ORM\Column]
    #[Assert\Range(min: 2006, max: 2046)]
    private int $annee;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $dateEvenement = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $lieu = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\Column(options: ['default' => 10])]
    #[Assert\PositiveOrZero]
    private int $valeurJetons = 10;

    #[ORM\Column(length: 20, enumType: Rarete::class)]
    private Rarete $rarete = Rarete::COMMUNE;

    #[ORM\Column(length: 20, enumType: StatutVerification::class)]
    private StatutVerification $statutVerification = StatutVerification::A_VERIFIER;

    #[ORM\ManyToOne(inversedBy: 'cartes')]
    #[ORM\JoinColumn(nullable: false)]
    private Categorie $categorie;

    /** @var Collection<int, CarteSource> */
    #[ORM\OneToMany(
        targetEntity: CarteSource::class,
        mappedBy: 'carte',
        cascade: ['persist'],
        orphanRemoval: true
    )]
    private Collection $carteSources;

    public function __construct(string $titre, string $resume, string $description, int $annee, Categorie $categorie)
    {
        $this->titre = $titre;
        $this->resume = $resume;
        $this->description = $description;
        $this->annee = $annee;
        $this->categorie = $categorie;
        $this->carteSources = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): self
    {
        $this->titre = $titre;

        return $this;
    }

    public function getResume(): string
    {
        return $this->resume;
    }

    public function setResume(string $resume): self
    {
        $this->resume = $resume;

        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getAnnee(): int
    {
        return $this->annee;
    }

    public function setAnnee(int $annee): self
    {
        $this->annee = $annee;

        return $this;
    }

    public function getDateEvenement(): ?\DateTimeImmutable
    {
        return $this->dateEvenement;
    }

    public function setDateEvenement(?\DateTimeImmutable $dateEvenement): self
    {
        $this->dateEvenement = $dateEvenement;

        return $this;
    }

    public function getLieu(): ?string
    {
        return $this->lieu;
    }

    public function setLieu(?string $lieu): self
    {
        $this->lieu = $lieu;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): self
    {
        $this->image = $image;

        return $this;
    }

    public function getValeurJetons(): int
    {
        return $this->valeurJetons;
    }

    public function setValeurJetons(int $valeurJetons): self
    {
        $this->valeurJetons = $valeurJetons;

        return $this;
    }

    public function getRarete(): Rarete
    {
        return $this->rarete;
    }

    public function setRarete(Rarete $rarete): self
    {
        $this->rarete = $rarete;

        return $this;
    }

    public function getStatutVerification(): StatutVerification
    {
        return $this->statutVerification;
    }

    public function setStatutVerification(StatutVerification $statutVerification): self
    {
        $this->statutVerification = $statutVerification;

        return $this;
    }

    public function getCategorie(): Categorie
    {
        return $this->categorie;
    }

    public function setCategorie(Categorie $categorie): self
    {
        $this->categorie = $categorie;

        return $this;
    }

    /** @return Collection<int, CarteSource> */
    public function getCarteSources(): Collection
    {
        return $this->carteSources;
    }

    public function addSource(Source $source, ?string $extraitCite = null, ?\DateTimeImmutable $dateVerification = null): self
    {
        $this->carteSources->add(new CarteSource($this, $source, $extraitCite, $dateVerification));

        return $this;
    }
}