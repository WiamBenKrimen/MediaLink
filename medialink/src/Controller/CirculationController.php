<?php
declare(strict_types=1);
namespace App\Controller;
use App\Service\{LectureCirculation,EmpruntService,HorlogeMetier};
use App\Exception\RegleMetierException;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
#[IsGranted('ROLE_BIBLIOTHECAIRE')]
final class CirculationController extends AbstractController
{
    #[Route('/gestion/nouvel-emprunt',name:'gestion_nouvel_emprunt',methods:['GET','POST'])]
    public function emprunt(Request $request,Connection $db,LectureCirculation $lecture,EmpruntService $service):Response
    {
        $uid=$request->getMethod()==='POST'?$request->request->getInt('utilisateur'):$request->query->getInt('utilisateur');
        $xid=$request->getMethod()==='POST'?$request->request->getInt('exemplaire'):$request->query->getInt('exemplaire');
        if($request->isMethod('POST')){
            if(!$this->isCsrfTokenValid('nouvel_emprunt',$request->request->getString('_token'))){throw $this->createAccessDeniedException();}
            try{$service->emprunter($uid,$xid);$this->addFlash('success','L’emprunt a été enregistré.');return $this->redirectToRoute('gestion_emprunts');}
            catch(RegleMetierException $e){$this->addFlash('danger',$e->getMessage());}
        }
        $q=mb_substr(trim($request->query->getString('q')),0,100);
        $code=mb_substr(trim($request->query->getString('code')),0,100);
        $users=$q!==''?$db->fetchAllAssociative("SELECT id,prenom,nom,email FROM utilisateur WHERE actif=1 AND JSON_CONTAINS(roles,'\"ROLE_ADHERENT\"') AND (nom LIKE ? OR prenom LIKE ? OR email LIKE ?) ORDER BY nom LIMIT 20",['%'.$q.'%','%'.$q.'%','%'.$q.'%']):[];
        $copies=$code!==''?$db->fetchAllAssociative('SELECT x.id,x.code_barres,o.titre,m.nom AS site,x.statut FROM exemplaire x JOIN edition e ON e.id=x.edition_id JOIN oeuvre o ON o.id=e.oeuvre_id JOIN mediatheque m ON m.id=x.mediatheque_id WHERE x.code_barres LIKE ? OR o.titre LIKE ? ORDER BY x.code_barres LIMIT 20',['%'.$code.'%','%'.$code.'%']):[];
        return $this->render('gestion/emprunt.html.twig',['titre'=>'Nouvel emprunt','q'=>$q,'code'=>$code,'utilisateur'=>$uid,'exemplaire'=>$xid,'users'=>$users,'copies'=>$copies,'apercu'=>$lecture->apercu($uid,$xid)]);
    }
    #[Route('/gestion/retours',name:'gestion_retours',methods:['GET'])]
    public function retour(Request $request,Connection $db,HorlogeMetier $horloge):Response
    {
        $code=mb_substr(trim($request->query->getString('code')),0,100);
        $pret=$code!==''?$db->fetchAssociative("SELECT p.*,x.code_barres,x.etat_physique,x.prix_remplacement,o.titre,e.url_couverture,CONCAT(u.prenom,' ',u.nom) AS adherent,(SELECT COUNT(*) FROM reservation r WHERE r.oeuvre_id=o.id AND r.statut='EN_ATTENTE') AS attente FROM emprunt p JOIN utilisateur u ON u.id=p.utilisateur_id JOIN exemplaire x ON x.id=p.exemplaire_id JOIN edition e ON e.id=x.edition_id JOIN oeuvre o ON o.id=e.oeuvre_id WHERE p.statut='EN_COURS' AND x.code_barres=?",[$code]):false;
        $jours=$pret?max(0,(int)(new \DateTimeImmutable($pret['date_retour_prevue']))->setTime(0,0)->diff($horloge->maintenant()->setTime(0,0))->format('%r%a')):0;
        return $this->render('gestion/retour.html.twig',['titre'=>'Enregistrer un retour','code'=>$code,'pret'=>$pret,'jours'=>$jours,'retard'=>$jours*(int)($_ENV['TARIF_RETARD_CENTIMES']??200)/100]);
    }
}