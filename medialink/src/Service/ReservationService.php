<?php
declare(strict_types=1);
namespace App\Service;

use App\Exception\RegleMetierException;
use Doctrine\DBAL\Connection;

final class ReservationService
{
    public function __construct(private Connection $db,private TransactionMetier $transaction,private AbonnementService $abonnements,private HorlogeMetier $horloge) {}
    public function reserver(int $utilisateur,int $oeuvre,int $site): int
    {
        return $this->transaction->executer(function()use($utilisateur,$oeuvre,$site){
            $this->abonnements->abonnementValide($utilisateur);
            if (!$this->db->fetchOne('SELECT id FROM oeuvre WHERE id=? AND archivee=0 FOR UPDATE',[$oeuvre])) { throw new RegleMetierException('Cette œuvre est indisponible.'); }
            if (!$this->db->fetchOne('SELECT id FROM mediatheque WHERE id=?',[$site])) { throw new RegleMetierException('Le site de retrait est introuvable.'); }
            if ($this->db->fetchOne("SELECT id FROM reservation WHERE utilisateur_id=? AND oeuvre_id=? AND statut IN ('EN_ATTENTE','ATTRIBUEE','DISPONIBLE')",[$utilisateur,$oeuvre])) {
                throw new RegleMetierException('Vous avez déjà une réservation active pour cette œuvre.');
            }
            $this->db->insert('reservation',['utilisateur_id'=>$utilisateur,'oeuvre_id'=>$oeuvre,'mediatheque_retrait_id'=>$site,'date_reservation'=>$this->horloge->sql(),'statut'=>'EN_ATTENTE']);
            $id=(int)$this->db->lastInsertId();
            $this->attribuer($oeuvre);
            return $id;
        });
    }
    /** Appel interne sous le verrou de TransactionMetier. */
    public function attribuer(int $oeuvre): void
    {
        if (!$this->db->isTransactionActive()) { throw new \LogicException('Attribution hors transaction interdite.'); }
        // Archiving hides new reservations; previously accepted requests retain their FIFO rights.
        if (!$this->db->fetchOne('SELECT id FROM oeuvre WHERE id=?',[$oeuvre])) { return; }
        $file=$this->db->fetchAllAssociative("SELECT * FROM reservation WHERE oeuvre_id=? AND statut='EN_ATTENTE' ORDER BY date_reservation,id FOR UPDATE",[$oeuvre]);
        foreach($file as $reservation) {
            try { $this->abonnements->abonnementValide((int)$reservation['utilisateur_id']); }
            catch(RegleMetierException) { continue; }
            $x=$this->db->fetchAssociative("SELECT x.* FROM exemplaire x JOIN edition e ON e.id=x.edition_id WHERE e.oeuvre_id=? AND x.statut='DISPONIBLE' AND x.etat_physique='BON' AND NOT EXISTS (SELECT 1 FROM transfert t WHERE t.exemplaire_id=x.id AND t.statut IN ('DEMANDE','EN_TRANSIT')) ORDER BY (x.mediatheque_id=?) DESC,x.id LIMIT 1 FOR UPDATE",[$oeuvre,$reservation['mediatheque_retrait_id']]);
            if (!$x) { break; }
            $memeSite=(int)$x['mediatheque_id']===(int)$reservation['mediatheque_retrait_id'];
            $donnees=['exemplaire_id'=>$x['id'],'statut'=>$memeSite?'DISPONIBLE':'ATTRIBUEE','date_disponibilite'=>$memeSite?$this->horloge->sql():null,'date_expiration'=>$memeSite?$this->horloge->maintenant()->add(new \DateInterval('PT48H'))->format('Y-m-d H:i:s'):null];
            $this->db->update('reservation',$donnees,['id'=>$reservation['id']]);
            $this->db->update('exemplaire',['statut'=>$memeSite?'RESERVE':'EN_TRANSIT'],['id'=>$x['id']]);
            if (!$memeSite) {
                $this->db->insert('transfert',['exemplaire_id'=>$x['id'],'mediatheque_depart_id'=>$x['mediatheque_id'],'mediatheque_arrivee_id'=>$reservation['mediatheque_retrait_id'],'reservation_id'=>$reservation['id'],'date_demande'=>$this->horloge->sql(),'statut'=>'DEMANDE']);
            }
        }
    }
    public function annuler(int $id,?int $proprietaire=null): void
    {
        $this->transaction->executer(function()use($id,$proprietaire){
            $r=$this->db->fetchAssociative('SELECT * FROM reservation WHERE id=? FOR UPDATE',[$id]);
            if (!$r || ($proprietaire!==null && (int)$r['utilisateur_id']!==$proprietaire)) { throw new RegleMetierException('Réservation introuvable ou non autorisée.'); }
            if (!in_array($r['statut'],['EN_ATTENTE','ATTRIBUEE','DISPONIBLE'],true)) { throw new RegleMetierException('Cette réservation est déjà terminée.'); }
            $this->liberer($r,'ANNULEE');
            $this->attribuer((int)$r['oeuvre_id']);
        });
    }
    public function expirer(): int
    {
        return $this->transaction->executer(function(){
            $reservations=$this->db->fetchAllAssociative("SELECT * FROM reservation WHERE statut='DISPONIBLE' AND date_expiration<=? ORDER BY date_expiration,id FOR UPDATE",[$this->horloge->sql()]);
            foreach($reservations as $r) {
                $this->liberer($r,'EXPIREE');
                $this->attribuer((int)$r['oeuvre_id']);
            }
            return count($reservations);
        });
    }
    private function liberer(array $r,string $statut): void
    {
        $this->db->update('reservation',['statut'=>$statut],['id'=>$r['id']]);
        if ($r['exemplaire_id']===null) { return; }
        $transfert=$this->db->fetchAssociative("SELECT * FROM transfert WHERE reservation_id=? AND statut IN ('DEMANDE','EN_TRANSIT')",[$r['id']]);
        if ($transfert && $transfert['statut']==='EN_TRANSIT') { return; }
        if ($transfert) { $this->db->update('transfert',['statut'=>'ANNULE'],['id'=>$transfert['id']]); }
        $this->db->update('exemplaire',['statut'=>'DISPONIBLE'],['id'=>$r['exemplaire_id']]);
    }
}
