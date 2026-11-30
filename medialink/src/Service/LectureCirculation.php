<?php
declare(strict_types=1);
namespace App\Service;
use Doctrine\DBAL\Connection;
/** Aperçus de lecture : les commandes transactionnelles revérifient toutes les règles. */
final class LectureCirculation
{
    public function __construct(private Connection $db,private HorlogeMetier $horloge) {}
    public function abonnement(int $id): array|false
    {
        $jour=$this->horloge->maintenant()->format('Y-m-d');
        return $this->db->fetchAssociative('SELECT a.*,f.nom,f.max_emprunts,f.duree_pret_jours FROM abonnement a JOIN formule_abonnement f ON f.id=a.formule_id WHERE a.utilisateur_id=? AND a.date_debut<=? AND a.date_fin>=? ORDER BY a.date_debut DESC LIMIT 1',[$id,$jour,$jour]);
    }
    public function refusProlongation(array $pret):?string
    {
        if($pret['statut']!=='EN_COURS'){return 'Cet emprunt est terminé.';}
        if((int)$pret['nb_prolongations']>=1){return 'La prolongation autorisée a déjà été utilisée.';}
        if($pret['date_retour_prevue']<$this->horloge->sql()){return 'L’échéance est dépassée.';}
        if(!$this->abonnement((int)$pret['utilisateur_id'])){return 'Votre abonnement n’est pas valide.';}
        if($this->db->fetchOne("SELECT r.id FROM reservation r JOIN edition e ON e.oeuvre_id=r.oeuvre_id JOIN exemplaire x ON x.edition_id=e.id WHERE x.id=? AND r.utilisateur_id<>? AND r.statut IN ('EN_ATTENTE','ATTRIBUEE','DISPONIBLE') LIMIT 1",[$pret['exemplaire_id'],$pret['utilisateur_id']])){return 'Un autre adhérent attend cette œuvre.';}
        return null;
    }
    public function apercu(int $utilisateur,int $exemplaire):array
    {
        $user=$this->db->fetchAssociative('SELECT id,nom,prenom,email,actif,roles FROM utilisateur WHERE id=?',[$utilisateur]);
        $a=$this->abonnement($utilisateur);
        $quota=(int)$this->db->fetchOne("SELECT COUNT(*) FROM emprunt WHERE utilisateur_id=? AND statut='EN_COURS'",[$utilisateur]);
        $x=$this->db->fetchAssociative('SELECT x.*,o.id AS oeuvre_id,o.titre,o.archivee,e.url_couverture,m.nom AS site FROM exemplaire x JOIN edition e ON e.id=x.edition_id JOIN oeuvre o ON o.id=e.oeuvre_id JOIN mediatheque m ON m.id=x.mediatheque_id WHERE x.id=?',[$exemplaire]);
        $refus=[];
        if(!$user || !$user['actif'] || !in_array('ROLE_ADHERENT',json_decode($user['roles']??'[]',true),true)){$refus[]='Choisissez un compte adhérent actif.';}
        if(!$a){$refus[]='Aucun abonnement valide.';}elseif($quota>=(int)$a['max_emprunts']){$refus[]='Le quota est atteint.';}
        if(!$x){$refus[]='Choisissez un exemplaire.';}else{
            if($x['archivee'] || $x['etat_physique']!=='BON'){$refus[]='Document archivé ou abîmé.';}
            $r=$this->db->fetchAssociative("SELECT * FROM reservation WHERE exemplaire_id=? AND statut IN ('ATTRIBUEE','DISPONIBLE')",[$exemplaire]);
            if($x['statut']==='RESERVE'){
                if(!$r || $r['statut']!=='DISPONIBLE' || (int)$r['utilisateur_id']!==$utilisateur || $r['date_expiration']<=$this->horloge->sql()){$refus[]='Exemplaire réservé pour un autre adhérent ou retrait expiré.';}
            }elseif($x['statut']!=='DISPONIBLE'){$refus[]='Exemplaire indisponible.';}
            if($x['statut']==='DISPONIBLE' && $this->db->fetchOne("SELECT id FROM reservation WHERE oeuvre_id=? AND statut='EN_ATTENTE' LIMIT 1",[$x['oeuvre_id']])){$refus[]='Une réservation attend : la priorité FIFO sera appliquée à la validation.';}
        }
        return ['adherent'=>$user,'abonnement'=>$a,'quota'=>$quota,'exemplaire'=>$x,'refus'=>$refus,'echeance'=>$a?$this->horloge->maintenant()->modify('+'.(int)$a['duree_pret_jours'].' days'):null];
    }
}