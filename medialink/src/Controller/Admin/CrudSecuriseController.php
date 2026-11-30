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
    public function configureCrud(Crud $crud): Crud
    {
        $nom = $this instanceof AdherentCrudController ? 'Adhérent' : (new \ReflectionClass(static::getEntityFqcn()))->getShortName();
        [$singulier,$pluriel] = match($nom) {
            'Oeuvre'=>['œuvre','œuvres'], 'Edition'=>['édition','éditions'], 'Exemplaire'=>['exemplaire','exemplaires'],
            'Contributeur'=>['contributeur','contributeurs'], 'Contribution'=>['contribution','contributions'],
            'Mediatheque'=>['médiathèque','médiathèques'], 'FormuleAbonnement'=>['formule','formules'],
            'Adhérent'=>['adhérent','adhérents'], default=>['utilisateur','utilisateurs'],
        };
        return $crud->setEntityLabelInSingular($singulier)->setEntityLabelInPlural($pluriel)->setPaginatorPageSize(25)->setDefaultSort(['id'=>'DESC']);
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
