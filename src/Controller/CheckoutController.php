<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Order;
use App\Repository\OrderRepository;
use App\Service\PaymentService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/checkout')]
final class CheckoutController extends AbstractController
{
    #[Route('/order/{id}', name: 'app_checkout_order', methods: ['GET'])]
    public function orderCheckout(Order $order, PaymentService $paymentService): Response
    {
        $user = $this->getUser();
        if (!$user || $order->getUser() !== $user) {
            throw $this->createAccessDeniedException();
        }

        if ($order->getStatus() !== 'en_attente') {
            $this->addFlash('error', 'Cette commande n\'est plus payable.');
            return $this->redirectToRoute('app_order_index');
        }

        return $this->render('checkout/index.html.twig', [
            'order' => $order,
            'stripe_public_key' => $paymentService->getStripePublicKey(),
        ]);
    }

    #[Route('/create-intent', name: 'app_checkout_create_intent', methods: ['POST'])]
    public function createIntent(
        Request $request,
        OrderRepository $orderRepository,
        EntityManagerInterface $em,
        PaymentService $paymentService
    ): JsonResponse {
        $user = $this->getUser();
        if (!$user) {
            return $this->json(['success' => false, 'error' => 'Non authentifié'], 401);
        }

        $orderId = (int) $request->request->get('order_id', 0);
        if ($orderId <= 0) {
            return $this->json(['success' => false, 'error' => 'order_id manquant'], 400);
        }

        $order = $orderRepository->find($orderId);
        if (!$order || $order->getUser() !== $user || $order->getStatus() !== 'en_attente') {
            return $this->json(['success' => false, 'error' => 'Commande invalide'], 404);
        }

        $em->flush();
        $result = $paymentService->createPaymentIntent($order);

        return $this->json($result, ($result['success'] ?? false) ? 200 : 400);
    }

    #[Route('/success', name: 'app_checkout_success', methods: ['GET'])]
    public function success(Request $request, PaymentService $paymentService): Response
    {
        $status = null;
        $intentId = (string) $request->query->get('payment_intent', '');
        if ($intentId !== '') {
            $intent = $paymentService->retrievePaymentIntent($intentId);
            $status = \is_array($intent) ? ($intent['status'] ?? null) : ($intent?->status ?? null);
        }

        return $this->render('checkout/success.html.twig', [
            'payment_status' => $status,
        ]);
    }
}