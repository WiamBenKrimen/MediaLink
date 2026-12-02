<?php
declare(strict_types=1);
namespace App\Repository;
use Doctrine\DBAL\{Connection,ArrayParameterType};
use Symfony\Component\Routing\RouterInterface;
final class CatalogueAdminRepository
{
 public function __construct(private Connection $db,private RouterInterface $router){}
 public function choices(string $table,string $label='nom'):array {if(!in_array($table,['contributeur','oeuvre'],true))throw new \LogicException();$result=[];foreach($this->db->fetchAllAssociative('SELECT id,'.($table==='oeuvre'?'titre':'nom').' label FROM '.$table.' ORDER BY label') as $r)$result[$r['label'].' · '.$r['id']]=$r['id'];return $result;}
 public function languages():array {$out=[];foreach($this->db->fetchFirstColumn("SELECT DISTINCT langue FROM edition WHERE langue IS NOT NULL AND langue<>'' ORDER BY langue") as $code)$out[$this->langue($code).' · '.$code]=$code;return $out;}
 public function langue(?string $code):string {if(!$code)return 'Non renseignée';$map=['fre'=>'fr','eng'=>'en','ara'=>'ar','ger'=>'de','deu'=>'de','spa'=>'es','ita'=>'it','jpn'=>'ja','chi'=>'zh','zho'=>'zh','mul'=>'mul'];return implode(', ',array_map(static function($c)use($map){$c=trim($c);$c=$map[$c]??$c;return $c==='mul'?'Multilingue':(\Symfony\Component\Intl\Languages::exists($c)?ucfirst(\Symfony\Component\Intl\Languages::getName($c,'fr')):$c);},explode(',',$code)));}
 private function link(string $t,int $id,string $a='detail'):string{return $this->router->generate('admin_'.$t.'_'.$a,['entityId'=>$id]);}
 private function c(mixed $text,?string $url=null,?string $image=null,?string $sub=null,?string $status=null,?string $copy=null):array{return compact('text','url','image','sub','status','copy');}
 public function liste(string $type,array $ids):array
 {
  $columns=match($type){'oeuvre'=>[['Document','titre'],['Type','typeDocument'],['Éditions',null],['Exemplaires',null],['Disponibles',null],['Statut','archivee']],'edition'=>[['Document / ISBN','isbn'],['Éditeur','editeur'],['Langue','langue'],['Année','anneePublication'],['Exemplaires',null],['Source',null]],'exemplaire'=>[['Document / édition',null],['Code-barres','codeBarres'],['Médiathèque','mediatheque.nom'],['Acquisition','dateAcquisition'],['Remplacement (MAD)','prixRemplacement'],['État','etatPhysique'],['Disponibilité','statut']],'contributeur'=>[['Nom','nom'],['Rôles',null],['Œuvres',null]],'contribution'=>[['Œuvre','oeuvre.titre'],['Contributeur','contributeur.nom'],['Rôle','roleContributeur'],['Portée',null]],default=>throw new \LogicException()};
  $metrics=$type==='oeuvre'?$this->db->fetchAssociative("SELECT COUNT(*) total,SUM(type_document='LIVRE') livres,SUM(type_document='BD') bd,SUM(type_document='DVD') dvd FROM oeuvre"):[];
  if(!$ids)return ['type'=>$type,'columns'=>$columns,'rows'=>[],'metrics'=>$metrics];
  $sql=match($type){
   'oeuvre'=>"SELECT o.*,(SELECT e.url_couverture FROM edition e WHERE e.oeuvre_id=o.id ORDER BY e.id LIMIT 1) cover,(SELECT GROUP_CONCAT(DISTINCT a.nom SEPARATOR ', ') FROM contribution c JOIN contributeur a ON a.id=c.contributeur_id WHERE c.oeuvre_id=o.id AND c.role_contributeur IN ('AUTEUR','REALISATEUR')) auteurs,(SELECT COUNT(*) FROM edition e WHERE e.oeuvre_id=o.id) n_editions,(SELECT COUNT(*) FROM exemplaire x JOIN edition e ON e.id=x.edition_id WHERE e.oeuvre_id=o.id) n_copies,(SELECT COUNT(*) FROM exemplaire x JOIN edition e ON e.id=x.edition_id WHERE e.oeuvre_id=o.id AND x.statut='DISPONIBLE' AND x.etat_physique='BON') n_dispo FROM oeuvre o WHERE o.id IN (?)",
   'edition'=>"SELECT e.*,o.titre,e.url_couverture cover,(SELECT COUNT(*) FROM exemplaire x WHERE x.edition_id=e.id) n_copies FROM edition e JOIN oeuvre o ON o.id=e.oeuvre_id WHERE e.id IN (?)",
   'exemplaire'=>"SELECT x.*,e.url_couverture cover,e.isbn,e.editeur,o.titre,m.nom site FROM exemplaire x JOIN edition e ON e.id=x.edition_id JOIN oeuvre o ON o.id=e.oeuvre_id JOIN mediatheque m ON m.id=x.mediatheque_id WHERE x.id IN (?)",
   'contributeur'=>"SELECT a.*,(SELECT GROUP_CONCAT(DISTINCT c.role_contributeur SEPARATOR ', ') FROM contribution c WHERE c.contributeur_id=a.id) roles,(SELECT COUNT(DISTINCT c.oeuvre_id) FROM contribution c WHERE c.contributeur_id=a.id) n_oeuvres FROM contributeur a WHERE a.id IN (?)",
   'contribution'=>"SELECT c.*,o.titre,a.nom,e.isbn,e.editeur,COALESCE(e.url_couverture,(SELECT ec.url_couverture FROM edition ec WHERE ec.oeuvre_id=o.id ORDER BY ec.id LIMIT 1)) cover FROM contribution c JOIN oeuvre o ON o.id=c.oeuvre_id JOIN contributeur a ON a.id=c.contributeur_id LEFT JOIN edition e ON e.id=c.edition_id WHERE c.id IN (?)"
  };
  $data=[];foreach($this->db->fetchAllAssociative($sql,[$ids],[ArrayParameterType::INTEGER]) as $r)$data[$r['id']]=$r;
  $rows=[];foreach($ids as $id){if(!isset($data[$id]))continue;$r=$data[$id];$cells=match($type){
   'oeuvre'=>[$this->c($r['titre'],$this->link($type,$id),$r['cover'],$r['auteurs']?:'Contributeur non renseigné'),$this->c(['LIVRE'=>'Livre','BD'=>'BD','DVD'=>'DVD'][$r['type_document']]),$this->c($r['n_editions']),$this->c($r['n_copies']),$this->c($r['n_dispo']),$this->c($r['archivee']?'Archivé':'Actif',status:$r['archivee']?'ARCHIVE':'ACTIF')],
   'edition'=>[$this->c($r['titre'],$this->link($type,$id),$r['cover'],$r['isbn']?:'Sans ISBN'),$this->c($r['editeur']?:'Non renseigné'),$this->c($this->langue($r['langue'])),$this->c($r['annee_publication']?:'—'),$this->c($r['n_copies']),$this->c($r['source_url']?(str_contains($r['source_url'],'openlibrary.org')?'Open Library':(str_contains($r['source_url'],'bnf.fr')?'BnF':'Notice')):'Non renseignée',$r['source_url'])],
   'exemplaire'=>[$this->c($r['titre'],$this->link('edition',$r['edition_id']),$r['cover'],$r['isbn']?:($r['editeur']?:'Sans ISBN')),$this->c($r['code_barres'],copy:$r['code_barres']),$this->c($r['site']),$this->c($r['date_acquisition']?substr($r['date_acquisition'],0,10):'Non renseignée'),$this->c($r['prix_remplacement']!==null?number_format((float)$r['prix_remplacement'],2,',',' '):'Non renseigné'),$this->c($r['etat_physique']==='BON'?'Bon état':'Abîmé'),$this->c($this->status($r['statut']),status:$r['statut'])],
   'contributeur'=>[$this->c($r['nom'],$this->link($type,$id)),$this->c(implode(', ',array_map($this->status(...),explode(', ',$r['roles']??'')))),$this->c($r['n_oeuvres'])],
   'contribution'=>[$this->c($r['titre'],$this->link('oeuvre',$r['oeuvre_id']),$r['cover']),$this->c($r['nom'],$this->link('contributeur',$r['contributeur_id'])),$this->c($this->status($r['role_contributeur'])),$this->c($r['edition_id']?($r['isbn']?:($r['editeur']?:'Édition')):'Œuvre entière',$r['edition_id']?$this->link('edition',$r['edition_id']):null)]
  };$rows[]=['id'=>$id,'cells'=>$cells,'detail'=>$this->link($type,$id),'edit'=>$this->link($type,$id,'edit'),'archivable'=>$type==='oeuvre'&&!$r['archivee']];}
  return ['type'=>$type,'columns'=>$columns,'rows'=>$rows,'metrics'=>$metrics];
 }
 public function status(string $s):string{return ['DISPONIBLE'=>'Disponible','EMPRUNTE'=>'Emprunté','RESERVE'=>'Réservé','EN_TRANSIT'=>'En transit','PERDU'=>'Perdu','INDISPONIBLE'=>'Indisponible','AUTEUR'=>'Auteur','REALISATEUR'=>'Réalisateur','SCENARISTE'=>'Scénariste','DESSINATEUR'=>'Dessinateur','ILLUSTRATEUR'=>'Illustrateur','TRADUCTEUR'=>'Traducteur'][$s]??($s?:'Non renseigné');}
}
