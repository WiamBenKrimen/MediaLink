<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[\Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity(fields: ['isbn'], message: 'Cette valeur est déjà utilisée.')]
#[ORM\Table(name: 'edition')]
#[ORM\UniqueConstraint(name: 'uniq_edition_source', columns: ['source_identifiant'])]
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
    #[\Symfony\Component\Validator\Constraints\Length(max: 13, maxMessage: 'Limitez ce champ à {{ limit }} caractères.')]
    #[\Symfony\Component\Validator\Constraints\Isbn(message: 'ISBN invalide.')]
    private ?string $isbn = null;

    public function getIsbn(): ?string { return $this->isbn; }
    public function setIsbn(?string $valeur): self { $valeur = $valeur === null ? null : strtoupper(preg_replace('/[\s-]+/', '', $valeur));
        if ($valeur === '') { $valeur = null; }
        if ($valeur !== null && preg_match('/^\d{9}[\dX]$/', $valeur)) {
            $somme = 0;
            for ($i=0;$i<10;++$i) { $somme += (10-$i)*($valeur[$i] === 'X' ? 10 : (int)$valeur[$i]); }
            if ($somme%11 === 0) {
                $prefixe='978'.substr($valeur,0,9); $controle=0;
                for ($i=0;$i<12;++$i) { $controle += (int)$prefixe[$i]*($i%2 === 0 ? 1 : 3); }
                $valeur=$prefixe.((10-$controle%10)%10);
            }
        }
        $this->isbn = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    #[\Symfony\Component\Validator\Constraints\Length(max: 255, maxMessage: 'Limitez ce champ à {{ limit }} caractères.')]
    private ?string $editeur = null;

    public function getEditeur(): ?string { return $this->editeur; }
    public function setEditeur(?string $valeur): self { $this->editeur = $valeur; return $this; }

    #[ORM\Column(type: 'integer', nullable: true)]
    #[\Symfony\Component\Validator\Constraints\Positive]
    private ?int $anneePublication = null;

    public function getAnneePublication(): ?int { return $this->anneePublication; }
    public function setAnneePublication(?int $valeur): self { $this->anneePublication = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 30, nullable: true)]
    #[\Symfony\Component\Validator\Constraints\Length(max: 30, maxMessage: 'Limitez ce champ à {{ limit }} caractères.')]
    private ?string $langue = null;

    public function getLangue(): ?string { return $this->langue; }
    public function setLangue(?string $valeur): self { $this->langue = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 2048, nullable: true)]
    #[\Symfony\Component\Validator\Constraints\Length(max: 2048, maxMessage: 'Limitez ce champ à {{ limit }} caractères.')]
    #[\Symfony\Component\Validator\Constraints\AtLeastOneOf(constraints: [new \Symfony\Component\Validator\Constraints\Url(protocols: ['https']), new \Symfony\Component\Validator\Constraints\Regex(pattern: '~^/images/covers/[a-f0-9]{64}\.(?:jpg|png|webp)$~D')], message: 'Utilisez une URL HTTPS ou une couverture locale validée.')]
    private ?string $urlCouverture = null;

    public function getUrlCouverture(): ?string { return $this->urlCouverture; }
    public function setUrlCouverture(?string $valeur): self { $this->urlCouverture = $valeur; return $this; }

    #[ORM\Column(type: 'string', length: 2048, nullable: true)]
    private ?string $sourceUrl = null;
    public function getSourceUrl(): ?string { return $this->sourceUrl; }
    public function setSourceUrl(?string $v): self { $this->sourceUrl = $v; return $this; }

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $sourceIdentifiant = null;
    public function getSourceIdentifiant(): ?string { return $this->sourceIdentifiant; }
    public function setSourceIdentifiant(?string $v): self { $this->sourceIdentifiant = $v; return $this; }

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $metadonneesSource = null;
    public function getMetadonneesSource(): ?array { return $this->metadonneesSource; }
    public function setMetadonneesSource(?array $v): self { $this->metadonneesSource = $v; return $this; }

    public function __toString(): string
    {
        return (isset($this->oeuvre) ? $this->oeuvre->getTitre() : 'Édition').' · '.($this->isbn ?: $this->editeur ?: 'sans ISBN');
    }
}
