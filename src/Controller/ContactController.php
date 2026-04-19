<?php

// Contrôleur de contact - gère l'envoi de messages au support et la boîte de réception utilisateur
namespace App\Controller;

use App\Entity\ContactMessage;
use App\Form\ContactMessageType;
use App\Repository\ContactMessageRepository;
use App\Service\MailerService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ContactController extends AbstractController
{
    // Affiche et traite le formulaire de contact → route /contact
    #[Route('/contact', name: 'app_contact')]
    public function index(
        Request $request,              // Requête HTTP entrante (données du formulaire)
        EntityManagerInterface $em,    // Gestionnaire Doctrine pour sauvegarder en base
        MailerService $mailer          // Service d'envoi d'emails
    ): Response
    {
        // Crée un nouveau message de contact vide
        $message = new ContactMessage();

        // Crée le formulaire lié à l'entité ContactMessage
        $form = $this->createForm(ContactMessageType::class, $message);

        // Remplit le formulaire avec les données POST si envoyé
        $form->handleRequest($request);

        // Vérifie que le formulaire est soumis et valide
        if ($form->isSubmitted() && $form->isValid()) {

            // Redirige vers la page de connexion si l'utilisateur n'est pas connecté
            if (!$this->getUser()) {
                $this->addFlash('warning', 'Connectez-vous pour envoyer un message au support.');
                return $this->redirectToRoute('app_login');
            }

            /** @var \App\Entity\User $user */
            $user = $this->getUser(); // Récupère l'utilisateur connecté

            // Associe le message à l'utilisateur connecté
            $message->setUser($user);

            // Définit le statut initial du message
            $message->setStatus('received');

            // Message de réponse automatique affiché à l'utilisateur
            $message->setResponseMessage('Votre demande a bien été enregistrée. Notre équipe vous répond sous 24h ouvrables.');

            // Sauvegarde le message en base de données
            $em->persist($message);
            $em->flush();

            // Envoie un email de confirmation à l'utilisateur
            $mailer->sendContactConfirmation($user, $message);

            // Envoie une notification interne à l'équipe support
            $mailer->sendContactNotification($message);

            // Affiche un message de succès et redirige vers le formulaire vide
            $this->addFlash('success', 'Message envoyé. Une confirmation a été envoyée par e-mail.');
            return $this->redirectToRoute('app_contact');
        }

        // Affiche le formulaire de contact (vide ou avec erreurs)
        return $this->render('contact/index.html.twig', [
            'form' => $form,
        ]);
    }

    // Affiche la liste des messages envoyés par l'utilisateur connecté → route /compte/messages
    // Accessible uniquement aux utilisateurs connectés (ROLE_USER)
    #[Route('/compte/messages', name: 'app_account_messages')]
    #[IsGranted('ROLE_USER')]
    public function accountMessages(ContactMessageRepository $repository): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser(); // Récupère l'utilisateur connecté

        return $this->render('account/messages.html.twig', [
            // Récupère uniquement les messages de cet utilisateur
            'messages' => $repository->findByUser($user),
        ]);
    }
}
