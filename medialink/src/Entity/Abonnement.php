<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'abonnement')]
class Abonnement
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function getId(): ?int { return $this->id; }

    #[ORM\ManyToOne(targetEntity: Utilisateur::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private Utilisateur $utilisateur;

    public function getUtilisateur(): Utilisateur { return $this->utilisateur; }
    public function setUtilisateur(Utilisateur $valeur): self { $this->utilisateur = $valeur; return $this; }

    #[ORM\ManyToOne(targetEntity: FormuleAbonnement::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private FormuleAbonnement $formule;

    public function getFormule(): FormuleAbonnement { return $this->formule; }
    public function setFormule(FormuleAbonnement $valeur): self { $this->formule = $valeur; return $this; }

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $dateDebut;

    public function getDateDebut(): \DateTimeImmutable { return $this->dateDebut; }
    public function setDateDebut(\DateTimeImmutable $valeur): self { $this->dateDebut = $valeur; return $this; }

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $dateFin;

    public function getDateFin(): \DateTimeImmutable { return $this->dateFin; }
    public function setDateFin(\DateTimeImmutable $valeur): self { $this->dateFin = $valeur; return $this; }
}
