<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'utilisateur')]
class Utilisateur implements \Symfony\Component\Security\Core\User\UserInterface, \Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function getId(): ?int { return $this->id; }

    #[ORM\Column(type: 'string', length: 100)]
    private string $nom;

    public function getNom(): string { return $this->nom; }
    public function setNom(string $valeur): self { $this->nom = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 100)]
    private string $prenom;

    public function getPrenom(): string { return $this->prenom; }
    public function setPrenom(string $valeur): self { $this->prenom = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 180, unique: true)]
    private string $email;

    public function getEmail(): string { return $this->email; }
    public function setEmail(string $valeur): self { $this->email = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 255)]
    private string $motDePasse;

    public function getMotDePasse(): string { return $this->motDePasse; }
    public function setMotDePasse(string $valeur): self { $this->motDePasse = $valeur; return $this; }

    #[ORM\Column(type: 'json')]
    private array $roles = [];

    public function getRoles(): array { return $this->roles; }
    public function setRoles(array $valeur): self { $this->roles = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 30, nullable: true)]
    private ?string $telephone = null;

    public function getTelephone(): ?string { return $this->telephone; }
    public function setTelephone(?string $valeur): self { $this->telephone = $valeur; return $this; }

    #[ORM\Column(type: 'boolean')]
    private bool $actif = true;

    public function getActif(): bool { return $this->actif; }
    public function setActif(bool $valeur): self { $this->actif = $valeur; return $this; }

    public function getUserIdentifier(): string { return $this->email; }
    public function getPassword(): ?string { return $this->motDePasse; }
    public function eraseCredentials(): void {}
    public function __toString(): string { return $this->email; }
}
