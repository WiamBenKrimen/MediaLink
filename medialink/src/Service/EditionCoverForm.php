<?php
declare(strict_types=1);
namespace App\Service;
use App\Entity\Edition;
use Symfony\Component\Form\{FormBuilderInterface,FormEvent,FormEvents,FormError};
use Symfony\Component\Form\Extension\Core\Type\{ChoiceType,FileType};
use Symfony\Component\Validator\Constraints\Image;
final class EditionCoverForm
{
 public function __construct(private CoverStorage $storage,private OpenLibraryService $api) {}
 public function build(FormBuilderInterface $builder,Edition $edition):FormBuilderInterface
 {
  $original=$edition->getUrlCouverture();
  $builder->add('_coverMode',ChoiceType::class,['mapped'=>false,'label'=>'Mode de couverture','choices'=>['Conserver la couverture actuelle'=>'keep','Téléverser une image'=>'upload','Utiliser une URL externe'=>'url','Récupérer depuis Open Library (ISBN)'=>'openlibrary'],'data'=>'keep','attr'=>['data-cover-mode'=>'']]);
  $builder->add('_coverUpload',FileType::class,['mapped'=>false,'required'=>false,'label'=>'Image depuis votre ordinateur','help'=>'JPG, PNG ou WEBP · 5 Mo maximum. Utilisez une image dont vous avez les droits.','constraints'=>[new Image(maxSize:'5M',mimeTypes:['image/jpeg','image/png','image/webp'],extensions:['jpg','jpeg','png','webp'])],'attr'=>['accept'=>'image/jpeg,image/png,image/webp','data-cover-upload'=>'']]);
  $builder->addEventListener(FormEvents::PRE_SUBMIT,static function(FormEvent $event)use($original){$data=$event->getData();if(($data['_coverMode']??'keep')!=='url'){$data['urlCouverture']=$original;$event->setData($data);}});
  $builder->addEventListener(FormEvents::POST_SUBMIT,function(FormEvent $event)use($edition,$original){
   $form=$event->getForm();if(!$form->isValid())return;
   try{
    $mode=$form->get('_coverMode')->getData();
    if($mode==='upload'){$file=$form->get('_coverUpload')->getData();$edition->setUrlCouverture($file?$this->storage->store($file):$original);}
    elseif($mode==='openlibrary'){$isbn=$this->api->normaliser($edition->getIsbn()??'');$data=$this->api->rechercher([$isbn])[$isbn]??null;if(!$data)throw new \InvalidArgumentException('Aucune notice Open Library trouvée pour cet ISBN.');$edition->setUrlCouverture($data['couverture']);}
    elseif($mode==='url'&&!$edition->getUrlCouverture())throw new \InvalidArgumentException('Saisissez une URL HTTPS de couverture.');
   }catch(\Throwable $e){$edition->setUrlCouverture($original);$form->addError(new FormError($e instanceof \InvalidArgumentException||$e instanceof \App\Exception\RegleMetierException?$e->getMessage():'Impossible d’enregistrer cette image. Veuillez réessayer.'));}
  },-2048);
  return $builder;
 }
}
