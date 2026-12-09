<?php

namespace App\Controller\Admin;

use App\Entity\Category;
use App\Entity\User;
use App\Entity\Wishlist;
use App\Repository\CategoryRepository;
use App\Repository\UserRepository;
use App\Repository\WishlistRepository;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admin', routeName: 'admin', routes: [
    'index' => ['routePath' => '/all'],
    'new' => ['routePath' => '/create', 'routeName' => 'create'],
    'edit' => ['routePath' => '/editing-{entityId}', 'routeName' => 'editing'],
    'delete' => ['routePath' => '/remove/{entityId}'],
    'detail' => ['routeName' => 'view'],
])]
class DashboardController extends AbstractDashboardController
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly CategoryRepository $categoryRepository,
        private readonly WishlistRepository $wishlistRepository,
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
    ) {
    }

    public function index(): Response
    {
        $usersUrl = $this->adminUrlGenerator
            ->unsetAll()
            ->setController(UserCrudController::class)
            ->setAction(Action::INDEX)
            ->generateUrl();
        $newUserUrl = $this->adminUrlGenerator
            ->unsetAll()
            ->setController(UserCrudController::class)
            ->setAction(Action::NEW)
            ->generateUrl();
        $categoriesUrl = $this->adminUrlGenerator
            ->unsetAll()
            ->setController(CategoryCrudController::class)
            ->setAction(Action::INDEX)
            ->generateUrl();
        $newCategoryUrl = $this->adminUrlGenerator
            ->unsetAll()
            ->setController(CategoryCrudController::class)
            ->setAction(Action::NEW)
            ->generateUrl();
        $wishlistsUrl = $this->adminUrlGenerator
            ->unsetAll()
            ->setController(WishlistCrudController::class)
            ->setAction(Action::INDEX)
            ->generateUrl();
        $newWishlistUrl = $this->adminUrlGenerator
            ->unsetAll()
            ->setController(WishlistCrudController::class)
            ->setAction(Action::NEW)
            ->generateUrl();

        return $this->render('admin/dashboard.html.twig', [
            'userCount' => $this->userRepository->count([]),
            'categoryCount' => $this->categoryRepository->count([]),
            'wishlistCount' => $this->wishlistRepository->count([]),
            'usersUrl' => $usersUrl,
            'newUserUrl' => $newUserUrl,
            'categoriesUrl' => $categoriesUrl,
            'newCategoryUrl' => $newCategoryUrl,
            'wishlistsUrl' => $wishlistsUrl,
            'newWishlistUrl' => $newWishlistUrl,
        ]);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('App');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Dashboard', 'fa fa-home');
        yield MenuItem::linkTo(UserCrudController::class, 'Utilisateurs', 'fa fa-users')
            ->setPermission('ROLE_ADMIN');
        yield MenuItem::linkTo(CategoryCrudController::class, 'Catégories', 'fa fa-tags')
            ->setPermission('ROLE_ADMIN');
        yield MenuItem::linkTo(WishlistCrudController::class, 'Wishlists', 'fa fa-heart')
            ->setPermission('ROLE_ADMIN');
        yield MenuItem::linkTo(ProductCrudController::class, 'Produits', 'fa fa-gift')
            ->setPermission('ROLE_ADMIN');
        yield MenuItem::linkTo(ImageCrudController::class, 'Images', 'fa fa-image')
            ->setPermission('ROLE_ADMIN');
        yield MenuItem::linkTo(FollowedCrudController::class, 'Abonnements', 'fa fa-user-plus')
            ->setPermission('ROLE_ADMIN');
        yield MenuItem::linkTo(SavedCrudController::class, 'Sauvegardes', 'fa fa-bookmark')
            ->setPermission('ROLE_ADMIN');
    }
    
}
