<?php
declare(strict_types=1);
namespace App\Controller\Admin;
use App\Entity\Edition;
use EasyCorp\Bundle\EasyAdminBundle\Field\{IdField,TextField,TextareaField,BooleanField,ChoiceField,AssociationField,IntegerField,UrlField};
final class EditionCrudController extends CrudSecuriseController
{
    public static function getEntityFqcn(): string { return Edition::class; }
    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield \EasyCorp\Bundle\EasyAdminBundle\Field\ImageField::new('urlCouverture','Couverture')->onlyOnIndex();
        yield AssociationField::new('oeuvre','Œuvre')->setFormTypeOption('disabled',$pageName==='edit');
        yield UrlField::new('sourceUrl','Source bibliographique')->hideOnForm();
        yield TextField::new('isbn','ISBN')->setRequired(false);
        yield TextField::new('editeur','Éditeur')->setRequired(false);
        yield IntegerField::new('anneePublication','Année')->setRequired(false);
        yield TextField::new('langue','Langue')->setRequired(false);
        yield UrlField::new('urlCouverture','Couverture')->setRequired(false)->hideOnIndex();
    }
}
