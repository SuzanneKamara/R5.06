<?php

namespace App\Controller;

use App\Dto\ProfileUpdateData;
use App\Dto\WishlistCreateData;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response; 
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\SavedRepository;
use App\Repository\FollowedRepository;
use App\Repository\WishlistRepository;
use App\Repository\UserRepository;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use App\Entity\User;
use App\Entity\Wishlist;
use App\Form\ProfileEditFormType;
use App\Form\WishlistCreateFormType;
use App\Security\EmailVerifier;
use App\Entity\Image;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpKernel\KernelInterface;

 #[Route('/user', name: 'app_user')]
class UserController extends AbstractController
{
    #[Route('/me', name: 'me', methods: ['GET', 'POST'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function profile(
        Request $request,
        #[CurrentUser] User $user,
        WishlistRepository $wishlistRepository,
        SavedRepository $savedRepository,
        FollowedRepository $followedRepository,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
        EmailVerifier $emailVerifier,
        KernelInterface $kernel,
    ): Response
    {
        $activeSection = $request->query->get('section', 'wishlists');
        if (!is_string($activeSection) || !in_array($activeSection, ['wishlists', 'favorites', 'subscriptions'], true)) {
            throw new BadRequestHttpException('Section de profil invalide.');
        }

        $profileData = new ProfileUpdateData(
            (string) $user->getEmail(),
            $user->getDescription(),
        );
        $profileForm = $this->createForm(ProfileEditFormType::class, $profileData);
        $profileForm->handleRequest($request);

        $wishlistForm = $this->createForm(WishlistCreateFormType::class, new WishlistCreateData());
        $wishlistForm->handleRequest($request);

        if ($profileForm->isSubmitted() && $profileForm->isValid()) {
            $existingUser = $userRepository->findOneBy(['email' => $profileData->getEmail()]);
            if (null !== $existingUser && $existingUser->getId() !== $user->getId()) {
                $profileForm->get('email')->addError(new FormError('Cette adresse e-mail est déjà utilisée.'));
            } else {
                $emailChanged = $user->getEmail() !== $profileData->getEmail();
                $user
                    ->setEmail($profileData->getEmail())
                    ->setDescription($profileData->getDescription());

                if ($emailChanged) {
                    $user->setVerifiedAt(null);
                }

                if (null !== $profileData->getAvatar()) {
                    $uploadDirectory = $kernel->getProjectDir() . '/public/uploads/profiles';
                    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0775, true) && !is_dir($uploadDirectory)) {
                        throw new \RuntimeException('Impossible de créer le dossier des avatars.');
                    }

                    $avatar = $profileData->getAvatar();
                    $extension = match ($avatar->getMimeType()) {
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp',
                        default => throw new \UnexpectedValueException('Le type de fichier avatar validé est inattendu.'),
                    };
                    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
                    $avatar->move($uploadDirectory, $filename);
                    $user->setAvatar('/uploads/profiles/' . $filename);
                }

                $entityManager->flush();

                if ($emailChanged) {
                    $emailVerifier->sendEmailConfirmation('app_verify_email', $user);
                    $this->addFlash('success', 'Profil mis à jour. Consultez votre boîte mail pour confirmer votre nouvelle adresse.');
                } else {
                    $this->addFlash('success', 'Profil mis à jour.');
                }

                return $this->redirectToRoute('app_userme', ['section' => $activeSection]);
            }
        }

        if ($wishlistForm->isSubmitted() && $wishlistForm->isValid()) {
            /** @var WishlistCreateData $wishlistData */
            $wishlistData = $wishlistForm->getData();
            $whoCanBuy = array_values(array_unique($wishlistData->getWhoCanBuy()));
            if (in_array(Wishlist::PURCHASE_EVERYONE, $whoCanBuy, true) && count($whoCanBuy) > 1) {
                $wishlistForm->get('whoCanBuy')->addError(new FormError(
                    '« Tout le monde » ne peut pas être combiné avec les autres choix.',
                ));
            } else {
                $tags = [];
                foreach ($wishlistData->getTags() as $tag) {
                    $tag = trim($tag);
                    if ('' !== $tag) {
                        $tags[strtolower($tag)] = $tag;
                    }
                }

                $wishlist = (new Wishlist())
                    ->setUser($user)
                    ->setName(trim($wishlistData->getName()))
                    ->setDescription($wishlistData->getDescription())
                    ->setTags(array_values($tags))
                    ->setDeletedBy('')
                    ->setVisibility($wishlistData->getVisibility())
                    ->setWhoCanBuy($whoCanBuy);

                if (null !== $wishlistData->getImage()) {
                    $uploadDirectory = $kernel->getProjectDir() . '/public/uploads/wishlists';
                    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0775, true) && !is_dir($uploadDirectory)) {
                        throw new \RuntimeException('Impossible de créer le dossier des images de wishlists.');
                    }

                    $uploadedImage = $wishlistData->getImage();
                    $extension = match ($uploadedImage->getMimeType()) {
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp',
                        default => throw new \UnexpectedValueException('Le type d’image validé est inattendu.'),
                    };
                    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
                    $uploadedImage->move($uploadDirectory, $filename);

                    $image = (new Image())->setFile('wishlists/' . $filename);
                    $entityManager->persist($image);
                    $wishlist->setImage($image);
                }

                $entityManager->persist($wishlist);
                $entityManager->flush();
                $this->addFlash('success', 'Votre wishlist a été créée.');

                return $this->redirectToRoute('app_userme', ['section' => 'wishlists']);
            }
        }

        $wishlists = $wishlistRepository->findWishlistsForUser($user, 3);
        $wishlistCount = $wishlistRepository->countWishlistsForUser($user);
        $favorites = $savedRepository->findActiveWishlistsForUser($user);
        $favoriteWishlistIds = array_map(
            static fn (Wishlist $wishlist): ?int => $wishlist->getId(),
            $favorites,
        );
        $subscriptions = $followedRepository->findUsersFollowedBy($user);

        return $this->render('user/profile.html.twig', [
            'wishlists' => $wishlists,
            'wishlistCount' => $wishlistCount,
            'favorites' => $favorites,
            'favoriteWishlistIds' => $favoriteWishlistIds,
            'subscriptions' => $subscriptions,
            'activeSection' => $activeSection,
            'profileForm' => $profileForm->createView(),
            'showProfileModal' => $profileForm->isSubmitted(),
            'wishlistForm' => $wishlistForm->createView(),
            'showWishlistModal' => $wishlistForm->isSubmitted() || '1' === $request->query->get('createWishlist'),
        ]);
    }

    #[Route('/me/wishlists', name: '_my_wishlists', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function myWishlists(
        #[CurrentUser] User $user,
        WishlistRepository $wishlistRepository,
    ): Response {
        return $this->render('user/my_wishlists.html.twig', [
            'wishlists' => $wishlistRepository->findWishlistsForUser($user),
        ]);
    }

    #[Route('/{id}', name: '_public', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function publicProfile(
        int $id,
        UserRepository $userRepository,
        WishlistRepository $wishlistRepository,
    ): Response {
        $user = $userRepository->findActivePublicProfileById($id);
        if (null === $user) {
            throw $this->createNotFoundException('Profil introuvable.');
        }

        return $this->render('user/public_profile.html.twig', [
            'profileUser' => $user,
            'wishlists' => $wishlistRepository->findPublicWishlistsForUser($user, 3),
            'wishlistCount' => $wishlistRepository->countPublicWishlistsForUser($user),
        ]);
    }

    #[Route('/{id}/wishlists', name: '_public_wishlists', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function publicWishlists(
        int $id,
        UserRepository $userRepository,
        WishlistRepository $wishlistRepository,
    ): Response {
        $user = $userRepository->findActivePublicProfileById($id);
        if (null === $user) {
            throw $this->createNotFoundException('Profil introuvable.');
        }

        return $this->render('user/public_wishlists.html.twig', [
            'profileUser' => $user,
            'wishlists' => $wishlistRepository->findPublicWishlistsForUser($user),
        ]);
    }

    #[Route('/followed/{id}', name: '_unfollow', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function unfollow(
        int $id,
        Request $request,
        EntityManagerInterface $entityManager,
        UserRepository $userRepository,
        FollowedRepository $followedRepository,
        #[CurrentUser] User $user
    ): Response {
        $section = $request->query->get('section', 'subscriptions');
        if (!is_string($section) || 'subscriptions' !== $section) {
            throw new BadRequestHttpException('Section de profil invalide.');
        }

        $token = $request->request->get('_token');
        if (!is_string($token) || !$this->isCsrfTokenValid('unfollow_' . $id, $token)) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $followedUser = $userRepository->find($id);
        if (null === $followedUser) {
            throw $this->createNotFoundException('Utilisateur introuvable.');
        }

        $relationships = $followedRepository->findBy([
            'follower' => $user,
            'followed' => $followedUser,
        ]);
        foreach ($relationships as $relationship) {
            $entityManager->remove($relationship);
        }
        $entityManager->flush();

        return $this->redirectToRoute('app_userme', ['section' => $section]);
    }

    // #[Route('/me', name: 'update_me', methods: ['PATCH'])]
    // #[IsGranted('IS_AUTHENTICATED_FULLY')]
    // public function update(): JsonResponse
    // {
    //     // return $this->json([
    //     //     'user' =>[
    //     //         'id' =>  ...,
    //     //         'name' =>  ...,
    //     //     ],
    //     //     ]);
    // }
    #[Route('/me', name: 'delete_me', methods: ['DELETE'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function delete(): JsonResponse
    {
        return $this->json([
            'message' => 'Welcome to your new controller!',
            'path' => 'src/Controller/UserController.php',
        ]);
    }
    // #[Route('/{id}', name: 'show_user', methods: ['GET'], requirements: ['id' => '\\d+'])]
    // #[IsGranted('IS_AUTHENTICATED_FULLY')]
    // public function show($id): JsonResponse
    // {
    //     // $entity = $this->userRepository->findOneBy(['id' => $id])
       
    //     // return $this->json([

    //     //     'user' => [
    //     //         'id' => $entity-> getId(),
    //     //         'email' => $email -> getEmail(),
    //     //         'roles'=> $role -> getRole(),
    //     //     ]
    //     // ]);
    // }
}
