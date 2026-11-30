<?php
declare(strict_types=1);
namespace App\Controller;

use App\Exception\RegleMetierException;
use App\Service\{EmpruntService,ReservationService,TransfertService,PenaliteService,AbonnementService};
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\{ChoiceType,DateType,SubmitType};
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_BIBLIOTHECAIRE')]
final class GestionController extends AbstractController
{
    public function __construct(private Connection $db,private EmpruntService $emprunts,private ReservationService $reservations,private TransfertService $transferts,private PenaliteService $penalites,private AbonnementService $abonnements) {}
    #[Route('/gestion/emprunts',name:'gestion_emprunts',defaults:['rubrique'=>'emprunts'],methods:['GET','POST'])]
    #[Route('/gestion/reservations',name:'gestion_reservations',defaults:['rubrique'=>'reservations'],methods:['GET','POST'])]
    #[Route('/gestion/transferts',name:'gestion_transferts',defaults:['rubrique'=>'transferts'],methods:['GET','POST'])]
    #[Route('/gestion/penalites',name:'gestion_penalites',defaults:['rubrique'=>'penalites'],methods:['GET'])]
    #[Route('/gestion/abonnements',name:'gestion_abonnements',defaults:['rubrique'=>'abonnements'],methods:['GET','POST'])]
    public function index(string $rubrique,Request $request): Response
    {
        $titres=['emprunts'=>'Emprunts et retours','reservations'=>'Réservations','transferts'=>'Transferts','penalites'=>'Pénalités','abonnements'=>'Abonnements'];
        $formulaire=null;
        if($rubrique!=='penalites') {
            $constructeur=$this->createFormBuilder();
            if(in_array($rubrique,['emprunts','reservations','abonnements'],true)) {
                $choix=$this->db->fetchAllKeyValue("SELECT CONCAT(prenom,' ',nom,' — ',email,' (#',id,')'),id FROM utilisateur WHERE actif=1 AND JSON_CONTAINS(roles,'\"ROLE_ADHERENT\"') ORDER BY nom,prenom");
                $constructeur->add('utilisateur',ChoiceType::class,['label'=>'Adhérent','choices'=>$choix,'placeholder'=>'Choisir un adhérent']);
            }
            if(in_array($rubrique,['emprunts','transferts'],true)) {
                $choix=$this->db->fetchAllKeyValue("SELECT CONCAT(x.code_barres,' — ',o.titre,' · ',m.nom,' · ',x.statut),x.id FROM exemplaire x JOIN edition e ON e.id=x.edition_id JOIN oeuvre o ON o.id=e.oeuvre_id JOIN mediatheque m ON m.id=x.mediatheque_id WHERE o.archivee=0 ORDER BY o.titre,x.code_barres");
                $constructeur->add('exemplaire',ChoiceType::class,['label'=>'Exemplaire / code-barres','choices'=>$choix,'placeholder'=>'Choisir un exemplaire']);
            }
            if($rubrique==='reservations') {
                $constructeur->add('oeuvre',ChoiceType::class,['label'=>'Œuvre','choices'=>$this->db->fetchAllKeyValue("SELECT CONCAT(titre,' (#',id,')'),id FROM oeuvre WHERE archivee=0 ORDER BY titre"),'placeholder'=>'Choisir une œuvre']);
            }
            if(in_array($rubrique,['reservations','transferts'],true)) {
                $constructeur->add('site',ChoiceType::class,['label'=>$rubrique==='reservations'?'Médiathèque de retrait':'Médiathèque d’arrivée','choices'=>$this->db->fetchAllKeyValue('SELECT nom,id FROM mediatheque ORDER BY nom')]);
            }
            if($rubrique==='abonnements') {
                $constructeur->add('formule',ChoiceType::class,['label'=>'Formule','choices'=>$this->db->fetchAllKeyValue('SELECT nom,id FROM formule_abonnement ORDER BY nom')])->add('debut',DateType::class,['label'=>'Date de début','widget'=>'single_text','input'=>'string'])->add('fin',DateType::class,['label'=>'Date de fin','widget'=>'single_text','input'=>'string']);
            }
            $formulaire=$constructeur->add('valider',SubmitType::class,['label'=>'Valider'])->getForm();
            $formulaire->handleRequest($request);
            if($formulaire->isSubmitted()&&$formulaire->isValid()) {
                $d=$formulaire->getData();
                try {
                    match($rubrique) {
                        'emprunts'=>$this->emprunts->emprunter((int)$d['utilisateur'],(int)$d['exemplaire']),
                        'reservations'=>$this->reservations->reserver((int)$d['utilisateur'],(int)$d['oeuvre'],(int)$d['site']),
                        'transferts'=>$this->transferts->demander((int)$d['exemplaire'],(int)$d['site']),
                        'abonnements'=>$this->abonnements->enregistrer((int)$d['utilisateur'],(int)$d['formule'],$d['debut'],$d['fin']),
                    };
                    $this->addFlash('success','L’opération a été enregistrée.');
                    return $this->redirectToRoute('gestion_'.$rubrique);
                } catch(RegleMetierException $e) { $this->addFlash('danger',$e->getMessage()); }
            }
        }
        $q=mb_substr(trim($request->query->getString('q')),0,150);
        $page=max(1,$request->query->getInt('page',1));
        [$base,$colonnes]=$this->requete($rubrique);
        $filtre=$q===''?'':' WHERE ('.implode(' LIKE :q OR ',$colonnes).' LIKE :q)';
        $parametres=$q===''?[]:['q'=>'%'.$q.'%'];
        $total=(int)$this->db->fetchOne('SELECT COUNT(*) FROM ('.$base.$filtre.') donnees',$parametres);
        $pages=max(1,(int)ceil($total/25));$page=min($page,$pages);
        $lignes=$this->db->fetchAllAssociative($base.$filtre.' ORDER BY t.id DESC LIMIT 25 OFFSET '.(($page-1)*25),$parametres);
        return $this->render('gestion/index.html.twig',['rubrique'=>$rubrique,'titre'=>$titres[$rubrique],'formulaire'=>$formulaire?->createView(),'lignes'=>$lignes,'page'=>$page,'pages'=>$pages,'total'=>$total,'q'=>$q]);
    }
    private function requete(string $rubrique): array
    {
        return match($rubrique) {
            'emprunts'=>["SELECT t.*,o.titre,x.code_barres,CONCAT(u.prenom,' ',u.nom) AS adherent FROM emprunt t JOIN utilisateur u ON u.id=t.utilisateur_id JOIN exemplaire x ON x.id=t.exemplaire_id JOIN edition e ON e.id=x.edition_id JOIN oeuvre o ON o.id=e.oeuvre_id",['o.titre','x.code_barres','u.nom','u.email','t.statut']],
            'reservations'=>["SELECT t.*,o.titre,m.nom AS site,(SELECT COUNT(*)+1 FROM reservation r WHERE r.oeuvre_id=t.oeuvre_id AND r.statut='EN_ATTENTE' AND (r.date_reservation<t.date_reservation OR (r.date_reservation=t.date_reservation AND r.id<t.id))) AS position,CONCAT(u.prenom,' ',u.nom) AS adherent FROM reservation t JOIN utilisateur u ON u.id=t.utilisateur_id JOIN oeuvre o ON o.id=t.oeuvre_id JOIN mediatheque m ON m.id=t.mediatheque_retrait_id",['o.titre','u.nom','u.email','t.statut']],
            'transferts'=>["SELECT t.*,o.titre,x.code_barres,d.nom AS depart,a.nom AS arrivee FROM transfert t JOIN exemplaire x ON x.id=t.exemplaire_id JOIN edition e ON e.id=x.edition_id JOIN oeuvre o ON o.id=e.oeuvre_id JOIN mediatheque d ON d.id=t.mediatheque_depart_id JOIN mediatheque a ON a.id=t.mediatheque_arrivee_id",['o.titre','x.code_barres','t.statut']],
            'penalites'=>["SELECT t.*,o.titre,CONCAT(u.prenom,' ',u.nom) AS adherent FROM penalite t JOIN emprunt p ON p.id=t.emprunt_id JOIN utilisateur u ON u.id=p.utilisateur_id JOIN exemplaire x ON x.id=p.exemplaire_id JOIN edition e ON e.id=x.edition_id JOIN oeuvre o ON o.id=e.oeuvre_id",['o.titre','u.nom','t.type_penalite']],
            'abonnements'=>["SELECT t.*,f.nom AS formule, f.max_emprunts,f.duree_pret_jours,CONCAT(u.prenom,' ',u.nom) AS adherent FROM abonnement t JOIN utilisateur u ON u.id=t.utilisateur_id JOIN formule_abonnement f ON f.id=t.formule_id",['f.nom','u.nom','u.email']],
        };
    }
    #[Route('/gestion/{type}/{id}/{action}',name:'gestion_action',requirements:['type'=>'emprunts|reservations|transferts|penalites','id'=>'\d+','action'=>'retour|prolonger|annuler|envoyer|recevoir|payer'],methods:['POST'])]
    public function action(string $type,int $id,string $action,Request $request): Response
    {
        if(!$this->isCsrfTokenValid('operation_'.$type.'_'.$id,$request->request->getString('_token'))) { throw $this->createAccessDeniedException('Jeton CSRF invalide.'); }
        try {
            match($type.':'.$action) {
                'emprunts:retour'=>$this->emprunts->retourner($id,$request->request->getString('etat','BON'),$request->request->getString('montant','0'),$request->request->getString('justification')),
                'emprunts:prolonger'=>$this->emprunts->prolonger($id),
                'reservations:annuler'=>$this->reservations->annuler($id),
                'transferts:envoyer'=>$this->transferts->envoyer($id),
                'transferts:recevoir'=>$this->transferts->recevoir($id),
                'transferts:annuler'=>$this->transferts->annuler($id),
                'penalites:payer'=>$this->penalites->payer($id),
                default=>throw new RegleMetierException('Cette action n’est pas autorisée.'),
            };
            $this->addFlash('success','L’opération a été enregistrée.');
        } catch(RegleMetierException $e) { $this->addFlash('danger',$e->getMessage()); }
        return $this->redirectToRoute('gestion_'.$type);
    }
}
