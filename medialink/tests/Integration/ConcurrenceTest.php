<?php
declare(strict_types=1);
namespace App\Tests\Integration;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class ConcurrenceTest extends KernelTestCase
{
    public static function scenarios(): iterable { yield 'double prêt'=>[false];yield 'quota concurrent'=>[true]; }
    #[DataProvider('scenarios')]
    public function testDeuxConnexionsNePeuventPasDepasserLesContraintes(bool $quota): void
    {
        self::bootKernel();$db=self::getContainer()->get(Connection::class);
        self::assertStringEndsWith('_test',$db->getDatabase());
        $users=[];$copies=[];$edition=null;$oeuvre=null;$formule=null;$processus=[];$fichiers=[];
        $signal=sys_get_temp_dir().'/medialink-'.bin2hex(random_bytes(8));
        try {
            $db->insert('formule_abonnement',['nom'=>'Test concurrence '.bin2hex(random_bytes(4)),'max_emprunts'=>1,'duree_pret_jours'=>14]);$formule=(int)$db->lastInsertId();
            for($i=0;$i<2;++$i){
                $db->insert('utilisateur',['nom'=>'Test concurrence','prenom'=>'Compte','email'=>bin2hex(random_bytes(8)).'@medialink.test','mot_de_passe'=>'non-connectable','roles'=>'["ROLE_ADHERENT"]','actif'=>1]);$users[]=(int)$db->lastInsertId();
                $db->insert('abonnement',['utilisateur_id'=>$users[$i],'formule_id'=>$formule,'date_debut'=>'2026-01-01','date_fin'=>'2027-12-31']);
            }
            $db->insert('oeuvre',['titre'=>'Test concurrence','type_document'=>'LIVRE','archivee'=>0]);$oeuvre=(int)$db->lastInsertId();
            $db->insert('edition',['oeuvre_id'=>$oeuvre]);$edition=(int)$db->lastInsertId();
            $site=(int)$db->fetchOne('SELECT MIN(id) FROM mediatheque');
            for($i=0;$i<2;++$i){$db->insert('exemplaire',['edition_id'=>$edition,'mediatheque_id'=>$site,'code_barres'=>'CONC'.bin2hex(random_bytes(6)),'statut'=>'DISPONIBLE','etat_physique'=>'BON']);$copies[]=(int)$db->lastInsertId();}
            for($i=0;$i<2;++$i){
                $command=[PHP_BINARY,dirname(__DIR__).'/Support/emprunt-concurrent.php',(string)($quota?$users[0]:$users[$i]),(string)($quota?$copies[$i]:$copies[0]),$signal];
                $pipes=[];$p=proc_open($command,[1=>['pipe','w'],2=>['pipe','w']],$pipes,dirname(__DIR__,2));
                self::assertIsResource($p);$processus[]=[$p,$pipes];
            }
            $limite=microtime(true)+15;
            while(count(glob($signal.'.*'))<2&&microtime(true)<$limite){usleep(10000);}
            self::assertCount(2,glob($signal.'.*'));touch($signal);
            $resultats=[];
            foreach($processus as [$p,$pipes]){$resultats[]=trim(stream_get_contents($pipes[1]));$erreur=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);self::assertSame(0,proc_close($p),$erreur);}
            $processus=[];sort($resultats);self::assertSame(['ok','refuse'],$resultats);
            self::assertSame(1,(int)$db->fetchOne('SELECT COUNT(*) FROM emprunt WHERE utilisateur_id IN (?,?)',$users));
        } finally {
            foreach($processus as [$p,$pipes]){proc_terminate($p);foreach($pipes as $pipe){if(is_resource($pipe)){fclose($pipe);}}proc_close($p);}
            foreach(array_merge(glob($signal.'.*'),is_file($signal)?[$signal]:[]) as $fichier){unlink($fichier);}
            foreach($users as $u){$db->delete('emprunt',['utilisateur_id'=>$u]);$db->delete('abonnement',['utilisateur_id'=>$u]);}
            foreach($copies as $x){$db->delete('exemplaire',['id'=>$x]);}
            if($edition){$db->delete('edition',['id'=>$edition]);}if($oeuvre){$db->delete('oeuvre',['id'=>$oeuvre]);}
            foreach($users as $u){$db->delete('utilisateur',['id'=>$u]);}
            if($formule){$db->delete('formule_abonnement',['id'=>$formule]);}
        }
    }
}
