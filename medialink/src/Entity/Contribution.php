<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[\Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity(fields: ['oeuvre','contributeur','roleContributeur','edition'], ignoreNull: false, message: 'Cette contribution existe déjà.')]
#[ORM\UniqueConstraint(name: 'uniq_contribution_portee', columns: ['oeuvre_id', 'contributeur_id', 'role_contributeur', 'portee_id'])]
#[ORM\Table(name: 'contribution')]
class Contribution
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function getId(): ?int { return $this->id; }

    #[ORM\ManyToOne(targetEntity: Oeuvre::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private Oeuvre $oeuvre;

    public function getOeuvre(): Oeuvre { return $this->oeuvre; }
    public function setOeuvre(Oeuvre $valeur): self { $this->oeuvre = $valeur; return $this; }

    #[ORM\ManyToOne(targetEntity: Contributeur::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private Contributeur $contributeur;

    public function getContributeur(): Contributeur { return $this->contributeur; }
    public function setContributeur(Contributeur $valeur): self { $this->contributeur = $valeur; return $this; }

    #[ORM\ManyToOne(targetEntity: Edition::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'RESTRICT')]
    private ?Edition $edition = null;

    public function getEdition(): ?Edition { return $this->edition; }
    public function setEdition(?Edition $valeur): self { $this->edition = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 20)]
    #[\Symfony\Component\Validator\Constraints\Length(max: 20, maxMessage: 'Limitez ce champ à {{ limit }} caractères.')]
    private string $roleContributeur;

    public function getRoleContributeur(): string { return $this->roleContributeur; }
    public function setRoleContributeur(string $valeur): self { $this->roleContributeur = $valeur; return $this; }

    #[ORM\Column(name: 'portee_id', type: 'integer', nullable: true, insertable: false, updatable: false, columnDefinition: 'INT GENERATED ALWAYS AS (COALESCE(edition_id, 0)) STORED', generated: 'ALWAYS')]
    private ?int $porteeId = null;

    #[\Symfony\Component\Validator\Constraints\Callback]
    public function verifierCoherence(\Symfony\Component\Validator\Context\ExecutionContextInterface $contexte): void
    {
        if (!isset($this->roleContributeur,$this->oeuvre)) { return; }
        if ($this->edition !== null && $this->edition->getOeuvre() !== $this->oeuvre) {
            $contexte->buildViolation('Cette édition appartient à une autre œuvre.')->atPath('edition')->addViolation();
        }
        if (($this->roleContributeur === 'AUTEUR' && $this->edition !== null) || (in_array($this->roleContributeur,['TRADUCTEUR','ILLUSTRATEUR'],true) && $this->edition === null)) {
            $contexte->buildViolation('Un auteur concerne l’œuvre ; un traducteur ou illustrateur concerne une édition.')->atPath('edition')->addViolation();
        }
    }
}
