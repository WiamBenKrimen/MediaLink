<?php
declare(strict_types=1);
namespace App\Tests\Functional;
use App\Entity\Utilisateur;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
final class FichesBibliographiquesTest extends WebTestCase {
 public function testFichesEtRelationsUtilisentLesDonneesMySql():void {
  $c=static::createClient();$c->loginUser(self::getContainer()->get(EntityManagerInterface::class)->getRepository(Utilisateur::class)->findOneBy(['email'=>'bibliothecaire@medialink.test']));
  $db=self::getContainer()->get(Connection::class);$x=$db->fetchAssociative('SELECT x.id,x.edition_id,e.oeuvre_id FROM exemplaire x JOIN edition e ON e.id=x.edition_id ORDER BY x.id LIMIT 1');$a=$db->fetchOne('SELECT contributeur_id FROM contribution WHERE oeuvre_id=? LIMIT 1',[$x['oeuvre_id']]);
  foreach(['oeuvre'=>$x['oeuvre_id'],'edition'=>$x['edition_id'],'exemplaire'=>$x['id'],'contributeur'=>$a] as $type=>$id){$c->request('GET','/admin/'.$type.'/'.$id);self::assertResponseIsSuccessful();self::assertSelectorExists('[data-bibliographic-detail="'.$type.'"]');self::assertSelectorExists('.bib-info');self::assertSelectorExists('.bib-table a');self::assertSelectorExists('#ml-admin-sidebar');}
  $c->request('GET','/admin/edition/new?oeuvre='.$x['oeuvre_id']);self::assertResponseIsSuccessful();self::assertSelectorExists('select[name="Edition[oeuvre]"][disabled] option[value="'.$x['oeuvre_id'].'"][selected]');
  $c->request('GET','/admin/exemplaire/new?edition='.$x['edition_id']);self::assertResponseIsSuccessful();self::assertSelectorExists('select[name="Exemplaire[edition]"][disabled] option[value="'.$x['edition_id'].'"][selected]');self::assertSelectorNotExists('select[name="Exemplaire[mediatheque]"][disabled]');
  $c->request('GET','/admin/edition/new?oeuvre=2147483647');self::assertResponseStatusCodeSame(404);
 }
 public function testAdherentNePeutPasConsulterLaCirculationPrivee():void {
  $c=static::createClient();$c->loginUser(self::getContainer()->get(EntityManagerInterface::class)->getRepository(Utilisateur::class)->findOneBy(['email'=>'adherent@medialink.test']));$c->request('GET','/admin/oeuvre/1');self::assertResponseStatusCodeSame(403);
 }
}
