<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Charity;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class CharityFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Название фонда'])
            ->add('foundationDate', DateType::class, ['label' => 'Дата основания', 'widget' => 'single_text'])
            ->add('description', TextareaType::class, ['label' => 'Описание', 'required' => false])
            ->add('contactInfo', TextareaType::class, ['label' => 'Контактная информация', 'required' => false])
            ->add('image', FileType::class, [
                'label' => 'Фото фонда',
                'mapped' => false,
                'required' => false,
                'help' => 'JPEG, PNG, WEBP или GIF, до 5 МБ.',
                'constraints' => [
                    new File([
                        'maxSize' => '5M',
                        'mimeTypes' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
                        'mimeTypesMessage' => 'Загрузите изображение в формате JPEG, PNG, WEBP или GIF.',
                    ]),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Charity::class]);
    }
}
