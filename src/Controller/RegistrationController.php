<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Wishlist;
use App\Form\RegistrationFormType;
use App\Repository\UserRepository;
use App\Security\EmailVerifier;
use App\Security\PendingFavoriteHandler;
use App\Security\ProductPurchaseHandler;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        UserRepository $userRepository,
        EmailVerifier $emailVerifier,
        PendingFavoriteHandler $pendingFavoriteHandler,
    ): Response {
        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (null !== $userRepository->findOneBy(['email' => $user->getEmail()])) {
                $form->get('email')->addError(new FormError('Cette adresse e-mail est déjà utilisée.'));
            } else {
                $now = new \DateTimeImmutable();
                $user
                    ->setPassword($passwordHasher->hashPassword($user, (string) $user->getPlainPassword()))
                    ->setRoles(['ROLE_USER'])
                    ->setCreatedAt($now)
                    ->setCguValidatedAt($now)
                    ->setVerifiedAt(null)
                    ->setDesactivatedAt(null)
                    ->setPlainPassword(null);

                $session = $request->getSession();
                $addedFavorites = 0;
                $unavailableFavorites = 0;
                $entityManager->wrapInTransaction(function () use (
                    $entityManager,
                    $user,
                    $session,
                    $pendingFavoriteHandler,
                    &$addedFavorites,
                    &$unavailableFavorites,
                ): void {
                    $entityManager->persist($user);
                    $entityManager->flush();

                    $wishlist = (new Wishlist())
                        ->setUser($user)
                        ->setName('Ma première wishlist')
                        ->setDescription('Ma wishlist personnelle')
                        ->setTags([])
                        ->setVisibility(Wishlist::VISIBILITY_EVERYONE)
                        ->setDeletedBy('');

                    $entityManager->persist($wishlist);
                    [$addedFavorites, $unavailableFavorites] = $pendingFavoriteHandler->applyPendingFavorites($session, $user);
                });
                $pendingFavoriteHandler->clearPendingFavorites($session);

                $emailVerifier->sendEmailConfirmation('app_verify_email', $user);
                $this->addFlash('success', 'Votre compte a été créé. Consultez votre boîte mail pour le confirmer.');
                if ($addedFavorites > 0) {
                    $this->addFlash('success', 'La wishlist que vous avez aimée a été ajoutée à vos favoris.');
                }
                if ($unavailableFavorites > 0) {
                    $this->addFlash('danger', 'Une wishlist n’est plus disponible et n’a pas pu être ajoutée aux favoris.');
                }

                return $this->redirectToRoute('app_login');
            }
        }

        return $this->render('registration/index.html.twig', [
            'registrationForm' => $form,
        ]);
    }

    #[Route('/verify/email', name: 'app_verify_email', methods: ['GET'])]
    public function verifyEmail(
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
        VerifyEmailHelperInterface $verifyEmailHelper,
        ProductPurchaseHandler $productPurchaseHandler,
    ): Response {
        $id = $request->query->get('id');
        if (!is_string($id) || !ctype_digit($id)) {
            throw $this->createNotFoundException('Invalid verification link.');
        }

        $user = $userRepository->find((int) $id);
        if (null === $user || null === $user->getEmail()) {
            throw $this->createNotFoundException('User not found.');
        }

        try {
            $verifyEmailHelper->validateEmailConfirmationFromRequest(
                $request,
                $id,
                $user->getEmail(),
            );
        } catch (VerifyEmailExceptionInterface) {
            $this->addFlash('danger', 'Le lien de confirmation est invalide ou expiré.');

            return $this->redirectToRoute('app_login');
        }

        $user->setVerifiedAt(new \DateTimeImmutable());
        $entityManager->flush();
        $this->addFlash('success', 'Votre adresse e-mail est confirmée. Vous pouvez vous connecter.');
        $pendingPurchase = $productPurchaseHandler->applyPendingPurchase($request->getSession(), $user);
        if ('bought' === $pendingPurchase['status']) {
            $this->addFlash('success', 'Le produit en attente est marqué comme acheté. Aucun paiement n’a été effectué.');
        } elseif ('unavailable' === $pendingPurchase['status']) {
            $this->addFlash('danger', 'Le produit n’est plus disponible ou vous n’êtes plus autorisé à le réserver.');
        }

        return $this->redirectToRoute('app_login');
    }
}
