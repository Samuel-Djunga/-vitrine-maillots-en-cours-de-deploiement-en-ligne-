<?php

// Contrôleur du panier - gère toutes les actions liées au panier d'achat
namespace App\Controller;

use App\Repository\ProductRepository;
use App\Service\CartService;
use App\Service\OrderService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

// Toutes les routes de ce contrôleur commencent par /panier
#[Route('/panier')]
class CartController extends AbstractController
{
    // Injection des services nécessaires via le constructeur
    public function __construct(
        private CartService $cartService,    // Gestion du panier (ajout, suppression, calcul)
        private OrderService $orderService   // Calcul des frais de livraison
    ) {}

    // Affiche le contenu du panier avec sous-total, frais de port et total
    #[Route('/', name: 'app_cart')]
    public function index(): Response
    {
        $items    = $this->cartService->getCartWithDetails();
        $subtotal = $this->cartService->getTotal();
        $shipping = $this->orderService->calculateShipping($subtotal);

        return $this->render('cart/index.html.twig', [
            'items'    => $items,
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'total'    => $subtotal + $shipping,
        ]);
    }

    // Ajoute un produit au panier via une requête AJAX (POST)
    #[Route('/ajouter/{id}', name: 'app_cart_add', methods: ['POST'])]
    public function add(int $id, Request $request, ProductRepository $repo): JsonResponse
    {
        $product = $repo->find($id);
        if (!$product || !$product->isActive()) {
            return new JsonResponse(['success' => false, 'message' => 'Produit introuvable.'], 404);
        }

        if (!$product->isInStock()) {
            return new JsonResponse(['success' => false, 'message' => 'Produit en rupture de stock.'], 409);
        }

        $quantity = max(1, (int) $request->request->get('quantity', 1));
        $size     = $request->request->get('size');

        $key            = $product->getId() . '_' . ($size ?? 'none');
        $cart           = $this->cartService->getCart();
        $existingQty    = (int) ($cart[$key]['quantity'] ?? 0);
        $requestedTotal = $existingQty + $quantity;

        if ($requestedTotal > $product->getStock()) {
            return new JsonResponse([
                'success' => false,
                'message' => sprintf('Stock insuffisant. Quantité max disponible: %d.', $product->getStock()),
            ], 409);
        }

        $this->cartService->addProduct($product->getId(), $quantity, $size);

        return new JsonResponse([
            'success' => true,
            'message' => '✅ ' . $product->getName() . ' ajouté au panier !',
            'count'   => $this->cartService->getCount(),
        ]);
    }

    // Modifie la quantité d'un article dans le panier via AJAX (POST)
    #[Route('/modifier', name: 'app_cart_update', methods: ['POST'])]
    public function update(Request $request): JsonResponse
    {
        $key      = (string) $request->request->get('key');
        $quantity = (int) $request->request->get('quantity', 1);

        if ($key === '') {
            return new JsonResponse(['success' => false, 'message' => 'Clé panier invalide.'], 400);
        }

        $cart = $this->cartService->getCart();
        if (!isset($cart[$key])) {
            return new JsonResponse(['success' => false, 'message' => 'Article introuvable dans le panier.'], 404);
        }

        $productId = (int) explode('_', $key, 2)[0];
        $item      = $this->cartService->getCartWithDetails()[$key] ?? null;
        $product   = $item['product'] ?? null;

        if (!$product || $product->getId() !== $productId || !$product->isActive()) {
            return new JsonResponse(['success' => false, 'message' => 'Produit indisponible.'], 409);
        }

        if ($quantity > $product->getStock()) {
            return new JsonResponse([
                'success' => false,
                'message' => sprintf('Stock insuffisant. Quantité max disponible: %d.', $product->getStock()),
            ], 409);
        }

        $this->cartService->updateQuantity($key, $quantity);

        $subtotal = $this->cartService->getTotal();
        $shipping = $this->orderService->calculateShipping($subtotal);

        return new JsonResponse([
            'success'  => true,
            'count'    => $this->cartService->getCount(),
            'subtotal' => number_format($subtotal, 2, ',', ' '),
            'shipping' => number_format($shipping, 2, ',', ' '),
            'total'    => number_format($subtotal + $shipping, 2, ',', ' '),
        ]);
    }

    // Supprime un article du panier via AJAX (POST)
    #[Route('/supprimer', name: 'app_cart_remove', methods: ['POST'])]
    public function remove(Request $request): JsonResponse
    {
        $key = (string) $request->request->get('key', '');
        if ($key === '') {
            return new JsonResponse(['success' => false, 'message' => 'Clé panier invalide.'], 400);
        }

        $this->cartService->removeItem($key);

        $subtotal = $this->cartService->getTotal();
        $shipping = $this->orderService->calculateShipping($subtotal);

        return new JsonResponse([
            'success'  => true,
            'count'    => $this->cartService->getCount(),
            'subtotal' => number_format($subtotal, 2, ',', ' '),
            'shipping' => number_format($shipping, 2, ',', ' '),
            'total'    => number_format($subtotal + $shipping, 2, ',', ' '),
        ]);
    }

    // Retourne le nombre d'articles dans le panier (utilisé pour le badge du menu)
    #[Route('/compter', name: 'app_cart_count')]
    public function count(): JsonResponse
    {
        return new JsonResponse(['count' => $this->cartService->getCount()]);
    }
}