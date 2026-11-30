<?php
declare(strict_types=1);
namespace App\Service;
use App\Exception\RegleMetierException;
use Doctrine\DBAL\Connection;

final class TransfertService
{
    public function __construct(private Connection $db,private TransactionMetier $transaction,private ReservationService $reservations,private AbonnementService $abonnements,private HorlogeMetier $horloge) {}
    public function demander(int $exemplaire,int $arrivee): int
    {
        return $this->transaction->executer(function()use($exemplaire,$arrivee){
            $x=$this->db->fetchAssociative('SELECT x.*,e.oeuvre_id FROM exemplaire x JOIN edition e ON e.id=x.edition_id WHERE x.id=? FOR UPDATE',[$exemplaire]);
            if (!$x) { throw new RegleMetierException('Exemplaire introuvable.'); }
            if ((int)$x['mediatheque_id']===$arrivee) { throw new RegleMetierException('Le départ et l’arrivée doivent être différents.'); }
            if (!$this->db->fetchOne('SELECT id FROM mediatheque WHERE id=?',[$arrivee])) { throw new RegleMetierException('Médiathèque d’arrivée introuvable.'); }
            $this->reservations->attribuer((int)$x['oeuvre_id']);
            $statut=$this->db->fetchOne('SELECT statut FROM exemplaire WHERE id=?',[$exemplaire]);
            if ($statut!=='DISPONIBLE' || $x['etat_physique']!=='BON') { throw new RegleMetierException('Seul un exemplaire disponible et en bon état peut être transféré manuellement.'); }
            if ($this->db->fetchOne("SELECT id FROM transfert WHERE exemplaire_id=? AND statut IN ('DEMANDE','EN_TRANSIT')",[$exemplaire])) { throw new RegleMetierException('Un transfert est déjà actif pour cet exemplaire.'); }
            $this->db->insert('transfert',['exemplaire_id'=>$exemplaire,'mediatheque_depart_id'=>$x['mediatheque_id'],'mediatheque_arrivee_id'=>$arrivee,'date_demande'=>$this->horloge->sql(),'statut'=>'DEMANDE']);
            $id=(int)$this->db->lastInsertId();
            $this->db->update('exemplaire',['statut'=>'EN_TRANSIT'],['id'=>$exemplaire]);
            return $id;
        });
    }
    public function envoyer(int $id): void
    {
        $this->transaction->executer(function()use($id){
            $t=$this->transfert($id);
            if ($t['statut']!=='DEMANDE') { throw new RegleMetierException('Seul un transfert demandé peut être envoyé.'); }
            $this->db->update('transfert',['statut'=>'EN_TRANSIT','date_envoi'=>$this->horloge->sql()],['id'=>$id]);
        });
    }
    public function recevoir(int $id): void
    {
        $this->transaction->executer(function()use($id){
            $t=$this->transfert($id);
            if ($t['statut']!=='EN_TRANSIT') { throw new RegleMetierException('Seul un transfert envoyé peut être réceptionné.'); }
            $x=$this->db->fetchAssociative('SELECT x.*,e.oeuvre_id FROM exemplaire x JOIN edition e ON e.id=x.edition_id WHERE x.id=? FOR UPDATE',[$t['exemplaire_id']]);
            if (!$x || (int)$x['mediatheque_id']!==(int)$t['mediatheque_depart_id'] || $x['statut']!=='EN_TRANSIT') { throw new RegleMetierException('La localisation ou le statut de l’exemplaire est incohérent.'); }
            $this->db->update('transfert',['statut'=>'RECU','date_reception'=>$this->horloge->sql()],['id'=>$id]);
            $statut='DISPONIBLE';
            if ($t['reservation_id']!==null) {
                $r=$this->db->fetchAssociative('SELECT * FROM reservation WHERE id=? FOR UPDATE',[$t['reservation_id']]);
                if ($r && $r['statut']==='ATTRIBUEE') {
                    if ((int)$r['exemplaire_id']!==(int)$x['id'] || (int)$r['mediatheque_retrait_id']!==(int)$t['mediatheque_arrivee_id']) { throw new RegleMetierException('La réservation ne correspond pas à ce transfert.'); }
                    try {
                        $this->abonnements->abonnementValide((int)$r['utilisateur_id']);
                        $this->db->update('reservation',['statut'=>'DISPONIBLE','date_disponibilite'=>$this->horloge->sql(),'date_expiration'=>$this->horloge->maintenant()->add(new \DateInterval('PT48H'))->format('Y-m-d H:i:s')],['id'=>$r['id']]);
                        $statut='RESERVE';
                    } catch(RegleMetierException) { $this->db->update('reservation',['statut'=>'ANNULEE'],['id'=>$r['id']]); }
                }
            }
            $this->db->update('exemplaire',['mediatheque_id'=>$t['mediatheque_arrivee_id'],'statut'=>$statut],['id'=>$x['id']]);
            if ($statut==='DISPONIBLE') { $this->reservations->attribuer((int)$x['oeuvre_id']); }
        });
    }
    public function annuler(int $id): void
    {
        $this->transaction->executer(function()use($id){
            $t=$this->transfert($id);
            if ($t['statut']!=='DEMANDE') { throw new RegleMetierException('L’annulation n’est possible qu’avant le départ.'); }
            if ($t['reservation_id']!==null && $this->db->fetchOne("SELECT id FROM reservation WHERE id=? AND statut='ATTRIBUEE'",[$t['reservation_id']])) { throw new RegleMetierException('Annulez la réservation liée pour libérer ce transfert.'); }
            $this->db->update('transfert',['statut'=>'ANNULE'],['id'=>$id]);
            $this->db->update('exemplaire',['statut'=>'DISPONIBLE'],['id'=>$t['exemplaire_id']]);
            $oeuvre=(int)$this->db->fetchOne('SELECT e.oeuvre_id FROM exemplaire x JOIN edition e ON e.id=x.edition_id WHERE x.id=?',[$t['exemplaire_id']]);
            $this->reservations->attribuer($oeuvre);
        });
    }
    private function transfert(int $id): array
    {
        $t=$this->db->fetchAssociative('SELECT * FROM transfert WHERE id=? FOR UPDATE',[$id]);
        if (!$t) { throw new RegleMetierException('Transfert introuvable.'); }
        return $t;
    }
}
