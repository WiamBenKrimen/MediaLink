<?php
declare(strict_types=1);
namespace App\Controller\Admin;
use App\Entity\Contribution;
use EasyCorp\Bundle\EasyAdminBundle\Field\{IdField,TextField,TextareaField,BooleanField,ChoiceField,AssociationField,IntegerField,UrlField};
final class ContributionCrudController extends CrudSecuriseController
{
    public static function getEntityFqcn(): string { return Contribution::class; }
    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield AssociationField::new('oeuvre','Œuvre');
        yield AssociationField::new('contributeur','Contributeur');
        yield AssociationField::new('edition','Édition')->setRequired(false);
        yield ChoiceField::new('roleContributeur','Rôle')->setChoices(['Auteur'=>'AUTEUR','Réalisateur'=>'REALISATEUR','Scénariste'=>'SCENARISTE','Dessinateur'=>'DESSINATEUR','Traducteur'=>'TRADUCTEUR','Illustrateur'=>'ILLUSTRATEUR']);
    }
}
