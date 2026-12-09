<?php

namespace App\Security;

use App\Entity\Product;
use App\Entity\User;
use App\Entity\Wishlist;
use App\Repository\FollowedRepository;
use App\Repository\ProductRepository;
use App\Repository\WishlistRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

class ProductPurchaseHandler
{
    private const PENDING_PURCHASE_KEY = 'pending_product_purchase';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ProductRepository $productRepository,
        private readonly WishlistRepository $wishlistRepository,
        private readonly FollowedRepository $followedRepository,
    ) {
    }

    public function canViewWishlist(
        ?User $viewer,
        Wishlist $wishlist,
        bool $hasShareLink,
        bool $hasPurchaseLink,
    ): bool {
        if ($wishlist->getUser()?->getId() === $viewer?->getId()) {
            return true;
        }

        return Wishlist::VISIBILITY_EVERYONE === $wishlist->getVisibility()
            || (Wishlist::VISIBILITY_LINK === $wishlist->getVisibility() && $hasShareLink)
            || (
                $hasPurchaseLink
                && in_array(Wishlist::PURCHASE_LINK, $wishlist->getWhoCanBuy(), true)
            );
    }

    public function canPurchase(?User $buyer, Wishlist $wishlist, bool $hasPurchaseLink): bool
    {
        if ($wishlist->getUser()?->getId() === $buyer?->getId()) {
            return true;
        }

        $permissions = $wishlist->getWhoCanBuy();
        if (in_array(Wishlist::PURCHASE_EVERYONE, $permissions, true)) {
            return true;
        }

        if (
            $hasPurchaseLink
            && in_array(Wishlist::PURCHASE_LINK, $permissions, true)
        ) {
            return true;
        }

        $owner = $wishlist->getUser();

        return null !== $buyer
            && null !== $owner
            && in_array(Wishlist::PURCHASE_FRIENDS, $permissions, true)
            && $this->followedRepository->areMutualFollowers($buyer, $owner);
    }

    public function rememberPendingPurchase(
        SessionInterface $session,
        Wishlist $wishlist,
        Product $product,
        bool $hasShareLink,
        bool $hasPurchaseLink,
    ): void {
        $wishlistId = $wishlist->getId();
        $productId = $product->getId();
        if (null === $wishlistId || null === $productId) {
            throw new \LogicException('A persisted wishlist and product are required.');
        }

        $session->set(self::PENDING_PURCHASE_KEY, [
            'wishlistId' => $wishlistId,
            'productId' => $productId,
            'hasShareLink' => $hasShareLink,
            'hasPurchaseLink' => $hasPurchaseLink,
        ]);
    }

    /**
     * @return array{status: string, wishlistId?: int}
     */
    public function applyPendingPurchase(SessionInterface $session, User $buyer): array
    {
        $pending = $session->get(self::PENDING_PURCHASE_KEY);
        if (!is_array($pending)) {
            return ['status' => 'none'];
        }

        $wishlistId = $pending['wishlistId'] ?? null;
        $productId = $pending['productId'] ?? null;
        $hasShareLink = $pending['hasShareLink'] ?? null;
        $hasPurchaseLink = $pending['hasPurchaseLink'] ?? null;
        if (
            !is_int($wishlistId)
            || !is_int($productId)
            || !is_bool($hasShareLink)
            || !is_bool($hasPurchaseLink)
        ) {
            $session->remove(self::PENDING_PURCHASE_KEY);

            return ['status' => 'unavailable'];
        }

        if (null === $buyer->getVerifiedAt()) {
            return ['status' => 'verification_required', 'wishlistId' => $wishlistId];
        }

        $wishlist = $this->wishlistRepository->findOneBy([
            'id' => $wishlistId,
            'deletedAt' => null,
        ]);
        if (null === $wishlist) {
            $session->remove(self::PENDING_PURCHASE_KEY);

            return ['status' => 'unavailable'];
        }

        $product = $this->productRepository->findOneBy([
            'id' => $productId,
            'wishlist' => $wishlist,
        ]);
        if (
            null === $product
            || null !== $product->getInactivatedAt()
            || !$this->canViewWishlist($buyer, $wishlist, $hasShareLink, $hasPurchaseLink)
            || !$this->canPurchase($buyer, $wishlist, $hasPurchaseLink)
        ) {
            $session->remove(self::PENDING_PURCHASE_KEY);

            return ['status' => 'unavailable', 'wishlistId' => $wishlistId];
        }

        if (!$this->markAsBought($product)) {
            $session->remove(self::PENDING_PURCHASE_KEY);

            return ['status' => 'unavailable', 'wishlistId' => $wishlistId];
        }

        $session->remove(self::PENDING_PURCHASE_KEY);

        return ['status' => 'bought', 'wishlistId' => $wishlistId];
    }

    public function markAsBought(Product $product): bool
    {
        if (
            null !== $product->getInactivatedAt()
            || null !== $product->getBroughtAt()
            || null !== $product->getReceivedAt()
        ) {
            return false;
        }

        $product->setBroughtAt(new \DateTimeImmutable());
        $this->entityManager->flush();

        return true;
    }

    public function markAsReceived(Product $product): bool
    {
        if (
            null !== $product->getInactivatedAt()
            || null === $product->getBroughtAt()
            || null !== $product->getReceivedAt()
        ) {
            return false;
        }

        $product->setReceivedAt(new \DateTimeImmutable());
        $this->entityManager->flush();

        return true;
    }

    public function deactivate(Product $product): bool
    {
        if (null !== $product->getInactivatedAt()) {
            return false;
        }

        $product->setInactivatedAt(new \DateTimeImmutable());
        $this->entityManager->flush();

        return true;
    }
}
