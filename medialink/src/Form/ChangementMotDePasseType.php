<?php
declare(strict_types=1);
namespace App\Form;

use Symfony\Component\Form\{AbstractType,FormBuilderInterface};
use Symfony\Component\Form\Extension\Core\Type\{PasswordType,RepeatedType,SubmitType};
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraints\{NotBlank,Length};

final class ChangementMotDePasseType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder,array $options):void
    {
        $builder
            ->add('ancien',PasswordType::class,['label'=>'Mot de passe actuel','attr'=>['autocomplete'=>'current-password','maxlength'=>128],'constraints'=>[new NotBlank(message:'Saisissez votre mot de passe actuel.'),new Length(max:128),new UserPassword(message:'Le mot de passe actuel est incorrect.')]])
            ->add('nouveau',RepeatedType::class,['type'=>PasswordType::class,'invalid_message'=>'Les deux nouveaux mots de passe doivent être identiques.','first_options'=>['label'=>'Nouveau mot de passe'],'second_options'=>['label'=>'Confirmer le nouveau mot de passe'],'options'=>['attr'=>['autocomplete'=>'new-password','minlength'=>12,'maxlength'=>128]],'constraints'=>[new NotBlank(),new Length(min:12,max:128,minMessage:'Utilisez au moins {{ limit }} caractères.',maxMessage:'Utilisez au maximum {{ limit }} caractères.')]])
            ->add('enregistrer',SubmitType::class,['label'=>'Changer mon mot de passe']);
    }
    public function configureOptions(OptionsResolver $resolver):void
    {
        $resolver->setDefaults(['csrf_token_id'=>'changement_mot_de_passe','allow_extra_fields'=>false]);
    }
}
