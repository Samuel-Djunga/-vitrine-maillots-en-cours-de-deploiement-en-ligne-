<?php

// Contrôleur webhook Stripe - reçoit et traite les événements Stripe en temps réel
namespace App\Controller;

use App\Entity\Order;                    // Entité commande
use App\Repository\OrderRepository;     // Accès aux commandes en base
use App\Service\OrderService;           // Service de gestion des commandes
use App\Service\PaymentService;         // Service de gestion des paiements Stripe
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class WebhookController extends AbstractController
{
    // Endpoint Stripe webhook → route /webhook/stripe (POST uniquement)
    // Reçoit les notifications d'événements de paiement depuis les serveurs Stripe
    #[Route('/webhook/stripe', name: 'app_webhook_stripe', methods: ['POST'])]
    public function stripe(
        Request $request,               // Requête HTTP contenant la signature et l'événement
        PaymentService $paymentService, // Service pour vérifier la signature Stripe
        OrderRepository $orderRepo,     // Accès aux commandes en base
        OrderService $orderService      // Service pour mettre à jour le statut des commandes
    ): Response {
        // Récupère le contenu brut de la requête (événement Stripe en JSON)
        $payload   = $request->getContent();
        
        // Récupère la signature Stripe pour vérifier l'authenticité de la requête
        $sigHeader = $request->headers->get('Stripe-Signature', '');

        // Reconstruit et vérifie l'événement Stripe avec la signature
        // Retourne null si la signature est invalide (tentative d'usurpation)
        $event = $paymentService->constructWebhookEvent($payload, $sigHeader);
        if (!$event) {
            // Signature invalide → rejette la requête
            return new Response('Invalid signature', 400);
        }

        // Traite différents types d'événements Stripe
        switch ($event->type) {

            // Événement: paiement réussi
            case 'payment_intent.succeeded':
                // Récupère l'objet PaymentIntent de l'événement
                $intent = $event->data->object;
                
                // Récupère l'ID de la commande stocké dans les métadonnées du PaymentIntent
                $orderId = $intent->metadata->order_id ?? null;
                
                if ($orderId) {
                    // Recherche la commande dans la base de données
                    $order = $orderRepo->find((int) $orderId);
                    
                    // Vérifie que la commande existe et est en attente de paiement
                    if ($order && $order->getStatus() === Order::STATUS_PENDING) {
                        // Marque la commande comme payée avec l'ID du PaymentIntent
                        $orderService->markAsPaid($order, $intent->id);
                    }
                }
                break;

            // Événement: paiement échoué
            case 'payment_intent.payment_failed':
                // Récupère l'objet PaymentIntent de l'événement
                $intent  = $event->data->object;
                
                // Récupère l'ID de la commande stocké dans les métadonnées
                $orderId = $intent->metadata->order_id ?? null;
                
                if ($orderId) {
                    // Recherche la commande dans la base de données
                    $order = $orderRepo->find((int) $orderId);
                    
                    if ($order) {
                        // Marque la commande comme annulée
                        $order->setStatus(Order::STATUS_CANCELLED);
                        // Note: Le flush doit être géré par le service ou le contrôleur appelant
                    }
                }
                break;

            // Événement: paiement remboursé
            case 'charge.refunded':
                // Récupère l'objet Charge de l'événement
                $charge  = $event->data->object;
                
                // Récupère l'ID du PaymentIntent auquel le remboursement est lié
                $intentId = $charge->payment_intent ?? null;
                
                if ($intentId) {
                    // Recherche la commande par l'ID du PaymentIntent Stripe
                    $order = $orderRepo->findByStripeIntentId($intentId);
                    
                    if ($order) {
                        // Marque la commande comme remboursée
                        $order->setStatus(Order::STATUS_REFUNDED);
                    }
                }
                break;
        }

        // Retourne OK (200) pour confirmer à Stripe que l'événement a été reçu
        // Stripe tentera de renvoyer l'événement s'il reçoit un code d'erreur
        return new Response('OK', 200);
    }
}