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
    public function configureResponseParameters(\EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore $p):\EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore {
        if($p->get('pageName')==='detail'&&in_array(static::getEntityFqcn(),[\App\Entity\Oeuvre::class,\App\Entity\Edition::class,\App\Entity\Exemplaire::class,\App\Entity\Contributeur::class],true))$p->set('fiche',$this->fiches->charger($p->get('entity')->getInstance()));return $p;
    }
    public function configureAssets(\EasyCorp\Bundle\EasyAdminBundle\Config\Assets $assets):\EasyCorp\Bundle\EasyAdminBundle\Config\Assets {return parent::configureAssets($assets)->addCssFile('styles/fiches-bibliographiques.css');}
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
        if(in_array(static::getEntityFqcn(),[\App\Entity\Oeuvre::class,\App\Entity\Edition::class,\App\Entity\Exemplaire::class,\App\Entity\Contributeur::class],true))$crud->overrideTemplate('crud/detail','admin/catalogue/detail.html.twig')->overrideTemplate('crud/new','admin/catalogue/new.html.twig');
        return $crud->setEntityLabelInSingular($singulier)->setEntityLabelInPlural($pluriel)->setPaginatorPageSize(25)->setDefaultSort(['id'=>'DESC']);
    }
    public function configureFilters(\EasyCorp\Bundle\EasyAdminBundle\Config\Filters $filters): \EasyCorp\Bundle\EasyAdminBundle\Config\Filters
    {
        $champs=match(static::getEntityFqcn()){
            \App\Entity\Oeuvre::class=>['titre','typeDocument','archivee'],
            \App\Entity\Edition::class=>['oeuvre','editeur','anneePublication','langue'],
            \App\Entity\Exemplaire::class=>['edition','mediatheque','statut','etatPhysique'],
            \App\Entity\Utilisateur::class=>['nom','email','actif'],
            default=>['id'],
        };
        foreach($champs as $champ){$filters->add($champ);}
        return $filters;
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->add(Crud::PAGE_INDEX,Action::DETAIL)->disable(Action::DELETE,Action::BATCH_DELETE);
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
