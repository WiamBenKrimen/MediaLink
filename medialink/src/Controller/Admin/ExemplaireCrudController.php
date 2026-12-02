<?php
declare(strict_types=1);
namespace App\Controller\Admin;
use App\Entity\Exemplaire;
use EasyCorp\Bundle\EasyAdminBundle\Field\{IdField,TextField,TextareaField,BooleanField,ChoiceField,AssociationField,IntegerField,UrlField};
final class ExemplaireCrudController extends CrudSecuriseController
{
    public static function getEntityFqcn(): string { return Exemplaire::class; }
    public function configureFields(string $pageName): iterable
    {
        yield \EasyCorp\Bundle\EasyAdminBundle\Field\FormField::addFieldset('Identification de l’exemplaire')->onlyOnForms();
        yield IdField::new('id')->hideOnForm();
        yield AssociationField::new('edition','Édition')->setFormTypeOption('disabled',$pageName==='edit'||($pageName==='new'&&$this->getContext()?->getRequest()->query->getInt('edition',0)>0));
        yield AssociationField::new('mediatheque','Médiathèque')->setFormTypeOption('disabled',$pageName==='edit');
        yield \EasyCorp\Bundle\EasyAdminBundle\Field\FormField::addFieldset('Acquisition et remplacement')->onlyOnForms();
        yield \EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField::new('dateAcquisition','Acquisition')->setRequired(false);
        yield TextField::new('codeBarres','Code-barres');
        yield TextField::new('prixRemplacement','Prix de remplacement (MAD)')->setRequired(false);
        yield TextField::new('statut','Statut')->hideOnForm();
        yield TextField::new('etatPhysique','État physique')->hideOnForm();
    }
    public function createEntity(string $entityFqcn): ?object { $x=(new \App\Entity\Exemplaire())->setStatut('DISPONIBLE')->setEtatPhysique('BON')->setDateAcquisition(new \DateTimeImmutable('now',new \DateTimeZone('UTC')));if($e=$this->relationInitiale('edition',\App\Entity\Edition::class))$x->setEdition($e);return $x; }

    public function __construct(private \App\Service\TransactionMetier $transaction, private \App\Service\ReservationService $reservations) {}
    public function persistEntity(\Doctrine\ORM\EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $this->transaction->executer(function () use ($entityManager, $entityInstance) {
            parent::persistEntity($entityManager, $entityInstance);
            $this->reservations->attribuer($entityInstance->getEdition()->getOeuvre()->getId());
        });
    }
}
