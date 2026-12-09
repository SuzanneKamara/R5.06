<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpKernel\KernelInterface;
use App\Repository\SavedRepository;
use App\Repository\ProductRepository;
use App\Repository\WishlistRepository;
use App\Form\ProductCreateFormType;
use App\Entity\Image;
use App\Entity\Product;
use App\Entity\Wishlist;
use App\Security\PendingFavoriteHandler;
use App\Security\ProductPurchaseHandler;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use App\Entity\User;
use Symfony\Component\HttpFoundation\File\UploadedFile;

#[Route('/wishlist', name: 'app_wishlist')]
class WishlistController extends AbstractController
{
    #[Route('/{id}', name: '_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(
        int $id,
        Request $request,
        WishlistRepository $wishlistRepository,
        ProductRepository $productRepository,
        ProductPurchaseHandler $productPurchaseHandler,
        #[CurrentUser] ?User $user = null,
    ): Response {
        $wishlist = $wishlistRepository->findOneBy([
            'id' => $id,
            'deletedAt' => null,
        ]);

        if (null === $wishlist) {
            throw $this->createNotFoundException('Wishlist introuvable.');
        }

        $isOwner = null !== $user && $wishlist->getUser()?->getId() === $user->getId();
        $uriSigner = new UriSigner((string) $this->getParameter('kernel.secret'));
        $hasValidSignature = $uriSigner->checkRequest($request);
        $hasValidPurchaseLink = $hasValidSignature
            && '1' === $request->query->get('purchase')
            && in_array(Wishlist::PURCHASE_LINK, $wishlist->getWhoCanBuy(), true);
        $hasValidShareLink = $hasValidSignature && !$hasValidPurchaseLink;
        if (!$productPurchaseHandler->canViewWishlist($user, $wishlist, $hasValidShareLink, $hasValidPurchaseLink)) {
            throw $this->createNotFoundException('Wishlist introuvable.');
        }

        $visibility = $wishlist->getVisibility();
        $shareUrl = $isOwner && Wishlist::VISIBILITY_LINK === $visibility
            ? $uriSigner->sign($this->generateUrl(
                'app_wishlist_show',
                ['id' => $wishlist->getId()],
                UrlGeneratorInterface::ABSOLUTE_URL,
            ))
            : null;
        $purchaseUrl = $isOwner && in_array(Wishlist::PURCHASE_LINK, $wishlist->getWhoCanBuy(), true)
            ? $uriSigner->sign($this->generateUrl(
                'app_wishlist_show',
                ['id' => $wishlist->getId(), 'purchase' => '1'],
                UrlGeneratorInterface::ABSOLUTE_URL,
            ))
            : null;

        $productForm = $isOwner
            ? $this->createForm(ProductCreateFormType::class, new Product())
            : null;

        return $this->renderWishlistDetail(
            $wishlist,
            $user,
            $isOwner,
            $hasValidShareLink,
            $hasValidPurchaseLink,
            $shareUrl,
            $purchaseUrl,
            $productForm,
            '1' === $request->query->get('createProduct'),
            $wishlistRepository,
            $productRepository,
            $uriSigner,
            $productPurchaseHandler,
        );
    }

    #[Route('/{id}/products', name: '_product_create', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function createProduct(
        int $id,
        Request $request,
        #[CurrentUser] User $user,
        WishlistRepository $wishlistRepository,
        ProductRepository $productRepository,
        EntityManagerInterface $entityManager,
        KernelInterface $kernel,
        ProductPurchaseHandler $productPurchaseHandler,
    ): Response {
        $wishlist = $wishlistRepository->findOneBy([
            'id' => $id,
            'deletedAt' => null,
        ]);
        if (null === $wishlist) {
            throw $this->createNotFoundException('Wishlist introuvable.');
        }

        $uriSigner = new UriSigner((string) $this->getParameter('kernel.secret'));
        $hasValidShareLink = $uriSigner->checkRequest($request);
        $isOwner = $wishlist->getUser()?->getId() === $user->getId();
        if (
            !$isOwner
            && Wishlist::VISIBILITY_EVERYONE !== $wishlist->getVisibility()
            && !(Wishlist::VISIBILITY_LINK === $wishlist->getVisibility() && $hasValidShareLink)
        ) {
            throw $this->createNotFoundException('Wishlist introuvable.');
        }
        if (!$isOwner) {
            throw $this->createAccessDeniedException('Vous ne pouvez ajouter un produit qu’à votre propre wishlist.');
        }

        $product = (new Product())
            ->setWishlist($wishlist)
            ->setCreatedAt(new \DateTimeImmutable())
            ->setQuantity(1);
        $form = $this->createForm(ProductCreateFormType::class, $product);
        $form->handleRequest($request);
        if (!$form->isSubmitted()) {
            throw new BadRequestHttpException('Formulaire produit invalide.');
        }

        if (!$form->isValid()) {
            return $this->renderWishlistDetail(
                $wishlist,
                $user,
                $isOwner,
                $hasValidShareLink,
                false,
                $this->createShareUrl($wishlist, $isOwner),
                $this->createPurchaseUrl($wishlist, $isOwner),
                $form,
                true,
                $wishlistRepository,
                $productRepository,
                $uriSigner,
                $productPurchaseHandler,
            );
        }

        $sourceProduct = null;
        $sourceProductId = $form->get('sourceProductId')->getData();
        if ('' !== $sourceProductId && null !== $sourceProductId) {
            $sourceProductId = filter_var($sourceProductId, FILTER_VALIDATE_INT);
            $sourceProduct = false !== $sourceProductId ? $productRepository->find($sourceProductId) : null;
            $sourceWishlist = $sourceProduct?->getWishlist();
            $sourceIsAccessible = null !== $sourceWishlist
                && null === $sourceWishlist->getDeletedAt()
                && null === $sourceProduct->getInactivatedAt()
                && (
                    $sourceWishlist->getUser()?->getId() === $user->getId()
                    || Wishlist::VISIBILITY_EVERYONE === $sourceWishlist->getVisibility()
                );

            if (!$sourceIsAccessible) {
                $form->addError(new FormError('Le produit sélectionné n’est plus disponible.'));

                return $this->renderWishlistDetail(
                    $wishlist,
                    $user,
                    $isOwner,
                    $hasValidShareLink,
                    false,
                    $this->createShareUrl($wishlist, $isOwner),
                    $this->createPurchaseUrl($wishlist, $isOwner),
                    $form,
                    true,
                    $wishlistRepository,
                    $productRepository,
                    $uriSigner,
                    $productPurchaseHandler,
                );
            }

            if (null === $form->get('image')->getData()) {
                $product->setImage($sourceProduct->getImage());
            }
        }

        $uploadedImage = $form->get('image')->getData();
        if ($uploadedImage instanceof UploadedFile) {
            $uploadDirectory = $kernel->getProjectDir() . '/public/uploads/products';
            if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0775, true) && !is_dir($uploadDirectory)) {
                throw new \RuntimeException('Impossible de créer le dossier des images de produits.');
            }

            $extension = match ($uploadedImage->getMimeType()) {
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => throw new \UnexpectedValueException('Le type d’image validé est inattendu.'),
            };
            $filename = bin2hex(random_bytes(16)) . '.' . $extension;
            $uploadedImage->move($uploadDirectory, $filename);

            $image = (new Image())->setFile('products/' . $filename);
            $entityManager->persist($image);
            $product->setImage($image);
        }

        $entityManager->persist($product);
        $entityManager->flush();
        $this->addFlash('success', 'Le produit a été ajouté à cette wishlist.');

        return $this->redirectToRoute('app_wishlist_show', ['id' => $wishlist->getId()]);
    }

    #[Route('/{wishlistId}/products/{productId}/buy', name: '_product_buy', methods: ['POST'], requirements: ['wishlistId' => '\d+', 'productId' => '\d+'])]
    public function buyProduct(
        int $wishlistId,
        int $productId,
        Request $request,
        WishlistRepository $wishlistRepository,
        ProductRepository $productRepository,
        ProductPurchaseHandler $productPurchaseHandler,
        #[CurrentUser] ?User $user = null,
    ): Response {
        $wishlist = $wishlistRepository->findOneBy(['id' => $wishlistId, 'deletedAt' => null]);
        if (null === $wishlist) {
            throw $this->createNotFoundException('Wishlist introuvable.');
        }

        [$hasShareLink, $hasPurchaseLink] = $this->getSignedWishlistAccess($request, $wishlist);
        if (!$productPurchaseHandler->canViewWishlist($user, $wishlist, $hasShareLink, $hasPurchaseLink)) {
            throw $this->createNotFoundException('Wishlist introuvable.');
        }

        $product = $productRepository->findOneBy(['id' => $productId, 'wishlist' => $wishlist]);
        if (null === $product || null !== $product->getInactivatedAt()) {
            throw $this->createNotFoundException('Produit introuvable.');
        }

        $token = $request->request->get('_token');
        if (!is_string($token) || !$this->isCsrfTokenValid('buy_product_' . $productId, $token)) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
        if (!$productPurchaseHandler->canPurchase($user, $wishlist, $hasPurchaseLink)) {
            throw $this->createAccessDeniedException('Vous n’êtes pas autorisé à acheter ce produit.');
        }

        $isOwner = null !== $user && $wishlist->getUser()?->getId() === $user->getId();
        if (!$isOwner && (null === $user || null === $user->getVerifiedAt())) {
            $productPurchaseHandler->rememberPendingPurchase(
                $request->getSession(),
                $wishlist,
                $product,
                $hasShareLink,
                $hasPurchaseLink,
            );
            $this->addFlash('info', null === $user
                ? 'Créez un compte pour confirmer l’achat du produit. Aucun paiement ne sera effectué.'
                : 'Confirmez votre adresse e-mail pour valider l’achat du produit.');

            return null === $user
                ? $this->redirectToRoute('app_register')
                : $this->redirectToUrl($this->createWishlistReturnUrl(
                    $wishlist,
                    new UriSigner((string) $this->getParameter('kernel.secret')),
                    $hasShareLink,
                    $hasPurchaseLink,
                ));
        }

        if (!$productPurchaseHandler->markAsBought($product)) {
            $this->addFlash('info', 'Ce produit n’est plus disponible à l’achat.');
        } else {
            $this->addFlash('success', 'Le produit est marqué comme acheté. Aucun paiement n’a été effectué.');
        }

        return $this->redirectToUrl($this->createWishlistReturnUrl(
            $wishlist,
            new UriSigner((string) $this->getParameter('kernel.secret')),
            $hasShareLink,
            $hasPurchaseLink,
        ));
    }

    #[Route('/{wishlistId}/products/{productId}/receive', name: '_product_receive', methods: ['POST'], requirements: ['wishlistId' => '\d+', 'productId' => '\d+'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function receiveProduct(
        int $wishlistId,
        int $productId,
        Request $request,
        WishlistRepository $wishlistRepository,
        ProductRepository $productRepository,
        ProductPurchaseHandler $productPurchaseHandler,
        #[CurrentUser] User $user,
    ): Response {
        $wishlist = $wishlistRepository->findOneBy(['id' => $wishlistId, 'user' => $user, 'deletedAt' => null]);
        if (null === $wishlist) {
            throw $this->createNotFoundException('Wishlist introuvable.');
        }

        $product = $productRepository->findOneBy(['id' => $productId, 'wishlist' => $wishlist]);
        if (null === $product || null !== $product->getInactivatedAt()) {
            throw $this->createNotFoundException('Produit introuvable.');
        }

        $token = $request->request->get('_token');
        if (!is_string($token) || !$this->isCsrfTokenValid('receive_product_' . $productId, $token)) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        if (!$productPurchaseHandler->markAsReceived($product)) {
            $this->addFlash('info', 'Ce produit ne peut pas être confirmé comme reçu.');
        } else {
            $this->addFlash('success', 'La réception du produit est confirmée.');
        }

        return $this->redirectToRoute('app_wishlist_show', ['id' => $wishlistId]);
    }

    #[Route('/{wishlistId}/products/{productId}/delete', name: '_product_delete', methods: ['POST'], requirements: ['wishlistId' => '\d+', 'productId' => '\d+'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function deleteProduct(
        int $wishlistId,
        int $productId,
        Request $request,
        WishlistRepository $wishlistRepository,
        ProductRepository $productRepository,
        ProductPurchaseHandler $productPurchaseHandler,
        #[CurrentUser] User $user,
    ): Response {
        $wishlist = $wishlistRepository->findOneBy(['id' => $wishlistId, 'user' => $user, 'deletedAt' => null]);
        if (null === $wishlist) {
            throw $this->createNotFoundException('Wishlist introuvable.');
        }

        $product = $productRepository->findOneBy(['id' => $productId, 'wishlist' => $wishlist]);
        if (null === $product || null !== $product->getInactivatedAt()) {
            throw $this->createNotFoundException('Produit introuvable.');
        }

        $token = $request->request->get('_token');
        if (!is_string($token) || !$this->isCsrfTokenValid('delete_product_' . $productId, $token)) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        if (!$productPurchaseHandler->deactivate($product)) {
            $this->addFlash('info', 'Ce produit a déjà été supprimé.');
        } else {
            $this->addFlash('success', 'Le produit a été supprimé de la wishlist.');
        }

        return $this->redirectToRoute('app_wishlist_show', ['id' => $wishlistId]);
    }

    #[Route('/{wishlistId}/products/{productId}/copy', name: '_product_copy', methods: ['POST'], requirements: ['wishlistId' => '\d+', 'productId' => '\d+'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function copyProduct(
        int $wishlistId,
        int $productId,
        Request $request,
        #[CurrentUser] User $user,
        WishlistRepository $wishlistRepository,
        ProductRepository $productRepository,
        EntityManagerInterface $entityManager,
        ProductPurchaseHandler $productPurchaseHandler,
    ): Response {
        $sourceWishlist = $wishlistRepository->findOneBy([
            'id' => $wishlistId,
            'deletedAt' => null,
        ]);
        if (null === $sourceWishlist) {
            throw $this->createNotFoundException('Wishlist introuvable.');
        }

        [$hasShareLink, $hasPurchaseLink] = $this->getSignedWishlistAccess($request, $sourceWishlist);
        if (!$productPurchaseHandler->canViewWishlist($user, $sourceWishlist, $hasShareLink, $hasPurchaseLink)) {
            throw $this->createNotFoundException('Wishlist introuvable.');
        }

        $sourceProduct = $productRepository->findOneBy([
            'id' => $productId,
            'wishlist' => $sourceWishlist,
        ]);
        if (null === $sourceProduct || null !== $sourceProduct->getInactivatedAt()) {
            throw $this->createNotFoundException('Produit introuvable.');
        }

        $token = $request->request->get('_token');
        if (!is_string($token) || !$this->isCsrfTokenValid('copy_product_' . $productId, $token)) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $targetWishlistId = $request->request->get('targetWishlistId');
        $targetWishlistId = is_string($targetWishlistId)
            ? filter_var($targetWishlistId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;
        if (false === $targetWishlistId) {
            throw new BadRequestHttpException('Wishlist de destination invalide.');
        }

        $targetWishlist = $wishlistRepository->findOneBy([
            'id' => $targetWishlistId,
            'user' => $user,
            'deletedAt' => null,
        ]);
        if (null === $targetWishlist) {
            throw $this->createNotFoundException('Wishlist de destination introuvable.');
        }

        if ($sourceWishlist->getId() === $targetWishlist->getId()) {
            $this->addFlash('info', 'Ce produit est déjà dans cette wishlist.');

            return $this->redirectToRoute('app_wishlist_show', ['id' => $targetWishlist->getId()]);
        }

        $existingProduct = $productRepository->findOneBy([
            'wishlist' => $targetWishlist,
            'name' => $sourceProduct->getName(),
            'link' => $sourceProduct->getLink(),
        ]);
        if (null !== $existingProduct) {
            $this->addFlash('info', 'Ce produit est déjà présent dans cette wishlist.');

            return $this->redirectToRoute('app_wishlist_show', ['id' => $targetWishlist->getId()]);
        }

        $copy = (new Product())
            ->setWishlist($targetWishlist)
            ->setName((string) $sourceProduct->getName())
            ->setBrand($sourceProduct->getBrand())
            ->setCategory($sourceProduct->getCategory())
            ->setLink((string) $sourceProduct->getLink())
            ->setImage($sourceProduct->getImage())
            ->setDescription($sourceProduct->getDescription())
            ->setColor($sourceProduct->getColor())
            ->setSize($sourceProduct->getSize())
            ->setCreatedAt(new \DateTimeImmutable())
            ->setQuantity($sourceProduct->getQuantity() ?? 1);
        if (null !== $sourceProduct->getPrice()) {
            $copy->setPrice($sourceProduct->getPrice());
        }
        $entityManager->persist($copy);
        $entityManager->flush();
        $this->addFlash('success', 'Le produit a été ajouté à votre wishlist.');

        return $this->redirectToRoute('app_wishlist_show', ['id' => $targetWishlist->getId()]);
    }

    #[Route('/products/suggestions', name: '_product_suggestions', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function productSuggestions(
        Request $request,
        #[CurrentUser] User $user,
        ProductRepository $productRepository,
    ): JsonResponse {
        $term = $request->query->get('q', '');
        if (!is_string($term)) {
            throw new BadRequestHttpException('Recherche invalide.');
        }
        $term = mb_substr(trim($term), 0, 100);
        if (mb_strlen($term) < 2) {
            return $this->json(['products' => []]);
        }

        $products = array_map(
            static function (Product $product) use ($request): array {
                $imageFile = $product->getImage()?->getFile();

                return [
                    'id' => $product->getId(),
                    'name' => $product->getName(),
                    'brand' => $product->getBrand(),
                    'categoryId' => $product->getCategory()?->getId(),
                    'link' => $product->getLink(),
                    'color' => $product->getColor(),
                    'size' => $product->getSize(),
                    'description' => $product->getDescription(),
                    'imageUrl' => null === $imageFile
                        ? null
                        : rtrim($request->getBasePath(), '/') . '/uploads/' . ltrim($imageFile, '/'),
                ];
            },
            $productRepository->searchAvailableForUser($user, $term),
        );

        return $this->json(['products' => $products])
            ->setPrivate()
            ->setMaxAge(0);
    }

    #[Route('/new', name: '_new', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function new(): Response
    {
        return $this->redirectToRoute('app_userme', [
            'section' => 'wishlists',
            'createWishlist' => '1',
        ]);
    }

    #[Route('/{id}/favorite', name: '_toggle_favorite', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function toggleFavorite(
        int $id,
        Request $request,
        EntityManagerInterface $em,
        WishlistRepository $wishlistRepository,
        SavedRepository $savedRepository,
        PendingFavoriteHandler $pendingFavoriteHandler,
        #[CurrentUser] ?User $user = null,
    ): Response {
        $section = $request->query->get('section', 'wishlists');
        if (!is_string($section) || !in_array($section, ['wishlists', 'favorites', 'feed', 'search'], true)) {
            throw new BadRequestHttpException('Section de profil invalide.');
        }

        $query = $request->query->get('q', '');
        if (!is_string($query)) {
            throw new BadRequestHttpException('Recherche invalide.');
        }
        $query = mb_substr(trim($query), 0, 100);
        $pageValue = $request->query->get('page', '1');
        $page = is_string($pageValue) ? filter_var($pageValue, FILTER_VALIDATE_INT) : false;
        $page = false !== $page && $page > 0 ? min($page, 10000) : 1;

        $action = $request->request->get('action');
        if (!is_string($action) || !in_array($action, ['save', 'remove'], true)) {
            throw new BadRequestHttpException('Action de favori invalide.');
        }

        $token = $request->request->get('_token');
        if (!is_string($token) || !$this->isCsrfTokenValid('toggle_favorite_' . $id, $token)) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $wishlist = $wishlistRepository->findOneBy([
            'id' => $id,
            'deletedAt' => null,
        ]);
        if (null === $wishlist) {
            throw $this->createNotFoundException('Wishlist introuvable.');
        }

        $owner = $wishlist->getUser();
        $isOwner = null !== $user && null !== $owner && $owner->getId() === $user->getId();
        if ('save' === $action && !$isOwner && Wishlist::VISIBILITY_EVERYONE !== $wishlist->getVisibility()) {
            throw $this->createNotFoundException('Wishlist introuvable.');
        }

        if (null === $user) {
            if ('save' !== $action) {
                throw $this->createAccessDeniedException('Connectez-vous pour gérer vos favoris.');
            }

            $session = $request->getSession();
            $pendingFavoriteHandler->rememberFavorite($session, $id);
            $pendingFavoriteHandler->rememberReturnTo($session, $section, $query, $page);

            return $this->redirectToRoute('app_login');
        }

        $saved = $savedRepository->findOneBy([
            'user' => $user,
            'wishlist' => $wishlist,
        ]);

        if ('save' === $action && null === $saved) {
            $em->persist(
                (new Saved())
                    ->setUser($user)
                    ->setWishlist($wishlist),
            );
        } elseif ('remove' === $action && null !== $saved) {
            $em->remove($saved);
        }

        $em->flush();

        if ('feed' === $section) {
            return $this->redirectToRoute('app_loggedIn');
        }
        if ('search' === $section) {
            return $this->redirectToRoute('app_search', ['q' => $query, 'page' => $page]);
        }

        return $this->redirectToRoute('app_userme', ['section' => $section]);
    }

    private function renderWishlistDetail(
        Wishlist $wishlist,
        ?User $user,
        bool $isOwner,
        bool $hasValidShareLink,
        bool $hasValidPurchaseLink,
        ?string $shareUrl,
        ?string $purchaseUrl,
        ?FormInterface $productForm,
        bool $showProductModal,
        WishlistRepository $wishlistRepository,
        ProductRepository $productRepository,
        UriSigner $uriSigner,
        ProductPurchaseHandler $productPurchaseHandler,
    ): Response {
        $products = $productRepository->findForWishlist($wishlist);
        $targetWishlists = null !== $user
            ? $wishlistRepository->findWishlistsForUser($user)
            : [];
        $productCreateUrl = $this->generateUrl(
            'app_wishlist_product_create',
            ['id' => $wishlist->getId()],
            UrlGeneratorInterface::ABSOLUTE_URL,
        );

        $productCopyUrls = [];
        $productPurchaseUrls = [];
        $productReceiveUrls = [];
        $productDeleteUrls = [];
        $signedAccessParameters = [];
        if (!$isOwner && $hasValidPurchaseLink) {
            $signedAccessParameters['purchase'] = '1';
        } elseif (
            !$isOwner
            && Wishlist::VISIBILITY_LINK === $wishlist->getVisibility()
            && $hasValidShareLink
        ) {
            $signedAccessParameters['share'] = '1';
        }

        foreach ($products as $product) {
            $copyUrl = $this->generateUrl(
                'app_wishlist_product_copy',
                [
                    'wishlistId' => $wishlist->getId(),
                    'productId' => $product->getId(),
                    ...$signedAccessParameters,
                ],
                UrlGeneratorInterface::ABSOLUTE_URL,
            );
            $productCopyUrls[$product->getId()] = [] !== $signedAccessParameters
                ? $uriSigner->sign($copyUrl)
                : $copyUrl;

            $productId = $product->getId();
            $productPurchaseUrl = $this->generateUrl(
                'app_wishlist_product_buy',
                [
                    'wishlistId' => $wishlist->getId(),
                    'productId' => $productId,
                    ...$signedAccessParameters,
                ],
                UrlGeneratorInterface::ABSOLUTE_URL,
            );
            $productPurchaseUrls[$productId] = [] !== $signedAccessParameters
                ? $uriSigner->sign($productPurchaseUrl)
                : $productPurchaseUrl;
            $productReceiveUrls[$productId] = $this->generateUrl(
                'app_wishlist_product_receive',
                ['wishlistId' => $wishlist->getId(), 'productId' => $productId],
                UrlGeneratorInterface::ABSOLUTE_URL,
            );
            $productDeleteUrls[$productId] = $this->generateUrl(
                'app_wishlist_product_delete',
                ['wishlistId' => $wishlist->getId(), 'productId' => $productId],
                UrlGeneratorInterface::ABSOLUTE_URL,
            );
        }

        return $this->render('wishlist/show.html.twig', [
            'wishlist' => $wishlist,
            'products' => $products,
            'isOwner' => $isOwner,
            'canPurchase' => $productPurchaseHandler->canPurchase($user, $wishlist, $hasValidPurchaseLink),
            'shareUrl' => $shareUrl,
            'purchaseUrl' => $purchaseUrl,
            'targetWishlists' => $targetWishlists,
            'productForm' => $productForm?->createView(),
            'showProductModal' => $showProductModal,
            'productCreateUrl' => $productCreateUrl,
            'productSuggestionsUrl' => $this->generateUrl('app_wishlist_product_suggestions'),
            'productCopyUrls' => $productCopyUrls,
            'productPurchaseUrls' => $productPurchaseUrls,
            'productReceiveUrls' => $productReceiveUrls,
            'productDeleteUrls' => $productDeleteUrls,
        ]);
    }

    private function createShareUrl(Wishlist $wishlist, bool $isOwner): ?string
    {
        if (!$isOwner || Wishlist::VISIBILITY_LINK !== $wishlist->getVisibility()) {
            return null;
        }

        $uriSigner = new UriSigner((string) $this->getParameter('kernel.secret'));

        return $uriSigner->sign($this->generateUrl(
            'app_wishlist_show',
            ['id' => $wishlist->getId()],
            UrlGeneratorInterface::ABSOLUTE_URL,
        ));
    }

    private function createPurchaseUrl(Wishlist $wishlist, bool $isOwner): ?string
    {
        if (!$isOwner || !in_array(Wishlist::PURCHASE_LINK, $wishlist->getWhoCanBuy(), true)) {
            return null;
        }

        $uriSigner = new UriSigner((string) $this->getParameter('kernel.secret'));

        return $uriSigner->sign($this->generateUrl(
            'app_wishlist_show',
            ['id' => $wishlist->getId(), 'purchase' => '1'],
            UrlGeneratorInterface::ABSOLUTE_URL,
        ));
    }

    /**
     * @return array{0: bool, 1: bool}
     */
    private function getSignedWishlistAccess(Request $request, Wishlist $wishlist): array
    {
        $uriSigner = new UriSigner((string) $this->getParameter('kernel.secret'));
        $hasValidSignature = $uriSigner->checkRequest($request);
        $hasPurchaseLink = $hasValidSignature
            && '1' === $request->query->get('purchase')
            && in_array(Wishlist::PURCHASE_LINK, $wishlist->getWhoCanBuy(), true);
        $hasShareLink = $hasValidSignature && '1' === $request->query->get('share');

        return [$hasShareLink, $hasPurchaseLink];
    }

    private function createWishlistReturnUrl(
        Wishlist $wishlist,
        UriSigner $uriSigner,
        bool $hasShareLink,
        bool $hasPurchaseLink,
    ): string {
        $parameters = ['id' => $wishlist->getId()];
        if ($hasPurchaseLink) {
            $parameters['purchase'] = '1';
        }

        $url = $this->generateUrl('app_wishlist_show', $parameters, UrlGeneratorInterface::ABSOLUTE_URL);

        return $hasShareLink || $hasPurchaseLink ? $uriSigner->sign($url) : $url;
    }
}