<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'uniq_reservation_active', columns: ['utilisateur_id', 'oeuvre_active_id'])]
#[ORM\UniqueConstraint(name: 'uniq_reservation_exemplaire', columns: ['exemplaire_bloque_id'])]
#[ORM\Table(name: 'reservation')]
class Reservation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function getId(): ?int { return $this->id; }

    #[ORM\ManyToOne(targetEntity: Utilisateur::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private Utilisateur $utilisateur;

    public function getUtilisateur(): Utilisateur { return $this->utilisateur; }
    public function setUtilisateur(Utilisateur $valeur): self { $this->utilisateur = $valeur; return $this; }

    #[ORM\ManyToOne(targetEntity: Oeuvre::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private Oeuvre $oeuvre;

    public function getOeuvre(): Oeuvre { return $this->oeuvre; }
    public function setOeuvre(Oeuvre $valeur): self { $this->oeuvre = $valeur; return $this; }

    #[ORM\ManyToOne(targetEntity: Exemplaire::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'RESTRICT')]
    private ?Exemplaire $exemplaire = null;

    public function getExemplaire(): ?Exemplaire { return $this->exemplaire; }
    public function setExemplaire(?Exemplaire $valeur): self { $this->exemplaire = $valeur; return $this; }

    #[ORM\ManyToOne(targetEntity: Mediatheque::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private Mediatheque $mediathequeRetrait;

    public function getMediathequeRetrait(): Mediatheque { return $this->mediathequeRetrait; }
    public function setMediathequeRetrait(Mediatheque $valeur): self { $this->mediathequeRetrait = $valeur; return $this; }

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $dateReservation;

    public function getDateReservation(): \DateTimeImmutable { return $this->dateReservation; }
    public function setDateReservation(\DateTimeImmutable $valeur): self { $this->dateReservation = $valeur; return $this; }

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $dateDisponibilite = null;

    public function getDateDisponibilite(): ?\DateTimeImmutable { return $this->dateDisponibilite; }
    public function setDateDisponibilite(?\DateTimeImmutable $valeur): self { $this->dateDisponibilite = $valeur; return $this; }

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $dateExpiration = null;

    public function getDateExpiration(): ?\DateTimeImmutable { return $this->dateExpiration; }
    public function setDateExpiration(?\DateTimeImmutable $valeur): self { $this->dateExpiration = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 20)]
    #[\Symfony\Component\Validator\Constraints\Length(max: 20, maxMessage: 'Limitez ce champ à {{ limit }} caractères.')]
    private string $statut;

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $valeur): self { $this->statut = $valeur; return $this; }

    #[ORM\Column(name: 'exemplaire_bloque_id', type: 'integer', nullable: true, insertable: false, updatable: false, columnDefinition: 'INT GENERATED ALWAYS AS (CASE WHEN statut IN (\'ATTRIBUEE\', \'DISPONIBLE\') THEN exemplaire_id ELSE NULL END) STORED', generated: 'ALWAYS')]
    private ?int $exemplaireBloqueId = null;

    #[ORM\Column(name: 'oeuvre_active_id', type: 'integer', nullable: true, insertable: false, updatable: false, columnDefinition: 'INT GENERATED ALWAYS AS (CASE WHEN statut IN (\'EN_ATTENTE\', \'ATTRIBUEE\', \'DISPONIBLE\') THEN oeuvre_id ELSE NULL END) STORED', generated: 'ALWAYS')]
    private ?int $oeuvreActiveId = null;
}
