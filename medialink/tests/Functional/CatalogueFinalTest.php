<?php
declare(strict_types=1);
namespace App\Tests\Functional;
use App\Entity\Utilisateur;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
final class CatalogueFinalTest extends WebTestCase
{
 private function clientFor(string $email='bibliothecaire@medialink.test') {
  $c=static::createClient();$c->loginUser(self::getContainer()->get(EntityManagerInterface::class)->getRepository(Utilisateur::class)->findOneBy(['email'=>$email]));return $c;
 }
 public function testLesCinqListesEtFiltresServeur():void
 {
  $c=$this->clientFor();
  foreach(['oeuvre','edition','exemplaire','contributeur','contribution'] as $type){$crawler=$c->request('GET','/admin/'.$type);self::assertResponseIsSuccessful();self::assertSelectorExists('[data-catalogue-list="'.$type.'"]');self::assertSelectorExists('.datagrid-filters .action-filters-button');self::assertSelectorExists('#modal-filters');$href=$crawler->filter('.action-filters-button')->attr('data-href')??$crawler->filter('.action-filters-button')->attr('href');$c->request('GET',$href);self::assertResponseIsSuccessful();self::assertSelectorExists('.filter-field');}
  $queries=[['oeuvre',['typeDocument'=>['comparison'=>'=','value'=>'BD'],'disponibilite'=>['comparison'=>'=','value'=>'1']]],['oeuvre',['disponibilite'=>['comparison'=>'=','value'=>'0']]],['oeuvre',['contributeur'=>['comparison'=>'=','value'=>'1']]],['exemplaire',['typeDocument'=>['comparison'=>'=','value'=>'DVD']]],['contributeur',['role'=>['comparison'=>'=','value'=>'AUTEUR']]],['contribution',['roleContributeur'=>['comparison'=>'=','value'=>'AUTEUR']]],['edition',['langue'=>['comparison'=>'=','value'=>'fr']]]];
  foreach($queries as [$type,$filters]){$c->request('GET','/admin/'.$type,['filters'=>$filters]);self::assertResponseIsSuccessful();self::assertSelectorExists('.cat-active');self::assertSelectorExists('.cat-table tbody tr[data-id]');}
  $c->request('GET','/admin/oeuvre',['query'=>'DocumentInexistant','filters'=>['typeDocument'=>['comparison'=>'=','value'=>'BD']]]);self::assertResponseIsSuccessful();self::assertSelectorTextContains('.cat-empty','Aucun résultat');
  $c->request('GET','/admin/oeuvre',['page'=>2,'sort'=>['titre'=>'ASC']]);self::assertResponseIsSuccessful();self::assertSelectorExists('.cat-table tbody tr[data-id]');
 }
 public function testLesVingtPagesEtPreselection():void
 {
  $c=$this->clientFor('admin@medialink.test');$db=self::getContainer()->get(Connection::class);
  foreach(['oeuvre','edition','exemplaire','contributeur','contribution'] as $type){$id=(int)$db->fetchOne('SELECT MIN(id) FROM '.$type);foreach(['/new','/'.$id,'/'.$id.'/edit'] as $suffix){$c->request('GET','/admin/'.$type.$suffix);self::assertResponseIsSuccessful();}}
 }
 public function testArchivageCsrfEtPreservationDesDonnees():void
 {
  $c=$this->clientFor();$db=self::getContainer()->get(Connection::class);$db->insert('oeuvre',['titre'=>'Test transactionnel archivage catalogue','type_document'=>'LIVRE','archivee'=>0]);$id=(int)$db->lastInsertId();
  try{$c->request('POST','/admin/catalogue/oeuvre/'.$id.'/archiver',['_token'=>'incorrect']);self::assertResponseStatusCodeSame(403);self::assertSame(0,(int)self::getContainer()->get(Connection::class)->fetchOne('SELECT archivee FROM oeuvre WHERE id=?',[$id]));$crawler=$c->request('GET','/admin/oeuvre');$token=$crawler->filter('form[action="/admin/catalogue/oeuvre/'.$id.'/archiver"] input[name="_token"]')->attr('value');$c->request('POST','/admin/catalogue/oeuvre/'.$id.'/archiver',['_token'=>$token]);self::assertResponseRedirects();self::assertSame(1,(int)self::getContainer()->get(Connection::class)->fetchOne('SELECT archivee FROM oeuvre WHERE id=?',[$id]));self::assertSame(1,(int)self::getContainer()->get(Connection::class)->fetchOne('SELECT COUNT(*) FROM oeuvre WHERE id=?',[$id]));}
  finally{self::getContainer()->get(Connection::class)->delete('oeuvre',['id'=>$id]);}
 }
 public function testUploadEtConservationDeLaCouverture():void
 {
  $c=$this->clientFor();$db=self::getContainer()->get(Connection::class);$id=(int)$db->fetchOne('SELECT MIN(id) FROM edition');$original=$db->fetchOne('SELECT url_couverture FROM edition WHERE id=?',[$id]);$tmp=tempnam(sys_get_temp_dir(),'cover-').'.jpg';copy(dirname(__DIR__,2).'/public/images/collection-livres.jpg',$tmp);
  try{
   $crawler=$c->request('GET','/admin/edition/'.$id.'/edit');$form=$crawler->filter('form.ea-edit-form')->form();$form['Edition[_coverMode]']='upload';$form['Edition[_coverUpload]']->upload($tmp);$c->submit($form);self::assertResponseRedirects();
   $db=self::getContainer()->get(Connection::class);$url=$db->fetchOne('SELECT url_couverture FROM edition WHERE id=?',[$id]);self::assertMatchesRegularExpression('~^/images/covers/[a-f0-9]{64}\\.jpg$~',$url);
   $c->request('GET',$url);self::assertResponseIsSuccessful();self::assertResponseHeaderSame('content-type','image/jpeg');self::assertResponseHeaderSame('x-content-type-options','nosniff');
   $crawler=$c->request('GET','/admin/edition/'.$id.'/edit');$form=$crawler->filter('form.ea-edit-form')->form();$form['Edition[_coverMode]']='keep';$c->submit($form);self::assertResponseRedirects();self::assertSame($url,self::getContainer()->get(Connection::class)->fetchOne('SELECT url_couverture FROM edition WHERE id=?',[$id]));
   $bad=tempnam(sys_get_temp_dir(),'bad-cover-').'.jpg';file_put_contents($bad,'<?php echo "not an image";');$crawler=$c->request('GET','/admin/edition/'.$id.'/edit');$form=$crawler->filter('form.ea-edit-form')->form();$form['Edition[_coverMode]']='upload';$form['Edition[_coverUpload]']->upload($bad);$c->submit($form);self::assertResponseStatusCodeSame(422);self::assertSame($url,self::getContainer()->get(Connection::class)->fetchOne('SELECT url_couverture FROM edition WHERE id=?',[$id]));@unlink($bad);
  }finally{self::getContainer()->get(Connection::class)->update('edition',['url_couverture'=>$original],['id'=>$id]);@unlink($tmp);}
 }
}
