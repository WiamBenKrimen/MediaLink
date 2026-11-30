<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'uniq_transfert_actif', columns: ['exemplaire_actif_id'])]
#[ORM\Table(name: 'transfert')]
class Transfert
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function getId(): ?int { return $this->id; }

    #[ORM\ManyToOne(targetEntity: Exemplaire::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private Exemplaire $exemplaire;

    public function getExemplaire(): Exemplaire { return $this->exemplaire; }
    public function setExemplaire(Exemplaire $valeur): self { $this->exemplaire = $valeur; return $this; }

    #[ORM\ManyToOne(targetEntity: Mediatheque::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private Mediatheque $mediathequeDepart;

    public function getMediathequeDepart(): Mediatheque { return $this->mediathequeDepart; }
    public function setMediathequeDepart(Mediatheque $valeur): self { $this->mediathequeDepart = $valeur; return $this; }

    #[ORM\ManyToOne(targetEntity: Mediatheque::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private Mediatheque $mediathequeArrivee;

    public function getMediathequeArrivee(): Mediatheque { return $this->mediathequeArrivee; }
    public function setMediathequeArrivee(Mediatheque $valeur): self { $this->mediathequeArrivee = $valeur; return $this; }

    #[ORM\ManyToOne(targetEntity: Reservation::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'RESTRICT')]
    private ?Reservation $reservation = null;

    public function getReservation(): ?Reservation { return $this->reservation; }
    public function setReservation(?Reservation $valeur): self { $this->reservation = $valeur; return $this; }

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $dateDemande;

    public function getDateDemande(): \DateTimeImmutable { return $this->dateDemande; }
    public function setDateDemande(\DateTimeImmutable $valeur): self { $this->dateDemande = $valeur; return $this; }

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $dateEnvoi = null;

    public function getDateEnvoi(): ?\DateTimeImmutable { return $this->dateEnvoi; }
    public function setDateEnvoi(?\DateTimeImmutable $valeur): self { $this->dateEnvoi = $valeur; return $this; }

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $dateReception = null;

    public function getDateReception(): ?\DateTimeImmutable { return $this->dateReception; }
    public function setDateReception(?\DateTimeImmutable $valeur): self { $this->dateReception = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 20)]
    #[\Symfony\Component\Validator\Constraints\Length(max: 20, maxMessage: 'Limitez ce champ à {{ limit }} caractères.')]
    private string $statut;

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $valeur): self { $this->statut = $valeur; return $this; }

    #[ORM\Column(name: 'exemplaire_actif_id', type: 'integer', nullable: true, insertable: false, updatable: false, columnDefinition: 'INT GENERATED ALWAYS AS (CASE WHEN statut IN (\'DEMANDE\', \'EN_TRANSIT\') THEN exemplaire_id ELSE NULL END) STORED', generated: 'ALWAYS')]
    private ?int $exemplaireActifId = null;
}
