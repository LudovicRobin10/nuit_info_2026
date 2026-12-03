<?php

namespace App\Entity;

use App\Repository\SourceRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SourceRepository::class)]
class Source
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
    #[Assert\Url]
    private string $url;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $editeur = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $datePublication = null;

    /** Niveau de fiabilité de 1 à 5 */
    #[ORM\Column(type: 'smallint', nullable: true)]
    #[Assert\Range(min: 1, max: 5)]
    private ?int $fiabilite = null;

    /** @var Collection<int, CarteSource> */
    #[ORM\OneToMany(targetEntity: CarteSource::class, mappedBy: 'source')]
    private Collection $carteSources;

    public function __construct(string $titre, string $url)
    {
        $this->titre = $titre;
        $this->url = $url;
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

    public function getUrl(): string
    {
        return $this->url;
    }

    public function setUrl(string $url): self
    {
        $this->url = $url;

        return $this;
    }

    public function getEditeur(): ?string
    {
        return $this->editeur;
    }

    public function setEditeur(?string $editeur): self
    {
        $this->editeur = $editeur;

        return $this;
    }

    public function getDatePublication(): ?\DateTimeImmutable
    {
        return $this->datePublication;
    }

    public function setDatePublication(?\DateTimeImmutable $datePublication): self
    {
        $this->datePublication = $datePublication;

        return $this;
    }

    public function getFiabilite(): ?int
    {
        return $this->fiabilite;
    }

    public function setFiabilite(?int $fiabilite): self
    {
        $this->fiabilite = $fiabilite;

        return $this;
    }

    /** @return Collection<int, CarteSource> */
    public function getCarteSources(): Collection
    {
        return $this->carteSources;
    }
}