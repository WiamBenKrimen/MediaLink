<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'edition')]
class Edition
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function getId(): ?int { return $this->id; }

    #[ORM\ManyToOne(targetEntity: Oeuvre::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private Oeuvre $oeuvre;

    public function getOeuvre(): Oeuvre { return $this->oeuvre; }
    public function setOeuvre(Oeuvre $valeur): self { $this->oeuvre = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 13, nullable: true, unique: true)]
    private ?string $isbn = null;

    public function getIsbn(): ?string { return $this->isbn; }
    public function setIsbn(?string $valeur): self { $this->isbn = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $editeur = null;

    public function getEditeur(): ?string { return $this->editeur; }
    public function setEditeur(?string $valeur): self { $this->editeur = $valeur; return $this; }

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $anneePublication = null;

    public function getAnneePublication(): ?int { return $this->anneePublication; }
    public function setAnneePublication(?int $valeur): self { $this->anneePublication = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 30, nullable: true)]
    private ?string $langue = null;

    public function getLangue(): ?string { return $this->langue; }
    public function setLangue(?string $valeur): self { $this->langue = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 2048, nullable: true)]
    private ?string $urlCouverture = null;

    public function getUrlCouverture(): ?string { return $this->urlCouverture; }
    public function setUrlCouverture(?string $valeur): self { $this->urlCouverture = $valeur; return $this; }
}
