<?php

namespace App\Controller\Admin;

use App\Entity\Image;
use App\Entity\Wishlist;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Validator\Constraints\Image as ImageConstraint;

class WishlistCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Wishlist::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Wishlist')
            ->setEntityLabelInPlural('Wishlists')
            ->setPageTitle(Crud::PAGE_INDEX, 'Wishlists')
            ->setPageTitle(Crud::PAGE_NEW, 'Créer une wishlist')
            ->setPageTitle(Crud::PAGE_EDIT, 'Modifier la wishlist')
            ->setPageTitle(Crud::PAGE_DETAIL, 'Détail de la wishlist')
            ->setSearchFields(['name', 'description'])
            ->setDefaultSort(['id' => 'DESC'])
            ->setEntityPermission('ROLE_ADMIN');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')
            ->hideOnForm();

        yield AssociationField::new('user', 'Utilisateur')
            ->setRequired(true)
            ->setHelp('Utilisateur propriétaire de la wishlist');

        yield TextField::new('name', 'Nom')
            ->setRequired(true);

        yield ImageField::new('uploadedImage', 'Image')
            ->setBasePath('/uploads/wishlists')
            ->setUploadDir('public/uploads/wishlists')
            ->setUploadedFileNamePattern('[timestamp]-[slug].[extension]')
            ->setRequired(false)
            ->setFileConstraints(new ImageConstraint(
                maxSize: '5M',
                mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
            ))
            ->setHelp('Image associée à cette wishlist.');

        yield ChoiceField::new('visibility', 'Visibilité')
            ->setChoices([
                'Tout le monde' => Wishlist::VISIBILITY_EVERYONE,
                'Privée' => Wishlist::VISIBILITY_PRIVATE,
                'Via lien' => Wishlist::VISIBILITY_LINK,
            ])
            ->setRequired(true)
            ->setHelp('Détermine qui peut consulter cette wishlist.');

        yield ChoiceField::new('whoCanBuy', 'Personnes autorisées à acheter')
            ->setChoices([
                'Tout le monde' => Wishlist::PURCHASE_EVERYONE,
                'Amis' => Wishlist::PURCHASE_FRIENDS,
                'Détenteurs du lien' => Wishlist::PURCHASE_LINK,
            ])
            ->allowMultipleChoices()
            ->renderExpanded()
            ->setRequired(true)
            ->setHelp('Tout le monde est exclusif. Amis et détenteurs du lien peuvent être cumulés.');

        yield TextareaField::new('description', 'Description')
            ->hideOnIndex();

        yield ArrayField::new('tags', 'Tags')
            ->setHelp('Tags associés à la wishlist (format liste)');

        yield DateTimeField::new('deletedAt', 'Supprimé le')
            ->hideOnIndex()
            ->hideOnForm()
            ->setRequired(false);

        yield TextField::new('deletedBy', 'Supprimé par')
            ->hideOnIndex()
            ->hideOnForm()
            ->setRequired(false);
    }

    public function persistEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if ($entityInstance instanceof Wishlist && null === $entityInstance->getDeletedBy()) {
            $entityInstance->setDeletedBy('');
        }

        $this->saveUploadedImage($entityManager, $entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if ($entityInstance instanceof Wishlist && null === $entityInstance->getDeletedBy()) {
            $entityInstance->setDeletedBy('');
        }

        $this->saveUploadedImage($entityManager, $entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    private function saveUploadedImage(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if (!$entityInstance instanceof Wishlist || null === $entityInstance->getUploadedImage()) {
            return;
        }

        $image = (new Image())
            ->setFile('wishlists/' . $entityInstance->getUploadedImage());

        $entityManager->persist($image);
        $entityInstance->setImage($image);
    }
}
