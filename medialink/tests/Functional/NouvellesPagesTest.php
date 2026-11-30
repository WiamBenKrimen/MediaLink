<?php
declare(strict_types=1);
namespace App\Tests\Functional;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
final class NouvellesPagesTest extends WebTestCase
{
    public function testPagesProfessionnellesEtRefusAdherent():void
    {
        $client=static::createClient();
        $repo=self::getContainer()->get(EntityManagerInterface::class)->getRepository(Utilisateur::class);
        $staff=$repo->findOneBy(['email'=>'bibliothecaire@medialink.test']);$adherent=$repo->findOneBy(['email'=>'adherent@medialink.test']);
        $client->loginUser($staff);
        foreach(['/gestion/statistiques','/gestion/import-isbn','/gestion/import-isbn?mode=lot','/gestion/nouvel-emprunt','/gestion/retours'] as $url){$client->request('GET',$url);self::assertResponseIsSuccessful();self::assertSelectorExists('h1');}
        $client->request('POST','/gestion/import-isbn',['action'=>'lot','liste'=>'9780140328721','_token'=>'invalide']);self::assertResponseStatusCodeSame(403);
        $client->loginUser($adherent);
        foreach(['/gestion/statistiques','/gestion/import-isbn','/gestion/nouvel-emprunt','/gestion/retours'] as $url){$client->request('GET',$url);self::assertResponseStatusCodeSame(403);}
        $client->request('GET','/mon-espace/historique?q=introuvable');self::assertResponseIsSuccessful();
        $client->request('GET','/mon-espace/penalites');self::assertSelectorTextContains('h2','Total non réglé');
        $crawler=$client->request('GET','/mon-espace/profil');self::assertSelectorExists('input[name="form[telephone]"]');
        $client->request('POST','/mon-espace/profil',['form'=>['nom'=>'Tentative','prenom'=>'Test','telephone'=>'','roles'=>['ROLE_ADMIN'],'_token'=>$crawler->filter('input[name="form[_token]"]')->attr('value')]]);self::assertResponseIsSuccessful();
        self::assertSame(['ROLE_ADHERENT'],json_decode(self::getContainer()->get(\Doctrine\DBAL\Connection::class)->fetchOne('SELECT roles FROM utilisateur WHERE email=?',['adherent@medialink.test']),true));
        self::assertNotSame('Tentative',self::getContainer()->get(\Doctrine\DBAL\Connection::class)->fetchOne('SELECT nom FROM utilisateur WHERE email=?',['adherent@medialink.test']));
    }

    public function testModificationDesCoordonneesAutorisees():void
    {
        $client=static::createClient();
        $db=self::getContainer()->get(\Doctrine\DBAL\Connection::class);
        $u=self::getContainer()->get(EntityManagerInterface::class)->getRepository(Utilisateur::class)->findOneBy(['email'=>'adherent@medialink.test']);
        $id=$u->getId();$avant=$u->getTelephone();
        $client->loginUser($u);
        try{
            $crawler=$client->request('GET','/mon-espace/profil');
            $client->submit($crawler->selectButton('Enregistrer mes coordonnées')->form(['form[telephone]'=>'+212600000001']));
            self::assertResponseRedirects('/mon-espace/profil');
            self::assertSame('+212600000001',self::getContainer()->get(\Doctrine\DBAL\Connection::class)->fetchOne('SELECT telephone FROM utilisateur WHERE id=?',[$id]));
        }finally{$db->update('utilisateur',['telephone'=>$avant],['id'=>$id]);}
    }

}
