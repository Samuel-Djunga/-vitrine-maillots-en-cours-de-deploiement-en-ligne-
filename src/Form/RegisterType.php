<?php
// src/Form/RegisterType.php
// ─────────────────────────────────────────────────────────────────────────────
// EMPLACEMENT EXACT : vitrine-maillots/src/Form/RegisterType.php
//
// ⚠️  NOM DU FICHIER : RegisterType.php  (R majuscule, T majuscule)
//     Le fichier doit s'appeler exactement : RegisterType.php
//     PAS : Registertype.php  (t minuscule = ERREUR)
//     PAS : registertype.php  (tout minuscule = ERREUR)
//     PAS : RegistrationFormType.php (ancien nom = conflit)
//
// Si votre fichier s'appelle Registertype.php, renommez-le :
//   Windows : clic droit → Renommer → RegisterType.php
//   Terminal : rename Registertype.php RegisterType.php
// ─────────────────────────────────────────────────────────────────────────────

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\IsTrue;
use Symfony\Component\Validator\Constraints\Regex;

// ✅ Nom de classe : RegisterType  (R majuscule, T majuscule)
//    Doit correspondre exactement au nom du fichier : RegisterType.php
class RegisterType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, [
                'label' => 'Prénom',
                'attr'  => ['placeholder' => 'Votre prénom', 'class' => 'form-control'],
                'constraints' => [
                    new NotBlank(['message' => 'Le prénom est obligatoire.']),
                    new Length(
                        min:        2,
                        max:        100,
                        minMessage: 'Minimum %limit% caractères.',
                        maxMessage: 'Maximum %limit% caractères.',
                    ),
                ],
            ])

            ->add('lastName', TextType::class, [
                'label' => 'Nom',
                'attr'  => ['placeholder' => 'Votre nom', 'class' => 'form-control'],
                'constraints' => [
                    new NotBlank(['message' => 'Le nom est obligatoire.']),
                    new Length(
                        min:        2,
                        max:        100,
                        minMessage: 'Minimum %limit% caractères.',
                    ),
                ],
            ])

            ->add('email', EmailType::class, [
                'label' => 'Adresse e-mail',
                'attr'  => ['placeholder' => 'email@exemple.fr', 'class' => 'form-control'],
                'constraints' => [
                    new NotBlank(['message' => "L'email est obligatoire."]),
                    new Email(['message' => "Email invalide."]),
                ],
            ])

            ->add('phone', TelType::class, [
                'label'    => 'Téléphone',
                'required' => false,
                'attr'     => [
                    'placeholder' => '+33 6 12 34 56 78',
                    'class'       => 'form-control',
                ],
            ])

            ->add('plainPassword', RepeatedType::class, [
                'type'   => PasswordType::class,
                'mapped' => false,
                'first_options'  => [
                    'label' => 'Mot de passe',
                    'attr'  => [
                        'placeholder'  => 'Minimum 8 caractères',
                        'class'        => 'form-control',
                        'autocomplete' => 'new-password',
                    ],
                ],
                'second_options' => [
                    'label' => 'Confirmer le mot de passe',
                    'attr'  => [
                        'placeholder'  => 'Répéter le mot de passe',
                        'class'        => 'form-control',
                        'autocomplete' => 'new-password',
                    ],
                ],
                'invalid_message' => 'Les deux mots de passe doivent être identiques.',
                'constraints' => [
                    new NotBlank(['message' => 'Veuillez saisir un mot de passe.']),
                    new Length(
                        min:        8,
                        max:        128,
                        minMessage: 'Minimum %limit% caractères.',
                        maxMessage: 'Maximum %limit% caractères.',
                    ),
                    new Regex(
                        pattern: '/[A-Z]/',
                        message: 'Au moins une lettre majuscule.',
                    ),
                    new Regex(
                        pattern: '/[0-9]/',
                        message: 'Au moins un chiffre.',
                    ),
                ],
            ])

            ->add('agreeTerms', CheckboxType::class, [
                'mapped'      => false,
                'label'       => false,
                'constraints' => [
                    new IsTrue(['message' => 'Vous devez accepter les CGV.']),
                ],
                'attr' => ['class' => 'form-check-input'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => User::class]);
    }
}