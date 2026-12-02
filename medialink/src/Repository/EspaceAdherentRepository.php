<?php
declare(strict_types=1);
namespace App\Repository;

use App\Service\{LectureCirculation,HorlogeMetier};
use Doctrine\DBAL\{Connection,ArrayParameterType};

final class EspaceAdherentRepository
{
    public function __construct(private Connection $db,private LectureCirculation $lecture,private HorlogeMetier $horloge) {}
    public function vue(int $id,string $onglet,string $q,int $page):array
    {
        $jour=$this->horloge->maintenant()->format('Y-m-d');
        $abonnement=$this->lecture->abonnement($id);
        if(!$abonnement){
            $abonnement=$this->db->fetchAssociative('SELECT a.*,f.nom,f.max_emprunts,f.duree_pret_jours FROM abonnement a JOIN formule_abonnement f ON f.id=a.formule_id WHERE a.utilisateur_id=? ORDER BY (a.date_debut<=?) DESC,CASE WHEN a.date_debut<=? THEN a.date_fin END DESC,a.date_debut ASC,a.id DESC LIMIT 1',[$id,$jour,$jour]);
        }
        $statutAbonnement=!$abonnement?'ABSENT':($abonnement['date_debut']>$jour?'A_VENIR':($abonnement['date_fin']<$jour?'EXPIRE':'ACTIF'));
        $quota=(int)$this->db->fetchOne("SELECT COUNT(*) FROM emprunt WHERE utilisateur_id=? AND statut='EN_COURS'",[$id]);
        $reservations=(int)$this->db->fetchOne("SELECT COUNT(*) FROM reservation WHERE utilisateur_id=? AND statut IN ('EN_ATTENTE','ATTRIBUEE','DISPONIBLE')",[$id]);
        $sommes=$this->db->fetchAssociative('SELECT COALESCE(SUM(CASE WHEN p.date_paiement IS NULL THEN p.montant ELSE 0 END),0) AS impaye,COALESCE(SUM(CASE WHEN p.date_paiement IS NOT NULL THEN p.montant ELSE 0 END),0) AS paye FROM penalite p JOIN emprunt t ON t.id=p.emprunt_id WHERE t.utilisateur_id=?',[$id]);
        $auteurs="(SELECT GROUP_CONCAT(DISTINCT c.nom ORDER BY c.nom SEPARATOR ', ') FROM contribution co JOIN contributeur c ON c.id=co.contributeur_id WHERE co.oeuvre_id=o.id AND co.role_contributeur IN ('AUTEUR','REALISATEUR','SCENARISTE','DESSINATEUR')) AS auteurs";
        $base=match($onglet){
            'reservations'=>"SELECT r.*,o.titre,$auteurs,m.nom AS mediatheque,(SELECT e.url_couverture FROM edition e WHERE e.oeuvre_id=o.id ORDER BY e.id LIMIT 1) AS couverture,(SELECT COUNT(*)+1 FROM reservation precedent WHERE precedent.oeuvre_id=r.oeuvre_id AND precedent.statut='EN_ATTENTE' AND (precedent.date_reservation<r.date_reservation OR (precedent.date_reservation=r.date_reservation AND precedent.id<r.id))) AS position FROM reservation r JOIN oeuvre o ON o.id=r.oeuvre_id JOIN mediatheque m ON m.id=r.mediatheque_retrait_id WHERE r.utilisateur_id=?",
            'penalites'=>"SELECT p.*,o.titre,o.id AS oeuvre_id FROM penalite p JOIN emprunt t ON t.id=p.emprunt_id JOIN exemplaire x ON x.id=t.exemplaire_id JOIN edition e ON e.id=x.edition_id JOIN oeuvre o ON o.id=e.oeuvre_id WHERE t.utilisateur_id=?",
            'profil','abonnement'=>null,
            default=>"SELECT t.*,o.titre,o.id AS oeuvre_id,o.type_document,$auteurs,e.url_couverture AS couverture,x.code_barres,m.nom AS mediatheque FROM emprunt t JOIN exemplaire x ON x.id=t.exemplaire_id JOIN edition e ON e.id=x.edition_id JOIN oeuvre o ON o.id=e.oeuvre_id JOIN mediatheque m ON m.id=x.mediatheque_id WHERE t.utilisateur_id=? AND t.statut".($onglet==='historique'?"<>'EN_COURS'":"='EN_COURS'"),
        };
        $params=[$id];
        if($onglet==='historique'&&$q!==''){
            $base.=" AND (o.titre LIKE ? OR x.code_barres LIKE ? OR EXISTS (SELECT 1 FROM contribution co JOIN contributeur c ON c.id=co.contributeur_id WHERE co.oeuvre_id=o.id AND co.role_contributeur IN ('AUTEUR','REALISATEUR','SCENARISTE','DESSINATEUR') AND c.nom LIKE ?))";
            $params=array_merge($params,['%'.$q.'%','%'.$q.'%','%'.$q.'%']);
        }
        $total=$base?(int)$this->db->fetchOne('SELECT COUNT(*) FROM ('.$base.') lignes',$params):0;
        $pages=max(1,(int)ceil($total/15));$page=min(max(1,$page),$pages);
        $lignes=$base?$this->db->fetchAllAssociative($base.' ORDER BY id DESC LIMIT 15 OFFSET '.(($page-1)*15),$params):[];
        if($onglet==='emprunts'){foreach($lignes as &$ligne){$ligne['refus']=$this->lecture->refusProlongation($ligne);}unset($ligne);}
        if($onglet==='reservations'&&$lignes){
            $transferts=$this->db->fetchAllAssociative('SELECT t.*,d.nom AS depart,a.nom AS arrivee FROM transfert t JOIN mediatheque d ON d.id=t.mediatheque_depart_id JOIN mediatheque a ON a.id=t.mediatheque_arrivee_id WHERE t.reservation_id IN (?) ORDER BY t.id DESC',[array_column($lignes,'id')],[ArrayParameterType::INTEGER]);
            foreach($lignes as &$ligne){$ligne['transferts']=array_values(array_filter($transferts,fn($t)=>(int)$t['reservation_id']===(int)$ligne['id']));}unset($ligne);
        }
        return ['onglet'=>$onglet,'abonnement'=>$abonnement,'statutAbonnement'=>$statutAbonnement,'quota'=>$quota,'reservationsActives'=>$reservations,'lignes'=>$lignes,'page'=>$page,'pages'=>$pages,'total'=>$total,'q'=>$q,'impaye'=>$sommes['impaye'],'paye'=>$sommes['paye'],'maintenant'=>$this->horloge->sql(),'quotaRestant'=>$statutAbonnement==='ACTIF'?max(0,(int)$abonnement['max_emprunts']-$quota):0,'progression'=>$abonnement?min(100,(int)round(100*$quota/max(1,(int)$abonnement['max_emprunts']))):0];
    }
}
