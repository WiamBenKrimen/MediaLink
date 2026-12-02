<?php
declare(strict_types=1);
namespace App\Controller\Admin;

use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Config\{Crud,Actions,Action};
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_BIBLIOTHECAIRE')]
abstract class CrudSecuriseController extends AbstractCrudController
{
    protected \Doctrine\ORM\EntityManagerInterface $bibliographieEm;
    private \App\Repository\FicheBibliographiqueRepository $fiches;
    #[\Symfony\Contracts\Service\Attribute\Required]
    public function setBibliographie(\App\Repository\FicheBibliographiqueRepository $fiches,\Doctrine\ORM\EntityManagerInterface $em):void {$this->fiches=$fiches;$this->bibliographieEm=$em;}
    protected \App\Repository\CatalogueAdminRepository $catalogueAdmin;
    #[\Symfony\Contracts\Service\Attribute\Required]
    public function setCatalogueAdmin(\App\Repository\CatalogueAdminRepository $readModel):void {$this->catalogueAdmin=$readModel;}
    protected function isCatalogue():bool {return in_array((new \ReflectionClass(static::getEntityFqcn()))->getShortName(),['Oeuvre','Edition','Exemplaire','Contributeur','Contribution'],true);}
    public function configureResponseParameters(\EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore $p):\EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore
    {
        if(!$this->isCatalogue())return $p;
        $type=strtolower((new \ReflectionClass(static::getEntityFqcn()))->getShortName());$p->set('catalogue_type',$type);
        if($p->get('pageName')==='detail')$p->set('fiche',$this->fiches->charger($p->get('entity')->getInstance()));
        if($p->get('pageName')==='index'){$ids=[];foreach($p->get('entities') as $dto)if($dto->isAccessible())$ids[]=(int)$dto->getPrimaryKeyValue();$p->set('catalogue',$this->catalogueAdmin->liste($type,$ids));}
        if(in_array($p->get('pageName'),['new','edit'],true)){$instance=$p->get('entity')->getInstance();$p->set('catalogue_cover',$instance instanceof \App\Entity\Edition?$instance->getUrlCouverture():null);}
        return $p;
    }
    public function configureAssets(\EasyCorp\Bundle\EasyAdminBundle\Config\Assets $assets):\EasyCorp\Bundle\EasyAdminBundle\Config\Assets {$assets=parent::configureAssets($assets)->addCssFile('styles/fiches-bibliographiques.css');return $this->isCatalogue()?$assets->addCssFile('styles/catalogue-admin.css')->addJsFile('scripts/catalogue-admin.js'):$assets;}
    protected function relationInitiale(string $key,string $class):?object {$id=$this->getContext()?->getRequest()->query->getInt($key,0)??0;return $id>0?($this->bibliographieEm->find($class,$id)??throw $this->createNotFoundException('Relation introuvable.')):null;}
    public function configureCrud(Crud $crud): Crud
    {
        $nom = $this instanceof AdherentCrudController ? 'Adhérent' : (new \ReflectionClass(static::getEntityFqcn()))->getShortName();
        [$singulier,$pluriel] = match($nom) {
            'Oeuvre'=>['œuvre','œuvres'], 'Edition'=>['édition','éditions'], 'Exemplaire'=>['exemplaire','exemplaires'],
            'Contributeur'=>['contributeur','contributeurs'], 'Contribution'=>['contribution','contributions'],
            'Mediatheque'=>['médiathèque','médiathèques'], 'FormuleAbonnement'=>['formule','formules'],
            'Adhérent'=>['adhérent','adhérents'], default=>['utilisateur','utilisateurs'],
        };
        if($this->isCatalogue())$crud->overrideTemplate('crud/detail','admin/catalogue/detail.html.twig')->overrideTemplate('crud/new','admin/catalogue/new.html.twig')->overrideTemplate('crud/edit','admin/catalogue/edit.html.twig')->overrideTemplate('crud/index','admin/catalogue/index.html.twig');
        if($this->isCatalogue())$crud->setSearchFields(match($nom){'Oeuvre'=>['titre','description'],'Edition'=>['isbn','editeur','langue','oeuvre.titre'],'Exemplaire'=>['codeBarres','edition.isbn','edition.oeuvre.titre','mediatheque.nom'],'Contributeur'=>['nom'],'Contribution'=>['oeuvre.titre','contributeur.nom','roleContributeur']});
        return $crud->showEntityActionsInlined()->setEntityLabelInSingular($singulier)->setEntityLabelInPlural($pluriel)->setPaginatorPageSize(25)->setDefaultSort(['id'=>'DESC']);
    }
    public function configureFilters(\EasyCorp\Bundle\EasyAdminBundle\Config\Filters $filters): \EasyCorp\Bundle\EasyAdminBundle\Config\Filters
    {
        if($this->isCatalogue()){
            $type=(new \ReflectionClass(static::getEntityFqcn()))->getShortName();
            $choice=\EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter::class;$text=\EasyCorp\Bundle\EasyAdminBundle\Filter\TextFilter::class;$entity=\EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter::class;$relation=\App\Filter\CatalogueRelationFilter::class;
            $types=['Livre'=>'LIVRE','Bande dessinée'=>'BD','DVD'=>'DVD'];$roles=['Auteur'=>'AUTEUR','Réalisateur'=>'REALISATEUR','Scénariste'=>'SCENARISTE','Dessinateur'=>'DESSINATEUR','Traducteur'=>'TRADUCTEUR','Illustrateur'=>'ILLUSTRATEUR'];
            return match($type){
                'Oeuvre'=>$filters->add($choice::new('typeDocument','Type')->setChoices($types))->add($relation::new('contributeur','Auteur ou contributeur',$this->catalogueAdmin->choices('contributeur'),'contributeur'))->add(\EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter::new('archivee','Archivée'))->add($relation::new('disponibilite','Disponibilité',['Disponible'=>'1','Aucun exemplaire disponible'=>'0'],'disponibilite')),
                'Edition'=>$filters->add($choice::new('langue','Langue')->setChoices($this->catalogueAdmin->languages()))->add($text::new('editeur','Éditeur'))->add(\EasyCorp\Bundle\EasyAdminBundle\Filter\NumericFilter::new('anneePublication','Année'))->add($entity::new('oeuvre','Œuvre')),
                'Exemplaire'=>$filters->add($entity::new('mediatheque','Médiathèque'))->add($choice::new('statut','Disponibilité')->setChoices(['Disponible'=>'DISPONIBLE','Emprunté'=>'EMPRUNTE','Réservé'=>'RESERVE','En transit'=>'EN_TRANSIT','Perdu'=>'PERDU','Indisponible'=>'INDISPONIBLE']))->add($choice::new('etatPhysique','État physique')->setChoices(['Bon état'=>'BON','Abîmé'=>'ABIME']))->add($relation::new('typeDocument','Type de document',$types,'typeDocument')),
                'Contributeur'=>$filters->add($text::new('nom','Nom'))->add($relation::new('role','Rôle',$roles,'role')),
                'Contribution'=>$filters->add($entity::new('oeuvre','Œuvre'))->add($entity::new('contributeur','Contributeur'))->add($choice::new('roleContributeur','Rôle')->setChoices($roles))
            };
        }
        $champs=match(static::getEntityFqcn()){\App\Entity\Utilisateur::class=>['nom','email','actif'],default=>['id']};
        foreach($champs as $champ){$filters->add($champ);}
        return $filters;
    }

