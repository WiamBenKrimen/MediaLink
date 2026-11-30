<?php
declare(strict_types=1);
namespace App\Tests\Integration;
use App\Repository\StatistiqueRepository;
use App\Service\ImportCatalogueService;
use App\Exception\RegleMetierException;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
final class FinalisationTest extends KernelTestCase
{
    private Connection $db;
    protected function setUp():void {self::bootKernel();$this->db=self::getContainer()->get(Connection::class);$this->db->beginTransaction();}
    protected function tearDown():void {if($this->db->isTransactionActive()){$this->db->rollBack();}parent::tearDown();}
    public function testStatistiquesReellesEtPeriode():void
    {
        $stats=self::getContainer()->get(StatistiqueRepository::class);
        $kpi=$stats->indicateurs();
        self::assertSame((int)$this->db->fetchOne('SELECT COUNT(*) FROM oeuvre'),$kpi['Œuvres']);
        $d=$stats->periode('2000-01-01','2000-01-31');
        self::assertSame(0,$d['prets']);self::assertSame(0,$d['rotation']);
        foreach($d['jamais'] as $o){self::assertSame(0,(int)$this->db->fetchOne('SELECT COUNT(*) FROM emprunt p JOIN exemplaire x ON x.id=p.exemplaire_id JOIN edition e ON e.id=x.edition_id WHERE e.oeuvre_id=?',[$o['id']]));}
        $this->expectException(\InvalidArgumentException::class);$stats->periode('2026-02-30','2026-03-01');
    }
    public function testImportEtDoublonSansEcrasement():void
    {
        $service=self::getContainer()->get(ImportCatalogueService::class);
        $isbn='9780140328721';
        if($this->db->fetchOne('SELECT id FROM edition WHERE isbn=?',[$isbn])){self::markTestSkipped('ISBN de test déjà présent.');}
        $avant=(int)$this->db->fetchOne('SELECT COUNT(*) FROM exemplaire');
        $id=$service->importer(['isbn'=>$isbn,'titre'=>'Notice de test','auteurs'=>'Auteur test','editeur'=>'Éditeur','annee'=>1988,'langue'=>'eng']);
        self::assertSame('Notice de test',$this->db->fetchOne('SELECT titre FROM oeuvre WHERE id=?',[$id]));
        self::assertSame($avant,(int)$this->db->fetchOne('SELECT COUNT(*) FROM exemplaire'));
        try{$service->importer(['isbn'=>$isbn,'titre'=>'Écrasement']);self::fail('Doublon accepté');}catch(RegleMetierException $e){self::assertStringContainsString('Doublon',$e->getMessage());}
        self::assertSame('Notice de test',$this->db->fetchOne('SELECT titre FROM oeuvre WHERE id=?',[$id]));
    }
}
