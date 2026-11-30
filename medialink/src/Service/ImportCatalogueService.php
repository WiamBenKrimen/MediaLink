<?php
declare(strict_types=1);
namespace App\Service;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use App\Exception\RegleMetierException;
final class ImportCatalogueService
{
    public function __construct(private Connection $db,private OpenLibraryService $openLibrary) {}
    public function importer(array $d):int
    {
        $isbn=$this->openLibrary->normaliser((string)($d['isbn']??''));
        $titre=trim((string)($d['titre']??''));
        $auteurs=trim((string)($d['auteurs']??''));
        $editeur=trim((string)($d['editeur']??''));
        $langue=trim((string)($d['langue']??''));
        $annee=$d['annee']??null;
        if($titre==='' || mb_strlen($titre)>255 || mb_strlen($auteurs)>2550 || mb_strlen($editeur)>255 || mb_strlen($langue)>30 || ($annee!==null && $annee!=='' && (!ctype_digit((string)$annee) || (int)$annee<1 || (int)$annee>9999))){throw new RegleMetierException('Métadonnées invalides. Vérifiez le titre et les longueurs des champs.');}
        $noms=array_values(array_unique(array_filter(array_map('trim',explode(';',$auteurs)))));
        if(count($noms)>10){throw new RegleMetierException('Dix auteurs maximum.');}
        foreach($noms as $nom){if(mb_strlen($nom)>255){throw new RegleMetierException('Nom d’auteur trop long.');}}
        try{return $this->db->transactional(function()use($isbn,$titre,$noms,$editeur,$langue,$annee){
            if($this->db->fetchOne('SELECT id FROM edition WHERE isbn=?',[$isbn])){throw new RegleMetierException('Doublon : cet ISBN existe déjà. Aucune donnée écrasée.');}
            $this->db->insert('oeuvre',['titre'=>$titre,'type_document'=>'LIVRE','archivee'=>0]);
            $oeuvre=(int)$this->db->lastInsertId();
            $this->db->insert('edition',['oeuvre_id'=>$oeuvre,'isbn'=>$isbn,'editeur'=>$editeur?:null,'annee_publication'=>$annee?(int)$annee:null,'langue'=>$langue?:null,'url_couverture'=>'https://covers.openlibrary.org/b/isbn/'.$isbn.'-M.jpg']);
            foreach($noms as $nom){
                $a=$this->db->fetchOne('SELECT id FROM contributeur WHERE nom=? ORDER BY id LIMIT 1',[$nom]);
                if(!$a){$this->db->insert('contributeur',['nom'=>$nom]);$a=$this->db->lastInsertId();}
                $this->db->insert('contribution',['oeuvre_id'=>$oeuvre,'contributeur_id'=>$a,'role_contributeur'=>'AUTEUR']);
            }
            return $oeuvre;
        });}catch(UniqueConstraintViolationException){throw new RegleMetierException('Doublon : cet ISBN vient d’être importé. Aucune donnée écrasée.');}
    }
}