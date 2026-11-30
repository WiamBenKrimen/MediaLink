<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[\Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity(fields: ['nom'], message: 'Cette valeur est déjà utilisée.')]
#[ORM\Table(name: 'formule_abonnement')]
class FormuleAbonnement
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function getId(): ?int { return $this->id; }

    #[ORM\Column(type: 'string', length: 100, unique: true)]
    #[\Symfony\Component\Validator\Constraints\Length(max: 100, maxMessage: 'Limitez ce champ à {{ limit }} caractères.')]
    #[\Symfony\Component\Validator\Constraints\NotBlank(message: 'Ce champ est obligatoire.')]
    private string $nom;

    public function getNom(): string { return $this->nom; }
    public function setNom(string $valeur): self { $this->nom = $valeur; return $this; }

    #[ORM\Column(type: 'integer')]
    #[\Symfony\Component\Validator\Constraints\Positive(message: 'Le quota doit être positif.')]
    private int $maxEmprunts;

    public function getMaxEmprunts(): int { return $this->maxEmprunts; }
    public function setMaxEmprunts(int $valeur): self { $this->maxEmprunts = $valeur; return $this; }

    #[ORM\Column(type: 'integer')]
    #[\Symfony\Component\Validator\Constraints\Positive(message: 'La durée doit être positive.')]
    private int $dureePretJours;

    public function getDureePretJours(): int { return $this->dureePretJours; }
    public function setDureePretJours(int $valeur): self { $this->dureePretJours = $valeur; return $this; }
    public function __toString(): string { return $this->nom; }
}
