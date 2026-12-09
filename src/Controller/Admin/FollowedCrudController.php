<?php

namespace App\Controller\Admin;

use App\Entity\Followed;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;

/** @extends AbstractCrudController<Followed> */
class FollowedCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Followed::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Abonnement')
            ->setEntityLabelInPlural('Abonnements')
            ->setPageTitle(Crud::PAGE_INDEX, 'Abonnements')
            ->setPageTitle(Crud::PAGE_NEW, 'Créer un abonnement')
            ->setPageTitle(Crud::PAGE_EDIT, 'Modifier l’abonnement')
            ->setPageTitle(Crud::PAGE_DETAIL, 'Détail de l’abonnement')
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
        yield AssociationField::new('followed', 'Utilisateur suivi')->setRequired(true);
        yield AssociationField::new('follower', 'Abonné')->setRequired(true);
    }
}
