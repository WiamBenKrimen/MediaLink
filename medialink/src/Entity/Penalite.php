<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'uniq_penalite_type', columns: ['emprunt_id', 'type_penalite'])]
#[ORM\Table(name: 'penalite')]
class Penalite
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function getId(): ?int { return $this->id; }

    #[ORM\ManyToOne(targetEntity: Emprunt::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private Emprunt $emprunt;

    public function getEmprunt(): Emprunt { return $this->emprunt; }
    public function setEmprunt(Emprunt $valeur): self { $this->emprunt = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 20)]
    #[\Symfony\Component\Validator\Constraints\Length(max: 20, maxMessage: 'Limitez ce champ à {{ limit }} caractères.')]
    private string $typePenalite;

    public function getTypePenalite(): string { return $this->typePenalite; }
    public function setTypePenalite(string $valeur): self { $this->typePenalite = $valeur; return $this; }

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $montant;

    public function getMontant(): string { return $this->montant; }
    public function setMontant(string $valeur): self { $this->montant = $valeur; return $this; }

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $dateCreation;

    public function getDateCreation(): \DateTimeImmutable { return $this->dateCreation; }
    public function setDateCreation(\DateTimeImmutable $valeur): self { $this->dateCreation = $valeur; return $this; }

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $datePaiement = null;

    public function getDatePaiement(): ?\DateTimeImmutable { return $this->datePaiement; }
    public function setDatePaiement(?\DateTimeImmutable $valeur): self { $this->datePaiement = $valeur; return $this; }

    #[ORM\Column(length: 1000, nullable: true)]
    #[\Symfony\Component\Validator\Constraints\Length(max: 1000, maxMessage: 'Limitez ce champ à {{ limit }} caractères.')]
    private ?string $justification = null;
    public function getJustification(): ?string { return $this->justification; }
    public function setJustification(?string $valeur): self { $this->justification = $valeur; return $this; }
}
