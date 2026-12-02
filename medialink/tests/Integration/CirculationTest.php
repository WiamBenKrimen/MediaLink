<?php
declare(strict_types=1);
namespace App\Tests\Integration;

use App\Service\{HorlogeMetier,EmpruntService,ReservationService,TransfertService,PenaliteService,AbonnementService};
use App\Exception\RegleMetierException;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\MockClock;
use PHPUnit\Framework\Attributes\DataProvider;

final class CirculationTest extends KernelTestCase
{
    private Connection $db;
    private MockClock $clock;
    private int $a; private int $b; private int $u; private int $v; private int $oeuvre; private int $x; private int $y;
    protected function setUp(): void
    {
        self::bootKernel();
        $this->clock=new MockClock('2026-11-30 10:00:00 Africa/Casablanca');
        self::getContainer()->set(HorlogeMetier::class,new HorlogeMetier($this->clock));
        $this->db=self::getContainer()->get(Connection::class);
        $this->db->beginTransaction();
        [$this->a,$this->b]=array_map('intval',$this->db->fetchFirstColumn('SELECT id FROM mediatheque ORDER BY id LIMIT 2'));
        $formule=(int)$this->db->fetchOne('SELECT id FROM formule_abonnement WHERE max_emprunts=3 LIMIT 1');
        foreach(['u','v'] as $nom) {
            $this->db->insert('utilisateur',['nom'=>'Test','prenom'=>$nom,'email'=>bin2hex(random_bytes(8)).'@medialink.test','mot_de_passe'=>'hachage-test-non-connectable','roles'=>'["ROLE_ADHERENT"]','actif'=>1]);
            $this->$nom=(int)$this->db->lastInsertId();
            $this->db->insert('abonnement',['utilisateur_id'=>$this->$nom,'formule_id'=>$formule,'date_debut'=>'2026-01-01','date_fin'=>'2027-12-31']);
        }
        $this->db->insert('oeuvre',['titre'=>'Œuvre de test transactionnel','type_document'=>'LIVRE','archivee'=>0]);
        $this->oeuvre=(int)$this->db->lastInsertId();
        $this->db->insert('edition',['oeuvre_id'=>$this->oeuvre]);
        $edition=(int)$this->db->lastInsertId();
        foreach(['x'=>$this->a,'y'=>$this->b] as $nom=>$site) {
            $this->db->insert('exemplaire',['edition_id'=>$edition,'mediatheque_id'=>$site,'code_barres'=>'TEST'.bin2hex(random_bytes(6)),'statut'=>'DISPONIBLE','etat_physique'=>'BON','prix_remplacement'=>'120.00']);
            $this->$nom=(int)$this->db->lastInsertId();
        }
    }
    protected function tearDown(): void
    {
        if(isset($this->db)&&$this->db->isTransactionActive()){$this->db->rollBack();}
        parent::tearDown();
    }
    private function service(string $classe): mixed { return self::getContainer()->get($classe); }
    private function refuser(callable $operation): void
    {
        try {$operation();self::fail('Une règle métier devait refuser cette opération.');}
        catch(RegleMetierException $e){self::assertNotEmpty($e->getMessage());}
    }
    private function bloquerAutreExemplaire(): void { $this->db->update('exemplaire',['statut'=>'INDISPONIBLE'],['id'=>$this->y]); }

