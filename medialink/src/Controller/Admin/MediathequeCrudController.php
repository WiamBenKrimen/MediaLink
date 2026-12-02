<?php
declare(strict_types=1);
namespace App\Controller\Admin;
use App\Entity\Mediatheque;
use EasyCorp\Bundle\EasyAdminBundle\Field\{IdField,TextField,TextareaField,BooleanField,ChoiceField,AssociationField,IntegerField,UrlField,FormField};
#[\Symfony\Component\Security\Http\Attribute\IsGranted('ROLE_ADMIN')]
final class MediathequeCrudController extends CrudSecuriseController
{
    public static function getEntityFqcn(): string { return Mediatheque::class; }
    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->onlyOnDetail();
        yield FormField::addFieldset('Informations générales');
        yield TextField::new('nom','Nom');
        yield TextField::new('adresse','Adresse');
    }
}
