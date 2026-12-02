<?php
declare(strict_types=1);
// Read-only audit against the configured database. No fixtures or writes.
require dirname(__DIR__).'/vendor/autoload.php';
(new Symfony\Component\Dotenv\Dotenv())->bootEnv(dirname(__DIR__).'/.env');
$kernel=new App\Kernel($_ENV['APP_ENV']??'dev',false);$kernel->boot();
$db=$kernel->getContainer()->get('doctrine')->getConnection();$catalogue=new App\Repository\CatalogueRepository($db);
function filtres(int $site=0,array $extra=[]):array {return $extra+['q'=>'','type'=>'','site'=>$site,'statut'=>'','langue'=>'','tri'=>'titre','taille'=>50,'page'=>1];}
$resultats=['sites'=>[],'verification_documents'=>0,'verification_disponibilites'=>0,'exclusives_existantes'=>[]];
foreach($catalogue->mediathequesAvecComptages() as $site) {
    $id=(int)$site['id'];$count=(int)$site['nombre_documents'];$premiere=$catalogue->rechercher(filtres($id));$ids=[];
    if($count!==$premiere['total'])throw new RuntimeException('Compteur accueil incohérent.');
    for($page=1;$page<=$premiere['pages'];++$page)foreach($catalogue->rechercher(filtres($id,['page'=>$page]))['documents'] as $d) {
        $stock=$db->fetchAssociative("SELECT COUNT(*) total,SUM(x.statut='DISPONIBLE' AND x.etat_physique='BON') disponibles FROM exemplaire x JOIN edition e ON e.id=x.edition_id WHERE e.oeuvre_id=? AND x.mediatheque_id=?",[$d['id'],$id]);
        if((int)$stock['total']===0)throw new RuntimeException('Œuvre étrangère à la médiathèque.');
        if((int)$stock['disponibles']!==(int)$d['disponibles'])throw new RuntimeException('Disponibilité non locale.');
        $ids[]=(int)$d['id'];++$resultats['verification_documents'];++$resultats['verification_disponibilites'];
    }
    if(count($ids)!==$count||count(array_unique($ids))!==$count)throw new RuntimeException('Pagination ou doublons incohérents.');
    $stock=(int)$db->fetchOne('SELECT COUNT(*) FROM exemplaire x JOIN edition e ON e.id=x.edition_id JOIN oeuvre o ON o.id=e.oeuvre_id WHERE o.archivee=0 AND x.mediatheque_id=?',[$id]);
    $resultats['sites'][]=['id'=>$id,'nom'=>$site['nom'],'documents_distincts'=>$count,'exemplaires_publics'=>$stock,'pages_verifiees'=>$premiere['pages'],'documents_avec_disponibilite'=>$catalogue->rechercher(filtres($id,['statut'=>'DISPONIBLE']))['total']];
}
$resultats['exclusives_existantes']=$db->fetchAllAssociative('SELECT o.id,o.titre,MIN(x.mediatheque_id) site FROM oeuvre o JOIN edition e ON e.oeuvre_id=o.id JOIN exemplaire x ON x.edition_id=e.id WHERE o.archivee=0 GROUP BY o.id,o.titre HAVING COUNT(DISTINCT x.mediatheque_id)=1');
$sample=$db->fetchAssociative('SELECT id,titre FROM oeuvre WHERE archivee=0 ORDER BY id LIMIT 1');$resultats['exemple_reel']=['id'=>(int)$sample['id'],'titre'=>$sample['titre'],'par_site'=>[]];
foreach($resultats['sites'] as $site){$rows=$catalogue->rechercher(filtres($site['id'],['q'=>$sample['titre']]))['documents'];$d=current(array_filter($rows,static fn($d)=>(int)$d['id']===(int)$sample['id']));if(!$d)throw new RuntimeException('Exemple absent.');$resultats['exemple_reel']['par_site'][]=['site'=>$site['id'],'disponibles_affiches'=>(int)$d['disponibles']];}
$resultats['exemple_reel']['ancien_calcul_reseau']=(int)$db->fetchOne("SELECT COUNT(*) FROM exemplaire x JOIN edition e ON e.id=x.edition_id WHERE e.oeuvre_id=? AND x.statut='DISPONIBLE' AND x.etat_physique='BON'",[$sample['id']]);
echo json_encode($resultats,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),"\n";