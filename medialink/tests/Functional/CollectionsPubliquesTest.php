<?php
declare(strict_types=1);
namespace App\Tests\Functional;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
final class CollectionsPubliquesTest extends WebTestCase
{
    private function site(string $url):int {parse_str(parse_url($url,PHP_URL_QUERY)??'',$q);return (int)($q['site']??0);}
    public function testBoutonsAccueilComptagesReelsEtDisponibilitesParSite():void {
        $client=static::createClient();$crawler=$client->request('GET','/');self::assertResponseIsSuccessful();$db=self::getContainer()->get(Connection::class);self::assertStringEndsWith('_test',$db->getDatabase());
        $cards=$crawler->filter('.home-site-card');self::assertCount(2,$cards);$links=[];
        foreach($cards as $card){$c=new \Symfony\Component\DomCrawler\Crawler($card);$url=$c->filter('.home-site-button')->attr('href');$site=$this->site($url);$count=(int)$db->fetchOne('SELECT COUNT(*) FROM oeuvre o WHERE o.archivee=0 AND EXISTS(SELECT 1 FROM edition e JOIN exemplaire x ON x.edition_id=e.id WHERE e.oeuvre_id=o.id AND x.mediatheque_id=?)',[$site]);self::assertStringContainsString((string)$count,$c->filter('.site-count')->text());$links[$site]=$url;}
        foreach($links as $site=>$url){$crawler=$client->request('GET',$url);self::assertResponseIsSuccessful();self::assertSelectorExists('select[name="site"] option[value="'.$site.'"][selected]');$db=self::getContainer()->get(Connection::class);
            foreach($crawler->filter('.document-card') as $card){$c=new \Symfony\Component\DomCrawler\Crawler($card);$id=(int)basename(parse_url($c->filter('.document-link')->attr('href'),PHP_URL_PATH));$stock=$db->fetchAssociative("SELECT COUNT(*) total,SUM(x.statut='DISPONIBLE' AND x.etat_physique='BON') disponibles FROM exemplaire x JOIN edition e ON e.id=x.edition_id WHERE e.oeuvre_id=? AND x.mediatheque_id=?",[$id,$site]);self::assertGreaterThan(0,(int)$stock['total']);self::assertSame((int)$stock['disponibles']>0,$c->filter('.availability.available')->count()===1);}
        }
    }
    public function testLaSelectionSurvitRechercheFiltresTriPaginationEtReinitialisation():void {
        $client=static::createClient();$db=self::getContainer()->get(Connection::class);$site=(int)$db->fetchOne("SELECT id FROM mediatheque WHERE nom LIKE '%Nord%' LIMIT 1");
        $crawler=$client->request('GET','/catalogue',['site'=>$site]);self::assertResponseIsSuccessful();
        $crawler=$client->submit($crawler->filter('form.filters')->form(['site'=>(string)$site,'type'=>'LIVRE','statut'=>'DISPONIBLE']));self::assertResponseIsSuccessful();self::assertSelectorExists('select#site option[value="'.$site.'"][selected]');
        $crawler=$client->submit($crawler->filter('form.sort-bar')->form(['tri'=>'titre','taille'=>'30']));self::assertResponseIsSuccessful();
        foreach(['.view-switch a','.pagination a','a.reset-link'] as $selector){self::assertGreaterThan(0,$crawler->filter($selector)->count());foreach($crawler->filter($selector) as $link)self::assertSame($site,$this->site($link->getAttribute('href')));}
        $next=$crawler->filter('.pagination a[rel="next"]')->attr('href');$crawler=$client->request('GET',$next);self::assertResponseIsSuccessful();self::assertSelectorExists('input[name="site"][value="'.$site.'"]');
        $crawler=$client->submit($crawler->filter('form.search-bar')->form(['q'=>'AucunDocumentAvecCeNom-'.bin2hex(random_bytes(5))]));self::assertResponseIsSuccessful();self::assertSelectorTextContains('.empty-state','Aucun document trouvé');self::assertSame($site,$this->site($crawler->filter('.empty-state a')->attr('href')));
    }
}