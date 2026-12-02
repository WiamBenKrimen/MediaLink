<?php
declare(strict_types=1);
namespace App\Controller;
use App\Service\CoverStorage;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\{BinaryFileResponse,Response};
final class CatalogueCoverController extends AbstractController
{
 #[Route('/images/covers/{filename}',name:'catalogue_cover',requirements:['filename'=>'[a-f0-9]{64}\.(?:jpg|png|webp)'],methods:['GET','HEAD'])]
 public function image(string $filename,CoverStorage $storage):Response
 {
  $path=$storage->path($filename);if(!$path)throw $this->createNotFoundException();
  $mime=['jpg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'][pathinfo($filename,PATHINFO_EXTENSION)];
  return (new BinaryFileResponse($path,200,['Content-Type'=>$mime,'X-Content-Type-Options'=>'nosniff','Content-Security-Policy'=>"default-src 'none'; sandbox"]))->setPublic()->setMaxAge(86400);
 }
}
