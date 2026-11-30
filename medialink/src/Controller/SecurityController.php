<?php
declare(strict_types=1);
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class SecurityController extends AbstractController
{
    #[Route('/connexion', name:'app_login', methods:['GET','POST'])]
    public function connexion(AuthenticationUtils $auth): Response
    {
        if ($this->getUser()) { return $this->redirectToRoute('apres_connexion'); }
        return $this->render('security/login.html.twig',['erreur'=>$auth->getLastAuthenticationError(),'email'=>$auth->getLastUsername()]);
    }
    #[Route('/apres-connexion',name:'apres_connexion',methods:['GET'])]
    public function redirection(): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
        return $this->redirectToRoute($this->isGranted('ROLE_BIBLIOTHECAIRE')?'admin':'adherent_index');
    }
    #[Route('/deconnexion',name:'app_logout',methods:['POST'])]
    public function deconnexion(): never { throw new \LogicException('Interception par Symfony Security.'); }
}
