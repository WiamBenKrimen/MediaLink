<?php
declare(strict_types=1);
namespace App\Tests\Integration;
use App\Command\ImportRealCatalogueCommand;
use App\Service\{OpenLibraryService,CatalogueCoverVerifier};
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpClient\MockHttpClient;
final class ImportRealCatalogueTest extends KernelTestCase
{
    private Connection $db;
    private string $root;
    protected function setUp(): void
    {
        self::bootKernel();$this->db=self::getContainer()->get(Connection::class);
        $this->root=sys_get_temp_dir().'/medialink-import-test-'.bin2hex(random_bytes(6));mkdir($this->root.'/var/catalogue',0700,true);
        $items=[];for($n=0;$n<300;$n++){$base='979123'.sprintf('%06d',$n);$sum=0;for($i=0;$i<12;$i++)$sum+=(int)$base[$i]*($i%2?3:1);$isbn=$base.((10-$sum%10)%10);$type=$n<200?'LIVRE':($n<260?'BD':'DVD');$items[]=['title'=>'Notice de test '.$n,'source'=>$type==='DVD'?'https://catalogue.bnf.fr/ark:/12148/cb90000'.$n:'https://openlibrary.org/books/OL90000'.$n.'M','work'=>'test-work-'.$n,'type'=>$type,'isbn'=>$type==='DVD'?null:$isbn,'contributors'=>[['name'=>'Contributeur de test import','role'=>$type==='DVD'?'REALISATEUR':'AUTEUR']],'cover'=>null];}
        file_put_contents($this->root.'/source.json',json_encode($items));
    }
    private function tester(): CommandTester
    {
        return new CommandTester(new ImportRealCatalogueCommand($this->db,self::getContainer()->get(OpenLibraryService::class),new CatalogueCoverVerifier(new MockHttpClient()),$this->root));
    }
    private function counts(): array {return $this->db->fetchAssociative('SELECT (SELECT COUNT(*) FROM oeuvre) works,(SELECT COUNT(*) FROM edition) editions,(SELECT COUNT(*) FROM exemplaire) copies,(SELECT COUNT(*) FROM emprunt) loans,(SELECT COUNT(*) FROM reservation) reservations');}
    public function testDryRunDoesNotChangeDatabaseAndApplyRequiresBackup(): void
    {
        $before=$this->counts();$t=$this->tester();self::assertSame(0,$t->execute(['--source'=>'source.json','--dry-run'=>true,'--archive-synthetic'=>true]));self::assertSame($before,$this->counts());self::assertStringContainsString('"createdWorks": 300',$t->getDisplay());
        self::assertSame(1,$t->execute(['--source'=>'source.json']));self::assertSame($before,$this->counts());self::assertStringContainsString('Sauvegarde récente',$t->getDisplay());
    }
    public function testImportIsIdempotentAndPreservesAllExistingLoans(): void
    {
        $before=$this->counts();$loans=$this->db->fetchAllAssociative('SELECT * FROM emprunt ORDER BY id');$reservations=$this->db->fetchAllAssociative('SELECT * FROM reservation ORDER BY id');
        $backup=$this->root.'/backup.sql';file_put_contents($backup,str_repeat('-- SQL backup fixture only for transaction test\n',30).'Dump completed');file_put_contents($backup.'.sha256',hash_file('sha256',$backup));
        $this->db->beginTransaction();try{
            $t=$this->tester();$options=['--source'=>'source.json','--backup'=>'backup.sql','--archive-synthetic'=>true];self::assertSame(0,$t->execute($options),$t->getDisplay());$after=$this->counts();self::assertSame((int)$before['works']+300,(int)$after['works']);self::assertSame((int)$before['copies']+900,(int)$after['copies']);
            self::assertSame($loans,$this->db->fetchAllAssociative('SELECT * FROM emprunt ORDER BY id'));self::assertSame($reservations,$this->db->fetchAllAssociative('SELECT * FROM reservation ORDER BY id'));
            self::assertSame(0,$t->execute($options),$t->getDisplay());self::assertSame($after,$this->counts());self::assertStringContainsString('"duplicates": 300',$t->getDisplay());
        }finally{$this->db->rollBack();}
        self::assertSame($before,$this->counts());
    }
    protected function tearDown(): void
    {
        foreach(glob($this->root.'/var/catalogue/*')?:[] as $file)unlink($file);rmdir($this->root.'/var/catalogue');rmdir($this->root.'/var');foreach(glob($this->root.'/*')?:[] as $file)unlink($file);rmdir($this->root);parent::tearDown();
    }
}
