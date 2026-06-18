<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Volunteer;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class VolunteerFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, ['label' => 'Имя'])
            ->add('lastName', TextType::class, ['label' => 'Фамилия'])
            ->add('email', EmailType::class, ['label' => 'Email', 'required' => false])
            ->add('phone', TelType::class, ['label' => 'Телефон', 'required' => false])
            ->add('skills', TextType::class, ['label' => 'Навыки', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Volunteer::class]);
    }
}
