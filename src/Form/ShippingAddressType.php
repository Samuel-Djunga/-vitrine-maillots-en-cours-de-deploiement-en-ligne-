<?php

// Formulaire d'adresse de livraison
// Rôle: collecter/modifier les informations d'expédition d'une commande
namespace App\Form;

use App\Entity\Order;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType; // Champ texte simple
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ShippingAddressType extends AbstractType
{
    // Construit les champs du formulaire
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // Adresse complète (numéro + rue)
            ->add('shippingAddress', TextType::class, [
                'label' => 'Adresse',
                'attr'  => [
                    'placeholder' => 'Numéro et nom de rue',
                    'class' => 'form-input',
                ],
            ])

            // Code postal (format FR sur 5 caractères)
            ->add('shippingPostalCode', TextType::class, [
                'label' => 'Code postal',
                'attr'  => [
                    'placeholder' => '75000',
                    'class' => 'form-input',
                    'maxlength' => 5, // Limite de saisie côté front
                ],
            ])

            // Ville de destination
            ->add('shippingCity', TextType::class, [
                'label' => 'Ville',
                'attr'  => [
                    'placeholder' => 'Paris',
                    'class' => 'form-input',
                ],
            ]);
    }

    // Configure les options globales du formulaire
    public function configureOptions(OptionsResolver $resolver): void
    {
        // Lie automatiquement le formulaire à l'entité Order
        $resolver->setDefaults(['data_class' => Order::class]);
    }
}