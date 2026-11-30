<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[\Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity(fields: ['email'], message: 'Cette valeur est déjà utilisée.')]
#[ORM\Table(name: 'utilisateur')]
class Utilisateur implements \Symfony\Component\Security\Core\User\UserInterface, \Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function getId(): ?int { return $this->id; }

    #[ORM\Column(type: 'string', length: 100)]
    #[\Symfony\Component\Validator\Constraints\Length(max: 100, maxMessage: 'Limitez ce champ à {{ limit }} caractères.')]
    #[\Symfony\Component\Validator\Constraints\NotBlank(message: 'Ce champ est obligatoire.')]
    private string $nom;

    public function getNom(): string { return $this->nom; }
    public function setNom(string $valeur): self { $this->nom = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 100)]
    #[\Symfony\Component\Validator\Constraints\Length(max: 100, maxMessage: 'Limitez ce champ à {{ limit }} caractères.')]
    #[\Symfony\Component\Validator\Constraints\NotBlank(message: 'Ce champ est obligatoire.')]
    private string $prenom;

    public function getPrenom(): string { return $this->prenom; }
    public function setPrenom(string $valeur): self { $this->prenom = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 180, unique: true)]
    #[\Symfony\Component\Validator\Constraints\Length(max: 180, maxMessage: 'Limitez ce champ à {{ limit }} caractères.')]
    #[\Symfony\Component\Validator\Constraints\NotBlank(message: 'Ce champ est obligatoire.')]
    #[\Symfony\Component\Validator\Constraints\Email(message: 'Adresse email invalide.')]
    private string $email;

    public function getEmail(): string { return $this->email; }
    public function setEmail(string $valeur): self { $this->email = mb_strtolower(trim($valeur)); return $this; }

    #[ORM\Column(type: 'string', length: 255)]
    #[\Symfony\Component\Validator\Constraints\Length(max: 255, maxMessage: 'Limitez ce champ à {{ limit }} caractères.')]
    private string $motDePasse;

    public function getMotDePasse(): string { return $this->motDePasse; }
    public function setMotDePasse(string $valeur): self { $this->motDePasse = $valeur; return $this; }

    #[ORM\Column(type: 'json')]
    private array $roles = [];

    public function getRoles(): array { return $this->roles; }
    public function setRoles(array $valeur): self { $this->roles = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 30, nullable: true)]
    #[\Symfony\Component\Validator\Constraints\Length(max: 30, maxMessage: 'Limitez ce champ à {{ limit }} caractères.')]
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

    private ?string $motDePasseClair = null;
    public function getMotDePasseClair(): ?string { return $this->motDePasseClair; }
    public function setMotDePasseClair(?string $valeur): self { $this->motDePasseClair = $valeur; return $this; }
}
