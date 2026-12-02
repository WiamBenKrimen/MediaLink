<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[\Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity(fields: ['codeBarres'], message: 'Cette valeur est déjà utilisée.')]
#[ORM\Table(name: 'exemplaire')]
class Exemplaire
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function getId(): ?int { return $this->id; }

    #[ORM\ManyToOne(targetEntity: Edition::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private Edition $edition;

    public function getEdition(): Edition { return $this->edition; }
    public function setEdition(Edition $valeur): self { $this->edition = $valeur; return $this; }

    #[ORM\ManyToOne(targetEntity: Mediatheque::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private Mediatheque $mediatheque;

    public function getMediatheque(): Mediatheque { return $this->mediatheque; }
    public function setMediatheque(Mediatheque $valeur): self { $this->mediatheque = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 80, unique: true)]
    #[\Symfony\Component\Validator\Constraints\Length(max: 80, maxMessage: 'Limitez ce champ à {{ limit }} caractères.')]
    #[\Symfony\Component\Validator\Constraints\NotBlank(message: 'Ce champ est obligatoire.')]
    private string $codeBarres;

    public function getCodeBarres(): string { return $this->codeBarres; }
    public function setCodeBarres(string $valeur): self { $this->codeBarres = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 20)]
    #[\Symfony\Component\Validator\Constraints\Length(max: 20, maxMessage: 'Limitez ce champ à {{ limit }} caractères.')]
    private string $statut;

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $valeur): self { $this->statut = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 20)]
    #[\Symfony\Component\Validator\Constraints\Length(max: 20, maxMessage: 'Limitez ce champ à {{ limit }} caractères.')]
    private string $etatPhysique;

    public function getEtatPhysique(): string { return $this->etatPhysique; }
    public function setEtatPhysique(string $valeur): self { $this->etatPhysique = $valeur; return $this; }

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    #[\Symfony\Component\Validator\Constraints\PositiveOrZero(message: 'Le montant ne peut pas être négatif.')]
    private ?string $prixRemplacement = null;

    public function getPrixRemplacement(): ?string { return $this->prixRemplacement; }
    public function setPrixRemplacement(?string $valeur): self { $this->prixRemplacement = $valeur; return $this; }
    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $dateAcquisition = null;
    public function getDateAcquisition(): ?\DateTimeImmutable { return $this->dateAcquisition; }
    public function setDateAcquisition(?\DateTimeImmutable $v): self { $this->dateAcquisition = $v; return $this; }
    public function __toString(): string { return $this->codeBarres; }
}
