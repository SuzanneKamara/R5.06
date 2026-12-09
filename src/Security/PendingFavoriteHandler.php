<?php

namespace App\Security;

use App\Entity\User;
use App\Entity\Saved;
use App\Entity\Wishlist;
use App\Repository\SavedRepository;
use App\Repository\WishlistRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

class PendingFavoriteHandler
{
    private const PENDING_FAVORITES_KEY = 'pending_public_favorites';
    private const RETURN_TO_KEY = 'pending_favorite_return_to';

    public function __construct(
        private readonly WishlistRepository $wishlistRepository,
        private readonly SavedRepository $savedRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function rememberFavorite(SessionInterface $session, int $wishlistId): void
    {
        $ids = $session->get(self::PENDING_FAVORITES_KEY, []);
        if (!is_array($ids)) {
            $ids = [];
        }

        $validIds = [];
        foreach ($ids as $id) {
            if (is_int($id) && $id > 0) {
                $validIds[] = $id;
            }
        }

        $validIds[] = $wishlistId;
        $session->set(self::PENDING_FAVORITES_KEY, array_slice(array_values(array_unique($validIds)), -20));
    }

    public function rememberReturnTo(SessionInterface $session, string $section, string $query, int $page): void
    {
        if (!in_array($section, ['feed', 'search'], true)) {
            return;
        }

        $session->set(self::RETURN_TO_KEY, [
            'section' => $section,
            'query' => mb_substr($query, 0, 100),
            'page' => max(1, min($page, 10000)),
        ]);
    }

    public function hasPendingFavorites(SessionInterface $session): bool
    {
        return [] !== $this->getPendingIds($session);
    }

    /**
     * @return array{int, int} Number added and number no longer available
     */
    public function applyPendingFavorites(SessionInterface $session, User $user): array
    {
        $ids = $this->getPendingIds($session);
        if ([] === $ids) {
            return [0, 0];
        }

        $wishlists = $this->wishlistRepository->findPublicWishlistsByIds($ids);
        $availableIds = array_map(
            static fn (Wishlist $wishlist): int => $wishlist->getId()
                ?? throw new \LogicException('A persisted wishlist must have an ID.'),
            $wishlists,
        );
        $existingIds = $this->savedRepository->findWishlistIdsForUser($user, $wishlists);
        $existingIds = array_flip($existingIds);
        $added = 0;

        foreach ($wishlists as $wishlist) {
            $wishlistId = $wishlist->getId()
                ?? throw new \LogicException('A persisted wishlist must have an ID.');
            if (!isset($existingIds[$wishlistId])) {
                $this->entityManager->persist(
                    (new Saved())
                        ->setUser($user)
                        ->setWishlist($wishlist),
                );
                ++$added;
            }
        }

        $this->entityManager->flush();

        return [$added, count(array_diff($ids, $availableIds))];
    }

    /**
     * @return array{section: string, query: string, page: int}|null
     */
    public function getReturnTo(SessionInterface $session): ?array
    {
        $value = $session->get(self::RETURN_TO_KEY);
        if (
            !is_array($value)
            || !isset($value['section'], $value['query'], $value['page'])
            || !in_array($value['section'], ['feed', 'search'], true)
            || !is_string($value['query'])
            || !is_int($value['page'])
        ) {
            return null;
        }

        return [
            'section' => $value['section'],
            'query' => $value['query'],
            'page' => max(1, min($value['page'], 10000)),
        ];
    }

    public function clearPendingFavorites(SessionInterface $session): void
    {
        $session->remove(self::PENDING_FAVORITES_KEY);
    }

    public function clearReturnTo(SessionInterface $session): void
    {
        $session->remove(self::RETURN_TO_KEY);
    }

    /**
     * @return list<int>
     */
    private function getPendingIds(SessionInterface $session): array
    {
        $ids = $session->get(self::PENDING_FAVORITES_KEY, []);
        if (!is_array($ids)) {
            return [];
        }

        return array_values(array_filter(
            $ids,
            static fn (mixed $id): bool => is_int($id) && $id > 0,
        ));
    }
}
