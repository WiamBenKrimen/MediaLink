<?php
declare(strict_types=1);
namespace App\Controller\Admin;
use App\Entity\Edition;
use EasyCorp\Bundle\EasyAdminBundle\Field\{IdField,TextField,TextareaField,BooleanField,ChoiceField,AssociationField,IntegerField,UrlField};
final class EditionCrudController extends CrudSecuriseController
{
    public function __construct(private \App\Service\EditionCoverForm $coverForm) {}
    public function createEditFormBuilder(\EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto $entityDto,\EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore $formOptions,\EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext $context):\Symfony\Component\Form\FormBuilderInterface {return $this->coverForm->build(parent::createEditFormBuilder($entityDto,$formOptions,$context),$entityDto->getInstance());}
    public function createNewFormBuilder(\EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto $entityDto,\EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore $formOptions,\EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext $context):\Symfony\Component\Form\FormBuilderInterface {return $this->coverForm->build(parent::createNewFormBuilder($entityDto,$formOptions,$context),$entityDto->getInstance());}
    public static function getEntityFqcn(): string { return Edition::class; }
    public function createEntity(string $entityFqcn):?object {$e=new Edition();if($o=$this->relationInitiale('oeuvre',\App\Entity\Oeuvre::class))$e->setOeuvre($o);return $e;}
    public function configureFields(string $pageName): iterable
    {
        yield \EasyCorp\Bundle\EasyAdminBundle\Field\FormField::addFieldset('Référence bibliographique')->onlyOnForms();
        yield IdField::new('id')->hideOnForm();
        yield \EasyCorp\Bundle\EasyAdminBundle\Field\ImageField::new('urlCouverture','Couverture')->onlyOnIndex();
        yield AssociationField::new('oeuvre','Œuvre')->setFormTypeOption('disabled',$pageName==='edit'||($pageName==='new'&&$this->getContext()?->getRequest()->query->getInt('oeuvre',0)>0));
        yield UrlField::new('sourceUrl','Source bibliographique')->hideOnForm();
        yield \EasyCorp\Bundle\EasyAdminBundle\Field\FormField::addFieldset('Publication')->onlyOnForms();
        yield TextField::new('isbn','ISBN')->setRequired(false);
        yield TextField::new('editeur','Éditeur')->setRequired(false);
        yield IntegerField::new('anneePublication','Année')->setRequired(false);
        yield TextField::new('langue','Langue')->setRequired(false);
        yield \EasyCorp\Bundle\EasyAdminBundle\Field\FormField::addFieldset('Couverture et provenance')->onlyOnForms();
        yield TextField::new('urlCouverture','URL de couverture')->setRequired(false)->hideOnIndex()->setFormTypeOption('attr',['data-cover-url'=>'']);
    }
}
