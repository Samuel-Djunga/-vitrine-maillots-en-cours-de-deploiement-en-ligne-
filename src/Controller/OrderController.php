<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/commande')]
final class OrderController extends AbstractController
{
    public function __construct(
        private readonly \App\Service\CartService $cartService,
        private readonly \App\Service\OrderService $orderService,
        private readonly \App\Service\PaymentService $paymentService,
        private readonly EntityManagerInterface $em
    ) {}

    #[Route('/passer', name: 'app_checkout', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function checkout(Request $request): Response
    {
        if ($this->cartService->isEmpty()) {
            $this->addFlash('warning', 'Votre panier est vide.');
            return $this->redirectToRoute('app_cart');
        }

        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $defaultData = [
            'first_name'  => $user->getFirstName(),
            'last_name'   => $user->getLastName(),
            'phone'       => $user->getPhone(),
            'address'     => $user->getAddress(),
            'postal_code' => $user->getPostalCode(),
            'city'        => $user->getCity(),
            'country'     => $user->getCountry() ?? 'France',
        ];

        $form = $this->createForm(\App\Form\CheckoutFormType::class, $defaultData);
        $form->handleRequest($request);

        $subtotal = (float) $this->cartService->getTotal();

        if ($form->isSubmitted() && $form->isValid()) {
            $data = (array) $form->getData();

            try {
                $cartItems = $this->cartService->getCartWithDetails();
                $order = $this->orderService->createOrderFromCart($user, $data, $cartItems);
            } catch (\Throwable $e) {
                $this->addFlash('danger', $e->getMessage());
                return $this->redirectToRoute('app_cart');
            }

            $result = $this->paymentService->createPaymentIntent($order);

            if (!($result['success'] ?? false)) {
                $this->addFlash('danger', 'Erreur Stripe : ' . ($result['error'] ?? 'Inconnue'));
                return $this->redirectToRoute('app_checkout');
            }

            $order->setStripePaymentIntentId($result['payment_intent_id'] ?? null);
            $this->em->flush();

            return $this->redirectToRoute('app_payment', ['reference' => $order->getReference()]);
        }

        return $this->render('order/checkout.html.twig', [
            'form'     => $form,
            'items'    => $this->cartService->getCartWithDetails(),
            'subtotal' => $subtotal,
            'shipping' => $this->orderService->calculateShipping($subtotal),
        ]);
    }

    #[Route('/mes-commandes', name: 'app_my_orders', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function myOrders(OrderRepository $repo): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        return $this->render('account/orders.html.twig', [
            'orders' => $repo->findByUser($user),
        ]);
    }

    #[Route('/suivi/{reference}', name: 'app_order_tracking', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function tracking(string $reference, OrderRepository $repo): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $order = $repo->findOneByReference($reference);
        if (!$order || $order->getUser() !== $user) {
            throw $this->createNotFoundException('Commande introuvable.');
        }

        return $this->render('order/show.html.twig', ['order' => $order]);
    }

    #[Route('/confirmation/{reference}', name: 'app_order_confirmation', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function confirmation(string $reference, OrderRepository $repo): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $order = $repo->findOneByReference($reference);
        if (!$order || $order->getUser() !== $user) {
            throw $this->createNotFoundException('Commande introuvable.');
        }

        return $this->render('order/confirmation.html.twig', ['order' => $order]);
    }
}