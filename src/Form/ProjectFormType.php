<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Project;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProjectFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Название'])
            ->add('description', TextareaType::class, ['label' => 'Описание', 'required' => false])
            ->add('startDate', DateType::class, ['label' => 'Дата начала', 'widget' => 'single_text'])
            ->add('endDate', DateType::class, ['label' => 'Дата окончания', 'widget' => 'single_text', 'required' => false])
            ->add('targetBudget', MoneyType::class, ['label' => 'Целевой бюджет', 'currency' => 'BYN'])
            ->add('status', ChoiceType::class, [
                'label' => 'Статус',
                'choices' => [
                    'Активный' => Project::STATUS_ACTIVE,
                    'Завершён' => Project::STATUS_COMPLETED,
                    'Архивный' => Project::STATUS_ARCHIVED,
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Project::class]);
    }
}
