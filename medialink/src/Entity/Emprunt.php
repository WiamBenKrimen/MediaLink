<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'uniq_emprunt_actif', columns: ['exemplaire_actif_id'])]
#[ORM\Table(name: 'emprunt')]
class Emprunt
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function getId(): ?int { return $this->id; }

    #[ORM\ManyToOne(targetEntity: Utilisateur::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private Utilisateur $utilisateur;

    public function getUtilisateur(): Utilisateur { return $this->utilisateur; }
    public function setUtilisateur(Utilisateur $valeur): self { $this->utilisateur = $valeur; return $this; }

    #[ORM\ManyToOne(targetEntity: Exemplaire::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private Exemplaire $exemplaire;

    public function getExemplaire(): Exemplaire { return $this->exemplaire; }
    public function setExemplaire(Exemplaire $valeur): self { $this->exemplaire = $valeur; return $this; }

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $dateEmprunt;

    public function getDateEmprunt(): \DateTimeImmutable { return $this->dateEmprunt; }
    public function setDateEmprunt(\DateTimeImmutable $valeur): self { $this->dateEmprunt = $valeur; return $this; }

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $dateRetourPrevue;

    public function getDateRetourPrevue(): \DateTimeImmutable { return $this->dateRetourPrevue; }
    public function setDateRetourPrevue(\DateTimeImmutable $valeur): self { $this->dateRetourPrevue = $valeur; return $this; }

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $dateRetourEffective = null;

    public function getDateRetourEffective(): ?\DateTimeImmutable { return $this->dateRetourEffective; }
    public function setDateRetourEffective(?\DateTimeImmutable $valeur): self { $this->dateRetourEffective = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 20)]
    #[\Symfony\Component\Validator\Constraints\Length(max: 20, maxMessage: 'Limitez ce champ à {{ limit }} caractères.')]
    private string $statut;

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $valeur): self { $this->statut = $valeur; return $this; }

    #[ORM\Column(type: 'integer')]
    private int $nbProlongations = 0;

    public function getNbProlongations(): int { return $this->nbProlongations; }
    public function setNbProlongations(int $valeur): self { $this->nbProlongations = $valeur; return $this; }

    #[ORM\Column(name: 'exemplaire_actif_id', type: 'integer', nullable: true, insertable: false, updatable: false, columnDefinition: 'INT GENERATED ALWAYS AS (CASE WHEN statut = \'EN_COURS\' THEN exemplaire_id ELSE NULL END) STORED', generated: 'ALWAYS')]
    private ?int $exemplaireActifId = null;
}
