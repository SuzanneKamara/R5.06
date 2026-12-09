<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Wishlist;
use App\Repository\FollowedRepository;
use App\Repository\SavedRepository;
use App\Repository\UserRepository;
use App\Repository\WishlistRepository;
use App\Security\PendingFavoriteHandler;
use App\Security\ProductPurchaseHandler;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

class HomeController extends AbstractController
{
    private const PAGE_SIZE = 9;

    #[Route('/', name: 'app_loggedIn', methods: ['GET'])]
    public function index(
        Request $request,
        WishlistRepository $wishlistRepository,
        SavedRepository $savedRepository,
        FollowedRepository $followedRepository,
        PendingFavoriteHandler $pendingFavoriteHandler,
        ProductPurchaseHandler $productPurchaseHandler,
        #[CurrentUser] ?User $user = null,
    ): Response {
        $session = $request->getSession();
        if (null !== $user && $pendingFavoriteHandler->hasPendingFavorites($session)) {
            [$added, $unavailable] = $pendingFavoriteHandler->applyPendingFavorites($session, $user);
            $pendingFavoriteHandler->clearPendingFavorites($session);

            if ($added > 0) {
                $this->addFlash('success', 'La wishlist a été ajoutée à vos favoris.');
            }
            if ($unavailable > 0) {
                $this->addFlash('danger', 'Une wishlist n’est plus disponible et n’a pas pu être ajoutée aux favoris.');
            }
        }
        if (null !== $user) {
            $pendingPurchase = $productPurchaseHandler->applyPendingPurchase($session, $user);
            if ('bought' === $pendingPurchase['status']) {
                $this->addFlash('success', 'Le produit en attente est marqué comme acheté. Aucun paiement n’a été effectué.');
            } elseif ('unavailable' === $pendingPurchase['status']) {
                $this->addFlash('danger', 'Le produit n’est plus disponible ou vous n’êtes plus autorisé à le réserver.');
            } elseif ('verification_required' === $pendingPurchase['status']) {
                $this->addFlash('info', 'Confirmez votre adresse e-mail avant de valider l’achat du produit.');
            }
        }

        if ('1' === $request->query->get('refresh')) {
            $session->set('public_feed_seed', random_int(1, 2147483646));
        }

        $seed = $session->get('public_feed_seed');
        if (!is_int($seed) || $seed < 1 || $seed > 2147483646) {
            $seed = random_int(1, 2147483646);
            $session->set('public_feed_seed', $seed);
        }

        $returnTo = null === $user ? null : $pendingFavoriteHandler->getReturnTo($session);
        if (null !== $returnTo) {
            $pendingFavoriteHandler->clearReturnTo($session);

            if ('search' === $returnTo['section']) {
                return $this->redirectToRoute('app_search', [
                    'q' => $returnTo['query'],
                    'page' => $returnTo['page'],
                ]);
            }
        }

        $page = $this->getPage($request);
        $wishlists = $wishlistRepository->findPublicFeedPage(
            ($page - 1) * self::PAGE_SIZE,
            self::PAGE_SIZE + 1,
            $seed,
            $user,
        );
        $hasNextPage = count($wishlists) > self::PAGE_SIZE;
        $wishlists = array_slice($wishlists, 0, self::PAGE_SIZE);
        $favoriteWishlistIds = null === $user
            ? []
            : $savedRepository->findWishlistIdsForUser($user, $wishlists);
        $followedWishlistIds = null === $user
            ? []
            : $followedRepository->findFollowedWishlistIdsForUser($user, $wishlists);

        return $this->render('homePage.html.twig', [
            'wishlists' => $wishlists,
            'favoriteWishlistIds' => $favoriteWishlistIds,
            'followedWishlistIds' => $followedWishlistIds,
            'page' => $page,
            'hasPreviousPage' => $page > 1,
            'hasNextPage' => $hasNextPage,
        ]);
    }

    #[Route('/search', name: 'app_search', methods: ['GET'])]
    public function search(
        Request $request,
        WishlistRepository $wishlistRepository,
        SavedRepository $savedRepository,
        #[CurrentUser] ?User $user = null,
    ): Response {
        $query = $request->query->get('q', '');
        if (!is_string($query)) {
            throw new BadRequestHttpException('Recherche invalide.');
        }
        $query = trim($query);
        $query = mb_substr($query, 0, 100);
        $page = $this->getPage($request);

        $wishlists = $wishlistRepository->findPublicSearchPage(
            $query,
            ($page - 1) * self::PAGE_SIZE,
            self::PAGE_SIZE + 1,
        );
        $hasNextPage = count($wishlists) > self::PAGE_SIZE;
        $wishlists = array_slice($wishlists, 0, self::PAGE_SIZE);
        $favoriteWishlistIds = null === $user
            ? []
            : $savedRepository->findWishlistIdsForUser($user, $wishlists);

        return $this->render('search/results.html.twig', [
            'query' => $query,
            'wishlists' => $wishlists,
            'favoriteWishlistIds' => $favoriteWishlistIds,
            'page' => $page,
            'hasPreviousPage' => $page > 1,
            'hasNextPage' => $hasNextPage,
        ]);
    }

    #[Route('/search/suggestions', name: 'app_search_suggestions', methods: ['GET'])]
    public function suggestions(
        Request $request,
        WishlistRepository $wishlistRepository,
        UserRepository $userRepository,
    ): JsonResponse {
        $query = $request->query->get('q', '');
        if (!is_string($query)) {
            throw new BadRequestHttpException('Recherche invalide.');
        }
        $query = trim($query);
        if (mb_strlen($query) < 2) {
            return $this->json(['users' => [], 'wishlists' => []]);
        }

        $query = mb_substr($query, 0, 100);
        $users = $userRepository->findPublicSearchMatches($query, 4);
        $wishlists = $wishlistRepository->findPublicSearchMatches($query, 5);

        return $this->json([
            'users' => array_map(fn (User $user): array => [
                'label' => $this->getDisplayName($user),
                'detail' => 'Voir les wishlists de cet utilisateur',
                'avatar' => $this->getAvatarUrl($user->getAvatar()),
                'url' => $this->generateUrl('app_search', ['q' => $this->getDisplayName($user)]),
            ], $users),
            'wishlists' => array_map(fn (Wishlist $wishlist): array => [
                'label' => $wishlist->getName(),
                'detail' => $this->getDisplayName($wishlist->getUser()),
                'avatar' => $this->getAvatarUrl($wishlist->getUser()?->getAvatar()),
                'url' => $this->generateUrl('app_wishlist_show', ['id' => $wishlist->getId()]),
            ], $wishlists),
        ]);
    }

    private function getPage(Request $request): int
    {
        $page = $this->getPositiveInteger($request->query->get('page'));

        return min($page ?? 1, 10000);
    }

    private function getPositiveInteger(mixed $value): ?int
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT);

        return false !== $integer && $integer > 0 ? $integer : null;
    }

    private function getDisplayName(?User $user): string
    {
        return null === $user ? 'Utilisateur' : explode('@', $user->getUserIdentifier(), 2)[0];
    }

    private function getAvatarUrl(?string $avatar): string
    {
        return '/' . ltrim($avatar ?? 'images/profile/avatar.png', '/');
    }
}
