<?php
declare(strict_types=1);
namespace App\Repository;
use Doctrine\DBAL\Connection;

final class CatalogueRepository
{
    public function __construct(private Connection $connexion) {}

    public function rechercher(array $f): array
    {
        $conditions = ['o.archivee = 0'];
        $parametres = [];
        if ($f['q'] !== '') {
            $conditions[] = "(o.titre LIKE :q OR EXISTS (SELECT 1 FROM edition e WHERE e.oeuvre_id=o.id AND e.isbn LIKE :q) OR EXISTS (SELECT 1 FROM contribution c JOIN contributeur a ON a.id=c.contributeur_id WHERE c.oeuvre_id=o.id AND a.nom LIKE :q))";
            $parametres['q'] = '%'.$f['q'].'%';
        }
        if ($f['type'] !== '') {
            $conditions[] = 'o.type_document=:type';
            $parametres['type'] = $f['type'];
        }
        if (($f['auteur'] ?? 0) > 0) {
            $conditions[] = 'EXISTS (SELECT 1 FROM contribution ca WHERE ca.oeuvre_id=o.id AND ca.contributeur_id=:auteur)';
            $parametres['auteur'] = $f['auteur'];
        }
        $sousConditions = ['e.oeuvre_id=o.id'];
        foreach (['site' => 'x.mediatheque_id', 'statut' => 'x.statut', 'langue' => 'e.langue'] as $cle => $colonne) {
            if ($f[$cle] !== '' && $f[$cle] !== 0) {
                $sousConditions[] = $colonne.'=:'.$cle;
                $parametres[$cle] = $f[$cle];
            }
        }
        // A copy can be lent only when it is both available and in good condition.
        if ($f['statut'] === 'DISPONIBLE') {
            $sousConditions[] = "x.etat_physique='BON'";
        }
        if (count($sousConditions) > 1) {
            $conditions[] = 'EXISTS (SELECT 1 FROM edition e JOIN exemplaire x ON x.edition_id=e.id WHERE '.implode(' AND ', $sousConditions).')';
        }
        $where = implode(' AND ', $conditions);
        $total = (int) $this->connexion->fetchOne('SELECT COUNT(*) FROM oeuvre o WHERE '.$where, $parametres);
        $pages = max(1, (int) ceil($total / $f['taille']));
        $page = min($pages, $f['page']);
        $tris = ['recent'=>'acquisition DESC, o.id DESC','titre'=>'o.titre ASC','titre_desc'=>'o.titre DESC','annee'=>'annee DESC, o.id DESC','populaire'=>'popularite DESC, o.id DESC'];
        // Reuse the bound site parameter for the local availability projection.
        $siteDisponibilite = $f['site'] > 0 ? ' AND x.mediatheque_id=:site' : '';
        $sql = "SELECT o.*,
            (SELECT MAX(x.date_acquisition) FROM exemplaire x JOIN edition e ON e.id=x.edition_id WHERE e.oeuvre_id=o.id) acquisition,
            ref.url_couverture couverture,
            ref.annee_publication annee,
            ref.editeur editeur,
            (SELECT GROUP_CONCAT(DISTINCT a.nom ORDER BY a.nom SEPARATOR ', ') FROM contribution c JOIN contributeur a ON a.id=c.contributeur_id WHERE c.oeuvre_id=o.id AND c.role_contributeur IN ('AUTEUR','REALISATEUR','SCENARISTE','DESSINATEUR')) auteurs,
            (SELECT COUNT(*) FROM exemplaire x JOIN edition e ON e.id=x.edition_id WHERE e.oeuvre_id=o.id AND x.statut='DISPONIBLE' AND x.etat_physique='BON'{$siteDisponibilite}) disponibles,
            (SELECT COUNT(*) FROM emprunt p JOIN exemplaire x ON x.id=p.exemplaire_id JOIN edition e ON e.id=x.edition_id WHERE e.oeuvre_id=o.id) popularite
            FROM oeuvre o LEFT JOIN edition ref ON ref.id=(SELECT er.id FROM edition er WHERE er.oeuvre_id=o.id ORDER BY er.id LIMIT 1) WHERE ".$where.' ORDER BY '.$tris[$f['tri']].' LIMIT '.$f['taille'].' OFFSET '.(($page-1)*$f['taille']);
        return ['documents'=>$this->connexion->fetchAllAssociative($sql,$parametres),'total'=>$total,'page'=>$page,'pages'=>$pages];
    }
    public function auteurs(): array
    {
        return $this->connexion->fetchAllAssociative('SELECT DISTINCT a.id,a.nom FROM contributeur a JOIN contribution c ON c.contributeur_id=a.id JOIN oeuvre o ON o.id=c.oeuvre_id WHERE o.archivee=0 ORDER BY a.nom');
    }
    public function mediatheques(): array
    {
        return $this->connexion->fetchAllAssociative('SELECT id,nom,adresse FROM mediatheque ORDER BY nom');
    }
    public function langues(): array
    {
        return $this->connexion->fetchFirstColumn("SELECT DISTINCT e.langue FROM edition e JOIN oeuvre o ON o.id=e.oeuvre_id WHERE o.archivee=0 AND e.langue IS NOT NULL AND e.langue<>'' ORDER BY e.langue");
    }
    public function detail(int $id, bool $inclureArchives=false): ?array
    {
        $o=$this->connexion->fetchAssociative('SELECT * FROM oeuvre WHERE id=?'.($inclureArchives?'':' AND archivee=0'),[$id]);
        if (!$o) { return null; }
        $o['editions']=$this->connexion->fetchAllAssociative('SELECT * FROM edition WHERE oeuvre_id=? ORDER BY id',[$id]);
        $o['contributions']=$this->connexion->fetchAllAssociative('SELECT a.nom,c.role_contributeur FROM contribution c JOIN contributeur a ON a.id=c.contributeur_id WHERE c.oeuvre_id=? ORDER BY c.id',[$id]);
        $o['exemplaires']=$this->connexion->fetchAllAssociative('SELECT x.code_barres,x.statut,m.nom mediatheque,e.editeur,e.annee_publication FROM exemplaire x JOIN edition e ON e.id=x.edition_id JOIN mediatheque m ON m.id=x.mediatheque_id WHERE e.oeuvre_id=? ORDER BY m.nom,x.code_barres',[$id]);
        return $o;
    }

    /** Nombre d'œuvres non archivées, regroupé par type documentaire. */
    public function compterCollections(): array
    {
        return $this->connexion->fetchAllKeyValue('SELECT type_document, COUNT(*) FROM oeuvre WHERE archivee = 0 GROUP BY type_document');
    }

    /** Une œuvre est comptée une seule fois par site, quel que soit son nombre d'exemplaires. */
    public function mediathequesAvecComptages(): array
    {
        return $this->connexion->fetchAllAssociative('SELECT m.id, m.nom, m.adresse, COUNT(DISTINCT o.id) AS nombre_documents FROM mediatheque m LEFT JOIN exemplaire x ON x.mediatheque_id = m.id LEFT JOIN edition e ON e.id = x.edition_id LEFT JOIN oeuvre o ON o.id = e.oeuvre_id AND o.archivee = 0 GROUP BY m.id, m.nom, m.adresse ORDER BY m.nom');
    }
}
