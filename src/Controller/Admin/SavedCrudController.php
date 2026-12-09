<?php

namespace App\Controller\Admin;

use App\Entity\Saved;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;

/** @extends AbstractCrudController<Saved> */
class SavedCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Saved::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Sauvegarde')
            ->setEntityLabelInPlural('Sauvegardes')
            ->setPageTitle(Crud::PAGE_INDEX, 'Sauvegardes')
            ->setPageTitle(Crud::PAGE_NEW, 'Créer une sauvegarde')
            ->setPageTitle(Crud::PAGE_EDIT, 'Modifier la sauvegarde')
            ->setPageTitle(Crud::PAGE_DETAIL, 'Détail de la sauvegarde')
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
        yield IdField::new('id')->hideOnForm();
        yield AssociationField::new('user', 'Utilisateur')->setRequired(true);
        yield AssociationField::new('wishlist', 'Wishlist')->setRequired(true);
    }
}
