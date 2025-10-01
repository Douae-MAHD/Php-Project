<?php

// src/Form/UserSkill1Type.php
namespace App\Form;

use App\Entity\UserSkill;
use App\Entity\User;
use App\Entity\Skill;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;

class UserSkill1Type extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('type', TextType::class, [
                'label' => 'Type de compétence',
            ])
            ->add('level', TextType::class, [
                'label'    => 'Niveau',
                'required' => false,
            ])
            ->add('user', EntityType::class, [
                'class'        => User::class,
                'choice_label' => 'displayName',
                'placeholder'  => 'Sélectionner un utilisateur',
                'required'     => true, // Add this line
            ])
            ->add('skill', EntityType::class, [
                'class'        => Skill::class,
                'choice_label' => 'name',
                'placeholder'  => 'Sélectionner une compétence',
                'required'     => true, // Add this line
            ])  
            ->add('save', SubmitType::class, [
                'label' => 'Enregistrer',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => UserSkill::class,
        ]);
    }
}
