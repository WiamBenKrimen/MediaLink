<?php
declare(strict_types=1);
namespace App\Tests\Functional;

use App\Entity\Utilisateur;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class SecuriteTest extends WebTestCase
{
    private KernelBrowser $client;
    private int $temporaire;
    private string $email;
    private const MOT_DE_PASSE='Mot-de-passe-de-test-2026!';
    protected function setUp(): void
    {
        $this->client=static::createClient();
        if (self::getContainer()->has('cache.rate_limiter')) { self::getContainer()->get('cache.rate_limiter')->clear(); }
        $u=(new Utilisateur())->setNom('Test sécurité')->setPrenom('Compte')->setEmail('test-'.bin2hex(random_bytes(6)).'@medialink.test')->setRoles(['ROLE_ADHERENT'])->setActif(true);
        $u->setMotDePasse(self::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($u,self::MOT_DE_PASSE));
        $em=self::getContainer()->get(EntityManagerInterface::class);$em->persist($u);$em->flush();
        $this->temporaire=$u->getId();$this->email=$u->getEmail();
    }
    protected function tearDown(): void
    {
        if(isset($this->temporaire)){self::getContainer()->get(Connection::class)->delete('utilisateur',['id'=>$this->temporaire]);}
        parent::tearDown();
    }
    private function connexion(string $email): void
    {
        $u=self::getContainer()->get(EntityManagerInterface::class)->getRepository(Utilisateur::class)->findOneBy(['email'=>$email]);
        $this->client->loginUser($u);
    }
    public function testAnonymeRedirigeVersConnexion(): void
    {
        foreach(['/admin','/gestion/emprunts','/mon-espace'] as $url){
            $this->client->request('GET',$url);self::assertResponseRedirects();self::assertStringEndsWith('/connexion',$this->client->getResponse()->headers->get('Location'));
        }
    }
    public function testConnexionReelleEtDeconnexionPostAvecCsrf(): void
    {
        $crawler=$this->client->request('GET','/connexion');
        $this->client->submit($crawler->selectButton('Se connecter')->form(['_username'=>$this->email,'_password'=>self::MOT_DE_PASSE]));
        self::assertResponseRedirects();$this->client->followRedirect();self::assertResponseRedirects('/mon-espace');$crawler=$this->client->followRedirect();
        self::assertResponseIsSuccessful();self::assertSelectorTextContains('h1','Bonjour');
        $this->client->submit($crawler->selectButton('Déconnexion')->form());
        self::assertResponseRedirects();$this->client->request('GET','/mon-espace');self::assertResponseRedirects();
    }
    public function testMauvaisMotDePasseEtCsrfInvalideRefuses(): void
    {
        $this->client->request('POST','/connexion',['_username'=>$this->email,'_password'=>self::MOT_DE_PASSE,'_csrf_token'=>'faux']);
        self::assertResponseRedirects();$this->client->request('GET','/mon-espace');self::assertResponseRedirects();
        $crawler=$this->client->request('GET','/connexion');
        $this->client->submit($crawler->selectButton('Se connecter')->form(['_username'=>$this->email,'_password'=>'incorrect']));
        self::assertResponseRedirects();$this->client->request('GET','/mon-espace');self::assertResponseRedirects();
    }
    public function testCompteDesactiveRefuseALaConnexionEtEnSession(): void
    {
        self::getContainer()->get(Connection::class)->update('utilisateur',['actif'=>0],['id'=>$this->temporaire]);
        $crawler=$this->client->request('GET','/connexion');
        $this->client->submit($crawler->selectButton('Se connecter')->form(['_username'=>$this->email,'_password'=>self::MOT_DE_PASSE]));
        self::assertResponseRedirects();$this->client->request('GET','/mon-espace');self::assertResponseRedirects();
        $this->connexion($this->email);$this->client->request('GET','/mon-espace');self::assertResponseRedirects();
    }
    public function testAdherentInterditDansGestionEtDonneesAutrui(): void
    {
        $this->connexion('adherent@medialink.test');
        foreach(['/admin','/gestion/emprunts','/admin/utilisateur'] as $url){$this->client->request('GET',$url);self::assertResponseStatusCodeSame(403);}
        $db=self::getContainer()->get(Connection::class);
        $id=(int)$db->fetchOne("SELECT p.id FROM emprunt p JOIN utilisateur u ON u.id=p.utilisateur_id WHERE u.email<>'adherent@medialink.test' AND p.statut='EN_COURS' LIMIT 1");
        $this->client->request('POST','/mon-espace/emprunts/'.$id.'/prolonger',['_token'=>'faux']);
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET','/mon-espace?utilisateur='.$this->temporaire);
        self::assertResponseIsSuccessful();self::assertStringNotContainsString($this->email,$this->client->getResponse()->getContent());
        self::assertStringContainsString('no-store',$this->client->getResponse()->headers->get('Cache-Control'));
    }
    public function testBibliothecaireSansAccesAuxRolesOuAuxComptesPrivilegies(): void
    {
        $this->connexion('bibliothecaire@medialink.test');
        foreach(['/admin','/admin/oeuvre','/admin/adherent','/gestion/emprunts','/gestion/reservations','/gestion/transferts','/gestion/penalites','/gestion/abonnements'] as $url){$this->client->request('GET',$url);self::assertResponseIsSuccessful('Page '.$url);}
        foreach(['/admin/utilisateur','/admin/formule-abonnement','/admin/mediatheque'] as $url){$this->client->request('GET',$url);self::assertResponseStatusCodeSame(403);}
        $id=(int)self::getContainer()->get(Connection::class)->fetchOne("SELECT id FROM utilisateur WHERE email='admin@medialink.test'");
        $this->client->request('GET','/admin/adherent/'.$id.'/edit');self::assertResponseStatusCodeSame(403);
        $this->client->request('POST','/gestion/emprunts/1/retour',['_token'=>'faux']);self::assertResponseStatusCodeSame(403);
    }
    public function testAdministrateurAccedeAuxEcransCrudSansExposerLesHachages(): void
    {
        $this->connexion('admin@medialink.test');
        foreach(['/admin','/admin/oeuvre','/admin/edition','/admin/exemplaire','/admin/contributeur','/admin/contribution','/admin/utilisateur','/admin/adherent','/admin/formule-abonnement','/admin/mediatheque','/admin/utilisateur/new','/admin/exemplaire/new','/admin/oeuvre?query=jardins','/admin/adherent?query=Camille'] as $url){
            $this->client->request('GET',$url);self::assertResponseIsSuccessful('Page '.$url);self::assertStringNotContainsString('$2y$',$this->client->getResponse()->getContent());
        }
    }
    public function testSuppressionEtRetourParGetInterdits(): void
    {
        $this->connexion('admin@medialink.test');
        $this->client->request('GET','/gestion/emprunts/1/retour');self::assertResponseStatusCodeSame(405);
        $this->client->request('POST','/admin/oeuvre/1/delete');self::assertResponseStatusCodeSame(403);
    }

    public function testLimitationDesTentativesDeConnexion(): void
    {
        for ($i=0;$i<5;++$i) {
            $crawler=$this->client->request('GET','/connexion');
            $this->client->submit($crawler->selectButton('Se connecter')->form(['_username'=>$this->email,'_password'=>'incorrect']));
            self::assertResponseRedirects();
        }
        $crawler=$this->client->request('GET','/connexion');
        $this->client->submit($crawler->selectButton('Se connecter')->form(['_username'=>$this->email,'_password'=>self::MOT_DE_PASSE]));
        self::assertResponseRedirects();
        $this->client->request('GET','/mon-espace');
        self::assertResponseRedirects();
    }

    public function testCreationAdherentHacheMotDePasseEtRefuseRoleInjecte(): void
    {
        $this->connexion('bibliothecaire@medialink.test');
        $email='creation-'.bin2hex(random_bytes(6)).'@medialink.test';
        try {
            $crawler=$this->client->request('GET','/admin/adherent/new');
            $form=$crawler->selectButton('Créer')->form();
            $nom=$crawler->filter('input[id$="_email"]')->attr('name');
            $prefixe=substr($nom,0,strpos($nom,'['));
            $valeurs=$form->getPhpValues();
            $valeurs[$prefixe]=array_merge($valeurs[$prefixe],['nom'=>'Adhérent test','prenom'=>'Création','email'=>$email,'motDePasseClair'=>'','actif'=>'1']);
            $this->client->request('POST','/admin/adherent/new',$valeurs);
            self::assertResponseStatusCodeSame(422);
            self::assertStringContainsString('Le mot de passe est obligatoire.',$this->client->getResponse()->getContent());
            self::assertFalse(self::getContainer()->get(Connection::class)->fetchOne('SELECT id FROM utilisateur WHERE email=?',[$email]));
            $crawler=$this->client->request('GET','/admin/adherent/new');
            $form=$crawler->selectButton('Créer')->form();
            $valeurs=$form->getPhpValues();
            $valeurs[$prefixe]=array_merge($valeurs[$prefixe],['nom'=>'Adhérent test','prenom'=>'Création','email'=>$email,'motDePasseClair'=>self::MOT_DE_PASSE,'actif'=>'1','roles'=>['ROLE_ADMIN']]);
            $this->client->request('POST','/admin/adherent/new',$valeurs);
            self::assertResponseStatusCodeSame(403);
            self::assertFalse(self::getContainer()->get(Connection::class)->fetchOne('SELECT id FROM utilisateur WHERE email=?',[$email]));
            $crawler=$this->client->request('GET','/admin/adherent/new');
            $form=$crawler->selectButton('Créer')->form();
            $valeurs=$form->getPhpValues();
            $valeurs[$prefixe]=array_merge($valeurs[$prefixe],['nom'=>'Adhérent test','prenom'=>'Création','email'=>$email,'motDePasseClair'=>self::MOT_DE_PASSE,'actif'=>'1']);
            $this->client->request('POST','/admin/adherent/new',$valeurs);
            self::assertResponseRedirects();
            $u=self::getContainer()->get(EntityManagerInterface::class)->getRepository(Utilisateur::class)->findOneBy(['email'=>$email]);
            self::assertNotNull($u);self::assertSame(['ROLE_ADHERENT'],$u->getRoles());
            self::assertNotSame(self::MOT_DE_PASSE,$u->getPassword());
            self::assertTrue(self::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($u,self::MOT_DE_PASSE));
        } finally { self::getContainer()->get(Connection::class)->executeStatement('DELETE FROM utilisateur WHERE email=?',[$email]); }
    }

    public function testParcoursFormulairesEmpruntRetourEtPaiement(): void
    {
        $this->connexion('bibliothecaire@medialink.test');
        $db=self::getContainer()->get(Connection::class);
        $formule=(int)$db->fetchOne('SELECT MIN(id) FROM formule_abonnement');
        $db->insert('abonnement',['utilisateur_id'=>$this->temporaire,'formule_id'=>$formule,'date_debut'=>'2026-01-01','date_fin'=>'2030-01-01']);
        $x=$db->fetchAssociative("SELECT * FROM exemplaire WHERE statut='DISPONIBLE' AND etat_physique='BON' ORDER BY id DESC LIMIT 1");
        $pret=null;
        try {
            $crawler=$this->client->request('GET','/gestion/emprunts');
            $this->client->submit($crawler->selectButton('Valider')->form(['form[utilisateur]'=>$this->temporaire,'form[exemplaire]'=>$x['id']]));
            self::assertResponseRedirects('/gestion/emprunts');
            $pret=(int)$db->fetchOne('SELECT id FROM emprunt WHERE utilisateur_id=?',[$this->temporaire]);
            self::assertGreaterThan(0,$pret);
            self::assertSame('EMPRUNTE',$db->fetchOne('SELECT statut FROM exemplaire WHERE id=?',[$x['id']]));
            $crawler=$this->client->request('GET','/gestion/emprunts',['q'=>$x['code_barres']]);
            $form=$crawler->filter('form[action$="/'.$pret.'/retour"]')->form(['etat'=>'BON']);
            $this->client->submit($form);self::assertResponseRedirects('/gestion/emprunts');
            self::assertSame('RETOURNE',$db->fetchOne('SELECT statut FROM emprunt WHERE id=?',[$pret]));
            self::assertSame('DISPONIBLE',$db->fetchOne('SELECT statut FROM exemplaire WHERE id=?',[$x['id']]));
            $db->insert('penalite',['emprunt_id'=>$pret,'type_penalite'=>'RETARD','montant'=>'1.00','date_creation'=>'2026-01-01 10:00:00']);
            $penalite=(int)$db->lastInsertId();
            $crawler=$this->client->request('GET','/gestion/penalites',['q'=>'Test sécurité']);
            $this->client->submit($crawler->filter('form[action$="/'.$penalite.'/payer"]')->form());
            self::assertResponseRedirects('/gestion/penalites');
            self::assertNotNull($db->fetchOne('SELECT date_paiement FROM penalite WHERE id=?',[$penalite]));
        } finally {
            if($pret){$db->delete('penalite',['emprunt_id'=>$pret]);}
            $db->delete('emprunt',['utilisateur_id'=>$this->temporaire]);
            $db->delete('abonnement',['utilisateur_id'=>$this->temporaire]);
            $db->update('exemplaire',['statut'=>$x['statut'],'etat_physique'=>$x['etat_physique']],['id'=>$x['id']]);
        }
    }
}
