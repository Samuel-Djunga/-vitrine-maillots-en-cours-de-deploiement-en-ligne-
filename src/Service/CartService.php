<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Product;
use App\Repository\ProductRepository;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * Le panier est stocké en session sous forme :
 * [
 *   'productId_size' => [
 *     'product_id' => int,
 *     'quantity'   => int,
 *     'size'       => string|null,
 *   ],
 * ]
 */
class CartService
{
    private const SESSION_KEY = 'cart';

    public function __construct(
        private RequestStack $requestStack,
        private ProductRepository $productRepository
    ) {}

    private function getSession(): SessionInterface
    {
        return $this->requestStack->getSession();
    }

    /**
     * @return array<string, array{product_id:int, quantity:int, size:?string}>
     */
    public function getCart(): array
    {
        $cart = $this->getSession()->get(self::SESSION_KEY, []);

        return is_array($cart) ? $cart : [];
    }

    public function addProduct(int $productId, int $quantity = 1, ?string $size = null): void
    {
        $quantity = max(1, $quantity);
        $cart = $this->getCart();
        $key = $productId . '_' . ($size ?? 'none');

        if (isset($cart[$key])) {
            $cart[$key]['quantity'] += $quantity;
        } else {
            $cart[$key] = [
                'product_id' => $productId,
                'quantity'   => $quantity,
                'size'       => $size,
            ];
        }

        $this->getSession()->set(self::SESSION_KEY, $cart);
    }

    public function updateQuantity(string $key, int $quantity): void
    {
        $cart = $this->getCart();

        if (!isset($cart[$key])) {
            return;
        }

        if ($quantity <= 0) {
            unset($cart[$key]);
        } else {
            $cart[$key]['quantity'] = $quantity;
        }

        $this->getSession()->set(self::SESSION_KEY, $cart);
    }

    public function removeItem(string $key): void
    {
        $cart = $this->getCart();
        unset($cart[$key]);
        $this->getSession()->set(self::SESSION_KEY, $cart);
    }

    public function clearCart(): void
    {
        $this->getSession()->remove(self::SESSION_KEY);
    }

    /**
     * @return array<string, array{
     *   key:string,
     *   product:Product,
     *   quantity:int,
     *   size:?string,
     *   subtotal:float
     * }>
     */
    public function getCartWithDetails(): array
    {
        $items = [];

        foreach ($this->getCart() as $key => $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $quantity  = (int) ($item['quantity'] ?? 0);
            $size      = $item['size'] ?? null;

            if ($productId <= 0 || $quantity <= 0) {
                continue;
            }

            $product = $this->productRepository->find($productId);

            if (!$product || !$product->isActive()) {
                continue;
            }

            $items[$key] = [
                'key'      => (string) $key,
                'product'  => $product,
                'quantity' => $quantity,
                'size'     => is_string($size) ? $size : null,
                'subtotal' => round((float) $product->getPrice() * $quantity, 2),
            ];
        }

        return $items;
    }

    public function getTotal(): float
    {
        $total = 0.0;

        foreach ($this->getCartWithDetails() as $item) {
            $total += $item['subtotal'];
        }

        return round($total, 2);
    }

    public function getCount(): int
    {
        $count = 0;

        foreach ($this->getCart() as $item) {
            $count += max(0, (int) ($item['quantity'] ?? 0));
        }

        return $count;
    }

    public function isEmpty(): bool
    {
        return $this->getCount() === 0;
    }
}