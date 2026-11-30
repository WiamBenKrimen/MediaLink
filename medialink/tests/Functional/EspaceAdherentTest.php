<?php
declare(strict_types=1);
namespace App\Tests\Functional;

use App\Entity\Utilisateur;
use App\Service\{EmpruntService,ReservationService,HorlogeMetier};
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class EspaceAdherentTest extends WebTestCase
{
    private KernelBrowser $client;
    private int $u;private int $v;private int $oeuvre;private int $edition;private int $auteur;
    private array $copies=[];private array $sites=[];
    private string $titre;private string $email;
    private const ANCIEN='Ancien-secret-test-2026!';
    private const NOUVEAU='Nouveau-secret-test-2026!';
    private function db():Connection{return self::getContainer()->get(Connection::class);}
    protected function setUp():void
    {
        $this->client=static::createClient();
        $this->sites=array_map('intval',$this->db()->fetchFirstColumn('SELECT id FROM mediatheque ORDER BY id LIMIT 2'));
        $em=self::getContainer()->get(EntityManagerInterface::class);
        $hasher=self::getContainer()->get(UserPasswordHasherInterface::class);
        foreach(['u','v'] as $cle){
            $email='espace-'.bin2hex(random_bytes(6)).'@medialink.test';
            $user=(new Utilisateur())->setNom('Test espace')->setPrenom($cle==='u'?'Lina':'AutreCompte')->setEmail($email)->setActif(true)->setRoles(['ROLE_ADHERENT']);
            $user->setMotDePasse($hasher->hashPassword($user,self::ANCIEN));$em->persist($user);$em->flush();$this->$cle=$user->getId();
            if($cle==='u'){$this->email=$email;$this->client->loginUser($user);}
            $this->db()->insert('abonnement',['utilisateur_id'=>$this->$cle,'formule_id'=>$this->db()->fetchOne('SELECT id FROM formule_abonnement WHERE max_emprunts=3 LIMIT 1'),'date_debut'=>'2020-01-01','date_fin'=>'2099-12-31']);
        }
        $this->titre='Document espace '.bin2hex(random_bytes(5));
        $this->db()->insert('oeuvre',['titre'=>$this->titre,'type_document'=>'LIVRE','archivee'=>0]);$this->oeuvre=(int)$this->db()->lastInsertId();
        $this->db()->insert('edition',['oeuvre_id'=>$this->oeuvre]);$this->edition=(int)$this->db()->lastInsertId();
        $this->db()->insert('contributeur',['nom'=>'Auteur personnel de test']);$this->auteur=(int)$this->db()->lastInsertId();
        $this->db()->insert('contribution',['oeuvre_id'=>$this->oeuvre,'contributeur_id'=>$this->auteur,'role_contributeur'=>'AUTEUR']);
        foreach($this->sites as $site){
            $this->db()->insert('exemplaire',['edition_id'=>$this->edition,'mediatheque_id'=>$site,'code_barres'=>'ESPACE'.bin2hex(random_bytes(5)),'statut'=>'DISPONIBLE','etat_physique'=>'BON','prix_remplacement'=>'100.00']);
            $this->copies[]=(int)$this->db()->lastInsertId();
        }
    }
    protected function tearDown():void
    {
        if(isset($this->oeuvre)){
            $db=$this->db();
            $db->executeStatement('DELETE p FROM penalite p JOIN emprunt t ON t.id=p.emprunt_id JOIN exemplaire x ON x.id=t.exemplaire_id WHERE x.edition_id=?',[$this->edition]);
            $db->executeStatement('DELETE t FROM transfert t JOIN exemplaire x ON x.id=t.exemplaire_id WHERE x.edition_id=?',[$this->edition]);
            $db->delete('reservation',['oeuvre_id'=>$this->oeuvre]);
            $db->executeStatement('DELETE t FROM emprunt t JOIN exemplaire x ON x.id=t.exemplaire_id WHERE x.edition_id=?',[$this->edition]);
            $db->delete('exemplaire',['edition_id'=>$this->edition]);
            $db->delete('contribution',['oeuvre_id'=>$this->oeuvre]);
            $db->delete('edition',['id'=>$this->edition]);$db->delete('oeuvre',['id'=>$this->oeuvre]);$db->delete('contributeur',['id'=>$this->auteur]);
            foreach([$this->u,$this->v] as $id){$db->delete('abonnement',['utilisateur_id'=>$id]);$db->delete('utilisateur',['id'=>$id]);}
        }
        parent::tearDown();
    }
    private function pret(int $user,int $copie):int
    {
        return self::getContainer()->get(EmpruntService::class)->emprunter($user,$copie);
    }
    private function historique():int
    {
        $this->db()->insert('emprunt',['utilisateur_id'=>$this->u,'exemplaire_id'=>$this->copies[0],'date_emprunt'=>'2025-01-01 10:00:00','date_retour_prevue'=>'2025-01-15 10:00:00','date_retour_effective'=>'2025-01-14 10:00:00','statut'=>'RETOURNE','nb_prolongations'=>0]);
        return (int)$this->db()->lastInsertId();
    }
    public function testSixOngletsEtDonneesPersonnelles():void
    {
        $this->pret($this->u,$this->copies[0]);$this->pret($this->v,$this->copies[1]);
        $autreCode=$this->db()->fetchOne('SELECT code_barres FROM exemplaire WHERE id=?',[$this->copies[1]]);
        foreach(['emprunts','reservations','historique','penalites','abonnement','profil'] as $onglet){
            $this->client->request('GET','/mon-espace/'.$onglet.'?utilisateur='.$this->v);
            self::assertResponseIsSuccessful();self::assertSelectorTextContains('h1','Bonjour, Lina');
            self::assertSelectorCount(6,'.member-tabs a');
            self::assertStringNotContainsString('AutreCompte',$this->client->getResponse()->getContent());
            self::assertStringNotContainsString($autreCode,$this->client->getResponse()->getContent());
        }
        $this->client->request('GET','/mon-espace');
        self::assertSelectorTextContains('.loan-content','Auteur personnel de test');
        self::assertSelectorExists('button:not([disabled])');
        $this->client->request('POST','/mon-espace/historique',['date_retour_effective'=>'2026-01-01']);self::assertResponseStatusCodeSame(403);
        $this->client->request('GET','/admin');self::assertResponseStatusCodeSame(403);
    }
    public function testProlongationReelleEtRefusNouvelleProlongation():void
    {
        $id=$this->pret($this->u,$this->copies[0]);
        $avant=$this->db()->fetchOne('SELECT date_retour_prevue FROM emprunt WHERE id=?',[$id]);
        $crawler=$this->client->request('GET','/mon-espace');
        $this->client->submit($crawler->selectButton('Prolonger mon emprunt')->form());
        self::assertResponseRedirects('/mon-espace');
        self::assertGreaterThan($avant,$this->db()->fetchOne('SELECT date_retour_prevue FROM emprunt WHERE id=?',[$id]));
        $crawler=$this->client->followRedirect();self::assertSelectorExists('.loan-card button[disabled]');
        self::assertSelectorTextContains('.loan-card','La prolongation autorisée a déjà été utilisée.');
        $token=$crawler->filter('input[name="_token"]')->last()->attr('value');
        $apres=$this->db()->fetchOne('SELECT date_retour_prevue FROM emprunt WHERE id=?',[$id]);
        $this->client->request('POST','/mon-espace/emprunts/'.$id.'/prolonger',['_token'=>$token]);
        self::assertSame($apres,$this->db()->fetchOne('SELECT date_retour_prevue FROM emprunt WHERE id=?',[$id]));
    }
    public function testRefusSiAutreAdherentAttendEtIdor():void
    {
        $id=$this->pret($this->u,$this->copies[0]);
        self::getContainer()->get(ReservationService::class)->reserver($this->v,$this->oeuvre,$this->sites[1]);
        $crawler=$this->client->request('GET','/mon-espace');self::assertSelectorTextContains('.loan-card','Un autre adhérent attend');
        self::assertSelectorExists('.loan-card button[disabled]');
        $date=$this->db()->fetchOne('SELECT date_retour_prevue FROM emprunt WHERE id=?',[$id]);
        $token=$crawler->filter('.loan-card input[name="_token"]')->attr('value');
        $this->client->request('POST','/mon-espace/emprunts/'.$id.'/prolonger',['_token'=>$token]);
        self::assertResponseRedirects('/mon-espace');
        self::assertSame($date,$this->db()->fetchOne('SELECT date_retour_prevue FROM emprunt WHERE id=?',[$id]));
        $user=self::getContainer()->get(EntityManagerInterface::class)->find(Utilisateur::class,$this->v);$this->client->loginUser($user);
        $this->client->request('POST','/mon-espace/emprunts/'.$id.'/prolonger',['_token'=>'invalide']);self::assertResponseStatusCodeSame(403);
    }
    public function testCatalogueReservationTransfertEtAnnulation():void
    {
        $this->db()->update('exemplaire',['statut'=>'INDISPONIBLE'],['id'=>$this->copies[1]]);
        $this->client->request('GET','/catalogue?q='.urlencode($this->titre));self::assertResponseIsSuccessful();self::assertSelectorTextContains('.document-card',$this->titre);
        $crawler=$this->client->request('GET','/catalogue/'.$this->oeuvre);
        $this->client->submit($crawler->selectButton('Réserver ce document')->form(['site'=>(string)$this->sites[1]]));
        self::assertResponseRedirects('/mon-espace/reservations');
        $crawler=$this->client->followRedirect();
        self::assertSelectorTextContains('.member-transfer','Transfert entre médiathèques');
        self::assertSelectorTextContains('.loan-content','Auteur personnel de test');
        $r=$this->db()->fetchAssociative('SELECT * FROM reservation WHERE oeuvre_id=?',[$this->oeuvre]);
        self::assertSame($this->u,(int)$r['utilisateur_id']);self::assertNull($r['date_expiration']);
        $this->client->submit($crawler->selectButton('Annuler la réservation')->form());
        self::assertSame('ANNULEE',$this->db()->fetchOne('SELECT statut FROM reservation WHERE id=?',[$r['id']]));
    }
    public function testHistoriqueRecherchePaginationEtTotauxPenalites():void
    {
        $ids=[];for($i=0;$i<17;++$i){$ids[]=$this->historique();}
        foreach([[0,'10.50',null],[1,'20.00','2025-01-20 10:00:00']] as [$index,$montant,$paiement]){
            $this->db()->insert('penalite',['emprunt_id'=>$ids[$index],'type_penalite'=>'RETARD','montant'=>$montant,'date_creation'=>'2025-01-16 10:00:00','date_paiement'=>$paiement]);
        }
        $this->client->request('GET','/mon-espace/historique?q=Auteur%20personnel');
        self::assertSelectorCount(15,'tbody tr');self::assertSelectorTextContains('thead','Retour prévu');
        self::assertSelectorTextContains('tbody','Auteur personnel de test');
        $this->client->request('GET','/mon-espace/historique?page=2&q=Auteur%20personnel');self::assertSelectorCount(2,'tbody tr');
        $this->client->request('GET','/mon-espace/historique?q=ABSENCE-UNIQUE');self::assertSelectorTextContains('tbody','Aucun emprunt terminé');
        $this->client->request('GET','/mon-espace/penalites');self::assertSelectorTextContains('.member-amounts','10,50 MAD');self::assertSelectorTextContains('.member-amounts','20,00 MAD');self::assertSelectorTextContains('tbody','Payée');
    }
    public function testAbonnementActifExpireFuturEtAbsent():void
    {
        $this->client->request('GET','/mon-espace/abonnement');self::assertSelectorTextContains('.library-card','Abonnement actif');self::assertSelectorTextContains('.library-card','3 disponible(s)');
        $this->db()->update('abonnement',['date_debut'=>'2000-01-01','date_fin'=>'2001-01-01'],['utilisateur_id'=>$this->u]);
        $this->client->request('GET','/mon-espace/abonnement');self::assertSelectorTextContains('.library-card','Abonnement expiré');self::assertSelectorTextContains('.library-card','0 disponible(s)');
        $this->db()->update('abonnement',['date_debut'=>'2098-01-01','date_fin'=>'2099-01-01'],['utilisateur_id'=>$this->u]);
        $this->client->request('GET','/mon-espace/abonnement');self::assertSelectorTextContains('.library-card','Abonnement à venir');
        $this->db()->delete('abonnement',['utilisateur_id'=>$this->u]);
        $this->client->request('GET','/mon-espace/abonnement');self::assertSelectorTextContains('.empty-state','Aucun abonnement enregistré');
    }
    private function changer(string $ancien,string $premier,string $second,?string $token=null):void
    {
        $crawler=$this->client->request('GET','/mon-espace/profil');
        $data=['changement_mot_de_passe[ancien]'=>$ancien,'changement_mot_de_passe[nouveau][first]'=>$premier,'changement_mot_de_passe[nouveau][second]'=>$second];
        if($token!==null){$data['changement_mot_de_passe[_token]']=$token;}
        $this->client->submit($crawler->selectButton('Changer mon mot de passe')->form($data));
    }
    public function testChangementMotDePasseAncienConfirmationEtCsrf():void
    {
        $hash=$this->db()->fetchOne('SELECT mot_de_passe FROM utilisateur WHERE id=?',[$this->u]);
        $this->changer('incorrect',self::NOUVEAU,self::NOUVEAU);self::assertSelectorTextContains('form[name="changement_mot_de_passe"]','Le mot de passe actuel est incorrect');
        $this->changer(self::ANCIEN,self::NOUVEAU,'Autre-confirmation-2026!');self::assertSelectorTextContains('form[name="changement_mot_de_passe"]','doivent être identiques');
        $this->changer(self::ANCIEN,self::NOUVEAU,self::NOUVEAU,'invalide');self::assertSame($hash,$this->db()->fetchOne('SELECT mot_de_passe FROM utilisateur WHERE id=?',[$this->u]));
        $this->changer(self::ANCIEN,self::NOUVEAU,self::NOUVEAU);self::assertResponseRedirects('/mon-espace/profil');
        $user=self::getContainer()->get(EntityManagerInterface::class)->find(Utilisateur::class,$this->u);
        self::assertTrue(self::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($user,self::NOUVEAU));
        self::assertNotSame(self::NOUVEAU,$user->getPassword());
        self::assertFalse(self::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($user,self::ANCIEN));
        $crawler=$this->client->followRedirect();self::assertResponseIsSuccessful();
        $this->client->submit($crawler->selectButton('Déconnexion')->form());self::assertResponseRedirects();
        $crawler=$this->client->request('GET','/connexion');$this->client->submit($crawler->selectButton('Se connecter')->form(['_username'=>$this->email,'_password'=>self::NOUVEAU]));
        self::assertResponseRedirects();$this->client->followRedirect();self::assertResponseRedirects('/mon-espace');
    }
    public function testLimitationDuChangementMotDePasse():void
    {
        for($i=0;$i<5;++$i){$this->changer('incorrect',self::NOUVEAU,self::NOUVEAU);}
        $hash=$this->db()->fetchOne('SELECT mot_de_passe FROM utilisateur WHERE id=?',[$this->u]);
        $this->changer(self::ANCIEN,self::NOUVEAU,self::NOUVEAU);
        self::assertSelectorTextContains('form[name="changement_mot_de_passe"]','Trop de tentatives');
        self::assertSame($hash,$this->db()->fetchOne('SELECT mot_de_passe FROM utilisateur WHERE id=?',[$this->u]));
    }
}
