<?php
declare(strict_types=1);
namespace App\Controller\Admin;
use App\Entity\Oeuvre;
use EasyCorp\Bundle\EasyAdminBundle\Field\{IdField,TextField,TextareaField,BooleanField,ChoiceField,AssociationField,IntegerField,UrlField};
final class OeuvreCrudController extends CrudSecuriseController
{
    public static function getEntityFqcn(): string { return Oeuvre::class; }
    public function configureFields(string $pageName): iterable
    {
        yield \EasyCorp\Bundle\EasyAdminBundle\Field\FormField::addFieldset('Identité de l’œuvre')->onlyOnForms();
        yield IdField::new('id')->hideOnForm();
        yield TextField::new('titre','Titre');
        yield TextareaField::new('description','Description')->hideOnIndex();
        yield ChoiceField::new('typeDocument','Type')->setChoices(['Livre'=>'LIVRE','Bande dessinée'=>'BD','DVD'=>'DVD']);
        yield BooleanField::new('archivee','Archivée')->renderAsSwitch(false);
    }
}
