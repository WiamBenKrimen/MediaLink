<?php
declare(strict_types=1);
namespace App\Controller\Admin;
use App\Entity\Oeuvre;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\{Request,Response};
#[IsGranted('ROLE_BIBLIOTHECAIRE')]
final class CatalogueArchiveController extends AbstractController
{
 #[Route('/admin/catalogue/oeuvre/{id}/archiver',name:'admin_catalogue_archive',requirements:['id'=>'\d+'],methods:['POST'])]
 public function archive(Oeuvre $oeuvre,Request $request,EntityManagerInterface $em):Response
 {
  if(!$this->isCsrfTokenValid('catalogue_archive_'.$oeuvre->getId(),$request->request->getString('_token')))throw $this->createAccessDeniedException('Jeton CSRF invalide.');
  $oeuvre->setArchivee(true);$em->flush();$this->addFlash('success','L’œuvre a été archivée ; ses éditions, exemplaires et historiques sont conservés.');return $this->redirectToRoute('admin_oeuvre_index');
 }
}
