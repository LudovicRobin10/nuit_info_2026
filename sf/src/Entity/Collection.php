<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection as CardCollection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'user_collection')]
class Collection
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'collection')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    /** @var CardCollection<int, Carte> */
    #[ORM\ManyToMany(targetEntity: Carte::class)]
    #[ORM\JoinTable(name: 'collection_carte')]
    #[ORM\JoinColumn(name: 'collection_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'carte_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    private CardCollection $cartes;

    public function __construct(User $user)
    {
        $this->user = $user;
        $this->cartes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    /** @return CardCollection<int, Carte> */
    public function getCartes(): CardCollection
    {
        return $this->cartes;
    }

    public function hasCarte(Carte $carte): bool
    {
        return $this->cartes->contains($carte);
    }

    public function addCarte(Carte $carte): bool
    {
        if ($this->hasCarte($carte)) {
            return false;
        }

        $this->cartes->add($carte);

        return true;
    }

    public function removeCarte(Carte $carte): bool
    {
        return $this->cartes->removeElement($carte);
    }
}
