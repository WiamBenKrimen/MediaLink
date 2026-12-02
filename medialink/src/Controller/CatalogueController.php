<?php
declare(strict_types=1);
namespace App\Controller;
use App\Repository\CatalogueRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CatalogueController extends AbstractController
{
    #[Route('/', name:'accueil', methods:['GET'])]
    public function accueil(CatalogueRepository $catalogue, \Symfony\Component\Routing\RouterInterface $routeur): Response
    {
        $f=['q'=>'','type'=>'','site'=>0,'statut'=>'','langue'=>'','tri'=>'recent','page'=>1,'taille'=>5];
        $nouveautes=$catalogue->rechercher($f);
        $f['tri']='populaire';
        $populaires=array_filter($catalogue->rechercher($f)['documents'],fn(array $d)=>(int)$d['popularite']>0);
        // Les liens de compte ne sont affichés que si leurs vraies routes existent.
        $liensCompte = [];
        foreach (['connexion' => ['app_login', 'connexion', 'app_connexion'], 'espace' => ['adherent_index', 'mon_espace', 'app_adherent'], 'administration' => ['admin', 'admin_dashboard']] as $type => $noms) {
            foreach ($noms as $nom) {
                if ($routeur->getRouteCollection()->get($nom) !== null) {
                    $liensCompte[$type] = $routeur->generate($nom);
                    break;
                }
            }
        }
        return $this->render('accueil/index.html.twig', [
            'nouveautes' => $nouveautes['documents'],
            'populaires' => $populaires,
            'mediatheques' => $catalogue->mediathequesAvecComptages(),
            'collections' => $catalogue->compterCollections(),
            'liensCompte' => $liensCompte,
        ]);
    }
    #[Route('/catalogue', name:'catalogue', methods:['GET'])]
    public function index(Request $requete, CatalogueRepository $catalogue): Response
    {
        $q=$requete->query;
        $choix=static function(string $cle,array $valeurs,string $defaut='') use($q): string {
            $valeur=$q->getString($cle,$defaut);
            return in_array($valeur,$valeurs,true)?$valeur:$defaut;
        };
        $taille=$q->getInt('taille',15);
        $f=['q'=>mb_substr(trim($q->getString('q')),0,200),
            'type'=>$choix('type',['LIVRE','BD','DVD']),
            'statut'=>$choix('statut',['DISPONIBLE','EMPRUNTE','RESERVE']),
            'site'=>max(0,$q->getInt('site')),
            'auteur'=>max(0,$q->getInt('auteur')),
            'langue'=>mb_substr($q->getString('langue'),0,30),
            'tri'=>$choix('tri',['recent','titre','titre_desc','annee','populaire'],'recent'),
            'taille'=>in_array($taille,[15,30,50],true)?$taille:15,
            'page'=>max(1,$q->getInt('page',1)),
            'vue'=>$choix('vue',['grille','liste'],'grille')];
        return $this->render('catalogue/index.html.twig',$catalogue->rechercher($f)+['filtres'=>$f,'mediatheques'=>$catalogue->mediatheques(),'langues'=>$catalogue->langues(),'auteurs'=>$catalogue->auteurs()]);
    }
    #[Route('/catalogue/{id}',name:'catalogue_detail',requirements:['id'=>'\d+'],methods:['GET'])]
    public function detail(int $id,CatalogueRepository $catalogue,\Doctrine\DBAL\Connection $db): Response
    {
        $o=$catalogue->detail($id);
        if($o===null && ($user=$this->getUser()) instanceof \App\Entity\Utilisateur) {
            $historique=$this->isGranted('ROLE_BIBLIOTHECAIRE') || $this->isGranted('ROLE_ADMIN') || $db->fetchOne('SELECT EXISTS(SELECT 1 FROM reservation WHERE oeuvre_id=? AND utilisateur_id=?) OR EXISTS(SELECT 1 FROM emprunt p JOIN exemplaire x ON x.id=p.exemplaire_id JOIN edition e ON e.id=x.edition_id WHERE e.oeuvre_id=? AND p.utilisateur_id=?)',[$id,$user->getId(),$id,$user->getId()]);
            if($historique)$o=$catalogue->detail($id,true);
        }
        if ($o===null) { throw $this->createNotFoundException('Ce document est introuvable.'); }
        return $this->render('catalogue/detail.html.twig',['oeuvre'=>$o,'mediatheques'=>$catalogue->mediatheques()]);
    }
}