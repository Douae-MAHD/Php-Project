<?php

namespace App\Form;

use App\Entity\Calendar;
use App\Entity\Skill;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\ColorType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CalendarType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add('title', TextType::class)
            ->add('start', DateTimeType::class, [
                'widget' => 'single_text',
                'html5' => true,
            ])
            ->add('end', DateTimeType::class, [
                'widget' => 'single_text',
                'html5' => true,
            ])
            ->add('description')
            ->add('allDay', CheckboxType::class, ['required' => false])
            ->add('background_color', ColorType::class)
            ->add('border_color', ColorType::class)
            ->add('text_color', ColorType::class)
            ->add('tutor_id', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'email', // ou 'name' selon ton entité
                'label' => 'Tuteur',
            ])
            ->add('skill_id', EntityType::class, [
                'class' => Skill::class,
                'choice_label' => 'name',
                'label' => 'Compétence',
            ])
            ->add('format', ChoiceType::class, [
                'choices' => [
                    'Online' => 'ONLINE',
                    'Onsite' => 'ONSITE',
                ],
                'label' => 'Format',
            ])
            ->add('location', TextType::class, [
                'required' => false,
            ])
            ->add('status', ChoiceType::class, [
                'choices' => [
                    'Ouvert' => 'OPEN',
                    'Réservé' => 'BOOKED',
                    'Terminé' => 'DONE',
                    'Annulé' => 'CANCELLED',
                ],
                'label' => 'Statut',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults([
            'data_class' => Calendar::class,
        ]);
    }
}
