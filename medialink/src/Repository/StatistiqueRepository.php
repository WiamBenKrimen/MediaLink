<?php
declare(strict_types=1);
namespace App\Repository;

use App\Service\HorlogeMetier;
use Doctrine\DBAL\Connection;

final class StatistiqueRepository
{
    public function __construct(private Connection $db, private HorlogeMetier $horloge) {}
    public function indicateurs(): array
    {
        $jour=$this->horloge->maintenant()->format('Y-m-d');
        return [
            'Œuvres'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM oeuvre'),
            'Exemplaires'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM exemplaire'),
            'Exemplaires disponibles'=>(int)$this->db->fetchOne("SELECT COUNT(*) FROM exemplaire WHERE statut='DISPONIBLE'"),
            'Adhérents actifs'=>(int)$this->db->fetchOne("SELECT COUNT(DISTINCT u.id) FROM utilisateur u JOIN abonnement a ON a.utilisateur_id=u.id WHERE u.actif=1 AND JSON_CONTAINS(u.roles,'\"ROLE_ADHERENT\"') AND a.date_debut<=? AND a.date_fin>=?",[$jour,$jour]),
            'Emprunts en cours'=>(int)$this->db->fetchOne("SELECT COUNT(*) FROM emprunt WHERE statut='EN_COURS'"),
            'Emprunts en retard'=>(int)$this->db->fetchOne("SELECT COUNT(*) FROM emprunt WHERE statut='EN_COURS' AND date_retour_prevue<?",[$this->horloge->sql()]),
            'Réservations en attente'=>(int)$this->db->fetchOne("SELECT COUNT(*) FROM reservation WHERE statut='EN_ATTENTE'"),
            'Transferts en cours'=>(int)$this->db->fetchOne("SELECT COUNT(*) FROM transfert WHERE statut IN ('DEMANDE','EN_TRANSIT')"),
            'Pénalités non payées (MAD)'=>$this->db->fetchOne('SELECT COALESCE(SUM(montant),0) FROM penalite WHERE date_paiement IS NULL'),
        ];
    }
    public function periode(string $debut,string $fin): array
    {
        foreach([$debut,$fin] as $d) {
            $date=\DateTimeImmutable::createFromFormat('!Y-m-d',$d);
            if(!$date || $date->format('Y-m-d')!==$d) { throw new \InvalidArgumentException('Dates invalides.'); }
        }
        if($debut>$fin || (new \DateTimeImmutable($debut))->diff(new \DateTimeImmutable($fin))->days>3660) {
            throw new \InvalidArgumentException('Choisissez une période de dix ans au maximum, dans l’ordre chronologique.');
        }
        $params=[$debut.' 00:00:00',(new \DateTimeImmutable($fin))->modify('+1 day')->format('Y-m-d').' 00:00:00'];
        $stock=(int)$this->db->fetchOne('SELECT COUNT(*) FROM exemplaire');
        $prets=(int)$this->db->fetchOne('SELECT COUNT(*) FROM emprunt WHERE date_emprunt>=? AND date_emprunt<?',$params);
        $jointure=' FROM emprunt p JOIN exemplaire x ON x.id=p.exemplaire_id JOIN edition e ON e.id=x.edition_id JOIN oeuvre o ON o.id=e.oeuvre_id';
        return [
            'stock'=>$stock,'prets'=>$prets,'rotation'=>$stock>0?$prets/$stock:0,
            'populaires'=>$this->db->fetchAllAssociative('SELECT o.id,o.titre,(SELECT ec.url_couverture FROM edition ec WHERE ec.oeuvre_id=o.id ORDER BY ec.id LIMIT 1) AS couverture,COUNT(*) AS nombre'.$jointure.' WHERE p.date_emprunt>=? AND p.date_emprunt<? GROUP BY o.id,o.titre ORDER BY nombre DESC,o.id LIMIT 20',$params),
            'jamais'=>$this->db->fetchAllAssociative('SELECT o.id,o.titre FROM oeuvre o WHERE NOT EXISTS (SELECT 1 FROM emprunt p JOIN exemplaire x ON x.id=p.exemplaire_id JOIN edition e ON e.id=x.edition_id WHERE e.oeuvre_id=o.id) ORDER BY o.titre LIMIT 100'),
            'evolution'=>$this->db->fetchAllAssociative("SELECT DATE_FORMAT(date_emprunt,'%Y-%m') AS mois,COUNT(*) AS nombre FROM emprunt WHERE date_emprunt>=? AND date_emprunt<? GROUP BY mois ORDER BY mois",$params),
            'types'=>$this->db->fetchAllAssociative('SELECT type_document AS libelle,COUNT(*) AS nombre FROM oeuvre GROUP BY type_document ORDER BY type_document'),
            'sites'=>$this->db->fetchAllAssociative('SELECT m.nom AS libelle,COUNT(x.id) AS nombre FROM mediatheque m LEFT JOIN exemplaire x ON x.mediatheque_id=m.id GROUP BY m.id,m.nom ORDER BY m.nom'),
        ];
    }
}
