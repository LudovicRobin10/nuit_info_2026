<?php

namespace App\Entity;

use App\Repository\CarteSourceRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CarteSourceRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_carte_source', columns: ['carte_id', 'source_id'])]
class CarteSource
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'carteSources')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Carte $carte;

    #[ORM\ManyToOne(inversedBy: 'carteSources')]
    #[ORM\JoinColumn(nullable: false)]
    private Source $source;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $extraitCite = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $dateVerification = null;

    public function __construct(
        Carte $carte,
        Source $source,
        ?string $extraitCite = null,
        ?\DateTimeImmutable $dateVerification = null
    ) {
        $this->carte = $carte;
        $this->source = $source;
        $this->extraitCite = $extraitCite;
        $this->dateVerification = $dateVerification;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCarte(): Carte
    {
        return $this->carte;
    }

    public function getSource(): Source
    {
        return $this->source;
    }

    public function getExtraitCite(): ?string
    {
        return $this->extraitCite;
    }

    public function setExtraitCite(?string $extraitCite): self
    {
        $this->extraitCite = $extraitCite;

        return $this;
    }

    public function getDateVerification(): ?\DateTimeImmutable
    {
        return $this->dateVerification;
    }

    public function setDateVerification(?\DateTimeImmutable $dateVerification): self
    {
        $this->dateVerification = $dateVerification;

        return $this;
    }
}