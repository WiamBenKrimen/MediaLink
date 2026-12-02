<?php
declare(strict_types=1);
namespace App\Service;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
final class CoverStorage
{
 public function __construct(#[Autowire('%kernel.project_dir%/var/covers')] private string $directory) {}
 public function store(UploadedFile $file): string
 {
  if(!$file->isValid() || $file->getSize()>5000000)throw new \InvalidArgumentException('Image limitée à 5 Mo.');
  if(!in_array(strtolower($file->getClientOriginalExtension()),['jpg','jpeg','png','webp'],true))throw new \InvalidArgumentException('Formats autorisés : JPG, PNG et WEBP.');
  $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($file->getPathname());$types=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
  $image=@getimagesize($file->getPathname());
  if(!isset($types[$mime]) || !$image || $image['mime']!==$mime || $image[0]<1 || $image[1]<1 || $image[0]*$image[1]>40000000)throw new \InvalidArgumentException('Le contenu du fichier n’est pas une image valide ou ses dimensions sont trop grandes.');
  $name=hash_file('sha256',$file->getPathname()).'.'.$types[$mime];
  if(!is_dir($this->directory) && !mkdir($this->directory,0750,true) && !is_dir($this->directory))throw new \RuntimeException('Le stockage des couvertures est indisponible.');
  if(!is_file($this->directory.'/'.$name)){$file->move($this->directory,$name);chmod($this->directory.'/'.$name,0640);}
  return '/images/covers/'.$name;
 }
 public function path(string $name): ?string
 {
  if(!preg_match('/^[a-f0-9]{64}\.(jpg|png|webp)$/D',$name))return null;
  $path=$this->directory.'/'.$name;return is_file($path)?$path:null;
 }
}
