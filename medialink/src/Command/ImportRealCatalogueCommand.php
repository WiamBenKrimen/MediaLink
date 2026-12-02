<?php

declare(strict_types=1);
namespace App\Command;
use App\Service\{OpenLibraryService,CatalogueCoverVerifier};
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface,InputOption};
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name:'app:catalogue:import-real',description:'Importer un manifeste bibliographique vérifié, sans purger ni réattribuer les historiques.')]
final class ImportRealCatalogueCommand extends Command
{
    public function __construct(private Connection $db,private OpenLibraryService $isbn,private CatalogueCoverVerifier $covers,#[Autowire('%kernel.project_dir%')] private string $root){parent::__construct();}
    protected function configure(): void
    {
        $this->addOption('source',null,InputOption::VALUE_REQUIRED,'Manifeste JSON','resources/catalogue/catalogue.json')
            ->addOption('dry-run',null,InputOption::VALUE_NONE,'Valider et produire le plan, sans écriture SQL')
            ->addOption('archive-synthetic',null,InputOption::VALUE_NONE,'Archiver uniquement les fixtures identifiées formellement')
            ->addOption('backup',null,InputOption::VALUE_REQUIRED,'Sauvegarde SQL récente et son fichier .sha256, obligatoire pour appliquer')
            ->addOption('refresh-covers',null,InputOption::VALUE_NONE,'Revérifier les images HTTP, MIME, dimensions et empreinte')
            ->addOption('demo-loans',null,InputOption::VALUE_NONE,'Créer cinq prêts retournés de démonstration, uniquement à la première importation');
    }
    protected function execute(InputInterface $input,OutputInterface $out): int
    {
        $dir=$this->root.'/var/catalogue';if(!is_dir($dir))mkdir($dir,0700,true);
        $lock=fopen($dir.'/import.lock','c');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new \RuntimeException('Une importation est déjà en cours.');
        $report=['date'=>gmdate(DATE_ATOM),'dryRun'=>(bool)$input->getOption('dry-run'),'createdWorks'=>0,'createdEditions'=>0,'createdCopies'=>0,'coverUpdates'=>0,'duplicates'=>0,'archived'=>0,'demoLoans'=>0,'errors'=>[]];
        try {
            $path=$this->path($input->getOption('source'));
            $items=json_decode(ltrim(file_get_contents($path),"\xEF\xBB\xBF"),true,512,JSON_THROW_ON_ERROR);
            if(!is_array($items)||!array_is_list($items)||count($items)<300)throw new \RuntimeException('Le manifeste doit contenir au moins 300 éditions vérifiées.');
            $keys=[];$isbns=[];$hashes=[];$validated=[];
            foreach($items as $i=>$d){
                foreach(['title','source','type','contributors'] as $key)if(empty($d[$key]))throw new \RuntimeException('Notice '.($i+1).' : '.$key.' absent.');
                if(!in_array($d['type'],['LIVRE','BD','DVD'],true)||mb_strlen($d['title'])>255||mb_strlen($d['publisher']??'')>255||mb_strlen($d['language']??'')>30)throw new \RuntimeException('Métadonnées invalides à la notice '.($i+1));
                if(!preg_match('~^https://(?:openlibrary\.org/books/OL\d+M|catalogue\.bnf\.fr/ark:/12148/cb[0-9a-z]+)$~D',$d['source']))throw new \RuntimeException('Référence bibliographique non autorisée : '.$d['source']);
                if($d['type']==='DVD'&&!empty($d['isbn']))throw new \RuntimeException('Un DVD ne doit pas recevoir un ISBN de livre.');
                if($d['type']!=='DVD')$d['isbn']=$this->isbn->normaliser($d['isbn']??'');
                if(isset($keys[$d['source']]))throw new \RuntimeException('Édition répétée dans le manifeste.');$keys[$d['source']]=true;
                if(!empty($d['isbn'])){if(isset($isbns[$d['isbn']]))throw new \RuntimeException('ISBN répété dans le manifeste.');$isbns[$d['isbn']]=true;}
                foreach($d['contributors'] as $a)if(empty($a['name'])||mb_strlen($a['name'])>255||!in_array($a['role'],['AUTEUR','REALISATEUR','SCENARISTE','DESSINATEUR'],true))throw new \RuntimeException('Contribution invalide.');
                $cache=$dir.'/cover-'.hash('sha256',$d['cover']??$d['source']).'.json';
                if(!$input->getOption('refresh-covers')&&is_file($cache)&&filemtime($cache)>time()-86400*7){$cover=json_decode(file_get_contents($cache),true,512,JSON_THROW_ON_ERROR);}else{$cover=$this->covers->verifier($d['cover']??null);file_put_contents($cache,json_encode($cover,JSON_PRETTY_PRINT));if(!empty($d['cover']))usleep(1100000);}
                if($cover['valid']??false){if(isset($hashes[$cover['sha256']])&&$hashes[$cover['sha256']]!==($d['work']??$d['source'])){$cover=['valid'=>false,'error'=>'Image identique pour deux œuvres différentes.'];}else{$hashes[$cover['sha256']]=$d['work']??$d['source'];}}
                if(!($cover['valid']??false)){$report['errors'][]=['source'=>$d['source'],'cover'=>$cover['error']??'Image invalide'];$d['cover']=null;}
                $d['coverValidation']=$cover;$validated[]=$d;
                if(($i+1)%25===0)$out->writeln('Notices contrôlées : '.($i+1).'/'.count($items));
            }
            $report['validatedEditions']=count($validated);$report['validCovers']=count(array_filter($validated,fn($d)=>$d['coverValidation']['valid']??false));$report['coveragePercent']=round(100*$report['validCovers']/count($validated),2);
            $artificial=$this->db->fetchFirstColumn("SELECT o.id FROM oeuvre o WHERE o.archivee=0 AND o.description='Document fictif de démonstration du catalogue MediaLink. Une exploration des lieux, des rencontres et de la transmission, destinée à illustrer les parcours de recherche du réseau.' AND EXISTS (SELECT 1 FROM edition e WHERE e.oeuvre_id=o.id AND e.editeur IN ('Éditions du Rivage (démo)','Atelier des Lettres (démo)','Collection Images (démo)')) AND EXISTS (SELECT 1 FROM contribution c JOIN contributeur a ON a.id=c.contributeur_id WHERE c.oeuvre_id=o.id AND a.nom LIKE 'Auteur de démonstration %')");
            $report['archiveCandidates']=$artificial;
            $report['preservedHistory']=$this->history();
            if(!$report['dryRun']){
                $backup=$this->path((string)$input->getOption('backup'));
                if(!is_file($backup)||!is_file($backup.'.sha256')||filesize($backup)<1000||filemtime($backup)<time()-86400||!hash_equals(trim(file_get_contents($backup.'.sha256')),hash_file('sha256',$backup))||!str_contains(file_get_contents($backup),'Dump completed'))throw new \RuntimeException('Sauvegarde récente vérifiable obligatoire : node scripts/backup-catalogue.mjs');
                $report['backup']=['file'=>basename($backup),'sha256'=>hash_file('sha256',$backup)];
                $this->db->beginTransaction();
            }
            $sites=$this->db->fetchFirstColumn('SELECT id FROM mediatheque ORDER BY id');if(count($sites)!==2)throw new \RuntimeException('Deux médiathèques attendues.');
            $created=[];$workMap=[];
            foreach($validated as $d){
                $existing=$this->db->fetchAssociative('SELECT id,oeuvre_id,source_identifiant,url_couverture FROM edition WHERE source_identifiant=? OR (isbn IS NOT NULL AND isbn=?)',[$d['source'],$d['isbn']??null]);
                if($existing){
                    $report['duplicates']++;
                    if($existing['source_identifiant']===$d['source'] && $d['cover'] && $existing['url_couverture']!==$d['cover']) {
                        $report['coverUpdates']++;
                        if(!$report['dryRun'])$this->db->update('edition',['url_couverture'=>$d['cover'],'metadonnees_source'=>json_encode($d,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)],['id'=>$existing['id']]);
                    }
                    continue;
                }
                $workKey=$d['type'].':'.($d['work']??$d['source']);
                $work=$workMap[$workKey]??null;
                if(!$work && !empty($d['work']))$work=$this->db->fetchOne("SELECT oeuvre_id FROM edition WHERE JSON_UNQUOTE(JSON_EXTRACT(metadonnees_source,'$.work'))=? LIMIT 1",[$d['work']]);
                if(!$work){$report['createdWorks']++;if(!$report['dryRun']){$this->db->insert('oeuvre',['titre'=>$d['title'],'type_document'=>$d['type'],'archivee'=>0,'description'=>$d['description']??null]);$work=(int)$this->db->lastInsertId();}else{$work=-$report['createdWorks'];}}
                $workMap[$workKey]=$work;
                $report['createdEditions']++;$report['createdCopies']+=3;
                if($report['dryRun'])continue;
                $this->db->insert('edition',['oeuvre_id'=>$work,'isbn'=>$d['isbn']??null,'editeur'=>$d['publisher']??null,'annee_publication'=>$d['year']??null,'langue'=>$d['language']??null,'url_couverture'=>$d['cover'],'source_url'=>$d['source'],'source_identifiant'=>$d['source'],'metadonnees_source'=>json_encode($d,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);$edition=(int)$this->db->lastInsertId();
                foreach($d['contributors'] as $a){$id=$this->db->fetchOne('SELECT id FROM contributeur WHERE nom=? ORDER BY id LIMIT 1',[$a['name']]);if(!$id){$this->db->insert('contributeur',['nom'=>$a['name']]);$id=$this->db->lastInsertId();}if(!$this->db->fetchOne('SELECT id FROM contribution WHERE oeuvre_id=? AND contributeur_id=? AND role_contributeur=?',[$work,$id,$a['role']]))$this->db->insert('contribution',['oeuvre_id'=>$work,'contributeur_id'=>$id,'role_contributeur'=>$a['role']]);}
                for($n=0;$n<3;$n++){$this->db->insert('exemplaire',['edition_id'=>$edition,'mediatheque_id'=>$sites[$n%2],'code_barres'=>'AUTH-'.substr(hash('sha256',$d['source']),0,24).'-'.($n+1),'statut'=>'DISPONIBLE','etat_physique'=>'BON','date_acquisition'=>gmdate('Y-m-d H:i:s')]);if($n===0)$created[]=(int)$this->db->lastInsertId();}
            }
            if($input->getOption('archive-synthetic')){$report['archived']=count($artificial);if(!$report['dryRun'])foreach($artificial as $id)$this->db->update('oeuvre',['archivee'=>1],['id'=>$id]);}
            if(!$report['dryRun']){
                if($input->getOption('demo-loans'))foreach(array_slice($created,0,5) as $copy){$user=$this->db->fetchAssociative("SELECT u.id,f.duree_pret_jours FROM utilisateur u JOIN abonnement a ON a.utilisateur_id=u.id JOIN formule_abonnement f ON f.id=a.formule_id WHERE u.email='adherent@medialink.test' AND u.actif=1 AND a.date_debut<=CURRENT_DATE AND a.date_fin>=CURRENT_DATE LIMIT 1");if(!$user)break;$now=new \DateTimeImmutable('now',new \DateTimeZone('UTC'));$this->db->insert('emprunt',['exemplaire_id'=>$copy,'utilisateur_id'=>$user['id'],'date_emprunt'=>$now->format('Y-m-d H:i:s'),'date_retour_prevue'=>$now->modify('+'.(int)$user['duree_pret_jours'].' days')->format('Y-m-d H:i:s'),'date_retour_effective'=>$now->format('Y-m-d H:i:s'),'statut'=>'RETOURNE','nb_prolongations'=>0]);$report['demoLoans']++;}
                $after=$this->history();foreach($report['preservedHistory'] as $table=>$before)if($after[$table]!==$before)throw new \RuntimeException('Historique préexistant modifié : '.$table);
                $this->db->commit();
            }
            $report['publicCounts']=$this->db->fetchAllAssociative('SELECT type_document,COUNT(*) total FROM oeuvre WHERE archivee=0 GROUP BY type_document');
            $report['databaseTotals']=$this->db->fetchAssociative('SELECT (SELECT COUNT(*) FROM oeuvre) oeuvres,(SELECT COUNT(*) FROM edition) editions,(SELECT COUNT(*) FROM exemplaire) exemplaires');
            $file=$dir.'/'.($report['dryRun']?'plan':'import').'-'.gmdate('Ymd-His').'.json';file_put_contents($file,json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));$out->writeln(json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));$out->writeln('Rapport : '.$file);
            return Command::SUCCESS;
        }catch(\Throwable $e){if($this->db->isTransactionActive())$this->db->rollBack();$report['fatal']=$e->getMessage();file_put_contents($dir.'/failed-'.gmdate('Ymd-His').'.json',json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));$out->writeln('<error>'.$e->getMessage().'</error>');return Command::FAILURE;}finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    private function path(string $p): string {return str_starts_with($p,'/')?$p:$this->root.'/'.$p;}
    private function history(): array
    {
        // Exclude newly imported copies: all preexisting circulation records must remain byte-for-byte intact.
        $result=[];foreach(['emprunt','reservation','penalite','transfert'] as $table){$sql=$table==='emprunt'?"SELECT p.* FROM emprunt p JOIN exemplaire x ON x.id=p.exemplaire_id WHERE x.code_barres NOT LIKE 'AUTH-%' ORDER BY p.id":"SELECT * FROM $table ORDER BY id";$result[$table]=hash('sha256',json_encode($this->db->fetchAllAssociative($sql),JSON_THROW_ON_ERROR));}return $result;
    }
}
