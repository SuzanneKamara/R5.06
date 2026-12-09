<?php

namespace App\Controller\Admin;

use App\Entity\Product;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use App\Entity\Image;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Validator\Constraints\Image as ImageConstraint;

/** @extends AbstractCrudController<Product> */
class ProductCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Product::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Produit')
            ->setEntityLabelInPlural('Produits')
            ->setPageTitle(Crud::PAGE_INDEX, 'Produits')
            ->setPageTitle(Crud::PAGE_NEW, 'Créer un produit')
            ->setPageTitle(Crud::PAGE_EDIT, 'Modifier le produit')
            ->setPageTitle(Crud::PAGE_DETAIL, 'Détail du produit')
            ->setSearchFields(['name', 'brand', 'description'])
            ->setDefaultSort(['id' => 'DESC'])
            ->setEntityPermission('ROLE_ADMIN');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function createEntity(string $entityFqcn): object
    {
        return (new Product())
            ->setCreatedAt(new \DateTimeImmutable())
            ->setQuantity(1);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield AssociationField::new('wishlist', 'Wishlist')->setRequired(true);
        yield TextField::new('name', 'Nom')->setRequired(true);
        yield TextField::new('brand', 'Marque')->setRequired(false);
        yield AssociationField::new('category', 'Catégorie')->setRequired(true);
        yield TextField::new('link', 'Lien')->setRequired(true);
        yield ImageField::new('uploadedImage', 'Image')
            ->setBasePath('/uploads/products')
            ->setUploadDir('public/uploads/products')
            ->setUploadedFileNamePattern('[timestamp]-[slug].[extension]')
            ->setRequired(false)
            ->setFileConstraints(new ImageConstraint(
                maxSize: '5M',
                mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
            ))
            ->setHelp('Formats acceptés : JPEG, PNG ou WebP.');
        yield MoneyField::new('price', 'Prix')
            ->setCurrency('EUR')
            ->setStoredAsCents(false)
            ->setRequired(false);
        yield IntegerField::new('quantity', 'Quantité')
            ->setRequired(true)
            ->setHelp('Nombre d’exemplaires demandés.');
        yield TextareaField::new('description', 'Description')->setRequired(false);
        yield DateTimeField::new('broughtAt', 'Acheté le')
            ->hideOnForm();
        yield DateTimeField::new('receivedAt', 'Reçu le')
            ->hideOnForm();
        yield DateTimeField::new('inactivatedAt', 'Désactivé le')
            ->hideOnForm();
        yield DateTimeField::new('createdAt', 'Créé le')
            ->hideOnForm()
            ->setRequired(false);
    }

    public function persistEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $this->saveUploadedImage($entityManager, $entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $this->saveUploadedImage($entityManager, $entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    private function saveUploadedImage(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if (!$entityInstance instanceof Product || null === $entityInstance->getUploadedImage()) {
            return;
        }

        $image = (new Image())
            ->setFile('products/' . $entityInstance->getUploadedImage());

        $entityManager->persist($image);
        $entityInstance->setImage($image);
    }
}
