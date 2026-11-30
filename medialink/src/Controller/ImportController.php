<?php
declare(strict_types=1);
namespace App\Controller;
use App\Service\{OpenLibraryService,ImportCatalogueService};
use App\Exception\RegleMetierException;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Form\Extension\Core\Type\{TextType,IntegerType,SubmitType};
use Symfony\Component\Validator\Constraints\{NotBlank,Length,Range};
#[IsGranted('ROLE_BIBLIOTHECAIRE')]
final class ImportController extends AbstractController
{
    #[Route('/gestion/import-isbn',name:'gestion_import',methods:['GET','POST'])]
    public function index(Request $request,OpenLibraryService $api,ImportCatalogueService $import,Connection $db):Response
    {
        $session=$request->getSession();
        $rapport=[];$isbn=$request->request->getString('isbn');$liste=$request->request->getString('liste');
        $mode=$request->query->getString('mode')==='lot'?'lot':'isbn';
        if($request->isMethod('POST') && in_array($request->request->getString('action'),['rechercher','lot'],true)){
            if(!$this->isCsrfTokenValid('import_recherche',$request->request->getString('_token'))){throw $this->createAccessDeniedException();}
            try{
                if($request->request->getString('action')==='rechercher'){
                    $session->remove('import_preview');
                    $normal=$api->normaliser($isbn);
                    if($db->fetchOne('SELECT id FROM edition WHERE isbn=?',[$normal])){throw new RegleMetierException('Doublon : cet ISBN existe déjà.');}
                    $data=$api->rechercher([$normal])[$normal]??null;
                    if(!$data){throw new RegleMetierException('Aucune notice exploitable pour cet ISBN.');}
                    $session->set('import_preview',$data);
                }else{
                    $mode='lot';
                    $fichier=$request->files->get('csv');
                    if($fichier){
                        if(!$fichier->isValid() || $fichier->getSize()>65536 || strtolower($fichier->getClientOriginalExtension())!=='csv'){throw new RegleMetierException('Fichier CSV valide de 64 Ko maximum attendu.');}
                        $liste=file_get_contents($fichier->getPathname());
                    }
                    $lignes=$api->lireListe($liste);
                    $valides=[];$vus=[];
                    foreach($lignes as $valeur){
                        try{
                            $normal=$api->normaliser($valeur);
                            if(isset($vus[$normal]) || $db->fetchOne('SELECT id FROM edition WHERE isbn=?',[$normal])){$rapport[]=['isbn'=>$valeur,'etat'=>'Doublon','detail'=>'Aucune donnée écrasée.'];continue;}
                            $vus[$normal]=true;$valides[]=$normal;
                        }catch(RegleMetierException $e){$rapport[]=['isbn'=>$valeur,'etat'=>'ISBN invalide','detail'=>$e->getMessage()];}
                    }
                    if($valides){
                        try{
                            $notices=$api->rechercher($valides);
                            foreach($valides as $normal){
                                $d=$notices[$normal]??null;
                                if(!$d){$rapport[]=['isbn'=>$normal,'etat'=>'Données manquantes','detail'=>'Notice absente ou titre manquant.'];continue;}
                                try{
                                    $id=$import->importer($d);
                                    $manques=array_filter(['auteurs','editeur','annee','langue'],fn($cle)=>empty($d[$cle]));
                                    $rapport[]=['isbn'=>$normal,'etat'=>'Importé','detail'=>$d['titre'].($manques?' — à compléter : '.implode(', ',$manques):''),'oeuvre'=>$id];
                                }catch(RegleMetierException $e){$rapport[]=['isbn'=>$normal,'etat'=>'Non importé','detail'=>$e->getMessage()];}
                            }
                        }catch(RegleMetierException $e){foreach($valides as $normal){$rapport[]=['isbn'=>$normal,'etat'=>'Erreur réseau/API','detail'=>$e->getMessage()];}}
                    }
                }
            }catch(RegleMetierException $e){$this->addFlash('danger',$e->getMessage());}
        }
        $preview=$session->get('import_preview');
        $form=null;
        if($preview){
            $form=$this->createFormBuilder($preview)
                ->add('titre',TextType::class,['label'=>'Titre','constraints'=>[new NotBlank(),new Length(max:255)]])
                ->add('auteurs',TextType::class,['label'=>'Auteurs, séparés par un point-virgule','required'=>false,'constraints'=>[new Length(max:2550)]])
                ->add('editeur',TextType::class,['label'=>'Éditeur','required'=>false,'constraints'=>[new Length(max:255)]])
                ->add('annee',IntegerType::class,['label'=>'Année','required'=>false,'constraints'=>[new Range(min:1,max:9999)]])
                ->add('langue',TextType::class,['label'=>'Langue','required'=>false,'constraints'=>[new Length(max:30)]])
                ->add('importer',SubmitType::class,['label'=>'Importer cette notice'])->getForm();
            $form->handleRequest($request);
            if($form->isSubmitted()&&$form->isValid()){
                try{
                    $d=$form->getData();$d['isbn']=$preview['isbn'];
                    $id=$import->importer($d);$session->remove('import_preview');
                    $this->addFlash('success','La notice a été importée. Ajoutez les exemplaires depuis le back-office.');
                    return $this->redirectToRoute('catalogue_detail',['id'=>$id]);
                }catch(RegleMetierException $e){$this->addFlash('danger',$e->getMessage());}
            }
        }
        return $this->render('gestion/import.html.twig',['titre'=>'Import ISBN','mode'=>$mode,'isbn'=>$isbn,'liste'=>$liste,'rapport'=>$rapport,'preview'=>$preview,'formulaire'=>$form?->createView()]);
    }
}