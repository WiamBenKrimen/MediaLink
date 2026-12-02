<?php
declare(strict_types=1);
namespace App\Controller\Admin;

use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Field\{IdField,TextField,EmailField,TelephoneField,BooleanField,ChoiceField,FormField};
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;

abstract class CompteCrudController extends CrudSecuriseController
{
    public function __construct(private UserPasswordHasherInterface $hacheur) {}
    public static function getEntityFqcn(): string { return Utilisateur::class; }
    public function createEntity(string $entityFqcn): ?object
    {
        $u = new Utilisateur();
        if ($this instanceof AdherentCrudController) { $u->setRoles(['ROLE_ADHERENT']); }
        return $u;
    }
    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->onlyOnDetail();
        yield FormField::addFieldset('Identité et coordonnées');
        yield TextField::new('nom','Nom'); yield TextField::new('prenom','Prénom');
        yield EmailField::new('email','Email'); yield TelephoneField::new('telephone','Téléphone');
        yield FormField::addFieldset('Accès et sécurité');
        yield BooleanField::new('actif','Compte actif')->renderAsSwitch(false);
        yield ChoiceField::new('roles','Rôles')->setChoices(['Adhérent'=>'ROLE_ADHERENT','Bibliothécaire'=>'ROLE_BIBLIOTHECAIRE','Administrateur'=>'ROLE_ADMIN'])->allowMultipleChoices();
        $contraintes = [new Assert\Length(min:12,max:4096,minMessage:'Utilisez au moins 12 caractères.')];
        if ($pageName === 'new') { $contraintes[] = new Assert\NotBlank(message: 'Le mot de passe est obligatoire.'); }
        yield TextField::new('motDePasseClair','Nouveau mot de passe')->setFormType(PasswordType::class)->setRequired($pageName==='new')->setFormTypeOption('constraints',$contraintes)->onlyOnForms()->setHelp($pageName==='new'?'Obligatoire à la création, au moins 12 caractères.':'Laisser vide pour conserver le mot de passe actuel.');
    }
    protected function preparer(Utilisateur $u): void
    {
        if ($this instanceof AdherentCrudController) {
            if ($u->getId()!==null && array_intersect($u->getRoles(),['ROLE_ADMIN','ROLE_BIBLIOTHECAIRE'])) { throw $this->createAccessDeniedException(); }
            $u->setRoles(['ROLE_ADHERENT']);
        } else {
            $this->denyAccessUnlessGranted('ROLE_ADMIN');
            if (!$u->getRoles() || array_diff($u->getRoles(),['ROLE_ADHERENT','ROLE_BIBLIOTHECAIRE','ROLE_ADMIN'])) { throw $this->createAccessDeniedException('Rôles invalides.'); }
            if ($u->getId()===$this->getUser()->getId() && (!$u->getActif() || !in_array('ROLE_ADMIN',$u->getRoles(),true))) { throw $this->createAccessDeniedException('Vous ne pouvez pas retirer votre propre accès administrateur.'); }
        }
        if ($u->getMotDePasseClair()) { $u->setMotDePasse($this->hacheur->hashPassword($u,$u->getMotDePasseClair())); $u->setMotDePasseClair(null); }
    }
    public function persistEntity(EntityManagerInterface $em,object $entity): void { $this->preparer($entity); parent::persistEntity($em,$entity); }
    public function updateEntity(EntityManagerInterface $em,object $entity): void { $this->preparer($entity); parent::updateEntity($em,$entity); }
}
