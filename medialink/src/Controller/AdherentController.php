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
    #[Route('/mon-espace/{onglet}',name:'adherent_onglet',requirements:['onglet'=>'emprunts|reservations|historique|penalites|abonnement|profil'],methods:['GET','POST'])]
    public function index(string $onglet,Request $request,\App\Repository\EspaceAdherentRepository $espace,\Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface $hasher,#[\Symfony\Component\DependencyInjection\Attribute\Autowire(service:'limiter.changement_mot_de_passe')] \Symfony\Component\RateLimiter\RateLimiterFactory $limiteur): Response
    {
        $profil=null;$motDePasse=null;
        if($request->request->has('form') && $request->request->has('changement_mot_de_passe')){throw new \Symfony\Component\HttpKernel\Exception\BadRequestHttpException('Soumettez un seul formulaire à la fois.');}
        if($onglet==='profil'){
            $profil=$this->createFormBuilder($this->getUser(),['data_class'=>Utilisateur::class])
                ->add('nom',\Symfony\Component\Form\Extension\Core\Type\TextType::class,['label'=>'Nom'])
                ->add('prenom',\Symfony\Component\Form\Extension\Core\Type\TextType::class,['label'=>'Prénom'])
                ->add('telephone',\Symfony\Component\Form\Extension\Core\Type\TextType::class,['label'=>'Téléphone','required'=>false])
                ->add('enregistrer',\Symfony\Component\Form\Extension\Core\Type\SubmitType::class,['label'=>'Enregistrer mes coordonnées'])->getForm();
            $motDePasse=$this->createForm(\App\Form\ChangementMotDePasseType::class);
            $profil->handleRequest($request);
            $motDePasse->handleRequest($request);
            if($profil->isSubmitted()&&$profil->isValid()){
                $this->em->flush();$this->addFlash('success','Vos coordonnées ont été enregistrées.');
                return $this->redirectToRoute('adherent_onglet',['onglet'=>'profil']);
            }
            if($motDePasse->isSubmitted()){
                if(!$limiteur->create('adherent_'.$this->getUser()->getId())->consume()->isAccepted()){
                    $motDePasse->addError(new \Symfony\Component\Form\FormError('Trop de tentatives. Réessayez dans quinze minutes.'));
                }
                if($motDePasse->isValid()){
                    $donnees=$motDePasse->getData();
                    $this->getUser()->setMotDePasse($hasher->hashPassword($this->getUser(),$donnees['nouveau']));
                    $this->em->flush();
                    $request->getSession()->migrate(true);
                    $this->addFlash('success','Votre mot de passe a été modifié.');
                    return $this->redirectToRoute('adherent_onglet',['onglet'=>'profil']);
                }
            }
        }elseif($request->isMethod('POST')){throw $this->createAccessDeniedException();}
        $vue=$espace->vue($this->getUser()->getId(),$onglet,mb_substr(trim($request->query->getString('q')),0,100),$request->query->getInt('page',1));
        return $this->render('adherent/index.html.twig',$vue+['profil'=>$profil?->createView(),'motDePasse'=>$motDePasse?->createView()]);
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
