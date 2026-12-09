<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;

class EmailVerifier
{
    public function __construct(
        private readonly VerifyEmailHelperInterface $verifyEmailHelper,
        private readonly MailerInterface $mailer,
    ) {
    }

    public function sendEmailConfirmation(string $routeName, User $user): void
    {
        $userId = $user->getId();
        $email = $user->getEmail();

        if (null === $userId || null === $email) {
            throw new \LogicException('A persisted user with an email is required to send a confirmation email.');
        }

        $signatureComponents = $this->verifyEmailHelper->generateSignature(
            $routeName,
            (string) $userId,
            $email,
            ['id' => $userId],
        );

        $this->mailer->send(
            (new TemplatedEmail())
                ->from(new Address('no-reply@wishlist-maker.local', 'Wishlist Maker'))
                ->to($email)
                ->subject('Confirmez votre adresse e-mail')
                ->htmlTemplate('registration/confirmation_email.html.twig')
                ->context([
                    'signedUrl' => $signatureComponents->getSignedUrl(),
                    'expirationMessageKey' => $signatureComponents->getExpirationMessageKey(),
                    'expirationMessageData' => $signatureComponents->getExpirationMessageData(),
                ]),
        );
    }
}
