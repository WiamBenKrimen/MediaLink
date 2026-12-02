<?php
declare(strict_types=1);
namespace App\Controller\Admin;
use App\Entity\FormuleAbonnement;
use EasyCorp\Bundle\EasyAdminBundle\Field\{IdField,TextField,TextareaField,BooleanField,ChoiceField,AssociationField,IntegerField,UrlField,FormField};
#[\Symfony\Component\Security\Http\Attribute\IsGranted('ROLE_ADMIN')]
final class FormuleAbonnementCrudController extends CrudSecuriseController
{
    public static function getEntityFqcn(): string { return FormuleAbonnement::class; }
    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->onlyOnDetail();
        yield FormField::addFieldset('Informations générales');
        yield TextField::new('nom','Nom');
        yield IntegerField::new('maxEmprunts','Emprunts simultanés');
        yield IntegerField::new('dureePretJours','Durée du prêt (jours)');
    }
}
