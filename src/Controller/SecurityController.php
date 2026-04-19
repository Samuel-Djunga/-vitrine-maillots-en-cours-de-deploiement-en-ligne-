<?php

// Contrôleur de sécurité - gère l'authentification (connexion/déconnexion) et l'inscription
namespace App\Controller;

use App\Entity\User;                                    // Entité utilisateur
use App\Form\RegistrationFormType;                     // Formulaire d'inscription
use App\Service\MailerService;                         // Service d'envoi d'emails
use Doctrine\ORM\EntityManagerInterface;               // Gestionnaire Doctrine pour la base
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface; // Pour hasher les mots de passe
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    // Page de connexion → route /connexion
    #[Route('/connexion', name: 'app_login')]
    public function login(
        AuthenticationUtils $authUtils   // Utilitaire Symfony pour récupérer les erreurs d'auth
    ): Response
    {
        // Si l'utilisateur est déjà connecté, le redirige vers l'accueil
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        // Affiche le formulaire de connexion avec les erreurs éventuelles
        return $this->render('auth/login.html.twig', [
            'last_username' => $authUtils->getLastUsername(),      // Dernier email/login saisi
            'error'         => $authUtils->getLastAuthenticationError(), // Erreur de connexion s'il y en a
        ]);
    }

    // Déconnexion → route /deconnexion
    // Cette route est interceptée par le firewall Symfony (voir config/packages/security.yaml)
    #[Route('/deconnexion', name: 'app_logout')]
    public function logout(): never
    {
        // Cette méthode n'est jamais exécutée car le firewall intercepte la requête
        throw new \LogicException('Intercepted by the firewall.');
    }

    // Page d'inscription → route /inscription
    #[Route('/inscription', name: 'app_register')]
    public function register(
        Request $request,                   // Requête HTTP (données du formulaire)
        UserPasswordHasherInterface $hasher, // Service pour hasher le mot de passe de manière sécurisée
        EntityManagerInterface $em,          // Gestionnaire Doctrine pour sauvegarder en base
        MailerService $mailer                // Service d'envoi d'emails de bienvenue
    ): Response
    {
        // Si l'utilisateur est déjà connecté, le redirige vers l'accueil
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        // Crée un nouvel utilisateur vide
        $user = new User();

        // Crée le formulaire d'inscription lié à l'entité User
        $form = $this->createForm(RegistrationFormType::class, $user);

        // Remplit le formulaire avec les données POST si envoyé
        $form->handleRequest($request);

        // Vérifie que le formulaire est soumis et que tous les champs sont valides
        if ($form->isSubmitted() && $form->isValid()) {
            // Récupère le mot de passe saisi en clair et le hash de manière sécurisée
            $plainPassword = $form->get('plainPassword')->getData();
            $hashedPassword = $hasher->hashPassword($user, $plainPassword);
            $user->setPassword($hashedPassword);

            // Sauvegarde le nouvel utilisateur en base de données
            $em->persist($user);
            $em->flush();

            // Envoie un email de bienvenue (sans bloquer si l'envoi échoue)
            try {
                $mailer->sendWelcome($user);
            } catch (\Exception) {
                // Si l'email échoue, on continue quand même (utilisateur créé)
            }

            // Affiche un message de succès à l'utilisateur
            $this->addFlash('success', 'Compte créé ! Bienvenue sur VITRINE-MAILLOTS 🎽');

            // Redirige vers la page de connexion pour que l'utilisateur se connecte
            return $this->redirectToRoute('app_login');
        }

        // Affiche le formulaire d'inscription (vide ou avec erreurs de validation)
        return $this->render('auth/register.html.twig', [
            'form' => $form,
        ]);
    }
}