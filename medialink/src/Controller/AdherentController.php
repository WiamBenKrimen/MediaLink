<?php
declare(strict_types=1);
namespace App\Controller;

use App\Entity\{Utilisateur,Emprunt,Reservation};
use App\Exception\RegleMetierException;
use App\Service\{EmpruntService,ReservationService};
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADHERENT')]
final class AdherentController extends AbstractController
{
    public function __construct(private Connection $db,private EntityManagerInterface $em,private EmpruntService $emprunts,private ReservationService $reservations) {}
    #[Route('/mon-espace',name:'adherent_index',defaults:['onglet'=>'emprunts'],methods:['GET'])]
    #[Route('/mon-espace/{onglet}',name:'adherent_onglet',requirements:['onglet'=>'emprunts|reservations|historique|penalites|profil'],methods:['GET','POST'])]
    public function index(string $onglet,Request $request,\App\Service\LectureCirculation $lecture,\App\Service\HorlogeMetier $horloge): Response
    {
        $id=$this->getUser()->getId();$page=max(1,$request->query->getInt('page',1));
        $abonnement=$lecture->abonnement($id);
        $quota=(int)$this->db->fetchOne("SELECT COUNT(*) FROM emprunt WHERE utilisateur_id=? AND statut='EN_COURS'",[$id]);
        $q=mb_substr(trim($request->query->getString('q')),0,100);
        $profil=null;
        if($onglet==='profil'){
            $profil=$this->createFormBuilder($this->getUser(),['data_class'=>Utilisateur::class])
                ->add('nom',\Symfony\Component\Form\Extension\Core\Type\TextType::class,['label'=>'Nom'])
                ->add('prenom',\Symfony\Component\Form\Extension\Core\Type\TextType::class,['label'=>'Prénom'])
                ->add('telephone',\Symfony\Component\Form\Extension\Core\Type\TextType::class,['label'=>'Téléphone','required'=>false])
                ->add('enregistrer',\Symfony\Component\Form\Extension\Core\Type\SubmitType::class,['label'=>'Enregistrer mes coordonnées'])->getForm();
            $profil->handleRequest($request);
            if($profil->isSubmitted()&&$profil->isValid()){$this->em->flush();$this->addFlash('success','Vos coordonnées ont été enregistrées.');return $this->redirectToRoute('adherent_onglet',['onglet'=>'profil']);}
        }elseif($request->isMethod('POST')){throw $this->createAccessDeniedException();}
        $base=match($onglet) {
            'reservations'=>"SELECT r.*,o.titre,m.nom AS mediatheque,(SELECT MIN(e.url_couverture) FROM edition e WHERE e.oeuvre_id=o.id) AS couverture,(SELECT COUNT(*)+1 FROM reservation precedent WHERE precedent.oeuvre_id=r.oeuvre_id AND precedent.statut='EN_ATTENTE' AND (precedent.date_reservation<r.date_reservation OR (precedent.date_reservation=r.date_reservation AND precedent.id<r.id))) AS position FROM reservation r JOIN oeuvre o ON o.id=r.oeuvre_id JOIN mediatheque m ON m.id=r.mediatheque_retrait_id WHERE r.utilisateur_id=?",
            'penalites'=>"SELECT p.*,o.titre FROM penalite p JOIN emprunt t ON t.id=p.emprunt_id JOIN exemplaire x ON x.id=t.exemplaire_id JOIN edition e ON e.id=x.edition_id JOIN oeuvre o ON o.id=e.oeuvre_id WHERE t.utilisateur_id=?",
            'profil'=>null,
            default=>"SELECT t.*,o.titre,o.type_document,e.url_couverture AS couverture,x.code_barres,m.nom AS mediatheque,(SELECT GROUP_CONCAT(c.nom ORDER BY c.nom SEPARATOR ', ') FROM contribution co JOIN contributeur c ON c.id=co.contributeur_id WHERE co.oeuvre_id=o.id AND co.role_contributeur='AUTEUR') AS auteurs FROM emprunt t JOIN exemplaire x ON x.id=t.exemplaire_id JOIN edition e ON e.id=x.edition_id JOIN oeuvre o ON o.id=e.oeuvre_id JOIN mediatheque m ON m.id=x.mediatheque_id WHERE t.utilisateur_id=? AND t.statut".($onglet==='historique'?"<>'EN_COURS'":"='EN_COURS'"),
        };
        $params=[$id];
        if($onglet==='historique'&&$q!==''){$base.=' AND (o.titre LIKE ? OR x.code_barres LIKE ?)';$params[]='%'.$q.'%';$params[]='%'.$q.'%';}
        $total=$base?(int)$this->db->fetchOne('SELECT COUNT(*) FROM ('.$base.') lignes',$params):0;
        $pages=max(1,(int)ceil($total/15));$page=min($page,$pages);
        $lignes=$base?$this->db->fetchAllAssociative($base.' ORDER BY id DESC LIMIT 15 OFFSET '.(($page-1)*15),$params):[];
        if($onglet==='emprunts'){foreach($lignes as &$ligne){$ligne['refus']=$lecture->refusProlongation($ligne);}unset($ligne);}
        $impaye=$this->db->fetchOne('SELECT COALESCE(SUM(p.montant),0) FROM penalite p JOIN emprunt t ON t.id=p.emprunt_id WHERE t.utilisateur_id=? AND p.date_paiement IS NULL',[$id]);
        return $this->render('adherent/index.html.twig',['onglet'=>$onglet,'abonnement'=>$abonnement,'quota'=>$quota,'lignes'=>$lignes,'page'=>$page,'pages'=>$pages,'total'=>$total,'q'=>$q,'impaye'=>$impaye,'profil'=>$profil?->createView(),'maintenant'=>$horloge->sql()]);
    }

