<?php
declare(strict_types=1);
namespace App\Service;

use App\Exception\RegleMetierException;
use Doctrine\DBAL\Connection;

final class EmpruntService
{
    public function __construct(private Connection $db,private TransactionMetier $transaction,private AbonnementService $abonnements,private ReservationService $reservations,private PenaliteService $penalites,private HorlogeMetier $horloge) {}
    public function emprunter(int $utilisateur,int $exemplaire): int
    {
        return $this->transaction->executer(function()use($utilisateur,$exemplaire){
            $formule=$this->abonnements->verifierQuota($utilisateur);
            $x=$this->exemplaire($exemplaire);
            if ($x['etat_physique']!=='BON') { throw new RegleMetierException('Ce document est archivé ou abîmé.'); }
            $this->reservations->attribuer((int)$x['oeuvre_id']);
            $x=$this->exemplaire($exemplaire);
            $r=$this->db->fetchAssociative("SELECT * FROM reservation WHERE exemplaire_id=? AND statut IN ('ATTRIBUEE','DISPONIBLE') FOR UPDATE",[$exemplaire]);
            if ($x['archivee'] && (!$r || (int)$r['utilisateur_id']!==$utilisateur || $r['statut']!=='DISPONIBLE')) {
                throw new RegleMetierException('Ce document est archivé. Seul le retrait d’une réservation déjà acceptée reste autorisé.');
            }
            if ($x['statut']==='RESERVE') {
                if (!$r || $r['statut']!=='DISPONIBLE' || (int)$r['utilisateur_id']!==$utilisateur || $r['date_expiration']<=$this->horloge->sql()) {
                    throw new RegleMetierException('Cet exemplaire est réservé pour un autre adhérent ou son retrait a expiré.');
                }
                $this->db->update('reservation',['statut'=>'SATISFAITE'],['id'=>$r['id']]);
            } elseif ($x['statut']!=='DISPONIBLE' || $r) { throw new RegleMetierException('Cet exemplaire n’est pas disponible pour un emprunt.'); }
            if ($this->db->fetchOne("SELECT id FROM emprunt WHERE exemplaire_id=? AND statut='EN_COURS'",[$exemplaire])) { throw new RegleMetierException('Cet exemplaire est déjà emprunté.'); }
            $this->db->insert('emprunt',['utilisateur_id'=>$utilisateur,'exemplaire_id'=>$exemplaire,'date_emprunt'=>$this->horloge->sql(),'date_retour_prevue'=>$this->horloge->maintenant()->modify('+'.(int)$formule['duree_pret_jours'].' days')->format('Y-m-d H:i:s'),'statut'=>'EN_COURS','nb_prolongations'=>0]);
            $id=(int)$this->db->lastInsertId();
            $this->db->update('exemplaire',['statut'=>'EMPRUNTE'],['id'=>$exemplaire]);
            return $id;
        });
    }
    public function retourner(int $id,string $etat='BON',string $montant='0',string $justification=''): void
    {
        $this->transaction->executer(function()use($id,$etat,$montant,$justification){
            $p=$this->pretActif($id);
            $x=$this->exemplaire((int)$p['exemplaire_id']);
            if (!in_array($etat,['BON','ABIME','PERDU'],true)) { throw new RegleMetierException('État de retour invalide.'); }
            $degradation=PenaliteService::centimes($montant);
            if ($etat==='ABIME' && ($degradation<=0 || (mb_strlen(trim($justification))<5 || mb_strlen($justification)>1000))) { throw new RegleMetierException('Une dégradation nécessite un montant et une justification d’au moins cinq caractères.'); }
            $this->penalites->retard($p);
            $this->db->update('emprunt',['statut'=>$etat==='PERDU'?'PERDU':'RETOURNE','date_retour_effective'=>$etat==='PERDU'?null:$this->horloge->sql()],['id'=>$id]);
            if ($etat==='PERDU') {
                if ($x['prix_remplacement']!==null) { $this->penalites->creer($id,'PERTE',PenaliteService::centimes($x['prix_remplacement'])); }
                $this->db->update('exemplaire',['statut'=>'PERDU'],['id'=>$x['id']]);
            } elseif ($etat==='ABIME') {
                $this->penalites->creer($id,'DEGRADATION',$degradation);
                $this->db->update('penalite',['justification'=>trim($justification)],['emprunt_id'=>$id,'type_penalite'=>'DEGRADATION']);
                $this->db->update('exemplaire',['statut'=>'INDISPONIBLE','etat_physique'=>'ABIME'],['id'=>$x['id']]);
            } else {
                $this->db->update('exemplaire',['statut'=>'DISPONIBLE','etat_physique'=>'BON'],['id'=>$x['id']]);
                $this->reservations->attribuer((int)$x['oeuvre_id']);
            }
        });
    }
    public function prolonger(int $id,?int $proprietaire=null): void
    {
        $this->transaction->executer(function()use($id,$proprietaire){
            $p=$this->pretActif($id);
            if ($proprietaire!==null && (int)$p['utilisateur_id']!==$proprietaire) { throw new RegleMetierException('Cet emprunt ne vous appartient pas.'); }
            $a=$this->conditionsProlongation($p);
            $date=(new \DateTimeImmutable($p['date_retour_prevue'],new \DateTimeZone('Africa/Casablanca')))->modify('+'.(int)$a['duree_pret_jours'].' days');
            $this->db->update('emprunt',['date_retour_prevue'=>$date->format('Y-m-d H:i:s'),'nb_prolongations'=>(int)$p['nb_prolongations']+1],['id'=>$id]);
        });
    }
    /** Même contrôle pour l’aperçu et la commande ; la commande le refait sous transaction. */
    public function refusProlongation(array $pret):?string
    {
        try{$this->conditionsProlongation($pret);return null;}
        catch(RegleMetierException $e){return $e->getMessage();}
    }
    private function conditionsProlongation(array $p):array
    {
        if($p['statut']!=='EN_COURS'){throw new RegleMetierException('Cet emprunt est terminé.');}
        $a=$this->abonnements->abonnementValide((int)$p['utilisateur_id']);
        if($p['date_retour_prevue']<$this->horloge->sql()){throw new RegleMetierException('L’échéance est dépassée.');}
        if((int)$p['nb_prolongations']>=1){throw new RegleMetierException('La prolongation autorisée a déjà été utilisée.');}
        $x=$this->exemplaire((int)$p['exemplaire_id']);
        if($this->db->fetchOne("SELECT id FROM reservation WHERE oeuvre_id=? AND utilisateur_id<>? AND statut IN ('EN_ATTENTE','ATTRIBUEE','DISPONIBLE') LIMIT 1",[$x['oeuvre_id'],$p['utilisateur_id']])){
            throw new RegleMetierException('Un autre adhérent attend cette œuvre.');
        }
        return $a;
    }

    private function pretActif(int $id): array
    {
        $p=$this->db->fetchAssociative("SELECT * FROM emprunt WHERE id=? AND statut='EN_COURS' FOR UPDATE",[$id]);
        if (!$p) { throw new RegleMetierException('Cet emprunt est introuvable ou déjà terminé.'); }
        return $p;
    }
    private function exemplaire(int $id): array
    {
        $x=$this->db->fetchAssociative('SELECT x.*,e.oeuvre_id,o.archivee FROM exemplaire x JOIN edition e ON e.id=x.edition_id JOIN oeuvre o ON o.id=e.oeuvre_id WHERE x.id=? FOR UPDATE',[$id]);
        if (!$x) { throw new RegleMetierException('Exemplaire introuvable.'); }
        return $x;
    }
}
