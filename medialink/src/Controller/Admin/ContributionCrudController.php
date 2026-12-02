<?php
declare(strict_types=1);
namespace App\Controller\Admin;
use App\Entity\Contribution;
use EasyCorp\Bundle\EasyAdminBundle\Field\{IdField,TextField,TextareaField,BooleanField,ChoiceField,AssociationField,IntegerField,UrlField};
final class ContributionCrudController extends CrudSecuriseController
{
    public static function getEntityFqcn(): string { return Contribution::class; }
    public function createEntity(string $entityFqcn):?object {$c=new Contribution();if($o=$this->relationInitiale('oeuvre',\App\Entity\Oeuvre::class))$c->setOeuvre($o);return $c->setRoleContributeur('AUTEUR');}
    public function configureFields(string $pageName): iterable
    {
        yield \EasyCorp\Bundle\EasyAdminBundle\Field\FormField::addFieldset('Relations et rôle')->onlyOnForms();
        yield IdField::new('id')->hideOnForm();
        yield AssociationField::new('oeuvre','Œuvre');
        yield AssociationField::new('contributeur','Contributeur');
        yield AssociationField::new('edition','Édition')->setRequired(false)->setFormTypeOption('placeholder','Œuvre entière');
        yield ChoiceField::new('roleContributeur','Rôle')->setChoices(['Auteur'=>'AUTEUR','Réalisateur'=>'REALISATEUR','Scénariste'=>'SCENARISTE','Dessinateur'=>'DESSINATEUR','Traducteur'=>'TRADUCTEUR','Illustrateur'=>'ILLUSTRATEUR']);
    }
}
