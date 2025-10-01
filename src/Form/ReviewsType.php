<?php

namespace App\Form;

use App\Entity\Reviews;
use App\Entity\Bookings;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ReviewsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('booking', EntityType::class, [
                'class' => Bookings::class,
                'choice_label' => 'id', // ou une autre propriété utile pour l'identification
                'label' => 'Réservation associée'
            ])
            ->add('rating', IntegerType::class, [
                'label' => 'Note (1 à 5)',
                'attr' => [
                    'min' => 1,
                    'max' => 5
                ]
            ])
            ->add('comment', TextareaType::class, [
                'label' => 'Commentaire',
                'required' => false
            ]);
        // ⚠️ Pas besoin d'ajouter created_at ici, il peut être défini dans le contrôleur ou automatiquement en entité
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Reviews::class,
        ]);
    }
}