    public function testEmpruntValideEtDoubleEmpruntRefuse(): void
    {
        $id=$this->service(EmpruntService::class)->emprunter($this->u,$this->x);
        self::assertSame('2026-12-14 10:00:00',$this->db->fetchOne('SELECT date_retour_prevue FROM emprunt WHERE id=?',[$id]));
        self::assertSame('EMPRUNTE',$this->db->fetchOne('SELECT statut FROM exemplaire WHERE id=?',[$this->x]));
        $this->refuser(fn()=>$this->service(EmpruntService::class)->emprunter($this->v,$this->x));
        self::assertSame(1,(int)$this->db->fetchOne('SELECT COUNT(*) FROM emprunt WHERE exemplaire_id=?',[$this->x]));
    }
    public function testArchivagePreserveUneReservationExistanteEtLeRetour(): void
    {
        $this->bloquerAutreExemplaire();
        $pret=$this->service(EmpruntService::class)->emprunter($this->u,$this->x);
        $reservation=$this->service(ReservationService::class)->reserver($this->v,$this->oeuvre,$this->a);
        $this->db->update('oeuvre',['archivee'=>1],['id'=>$this->oeuvre]);
        $this->service(EmpruntService::class)->retourner($pret);
        self::assertSame('DISPONIBLE',$this->db->fetchOne('SELECT statut FROM reservation WHERE id=?',[$reservation]));
        $this->refuser(fn()=>$this->service(EmpruntService::class)->emprunter($this->u,$this->x));
        $nouveau=$this->service(EmpruntService::class)->emprunter($this->v,$this->x);
        self::assertSame('SATISFAITE',$this->db->fetchOne('SELECT statut FROM reservation WHERE id=?',[$reservation]));
        $this->service(EmpruntService::class)->retourner($nouveau);
        $this->refuser(fn()=>$this->service(ReservationService::class)->reserver($this->u,$this->oeuvre,$this->a));
        $this->refuser(fn()=>$this->service(EmpruntService::class)->emprunter($this->u,$this->x));
    }
    public static function comptesInvalides(): iterable
    {
        yield 'abonnement expiré'=>['expire']; yield 'compte désactivé'=>['inactif']; yield 'rôle absent'=>['role']; yield 'quota atteint'=>['quota']; yield 'exemplaire indisponible'=>['statut'];yield 'document abîmé'=>['abime'];
    }
    #[DataProvider('comptesInvalides')]
    public function testRefusAvantEcriture(string $cas): void
    {
        match($cas) {
            'expire'=>$this->db->update('abonnement',['date_fin'=>'2026-01-02'],['utilisateur_id'=>$this->u]),
            'inactif'=>$this->db->update('utilisateur',['actif'=>0],['id'=>$this->u]),
            'role'=>$this->db->update('utilisateur',['roles'=>'["ROLE_BIBLIOTHECAIRE"]'],['id'=>$this->u]),
            'quota'=>$this->db->executeStatement('UPDATE formule_abonnement SET max_emprunts=1 WHERE id=(SELECT formule_id FROM abonnement WHERE utilisateur_id=? LIMIT 1)',[$this->u]),
            'statut'=>$this->db->update('exemplaire',['statut'=>'EN_TRANSIT'],['id'=>$this->x]),
            'abime'=>$this->db->update('exemplaire',['etat_physique'=>'ABIME'],['id'=>$this->x]),
        };
        if($cas==='quota'){$this->service(EmpruntService::class)->emprunter($this->u,$this->y);}
        $avant=(int)$this->db->fetchOne('SELECT COUNT(*) FROM emprunt');
        $this->refuser(fn()=>$this->service(EmpruntService::class)->emprunter($this->u,$this->x));
        self::assertSame($avant,(int)$this->db->fetchOne('SELECT COUNT(*) FROM emprunt'));
    }
    public function testRetourFifoEtReservationPrioritaire(): void
    {
        $this->bloquerAutreExemplaire();
        $p=$this->service(EmpruntService::class)->emprunter($this->u,$this->x);
        $r=$this->service(ReservationService::class)->reserver($this->v,$this->oeuvre,$this->a);
        $second=$this->service(ReservationService::class)->reserver($this->u,$this->oeuvre,$this->a);
        $this->refuser(fn()=>$this->service(EmpruntService::class)->prolonger($p));
        $this->service(EmpruntService::class)->retourner($p);
        self::assertSame('DISPONIBLE',$this->db->fetchOne('SELECT statut FROM reservation WHERE id=?',[$r]));
        self::assertSame('EN_ATTENTE',$this->db->fetchOne('SELECT statut FROM reservation WHERE id=?',[$second]));
        $this->refuser(fn()=>$this->service(EmpruntService::class)->emprunter($this->u,$this->x));
        $this->service(EmpruntService::class)->emprunter($this->v,$this->x);
        self::assertSame('SATISFAITE',$this->db->fetchOne('SELECT statut FROM reservation WHERE id=?',[$r]));
    }
    public function testAnnulationEtExpirationAttribuentAuSuivant(): void
    {
        $this->bloquerAutreExemplaire();
        $r=$this->service(ReservationService::class)->reserver($this->u,$this->oeuvre,$this->a);
        $s=$this->service(ReservationService::class)->reserver($this->v,$this->oeuvre,$this->a);
        $this->refuser(fn()=>$this->service(ReservationService::class)->reserver($this->u,$this->oeuvre,$this->a));
        $this->refuser(fn()=>$this->service(ReservationService::class)->annuler($r,$this->v));
        $this->service(ReservationService::class)->annuler($r,$this->u);
        self::assertSame('DISPONIBLE',$this->db->fetchOne('SELECT statut FROM reservation WHERE id=?',[$s]));
        self::assertSame(0,$this->service(ReservationService::class)->expirer());
        $suivante=$this->service(ReservationService::class)->reserver($this->u,$this->oeuvre,$this->a);
        $this->clock->sleep(48*3600);
        self::assertSame(1,$this->service(ReservationService::class)->expirer());
        self::assertSame(0,$this->service(ReservationService::class)->expirer());
        self::assertSame('DISPONIBLE',$this->db->fetchOne('SELECT statut FROM reservation WHERE id=?',[$suivante]));
    }
    public function testReservationIntersiteDelaiCommenceAReception(): void
    {
        $this->bloquerAutreExemplaire();
        $r=$this->service(ReservationService::class)->reserver($this->u,$this->oeuvre,$this->b);
        $t=(int)$this->db->fetchOne('SELECT id FROM transfert WHERE reservation_id=?',[$r]);
        self::assertNull($this->db->fetchOne('SELECT date_expiration FROM reservation WHERE id=?',[$r]));
        $this->refuser(fn()=>$this->service(TransfertService::class)->recevoir($t));
        $this->service(TransfertService::class)->envoyer($t);
        $this->clock->sleep(72*3600);
        self::assertSame(0,$this->service(ReservationService::class)->expirer());
        $this->service(TransfertService::class)->recevoir($t);
        self::assertSame('2026-12-05 10:00:00',$this->db->fetchOne('SELECT date_expiration FROM reservation WHERE id=?',[$r]));
        self::assertSame($this->b,(int)$this->db->fetchOne('SELECT mediatheque_id FROM exemplaire WHERE id=?',[$this->x]));
        self::assertSame('RESERVE',$this->db->fetchOne('SELECT statut FROM exemplaire WHERE id=?',[$this->x]));
    }
    public function testAnnulationPendantTransportLibereSeulementAReception(): void
    {
        $this->bloquerAutreExemplaire();
        $r=$this->service(ReservationService::class)->reserver($this->u,$this->oeuvre,$this->b);
        $t=(int)$this->db->fetchOne('SELECT id FROM transfert WHERE reservation_id=?',[$r]);
        $this->service(TransfertService::class)->envoyer($t);
        $this->service(ReservationService::class)->annuler($r,$this->u);
        self::assertSame('EN_TRANSIT',$this->db->fetchOne('SELECT statut FROM exemplaire WHERE id=?',[$this->x]));
        $this->service(TransfertService::class)->recevoir($t);
        self::assertSame('DISPONIBLE',$this->db->fetchOne('SELECT statut FROM exemplaire WHERE id=?',[$this->x]));
    }
    public function testProlongationUniqueEtPretTermineRefuse(): void
    {
        $p=$this->service(EmpruntService::class)->emprunter($this->u,$this->x);
        $this->refuser(fn()=>$this->service(EmpruntService::class)->prolonger($p,$this->v));
        $this->service(EmpruntService::class)->prolonger($p,$this->u);
        self::assertSame('2026-12-28 10:00:00',$this->db->fetchOne('SELECT date_retour_prevue FROM emprunt WHERE id=?',[$p]));
        $this->refuser(fn()=>$this->service(EmpruntService::class)->prolonger($p));
        $this->service(EmpruntService::class)->retourner($p);
        $this->refuser(fn()=>$this->service(EmpruntService::class)->prolonger($p));
        self::assertSame(0,(int)$this->db->fetchOne('SELECT COUNT(*) FROM penalite WHERE emprunt_id=?',[$p]));
    }
    public function testRetardDegradationEtPaiementSansDoublon(): void
    {
        $p=$this->service(EmpruntService::class)->emprunter($this->u,$this->x);
        $this->clock->sleep(17*86400);
        $this->refuser(fn()=>$this->service(EmpruntService::class)->retourner($p,'ABIME','12.50',''));
        self::assertSame('EN_COURS',$this->db->fetchOne('SELECT statut FROM emprunt WHERE id=?',[$p]));
        $this->service(EmpruntService::class)->retourner($p,'ABIME','12.50','Couverture détachée');
        self::assertSame('6.00',$this->db->fetchOne("SELECT montant FROM penalite WHERE emprunt_id=? AND type_penalite='RETARD'",[$p]));
        self::assertSame('12.50',$this->db->fetchOne("SELECT montant FROM penalite WHERE emprunt_id=? AND type_penalite='DEGRADATION'",[$p]));
        $this->refuser(fn()=>$this->service(EmpruntService::class)->retourner($p));
        $penalite=(int)$this->db->fetchOne("SELECT id FROM penalite WHERE emprunt_id=? AND type_penalite='DEGRADATION'",[$p]);
        $this->service(PenaliteService::class)->payer($penalite);
        $this->refuser(fn()=>$this->service(PenaliteService::class)->payer($penalite));
        self::assertSame(2,(int)$this->db->fetchOne('SELECT COUNT(*) FROM penalite WHERE emprunt_id=?',[$p]));
    }
    public function testPerteAppliquePrixRemplacement(): void
    {
        $p=$this->service(EmpruntService::class)->emprunter($this->u,$this->x);
        $this->service(EmpruntService::class)->retourner($p,'PERDU');
        self::assertSame('120.00',$this->db->fetchOne("SELECT montant FROM penalite WHERE emprunt_id=? AND type_penalite='PERTE'",[$p]));
        self::assertSame('PERDU',$this->db->fetchOne('SELECT statut FROM exemplaire WHERE id=?',[$this->x]));
    }
    public function testTransfertManuelEtRefusDesTransitionsInvalides(): void
    {
        $this->refuser(fn()=>$this->service(TransfertService::class)->demander($this->x,$this->a));
        $t=$this->service(TransfertService::class)->demander($this->x,$this->b);
        $this->refuser(fn()=>$this->service(TransfertService::class)->demander($this->x,$this->b));
        $this->refuser(fn()=>$this->service(EmpruntService::class)->emprunter($this->u,$this->x));
        $this->service(TransfertService::class)->envoyer($t);
        $this->refuser(fn()=>$this->service(TransfertService::class)->annuler($t));
        $this->service(TransfertService::class)->recevoir($t);
        self::assertSame($this->b,(int)$this->db->fetchOne('SELECT mediatheque_id FROM exemplaire WHERE id=?',[$this->x]));
        $this->refuser(fn()=>$this->service(TransfertService::class)->recevoir($t));
        $autre=$this->service(TransfertService::class)->demander($this->x,$this->a);
        $this->service(TransfertService::class)->annuler($autre);
        self::assertSame('DISPONIBLE',$this->db->fetchOne('SELECT statut FROM exemplaire WHERE id=?',[$this->x]));
    }
    public function testAbonnementChevauchantRefuse(): void
    {
        $formule=(int)$this->db->fetchOne('SELECT formule_id FROM abonnement WHERE utilisateur_id=? LIMIT 1',[$this->u]);
        $this->refuser(fn()=>$this->service(AbonnementService::class)->enregistrer($this->u,$formule,'2026-12-01','2027-01-01'));
        $id=$this->service(AbonnementService::class)->enregistrer($this->u,$formule,'2028-01-01','2028-12-31');
        self::assertGreaterThan(0,$id);
    }

