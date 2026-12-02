<?php
declare(strict_types=1);
namespace App\Tests\Functional;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
final class ModernisationBackofficeTest extends WebTestCase
{
    private function clientFor(string $role='bibliothecaire') {
        $client=static::createClient();
        $client->loginUser(self::getContainer()->get(EntityManagerInterface::class)->getRepository(Utilisateur::class)->findOneBy(['email'=>$role.'@medialink.test']));
        return $client;
    }
    public function testComposantsSurToutesLesRubriquesEtPermissions():void {
        $c=$this->clientFor();
        foreach(['/admin','/admin/oeuvre','/admin/edition','/admin/exemplaire','/admin/contributeur','/admin/contribution','/admin/adherent','/gestion/abonnements','/gestion/emprunts','/gestion/retours','/gestion/reservations','/gestion/transferts','/gestion/penalites','/gestion/import-isbn','/gestion/statistiques'] as $url){
            $c->request('GET',$url);self::assertResponseIsSuccessful();self::assertSelectorCount(1,'link[href="/styles/backoffice.css"]');self::assertSelectorCount(1,'script[src="/scripts/backoffice.js"]');self::assertSelectorCount(1,'[data-toast-stack]');self::assertSelectorExists('.ml-admin-topbar');self::assertSelectorNotExists('#flash-messages');
        }
        foreach(['/admin/utilisateur','/admin/mediatheque','/admin/formule-abonnement'] as $url){$c->request('GET',$url);self::assertResponseStatusCodeSame(403);}
        $c->loginUser(self::getContainer()->get(EntityManagerInterface::class)->getRepository(Utilisateur::class)->findOneBy(['email'=>'admin@medialink.test']));
        foreach(['/admin/utilisateur','/admin/mediatheque','/admin/formule-abonnement'] as $url){$crawler=$c->request('GET',$url);self::assertResponseIsSuccessful();self::assertSelectorExists('td.actions a[aria-label="Consulter la fiche"]');self::assertSelectorExists('td.actions a[aria-label="Modifier la fiche"]');$c->request('GET',$crawler->filter('td.actions a')->first()->attr('href'));self::assertResponseIsSuccessful();}
    }
    public function testSuccesReelPuisErreurSansFauxSucces():void {
        $c=$this->clientFor();$db=self::getContainer()->get(\Doctrine\DBAL\Connection::class);$id=$db->fetchOne('SELECT MIN(id) FROM edition');
        $crawler=$c->request('GET','/admin/edition/'.$id.'/edit');$form=$crawler->filter('form.ea-edit-form')->form();$form['Edition[_coverMode]']='keep';$c->submit($form);self::assertResponseRedirects();$c->followRedirect();self::assertSelectorCount(1,'[data-toast-kind="success"]');self::assertSelectorNotExists('[data-toast-kind="error"]');
        $crawler=$c->request('GET','/gestion/nouvel-emprunt');self::assertSelectorNotExists('[data-toast-kind="success"]');$token=$crawler->filter('form[method="post"] input[name="_token"]')->attr('value');$c->request('POST','/gestion/nouvel-emprunt',['_token'=>$token,'utilisateur'=>0,'exemplaire'=>0]);self::assertResponseIsSuccessful();self::assertSelectorExists('[data-toast-kind="error"][role="alert"]');self::assertSelectorNotExists('[data-toast-kind="success"]');
    }
    public function testDialoguesGardentCsrfEtActionsAutorisees():void {
        $c=$this->clientFor();$crawler=$c->request('GET','/gestion/emprunts');self::assertResponseIsSuccessful();self::assertSelectorExists('button[data-operation-dialog]');self::assertSelectorExists('dialog .return-form input[name="_token"]');self::assertSelectorExists('dialog .return-form[data-confirm]');self::assertSelectorNotExists('table .return-form');
        $c->request('GET','/admin/adherent?query=AucunCompteAvecCeNom');self::assertResponseIsSuccessful();self::assertSelectorTextContains('.empty-state','Aucun résultat');
    }
}