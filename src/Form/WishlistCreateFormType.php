<?php

namespace App\Form;

use App\Dto\WishlistCreateData;
use App\Entity\Wishlist;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Count;
use Symfony\Component\Validator\Constraints\Image as ImageConstraint;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class WishlistCreateFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom de la liste',
                'constraints' => [
                    new NotBlank(message: 'Veuillez saisir un nom pour la liste.'),
                    new Length(
                        max: 255,
                        maxMessage: 'Le nom ne peut pas dépasser {{ limit }} caractères.',
                    ),
                ],
                'attr' => [
                    'maxlength' => 255,
                    'placeholder' => 'Nom de la liste *',
                ],
            ])
            ->add('tags', CollectionType::class, [
                'entry_type' => TextType::class,
                'entry_options' => [
                    'label' => false,
                    'required' => false,
                    'empty_data' => '',
                    'constraints' => [
                        new Length(
                            max: 40,
                            maxMessage: 'Un tag ne peut pas dépasser {{ limit }} caractères.',
                        ),
                    ],
                    'attr' => [
                        'maxlength' => 40,
                        'placeholder' => 'Tag',
                    ],
                ],
                'allow_add' => true,
                'allow_delete' => true,
                'delete_empty' => true,
                'constraints' => [
                    new Count(
                        max: 8,
                        maxMessage: 'Vous ne pouvez pas ajouter plus de {{ limit }} tags.',
                    ),
                ],
                'required' => false,
                'prototype' => true,
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'empty_data' => null,
                'constraints' => [
                    new Length(
                        max: 2000,
                        maxMessage: 'La description ne peut pas dépasser {{ limit }} caractères.',
                    ),
                ],
                'attr' => [
                    'maxlength' => 2000,
                    'placeholder' => 'Description',
                    'rows' => 1,
                ],
            ])
            ->add('visibility', ChoiceType::class, [
                'label' => 'Visibilité',
                'choices' => [
                    'Tout le monde' => Wishlist::VISIBILITY_EVERYONE,
                    'Privé' => Wishlist::VISIBILITY_PRIVATE,
                    'Via lien' => Wishlist::VISIBILITY_LINK,
                ],
                'expanded' => true,
                'required' => true,
            ])
            ->add('whoCanBuy', ChoiceType::class, [
                'label' => 'Personnes autorisées à acheter',
                'choices' => [
                    'Tout le monde' => Wishlist::PURCHASE_EVERYONE,
                    'Amis' => Wishlist::PURCHASE_FRIENDS,
                    'Détenteurs du lien' => Wishlist::PURCHASE_LINK,
                ],
                'expanded' => true,
                'multiple' => true,
                'required' => true,
                'constraints' => [
                    new Count(
                        min: 1,
                        minMessage: 'Choisissez au moins une catégorie de personnes autorisées.',
                    ),
                ],
            ])
            ->add('image', FileType::class, [
                'label' => 'Image de la wishlist',
                'required' => false,
                'constraints' => [
                    new ImageConstraint(
                        maxSize: '5M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        mimeTypesMessage: 'Choisissez une image JPEG, PNG ou WebP.',
                    ),
                ],
                'attr' => [
                    'accept' => 'image/jpeg,image/png,image/webp',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => WishlistCreateData::class,
            'csrf_token_id' => 'wishlist_create',
        ]);
    }
}
