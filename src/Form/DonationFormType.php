<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Donor;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\GreaterThan;
use Symfony\Component\Validator\Constraints\NotBlank;

class DonationFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $isGuest = (bool) $options['is_guest'];

        $builder
            ->add('amount', NumberType::class, [
                'label' => 'Сумма пожертвования (BYN)',
                'html5' => true,
                'scale' => 2,
                'constraints' => [new NotBlank(), new GreaterThan(0)],
            ])
            ->add('purpose', TextareaType::class, [
                'label' => 'Назначение (необязательно)',
                'required' => false,
            ]);

        if ($isGuest) {
            $builder
                ->add('donorType', ChoiceType::class, [
                    'label' => 'Тип донора',
                    'mapped' => false,
                    'choices' => [
                        'Физическое лицо' => Donor::TYPE_INDIVIDUAL,
                        'Юридическое лицо' => Donor::TYPE_CORPORATE,
                    ],
                ])
                ->add('firstName', TextType::class, [
                    'label' => 'Имя / Название',
                    'mapped' => false,
                    'constraints' => [new NotBlank()],
                ])
                ->add('lastName', TextType::class, [
                    'label' => 'Фамилия / Форма организации',
                    'mapped' => false,
                    'constraints' => [new NotBlank()],
                ])
                ->add('email', EmailType::class, [
                    'label' => 'Email',
                    'mapped' => false,
                    'constraints' => [new NotBlank()],
                ])
                ->add('phone', TelType::class, [
                    'label' => 'Телефон',
                    'mapped' => false,
                    'required' => false,
                ])
                ->add('taxId', TextType::class, [
                    'label' => 'УНП / ИНН',
                    'mapped' => false,
                    'required' => false,
                    'attr' => ['data-corporate-field' => 'true'],
                ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'is_guest' => true,
        ]);
    }
}