    public function testAbonnementExpireInterditProlongationMaisPasRetour(): void
    {
        $p=$this->service(EmpruntService::class)->emprunter($this->u,$this->x);
        $this->db->update('abonnement',['date_fin'=>'2026-11-29'],['utilisateur_id'=>$this->u]);
        $this->refuser(fn()=>$this->service(EmpruntService::class)->prolonger($p));
        $this->service(EmpruntService::class)->retourner($p);
        self::assertSame('RETOURNE',$this->db->fetchOne('SELECT statut FROM emprunt WHERE id=?',[$p]));
    }
    public function testDelaiDeRetraitEst48HeuresReellesAuChangementDHeure(): void
    {
        $zone=new \DateTimeZone('Africa/Casablanca');
        $transitions=$zone->getTransitions(strtotime('2026-01-01'),strtotime('2027-01-01'));
        $instant=$transitions[1]['ts']-86400;
        $date=(new \DateTimeImmutable('@'.$instant))->setTimezone($zone);
        $this->clock->modify($date->format('Y-m-d H:i:s'));
        $this->bloquerAutreExemplaire();
        $r=$this->service(ReservationService::class)->reserver($this->u,$this->oeuvre,$this->a);
        $expiration=new \DateTimeImmutable($this->db->fetchOne('SELECT date_expiration FROM reservation WHERE id=?',[$r]),$zone);
        self::assertSame(48*3600,$expiration->getTimestamp()-$instant);
    }

