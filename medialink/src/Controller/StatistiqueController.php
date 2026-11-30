<?php
declare(strict_types=1);
namespace App\Controller;
use App\Repository\StatistiqueRepository;
use App\Service\HorlogeMetier;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
#[IsGranted('ROLE_BIBLIOTHECAIRE')]
final class StatistiqueController extends AbstractController
{
    #[Route('/gestion/statistiques',name:'gestion_statistiques',methods:['GET'])]
    public function index(Request $request,StatistiqueRepository $stats,HorlogeMetier $horloge):Response
    {
        $fin=$request->query->getString('fin',$horloge->maintenant()->format('Y-m-d'));
        $debut=$request->query->getString('debut',$horloge->maintenant()->format('Y-01-01'));
        try {$donnees=$stats->periode($debut,$fin);}
        catch(\InvalidArgumentException $e){$this->addFlash('danger',$e->getMessage());return $this->redirectToRoute('gestion_statistiques');}
        return $this->render('gestion/statistiques.html.twig',['titre'=>'Statistiques','indicateurs'=>$stats->indicateurs(),'donnees'=>$donnees,'debut'=>$debut,'fin'=>$fin]);
    }
}
