<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Charity;
use App\Entity\Project;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProjectFilterType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('charity', EntityType::class, [
                'class' => Charity::class,
                'choice_label' => 'name',
                'label' => 'Фонд',
                'placeholder' => 'Все фонды',
                'required' => false,
            ])
            ->add('category', EntityType::class, [
                'class' => \App\Entity\Category::class,
                'choice_label' => 'name',
                'label' => 'Категория',
                'placeholder' => 'Все категории',
                'required' => false,
            ])
            ->add('status', ChoiceType::class, [
                'label' => 'Статус',
                'placeholder' => 'Все статусы',
                'required' => false,
                'choices' => [
                    'Активные' => Project::STATUS_ACTIVE,
                    'Завершённые' => Project::STATUS_COMPLETED,
                    'Архивные' => Project::STATUS_ARCHIVED,
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['method' => 'GET', 'csrf_protection' => false]);
    }
}