    public function testNouveauStockEasyAdminSertLaFileExistante(): void
    {
        $this->db->update('exemplaire',['statut'=>'INDISPONIBLE'],['id'=>$this->x]);
        $this->bloquerAutreExemplaire();
        $r=$this->service(ReservationService::class)->reserver($this->u,$this->oeuvre,$this->a);
        self::assertSame('EN_ATTENTE',$this->db->fetchOne('SELECT statut FROM reservation WHERE id=?',[$r]));
        $em=self::getContainer()->get(\Doctrine\ORM\EntityManagerInterface::class);
        $admin=$em->getRepository(\App\Entity\Utilisateur::class)->findOneBy(['email'=>'admin@medialink.test']);
        self::getContainer()->get('security.token_storage')->setToken(new \Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken($admin,'main',['ROLE_ADMIN']));
        $edition=$em->find(\App\Entity\Edition::class,(int)$this->db->fetchOne('SELECT edition_id FROM exemplaire WHERE id=?',[$this->x]));
        $copie=(new \App\Entity\Exemplaire())->setEdition($edition)->setMediatheque($em->find(\App\Entity\Mediatheque::class,$this->a))->setCodeBarres('NOUVEAU'.bin2hex(random_bytes(6)))->setStatut('DISPONIBLE')->setEtatPhysique('BON');
        self::getContainer()->get(\App\Controller\Admin\ExemplaireCrudController::class)->persistEntity($em,$copie);
        self::assertSame('DISPONIBLE',$this->db->fetchOne('SELECT statut FROM reservation WHERE id=?',[$r]));
        self::assertSame($copie->getId(),(int)$this->db->fetchOne('SELECT exemplaire_id FROM reservation WHERE id=?',[$r]));
        self::assertSame('RESERVE',$this->db->fetchOne('SELECT statut FROM exemplaire WHERE id=?',[$copie->getId()]));
    }
}
