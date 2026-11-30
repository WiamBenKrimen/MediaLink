<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'formule_abonnement')]
class FormuleAbonnement
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function getId(): ?int { return $this->id; }

    #[ORM\Column(type: 'string', length: 100, unique: true)]
    private string $nom;

    public function getNom(): string { return $this->nom; }
    public function setNom(string $valeur): self { $this->nom = $valeur; return $this; }

    #[ORM\Column(type: 'integer')]
    private int $maxEmprunts;

    public function getMaxEmprunts(): int { return $this->maxEmprunts; }
    public function setMaxEmprunts(int $valeur): self { $this->maxEmprunts = $valeur; return $this; }

    #[ORM\Column(type: 'integer')]
    private int $dureePretJours;

    public function getDureePretJours(): int { return $this->dureePretJours; }
    public function setDureePretJours(int $valeur): self { $this->dureePretJours = $valeur; return $this; }
    public function __toString(): string { return $this->nom; }
}
