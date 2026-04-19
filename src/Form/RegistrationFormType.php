<?php

// Formulaire d'inscription utilisateur
// Rôle: collecter les informations nécessaires à la création d'un compte
namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType; // Case à cocher
use Symfony\Component\Form\Extension\Core\Type\EmailType;    // Champ email HTML5
use Symfony\Component\Form\Extension\Core\Type\PasswordType; // Champ mot de passe masqué
use Symfony\Component\Form\Extension\Core\Type\RepeatedType; // Double saisie (confirmation)
use Symfony\Component\Form\Extension\Core\Type\TextType;     // Champ texte
use Symfony\Component\Form\Extension\Core\Type\TelType;      // Champ téléphone
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;       // Contraintes de validation

class RegistrationFormType extends AbstractType
{
    // Construit les champs du formulaire
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // Prénom utilisateur
            ->add('firstName', TextType::class, [
                'label' => 'Prénom',
                'attr'  => ['placeholder' => 'Votre prénom', 'class' => 'form-control'],
            ])

            // Nom utilisateur
            ->add('lastName', TextType::class, [
                'label' => 'Nom',
                'attr'  => ['placeholder' => 'Votre nom', 'class' => 'form-control'],
            ])

            // Email de connexion (unique côté entité/repository)
            ->add('email', EmailType::class, [
                'label' => 'Adresse e-mail',
                'attr'  => ['placeholder' => 'email@exemple.fr', 'class' => 'form-control'],
            ])

            // Téléphone (facultatif)
            ->add('phone', TelType::class, [
                'label'    => 'Téléphone',
                'required' => false,
                'attr'     => ['placeholder' => '+33 6 12 34 56 78', 'class' => 'form-control'],
            ])

            // Mot de passe + confirmation
            ->add('plainPassword', RepeatedType::class, [
                'type'          => PasswordType::class,
                'mapped'        => false, // Non lié directement à User::password (sera hashé dans le contrôleur)
                'first_options' => [
                    'label' => 'Mot de passe',
                    'attr'  => ['placeholder' => 'Min. 8 caractères', 'class' => 'form-control'],
                ],
                'second_options' => [
                    'label' => 'Confirmer le mot de passe',
                    'attr'  => ['placeholder' => 'Répéter le mot de passe', 'class' => 'form-control'],
                ],
                'invalid_message' => 'Les mots de passe ne correspondent pas.',
                'constraints' => [
                    new Assert\NotBlank(), // Champ obligatoire
                    new Assert\Length(min: 8, minMessage: 'Minimum 8 caractères.'),
                ],
            ])

            // Acceptation obligatoire des CGV
            ->add('agreeTerms', CheckboxType::class, [
                'mapped'   => false, // Champ technique non stocké dans l'entité User
                'label'    => "J'accepte les conditions générales de vente",
                'constraints' => [new Assert\IsTrue(message: 'Vous devez accepter les CGV.')],
                'attr'     => ['class' => 'form-check-input'],
            ]);
    }

    // Configure les options du formulaire
    public function configureOptions(OptionsResolver $resolver): void
    {
        // Lie le formulaire à l'entité User
        $resolver->setDefaults(['data_class' => User::class]);
    }
}