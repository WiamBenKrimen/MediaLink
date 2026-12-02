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
    /** Lectures du dashboard : six mois civils, mois courant inclus, sans écriture métier. */
    public function tableauDeBord():array
    {
        $maintenant=$this->horloge->maintenant();
        $debut=$maintenant->modify('first day of this month')->setTime(0,0)->modify('-5 months');
        $fin=$maintenant->format('Y-m-d');
        $donnees=$this->periode($debut->format('Y-m-d'),$fin);
        $comptages=array_column($donnees['evolution'],'nombre','mois');
        $evolution=[];
        for($i=0;$i<6;++$i){
            $mois=$debut->modify('+'.$i.' months')->format('Y-m');
            $evolution[]=['mois'=>$mois,'nombre'=>(int)($comptages[$mois]??0)];
        }
        $types=array_column($donnees['types'],'nombre','libelle');
        $repartition=[];
        foreach(['LIVRE'=>'Livres','BD'=>'Bandes dessinées','DVD'=>'DVD'] as $code=>$label){
            $repartition[]=['code'=>$code,'label'=>$label,'nombre'=>(int)($types[$code]??0)];
        }
        $base="SELECT p.id,p.statut,p.date_emprunt,p.date_retour_prevue,o.titre,x.code_barres,CONCAT(u.prenom,' ',u.nom) AS adherent FROM emprunt p JOIN utilisateur u ON u.id=p.utilisateur_id JOIN exemplaire x ON x.id=p.exemplaire_id JOIN edition e ON e.id=x.edition_id JOIN oeuvre o ON o.id=e.oeuvre_id";
        return [
            'evolution'=>$evolution,'repartition'=>$repartition,'debut'=>$debut->format('Y-m-d'),'fin'=>$fin,
            'reservationsActives'=>(int)$this->db->fetchOne("SELECT COUNT(*) FROM reservation WHERE statut IN ('EN_ATTENTE','ATTRIBUEE','DISPONIBLE')"),
            'derniers'=>$this->db->fetchAllAssociative($base.' ORDER BY p.date_emprunt DESC,p.id DESC LIMIT 5'),
            'retards'=>$this->db->fetchAllAssociative($base." WHERE p.statut='EN_COURS' AND p.date_retour_prevue<? ORDER BY p.date_retour_prevue,p.id LIMIT 5",[$this->horloge->sql()]),
            'reservations'=>$this->db->fetchAllAssociative("SELECT r.id,r.statut,r.date_reservation,r.date_expiration,o.titre,CONCAT(u.prenom,' ',u.nom) AS adherent,m.nom AS site FROM reservation r JOIN utilisateur u ON u.id=r.utilisateur_id JOIN oeuvre o ON o.id=r.oeuvre_id JOIN mediatheque m ON m.id=r.mediatheque_retrait_id WHERE r.statut IN ('EN_ATTENTE','ATTRIBUEE','DISPONIBLE') ORDER BY r.date_reservation,r.id LIMIT 5"),
            'transferts'=>$this->db->fetchAllAssociative("SELECT t.id,t.statut,t.date_demande,o.titre,x.code_barres,d.nom AS depart,a.nom AS arrivee FROM transfert t JOIN exemplaire x ON x.id=t.exemplaire_id JOIN edition e ON e.id=x.edition_id JOIN oeuvre o ON o.id=e.oeuvre_id JOIN mediatheque d ON d.id=t.mediatheque_depart_id JOIN mediatheque a ON a.id=t.mediatheque_arrivee_id WHERE t.statut IN ('DEMANDE','EN_TRANSIT') ORDER BY t.date_demande,t.id LIMIT 5"),
        ];
    }

}
