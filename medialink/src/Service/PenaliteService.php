<?php
declare(strict_types=1);
namespace App\Service;

use App\Exception\RegleMetierException;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class PenaliteService
{
    public function __construct(
        private Connection $db, private TransactionMetier $transaction, private HorlogeMetier $horloge,
        #[Autowire('%env(int:TARIF_RETARD_CENTIMES)%')] private int $tarifRetardCentimes,
    ) {}
    public static function centimes(string $montant): int
    {
        if (!preg_match('/^\d{1,8}(?:[.,]\d{1,2})?$/D',$montant)) { throw new RegleMetierException('Saisissez un montant positif en MAD, avec au plus deux décimales.'); }
        [$entier,$fraction]=array_pad(explode('.',str_replace(',','.',$montant)),2,'');
        $centimes=(int)$entier*100+(int)str_pad($fraction,2,'0');
        if ($centimes>9999999999) { throw new RegleMetierException('Le montant est trop élevé.'); }
        return $centimes;
    }
    public function creer(int $emprunt,string $type,int $centimes): void
    {
        if ($centimes<0 || $centimes>9999999999 || !in_array($type,['RETARD','PERTE','DEGRADATION'],true)) { throw new RegleMetierException('Pénalité invalide.'); }
        if ($centimes===0) { return; }
        if (!$this->db->fetchOne('SELECT id FROM penalite WHERE emprunt_id=? AND type_penalite=?',[$emprunt,$type])) {
            $this->db->insert('penalite',['emprunt_id'=>$emprunt,'type_penalite'=>$type,'montant'=>sprintf('%d.%02d',intdiv($centimes,100),$centimes%100),'date_creation'=>$this->horloge->sql()]);
        }
    }
    public function retard(array $emprunt): void
    {
        $prevision=new \DateTimeImmutable($emprunt['date_retour_prevue'],new \DateTimeZone('Africa/Casablanca'));
        $jours=$prevision->setTime(0,0)->diff($this->horloge->maintenant()->setTime(0,0));
        if ($jours->invert===0 && $jours->days>0) {
            $this->creer((int)$emprunt['id'],'RETARD',$jours->days*$this->tarifRetardCentimes);
        }
    }
    public function payer(int $id): void
    {
        $this->transaction->executer(function()use($id){
            $penalite=$this->db->fetchAssociative('SELECT * FROM penalite WHERE id=? FOR UPDATE',[$id]);
            if (!$penalite) { throw new RegleMetierException('Pénalité introuvable.'); }
            if ($penalite['date_paiement']!==null) { throw new RegleMetierException('Cette pénalité est déjà payée.'); }
            $this->db->update('penalite',['date_paiement'=>$this->horloge->sql()],['id'=>$id]);
        });
    }
}
