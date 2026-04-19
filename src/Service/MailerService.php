<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Order;
use App\Entity\User;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;

final class MailerService
{
    public function __construct(
        private MailerInterface $mailer,
        private string $fromAddress,
        private string $fromName
    ) {}

    private function createEmail(User|string $to, string $subject): TemplatedEmail
    {
        $email = (new TemplatedEmail())
            ->from(new Address($this->fromAddress, $this->fromName))
            ->subject($subject);

        if ($to instanceof User) {
            $name = trim(($to->getFirstName() ?? '') . ' ' . ($to->getLastName() ?? ''));
            $email->to(new Address((string) $to->getEmail(), $name !== '' ? $name : null));
        } else {
            $email->to($to);
        }

        return $email;
    }

    public function sendWelcome(User $user): void
    {
        $email = $this->createEmail($user, 'Bienvenue sur VITRINE-MAILLOTS ! 🎽')
            // Template Twig utilisé pour le rendu HTML
            ->htmlTemplate('emails/welcome.html.twig')
            // Variables accessibles dans le template Twig
            ->context(['user' => $user]);

        $this->mailer->send($email);
    }

    public function sendOrderConfirmation(Order $order): void
    {
        $user = $order->getUser();
        if (!$user instanceof User) {
            return;
        }

        $this->mailer->send(
            $this->createEmail($user, 'Confirmation de votre commande #' . $order->getReference())
                ->htmlTemplate('emails/order_confirmation.html.twig')
                ->context(['order' => $order, 'user' => $user])
        );
    }

    public function sendShippingNotification(Order $order): void
    {
        $user = $order->getUser();
        if (!$user instanceof User) {
            return;
        }

        $this->mailer->send(
            $this->createEmail($user, 'Votre commande #' . $order->getReference() . ' est expédiée')
                ->htmlTemplate('emails/shipping_notification.html.twig')
                ->context(['order' => $order, 'user' => $user])
        );
    }

    public function sendContactConfirmation(User $user, object $contact): void
    {
        $email = $this->createEmail($user, 'Votre message a bien été reçu')
            ->htmlTemplate('emails/contact_confirmation.html.twig')
            ->context([
                'user' => $user,
                'contact' => $contact,
            ]);

        $this->mailer->send($email);
    }

    // Envoie une notification interne (support/admin) lorsqu'un client envoie un message
    public function sendContactNotification(object $contact): void
    {
        $user = method_exists($contact, 'getUser') ? $contact->getUser() : null;
        if (!$user instanceof User) {
            return;
        }

        $subject = method_exists($contact, 'getSubject') ? (string) $contact->getSubject() : 'Nouveau message client';

        $email = $this->createEmail($this->fromAddress, 'Nouveau message client: ' . $subject)
            ->htmlTemplate('emails/contact_support.html.twig')
            ->context([
                'user' => $user,
                'contact' => $contact,
            ]);

        $this->mailer->send($email);
    }
}