<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'mediatheque')]
class Mediatheque
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function getId(): ?int { return $this->id; }

    #[ORM\Column(type: 'string', length: 150)]
    private string $nom;

    public function getNom(): string { return $this->nom; }
    public function setNom(string $valeur): self { $this->nom = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 255)]
    private string $adresse;

    public function getAdresse(): string { return $this->adresse; }
    public function setAdresse(string $valeur): self { $this->adresse = $valeur; return $this; }
    public function __toString(): string { return $this->nom; }
}
