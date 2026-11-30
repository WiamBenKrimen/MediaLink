<?php
declare(strict_types=1);
namespace App\Service;

use App\Exception\RegleMetierException;
use Doctrine\DBAL\Connection;

final class AbonnementService
{
    public function __construct(private Connection $db, private TransactionMetier $transaction, private HorlogeMetier $horloge) {}

    public function verifierAdherent(int $id): array
    {
        $user=$this->db->fetchAssociative('SELECT * FROM utilisateur WHERE id=? FOR UPDATE',[$id]);
        if (!$user || !$user['actif'] || !in_array('ROLE_ADHERENT',json_decode($user['roles'],true,512,JSON_THROW_ON_ERROR),true)) {
            throw new RegleMetierException('Le compte doit être actif et posséder le rôle adhérent.');
        }
        return $user;
    }
    public function abonnementValide(int $utilisateur): array
    {
        $this->verifierAdherent($utilisateur);
        $jour=$this->horloge->maintenant()->format('Y-m-d');
        $abonnements=$this->db->fetchAllAssociative('SELECT a.*, f.nom AS formule_nom, f.max_emprunts, f.duree_pret_jours FROM abonnement a JOIN formule_abonnement f ON f.id=a.formule_id WHERE a.utilisateur_id=? AND a.date_debut<=? AND a.date_fin>=? ORDER BY a.date_debut DESC',[$utilisateur,$jour,$jour]);
        if (count($abonnements)!==1) { throw new RegleMetierException('Un abonnement valide unique est nécessaire.'); }
        return $abonnements[0];
    }
    public function verifierQuota(int $utilisateur): array
    {
        $abonnement=$this->abonnementValide($utilisateur);
        $actifs=(int)$this->db->fetchOne("SELECT COUNT(*) FROM emprunt WHERE utilisateur_id=? AND statut='EN_COURS'",[$utilisateur]);
        if ($actifs >= (int)$abonnement['max_emprunts']) { throw new RegleMetierException('Le quota d’emprunts simultanés est atteint.'); }
        return $abonnement;
    }
    public function enregistrer(int $utilisateur,int $formule,string $debut,string $fin): int
    {
        return $this->transaction->executer(function()use($utilisateur,$formule,$debut,$fin){
            $this->verifierAdherent($utilisateur);
            foreach ([$debut,$fin] as $date) {
                $objet=\DateTimeImmutable::createFromFormat('!Y-m-d',$date);
                if (!$objet || $objet->format('Y-m-d')!==$date) { throw new RegleMetierException('Les dates de l’abonnement sont invalides.'); }
            }
            if ($fin<$debut) { throw new RegleMetierException('La fin doit suivre le début de l’abonnement.'); }
            if (!$this->db->fetchOne('SELECT id FROM formule_abonnement WHERE id=?',[$formule])) { throw new RegleMetierException('Cette formule est introuvable.'); }
            if ($this->db->fetchOne('SELECT id FROM abonnement WHERE utilisateur_id=? AND date_debut<=? AND date_fin>=? LIMIT 1',[$utilisateur,$fin,$debut])) {
                throw new RegleMetierException('Cet abonnement chevauche un abonnement existant.');
            }
            $this->db->insert('abonnement',['utilisateur_id'=>$utilisateur,'formule_id'=>$formule,'date_debut'=>$debut,'date_fin'=>$fin]);
            return (int)$this->db->lastInsertId();
        });
    }
}