    protected function getRedirectResponseAfterSave(\EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext $context,string $action):\Symfony\Component\HttpFoundation\RedirectResponse
    {
        $this->addFlash('success',$action==='new'?'L’enregistrement a bien été créé.':'Les modifications ont été enregistrées.');
        return parent::getRedirectResponseAfterSave($context,$action);
    }
    public function configureActions(Actions $actions): Actions
    {
        $actions->add(Crud::PAGE_INDEX,Action::DETAIL)->disable(Action::DELETE,Action::BATCH_DELETE);
        foreach ([Action::DETAIL,Action::EDIT] as $name) {
            $actions->update(Crud::PAGE_INDEX,$name,static fn(Action $action):Action => $action->setTemplatePath('components/backoffice/native_action.html.twig'));
        }
        $label = match ((new \ReflectionClass(static::getEntityFqcn()))->getShortName()) {
            'Oeuvre'=>'Nouvelle œuvre','Edition'=>'Nouvelle édition','Exemplaire'=>'Ajouter un exemplaire',
            'Contributeur'=>'Ajouter un contributeur','Contribution'=>'Nouvelle contribution',
            'Mediatheque'=>'Ajouter une médiathèque','FormuleAbonnement'=>'Nouvelle formule',default=>'Ajouter un compte',
        };
        $actions->update(Crud::PAGE_INDEX,Action::NEW,static fn(Action $a):Action => $a->setLabel($label)->setIcon('fa fa-plus'));
        return $actions;
    }
    public function persistEntity(EntityManagerInterface $entityManager,object $entityInstance): void
    {
        $this->denyAccessUnlessGranted('ROLE_BIBLIOTHECAIRE');
        parent::persistEntity($entityManager,$entityInstance);
    }
    public function updateEntity(EntityManagerInterface $entityManager,object $entityInstance): void
    {
        $this->denyAccessUnlessGranted('ROLE_BIBLIOTHECAIRE');
        parent::updateEntity($entityManager,$entityInstance);
    }
}