    #[Route('/mon-espace/reserver/{id}',name:'adherent_reserver',requirements:['id'=>'\d+'],methods:['POST'])]
    public function reserver(int $id,Request $request): Response
    {
        if(!$this->isCsrfTokenValid('reserver_'.$id,$request->request->getString('_token'))) { throw $this->createAccessDeniedException('Jeton CSRF invalide.'); }
        try {
            $this->reservations->reserver($this->getUser()->getId(),$id,$request->request->getInt('site'));
            $this->addFlash('success','Votre réservation a été enregistrée.');
        } catch(RegleMetierException $e) { $this->addFlash('danger',$e->getMessage()); }
        return $this->redirectToRoute('adherent_onglet',['onglet'=>'reservations']);
    }
    #[Route('/mon-espace/emprunts/{id}/prolonger',name:'adherent_prolonger',requirements:['id'=>'\d+'],methods:['POST'])]
    public function prolonger(int $id,Request $request): Response
    {
        $pret=$this->em->find(Emprunt::class,$id);
        if(!$pret){throw $this->createNotFoundException();}
        $this->denyAccessUnlessGranted('CONSULTER',$pret);
        if(!$this->isCsrfTokenValid('prolonger_'.$id,$request->request->getString('_token'))){throw $this->createAccessDeniedException();}
        try { $this->emprunts->prolonger($id,$this->getUser()->getId()); $this->addFlash('success','Votre emprunt a été prolongé.'); }
        catch(RegleMetierException $e){$this->addFlash('danger',$e->getMessage());}
        return $this->redirectToRoute('adherent_index');
    }
    #[Route('/mon-espace/reservations/{id}/annuler',name:'adherent_annuler',requirements:['id'=>'\d+'],methods:['POST'])]
    public function annuler(int $id,Request $request): Response
    {
        $reservation=$this->em->find(Reservation::class,$id);
        if(!$reservation){throw $this->createNotFoundException();}
        $this->denyAccessUnlessGranted('CONSULTER',$reservation);
        if(!$this->isCsrfTokenValid('annuler_'.$id,$request->request->getString('_token'))){throw $this->createAccessDeniedException();}
        try {$this->reservations->annuler($id,$this->getUser()->getId());$this->addFlash('success','Votre réservation a été annulée.');}
        catch(RegleMetierException $e){$this->addFlash('danger',$e->getMessage());}
        return $this->redirectToRoute('adherent_onglet',['onglet'=>'reservations']);
    }
}
