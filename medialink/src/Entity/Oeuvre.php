<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'oeuvre')]
class Oeuvre
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function getId(): ?int { return $this->id; }

    #[ORM\Column(type: 'string', length: 255)]
    #[\Symfony\Component\Validator\Constraints\Length(max: 255, maxMessage: 'Limitez ce champ à {{ limit }} caractères.')]
    #[\Symfony\Component\Validator\Constraints\NotBlank(message: 'Ce champ est obligatoire.')]
    private string $titre;

    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $valeur): self { $this->titre = $valeur; return $this; }

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $valeur): self { $this->description = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 20)]
    #[\Symfony\Component\Validator\Constraints\Length(max: 20, maxMessage: 'Limitez ce champ à {{ limit }} caractères.')]
    #[\Symfony\Component\Validator\Constraints\Choice(choices: ['LIVRE','BD','DVD'])]
    private string $typeDocument;

    public function getTypeDocument(): string { return $this->typeDocument; }
    public function setTypeDocument(string $valeur): self { $this->typeDocument = $valeur; return $this; }

    #[ORM\Column(type: 'boolean')]
    private bool $archivee = false;

    public function getArchivee(): bool { return $this->archivee; }
    public function setArchivee(bool $valeur): self { $this->archivee = $valeur; return $this; }
    public function __toString(): string { return $this->titre; }
}
