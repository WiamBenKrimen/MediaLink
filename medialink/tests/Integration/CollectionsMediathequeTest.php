<?php
declare(strict_types=1);
namespace App\Tests\Integration;
use App\Repository\CatalogueRepository;
use App\Service\TransfertService;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
final class CollectionsMediathequeTest extends KernelTestCase
{
    private Connection $db;
    private CatalogueRepository $catalogue;
    private int $centre;
    private int $nord;
    private array $oeuvres;
    protected function setUp():void {
        self::bootKernel();$this->db=self::getContainer()->get(Connection::class);
        self::assertStringEndsWith('_test',$this->db->getDatabase());
        $this->db->beginTransaction();$this->catalogue=self::getContainer()->get(CatalogueRepository::class);
        $this->centre=(int)$this->db->fetchOne("SELECT id FROM mediatheque WHERE nom LIKE '%Centre%' LIMIT 1");
        $this->nord=(int)$this->db->fetchOne("SELECT id FROM mediatheque WHERE nom LIKE '%Nord%' LIMIT 1");
        self::assertGreaterThan(0,$this->centre);self::assertGreaterThan(0,$this->nord);
        $this->oeuvres=[];$prefix='ControleCollection-'.bin2hex(random_bytes(5));
        foreach(['Centre','Nord','Partage'] as $index=>$nom) {
            $titre=$prefix.'-'.$nom;$this->db->insert('oeuvre',['titre'=>$titre,'type_document'=>'LIVRE','archivee'=>0]);$id=(int)$this->db->lastInsertId();$this->oeuvres[]=['id'=>$id,'titre'=>$titre];
            $this->db->insert('edition',['oeuvre_id'=>$id,'langue'=>'fr']);$edition=(int)$this->db->lastInsertId();
            foreach(range(0,2) as $copie) {$site=$index===0?$this->centre:($index===1?$this->nord:($copie<2?$this->centre:$this->nord));$this->db->insert('exemplaire',['edition_id'=>$edition,'mediatheque_id'=>$site,'code_barres'=>$prefix.'-'.$index.'-'.$copie,'statut'=>'DISPONIBLE','etat_physique'=>'BON']);}
        }
    }
    protected function tearDown():void {if(isset($this->db)&&$this->db->isTransactionActive())$this->db->rollBack();parent::tearDown();}
    private function recherche(int $site,array $extra=[]):array {return $this->catalogue->rechercher($extra+['q'=>'','type'=>'','site'=>$site,'statut'=>'','langue'=>'','tri'=>'titre','taille'=>15,'page'=>1]);}
    private function oeuvre(int $index,int $site,array $extra=[]):array {return $this->recherche($site,$extra+['q'=>$this->oeuvres[$index]['titre']]);}
    private function compteurs():array {return array_map('intval',array_column($this->catalogue->mediathequesAvecComptages(),'nombre_documents','id'));}
    public function testDeuxOeuvresExclusivesDansLaBaseDeTest():void {
        foreach([[$this->centre,$this->nord,0],[$this->nord,$this->centre,1]] as [$ici,$ailleurs,$index]) {
            $iciResultat=$this->oeuvre($index,$ici);self::assertSame(1,$iciResultat['total']);self::assertSame((int)$this->oeuvres[$index]['id'],(int)$iciResultat['documents'][0]['id']);self::assertSame(0,$this->oeuvre($index,$ailleurs)['total']);
            $copies=(int)$this->db->fetchOne('SELECT COUNT(*) FROM exemplaire x JOIN edition e ON e.id=x.edition_id WHERE e.oeuvre_id=?',[$this->oeuvres[$index]['id']]);self::assertSame($copies,(int)$iciResultat['documents'][0]['disponibles']);
        }
        foreach($this->catalogue->mediathequesAvecComptages() as $site) {
            $expected=(int)$this->db->fetchOne('SELECT COUNT(*) FROM oeuvre o WHERE o.archivee=0 AND EXISTS(SELECT 1 FROM edition e JOIN exemplaire x ON x.edition_id=e.id WHERE e.oeuvre_id=o.id AND x.mediatheque_id=?)',[$site['id']]);self::assertSame($expected,(int)$site['nombre_documents']);
        }
    }
    public function testDisponibilitesEtFiltreDisponiblesRestentLocaux():void {
        $id=$this->oeuvres[2]['id'];$this->db->executeStatement("UPDATE exemplaire x JOIN edition e ON e.id=x.edition_id SET x.statut=IF(x.mediatheque_id=?,'EMPRUNTE','DISPONIBLE'),x.etat_physique='BON' WHERE e.oeuvre_id=?",[$this->centre,$id]);
        self::assertSame(0,(int)$this->oeuvre(2,$this->centre)['documents'][0]['disponibles']);
        $nord=(int)$this->db->fetchOne("SELECT COUNT(*) FROM exemplaire x JOIN edition e ON e.id=x.edition_id WHERE e.oeuvre_id=? AND x.mediatheque_id=?",[$id,$this->nord]);self::assertGreaterThan(0,$nord);self::assertSame($nord,(int)$this->oeuvre(2,$this->nord)['documents'][0]['disponibles']);
        self::assertSame(0,$this->oeuvre(2,$this->centre,['statut'=>'DISPONIBLE'])['total']);self::assertSame(1,$this->oeuvre(2,$this->nord,['statut'=>'DISPONIBLE'])['total']);self::assertSame($nord,(int)$this->oeuvre(2,0)['documents'][0]['disponibles']);
        $this->db->executeStatement("UPDATE exemplaire x JOIN edition e ON e.id=x.edition_id SET x.statut='DISPONIBLE',x.etat_physique='ABIME' WHERE e.oeuvre_id=? AND x.mediatheque_id=?",[$id,$this->centre]);self::assertSame(0,$this->oeuvre(2,$this->centre,['statut'=>'DISPONIBLE'])['total']);
    }
    public function testSansExemplaireEtMediathequeInexistante():void {
        $titre='Verification sans exemplaire '.bin2hex(random_bytes(5));$this->db->insert('oeuvre',['titre'=>$titre,'type_document'=>'LIVRE','archivee'=>0]);self::assertSame(1,$this->recherche(0,['q'=>$titre])['total']);
        self::assertSame(0,$this->recherche($this->centre,['q'=>$titre])['total']);self::assertSame(0,$this->recherche($this->nord,['q'=>$titre])['total']);self::assertSame(0,$this->recherche(2147483647)['total']);
    }
    public function testReceptionRecalculeLesCollectionsSansDoublons():void {
        $service=self::getContainer()->get(TransfertService::class);$id=$this->oeuvres[0]['id'];$copies=$this->db->fetchFirstColumn('SELECT x.id FROM exemplaire x JOIN edition e ON e.id=x.edition_id WHERE e.oeuvre_id=? ORDER BY x.id',[$id]);$avant=$this->compteurs();$total=$this->recherche(0)['total'];
        self::assertGreaterThan(1,count($copies));self::assertSame(0,$this->oeuvre(0,$this->nord)['total']);
        foreach($copies as $index=>$copie) {
            $transfert=$service->demander((int)$copie,$this->nord);self::assertSame($this->centre,(int)$this->db->fetchOne('SELECT mediatheque_id FROM exemplaire WHERE id=?',[$copie]));$service->envoyer($transfert);$service->recevoir($transfert);
            self::assertSame('RECU',$this->db->fetchOne('SELECT statut FROM transfert WHERE id=?',[$transfert]));self::assertSame($this->nord,(int)$this->db->fetchOne('SELECT mediatheque_id FROM exemplaire WHERE id=?',[$copie]));
            self::assertSame(1,$this->oeuvre(0,$this->nord)['total']);self::assertSame($index+1,(int)$this->oeuvre(0,$this->nord)['documents'][0]['disponibles']);
            $restantes=count($copies)-$index-1;$centre=$this->oeuvre(0,$this->centre);self::assertSame($restantes>0?1:0,$centre['total']);if($restantes)self::assertSame($restantes,(int)$centre['documents'][0]['disponibles']);
            $compteurs=$this->compteurs();self::assertSame($avant[$this->nord]+1,$compteurs[$this->nord]);self::assertSame($avant[$this->centre]-($restantes===0?1:0),$compteurs[$this->centre]);self::assertSame($total,$this->recherche(0)['total']);
        }
    }
}