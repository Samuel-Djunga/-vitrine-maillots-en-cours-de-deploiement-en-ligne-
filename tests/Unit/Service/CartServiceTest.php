<?php

namespace App\Tests\Unit\Service;

use App\Repository\ProductRepository;
use App\Service\CartService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

class CartServiceTest extends TestCase
{
    /**
     * Crée un CartService avec une fausse session en mémoire.
     *
     * @param array<string, mixed> $sessionStore
     */
    private function createService(array &$sessionStore = []): CartService
    {
        $session = $this->createMock(SessionInterface::class);

        // Utiliser function() use(&) au lieu de fn() : fn() capture par valeur,
        // donc les modifications de $sessionStore ne seraient pas visibles.
        $session->method('get')
            ->willReturnCallback(function ($key, $default = null) use (&$sessionStore) {
                return $sessionStore[$key] ?? $default;
            });

        $session->method('set')
            ->willReturnCallback(function ($key, $value) use (&$sessionStore): void {
                $sessionStore[$key] = $value;
            });

        $session->method('remove')
            ->willReturnCallback(function ($key) use (&$sessionStore): void {
                unset($sessionStore[$key]);
            });

        $requestStack = $this->createMock(RequestStack::class);
        $requestStack->method('getSession')->willReturn($session);

        $productRepo = $this->createMock(ProductRepository::class);

        return new CartService($requestStack, $productRepo);
    }

    public function testEmptyCartReturnsZeroCount(): void
    {
        $service = $this->createService();

        self::assertSame(0, $service->getCount());
    }

    public function testEmptyCartIsEmpty(): void
    {
        $service = $this->createService();

        self::assertTrue($service->isEmpty());
    }

    public function testAddProductIncreasesCount(): void
    {
        $store = [];
        $service = $this->createService($store);

        $service->addProduct(42, 2);

        self::assertSame(2, $service->getCount());
        self::assertFalse($service->isEmpty());
    }

    public function testAddSameProductTwiceAccumulatesQuantity(): void
    {
        $store = [];
        $service = $this->createService($store);

        $service->addProduct(42, 1);
        $service->addProduct(42, 3);

        self::assertSame(4, $service->getCount());
    }

    public function testAddSameProductDifferentSizesAreDistinct(): void
    {
        $store = [];
        $service = $this->createService($store);

        $service->addProduct(1, 1, 'M');
        $service->addProduct(1, 1, 'L');

        // Deux tailles différentes → deux entrées → total 2
        self::assertSame(2, $service->getCount());
    }

    public function testRemoveItemReducesCount(): void
    {
        $store = [];
        $service = $this->createService($store);

        $service->addProduct(10, 3);
        $service->removeItem('10_none');

        self::assertSame(0, $service->getCount());
        self::assertTrue($service->isEmpty());
    }

    public function testClearCartEmptiesEverything(): void
    {
        $store = [];
        $service = $this->createService($store);

        $service->addProduct(1, 5);
        $service->addProduct(2, 2);
        $service->clearCart();

        self::assertTrue($service->isEmpty());
        self::assertSame(0, $service->getCount());
    }

    public function testUpdateQuantityChangesCount(): void
    {
        $store = [];
        $service = $this->createService($store);

        $service->addProduct(7, 2);
        $service->updateQuantity('7_none', 5);

        self::assertSame(5, $service->getCount());
    }

    public function testUpdateQuantityToZeroRemovesItem(): void
    {
        $store = [];
        $service = $this->createService($store);

        $service->addProduct(7, 2);
        $service->updateQuantity('7_none', 0);

        self::assertTrue($service->isEmpty());
    }

    public function testUpdateQuantityOnNonExistingKeyDoesNothing(): void
    {
        $store = [];
        $service = $this->createService($store);

        $service->updateQuantity('99_none', 3);

        self::assertSame(0, $service->getCount());
    }
}
