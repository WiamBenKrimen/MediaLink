<?php
declare(strict_types=1);
namespace App\Controller\Admin;
use App\Service\OpenLibraryService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
#[IsGranted('ROLE_BIBLIOTHECAIRE')]
final class CatalogueCoverLookupController extends AbstractController
{
 #[Route('/admin/catalogue/cover/openlibrary',name:'admin_catalogue_cover_lookup',methods:['GET'])]
 public function lookup(Request $request,OpenLibraryService $api):JsonResponse {try{$isbn=$api->normaliser($request->query->getString('isbn'));$d=$api->rechercher([$isbn])[$isbn]??null;if(!$d)return $this->json(['error'=>'Aucune notice disponible pour cet ISBN.'],404);return $this->json(['cover'=>$d['couverture']]);}catch(\App\Exception\RegleMetierException $e){return $this->json(['error'=>$e->getMessage()],422);}}
}
