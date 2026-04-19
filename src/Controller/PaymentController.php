<?php

// Contrôleur de paiement - gère le processus de paiement Stripe
namespace App\Controller;

use App\Entity\Order;
use App\Repository\OrderRepository;
use App\Service\OrderService;
use App\Service\PaymentService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class PaymentController extends AbstractController
{
    // Affiche la page de paiement pour une commande donnée → route /paiement/{reference}
    // Accessible uniquement aux utilisateurs connectés (ROLE_USER)
    #[Route('/paiement/{reference}', name: 'app_payment')]
    #[IsGranted('ROLE_USER')]
    public function pay(
        string $reference,              // Référence unique de la commande
        OrderRepository $repo,          // Accès aux commandes en base
        PaymentService $paymentService, // Service de gestion des paiements Stripe
        EntityManagerInterface $em      // Gestionnaire Doctrine pour sauvegarder en base
    ): Response
    {
        // Recherche la commande par sa référence unique
        $order = $repo->findOneByReference($reference);
        if (!$order) {
            throw $this->createNotFoundException('Commande introuvable.');
        }

        // Vérifie que la commande appartient bien à l'utilisateur connecté
        if ($order->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Accès refusé à cette commande.');
        }

        $stripeClientSecret = null;

        if ($order->getStripePaymentIntentId()) {
            $intent = $paymentService->retrievePaymentIntent($order->getStripePaymentIntentId());
            $stripeClientSecret = $intent?->client_secret;
        }

        if (!$stripeClientSecret && $order->getStatus() === Order::STATUS_PENDING) {
            $result = $paymentService->createPaymentIntent($order);

            if ($result['success'] ?? false) {
                $order->setStripePaymentIntentId($result['payment_intent_id'] ?? null);
                $stripeClientSecret = $result['client_secret'] ?? null;
                $em->flush();
            } else {
                $this->addFlash('danger', 'Impossible de régénérer la session de paiement Stripe.');
            }
        }

        return $this->render('payment/index.html.twig', [
            'order' => $order,
            'stripe_public_key' => $this->getParameter('stripe_public_key'),
            'stripe_client_secret' => $stripeClientSecret,
        ]);
    }

    // Valide le paiement après confirmation Stripe → route /paiement/{reference}/valider
    // Accessible uniquement aux utilisateurs connectés (ROLE_USER)
    #[Route('/paiement/{reference}/valider', name: 'app_payment_success', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function success(
        string $reference,              // Référence unique de la commande
        Request $request,               // Requête HTTP (contient l'ID du PaymentIntent)
        OrderRepository $repo,          // Accès aux commandes en base
        OrderService $orderService,     // Service de gestion des commandes
        PaymentService $paymentService  // Service de gestion des paiements Stripe
    ): Response {
        // Recherche la commande par sa référence unique
        $order = $repo->findOneByReference($reference);
        if (!$order) {
            throw $this->createNotFoundException();
        }

        // Vérifie que la commande appartient bien à l'utilisateur connecté
        if ($order->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Accès refusé à cette commande.');
        }

        // Récupère l'ID du PaymentIntent envoyé par Stripe depuis le formulaire
        $intentId = $request->request->get('payment_intent_id');
        if ($intentId) {
            // Vérifie le statut du paiement auprès de l'API Stripe
            $intent = $paymentService->retrievePaymentIntent($intentId);

            if ($intent && $intent->status === 'succeeded') {
                // Marque la commande comme payée et met à jour son statut
                $orderService->markAsPaid($order, $intentId);
            }
        }

        // Redirige vers la page de confirmation de commande
        return $this->redirectToRoute('app_order_confirmation', ['reference' => $order->getReference()]);
    }
}