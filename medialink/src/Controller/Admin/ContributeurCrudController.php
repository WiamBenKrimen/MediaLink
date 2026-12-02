<?php
declare(strict_types=1);
namespace App\Controller\Admin;
use App\Entity\Contributeur;
use EasyCorp\Bundle\EasyAdminBundle\Field\{IdField,TextField,TextareaField,BooleanField,ChoiceField,AssociationField,IntegerField,UrlField};
final class ContributeurCrudController extends CrudSecuriseController
{
    public static function getEntityFqcn(): string { return Contributeur::class; }
    public function configureFields(string $pageName): iterable
    {
        yield \EasyCorp\Bundle\EasyAdminBundle\Field\FormField::addFieldset('Identité du contributeur')->onlyOnForms();
        yield IdField::new('id')->hideOnForm();
        yield TextField::new('nom','Nom');
    }
}
