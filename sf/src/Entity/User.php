<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'app_user')]
#[UniqueEntity(fields: ['email'], message: 'Cette adresse e-mail est déjà utilisée.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    private string $email;

    /** @var list<string> */
    #[ORM\Column]
    private array $roles = [];

    #[ORM\Column]
    private string $password = '';

    // to add : avatar, traits (dates), pseudo,

    #[ORM\Column]
    private ?string $pseudo = '';

    #[ORM\Column(nullable: true)]
    private ?string $avatar = null;

    #[ORM\OneToOne(mappedBy: 'user', targetEntity: Collection::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $collection;

    #[ORM\OneToOne(mappedBy: 'user', targetEntity: TokenWallet::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private ?TokenWallet $tokenWallet = null;

    public function __construct(string $email)
    {
        $this->setEmail($email);
        $this->collection = new Collection($this);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = strtolower(trim($email));

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    /** @return list<string> */
    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';

        return array_values(array_unique($roles));
    }

    /** @param list<string> $roles */
    public function setRoles(array $roles): self
    {
        $this->roles = array_values(array_unique($roles));

        return $this;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): self
    {
        $this->password = $password;

        return $this;
    }

    public function eraseCredentials(): void
    {
    }

    public function getPseudo(): ?string
    {
        return $this->pseudo ?? $this->email;
    }

    public function setPseudo(?string $pseudo): void
    {
        $this->pseudo = $pseudo;
    }

    public function getAvatar(): ?string
    {
        return $this->avatar;
    }

    public function setAvatar(?string $avatar): void
    {
        $this->avatar = $avatar;
    }

    public function getCollection(): Collection
    {
        return $this->collection;
    }

    public function getTokenWallet(): ?TokenWallet
    {
        return $this->tokenWallet;
    }

    public function setTokenWallet(?TokenWallet $tokenWallet): void
    {
        $this->tokenWallet = $tokenWallet;
        if ($tokenWallet !== null) {
            $tokenWallet->setUser($this);
        }
    }
}
