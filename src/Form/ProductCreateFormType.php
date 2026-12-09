<?php

namespace App\Form;

use App\Entity\Product;
use App\Entity\Category;
use App\Repository\CategoryRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image as ImageConstraint;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Url;

class ProductCreateFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'query_builder' => static fn (CategoryRepository $repository) => $repository->createQueryBuilder('category')
                    ->orderBy('category.name', 'ASC'),
                'choice_label' => 'name',
                'expanded' => true,
                'label' => 'Catégorie *',
                'placeholder' => false,
                'required' => false,
                'constraints' => [
                    new NotNull(message: 'Choisissez une catégorie de produit.'),
                ],
            ])
            ->add('name', TextType::class, [
                'label' => 'Nom du produit *',
                'constraints' => [
                    new NotBlank(message: 'Saisissez le nom du produit.'),
                    new Length(max: 255, maxMessage: 'Le nom ne peut pas dépasser {{ limit }} caractères.'),
                ],
                'attr' => [
                    'maxlength' => 255,
                    'placeholder' => 'Nom du produit *',
                    'data-product-field' => 'name',
                ],
            ])
            ->add('brand', TextType::class, [
                'label' => 'Marque',
                'required' => false,
                'empty_data' => null,
                'constraints' => [
                    new Length(max: 255, maxMessage: 'La marque ne peut pas dépasser {{ limit }} caractères.'),
                ],
                'attr' => [
                    'maxlength' => 255,
                    'placeholder' => 'Marque',
                    'data-product-field' => 'brand',
                ],
            ])
            ->add('link', TextType::class, [
                'label' => 'Lien *',
                'constraints' => [
                    new NotBlank(message: 'Saisissez le lien du produit.'),
                    new Url(
                        message: 'Saisissez une URL HTTP ou HTTPS valide.',
                        protocols: ['http', 'https'],
                    ),
                ],
                'attr' => [
                    'placeholder' => 'Lien *',
                    'data-product-field' => 'link',
                ],
            ])
            ->add('color', TextType::class, [
                'label' => 'Couleur',
                'required' => false,
                'empty_data' => null,
                'constraints' => [
                    new Length(max: 100, maxMessage: 'La couleur ne peut pas dépasser {{ limit }} caractères.'),
                ],
                'attr' => [
                    'maxlength' => 100,
                    'placeholder' => 'Couleur',
                    'data-product-field' => 'color',
                ],
            ])
            ->add('size', TextType::class, [
                'label' => 'Taille',
                'required' => false,
                'empty_data' => null,
                'constraints' => [
                    new Length(max: 100, maxMessage: 'La taille ne peut pas dépasser {{ limit }} caractères.'),
                ],
                'attr' => [
                    'maxlength' => 100,
                    'placeholder' => 'Taille',
                    'data-product-field' => 'size',
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'empty_data' => null,
                'constraints' => [
                    new Length(max: 2000, maxMessage: 'La description ne peut pas dépasser {{ limit }} caractères.'),
                ],
                'attr' => [
                    'maxlength' => 2000,
                    'placeholder' => 'Description',
                    'rows' => 2,
                    'data-product-field' => 'description',
                ],
            ])
            ->add('image', FileType::class, [
                'label' => false,
                'mapped' => false,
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
                    'data-product-image-input' => '',
                ],
            ])
            ->add('sourceProductId', HiddenType::class, [
                'mapped' => false,
                'required' => false,
                'attr' => [
                    'data-product-source-id' => '',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Product::class,
            'csrf_token_id' => 'product_create',
        ]);
    }
}
