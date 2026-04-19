<?php


declare(strict_types=1);

namespace App\Service;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

final class OrderService
{
    private const FREE_SHIPPING_MIN = 50.0;
    private const SHIPPING_STANDARD = 9.99;
    private const SHIPPING_EXPRESS = 19.99;

    public function __construct(
        private EntityManagerInterface $em,
        private MailerService $mailerService
    ) {}

    public function calculateShipping(float $subtotal, string $method = 'standard'): float
    {
        if ($method === 'standard' && $subtotal >= self::FREE_SHIPPING_MIN) {
            return 0.0;
        }

        return $method === 'express' ? self::SHIPPING_EXPRESS : self::SHIPPING_STANDARD;
    }

    public function createOrderFromCart(User $user, array $shippingData, array $cartItems = []): Order
    {
        if ($cartItems === []) {
            throw new \InvalidArgumentException('Le panier est vide ou non transmis à OrderService.');
        }

        $subtotal = (float) array_reduce(
            $cartItems,
            fn (float $sum, array $item): float => $sum + ((float) ($item['price'] ?? $item['product']->getPrice())) * (int) $item['quantity'],
            0.0
        );

        $method   = (string) ($shippingData['shipping_method'] ?? 'standard');
        $shipping = $this->calculateShipping($subtotal, $method);
        $total    = round($subtotal + $shipping, 2);

        $order = new Order();
        $order->setUser($user);
        $order->setSubtotal($subtotal);
        $order->setShippingCost($shipping);
        $order->setTotal($total);
        $order->setShippingMethod($method);

        $order->setShippingFirstName($shippingData['first_name'] ?? $user->getFirstName());
        $order->setShippingLastName($shippingData['last_name'] ?? $user->getLastName());
        $order->setShippingAddress($shippingData['address'] ?? null);
        $order->setShippingPostalCode($shippingData['postal_code'] ?? null);
        $order->setShippingCity($shippingData['city'] ?? null);
        $order->setShippingCountry($shippingData['country'] ?? 'France');
        $order->setShippingPhone($shippingData['phone'] ?? $user->getPhone());

        $conn = $this->em->getConnection();
        $conn->beginTransaction();

        try {
            foreach ($cartItems as $item) {
                $product      = $item['product'];
                $requestedQty = (int) $item['quantity'];

                if (!$product->isActive() || $product->getStock() < $requestedQty) {
                    throw new \RuntimeException(sprintf(
                        'Stock insuffisant pour "%s". Disponible : %d.',
                        $product->getName(),
                        $product->getStock()
                    ));
                }

                $orderItem = new OrderItem();
                $orderItem->setProduct($product);
                $orderItem->setProductName($product->getName());
                $orderItem->setQuantity($requestedQty);
                $orderItem->setUnitPrice((float) $product->getPrice());
                $orderItem->setSize($item['size'] ?? null);

                $order->addItem($orderItem);
                $this->em->persist($orderItem);
            }

            $this->em->persist($order);
            $this->em->flush();
            $conn->commit();
        } catch (\Throwable $e) {
            $conn->rollBack();
            throw new \RuntimeException($e->getMessage(), 0, $e);
        }

        return $order;
    }

    public function markAsPaid(Order $order, string $intentId): void
    {
        if ($order->getStatus() === Order::STATUS_PAID && $order->getPaidAt() !== null) {
            return;
        }

        foreach ($order->getItems() as $item) {
            $product = $item->getProduct();
            if ($product) {
                $product->setStock(max(0, $product->getStock() - $item->getQuantity()));
            }
        }

        $order->setStatus(Order::STATUS_PAID);
        $order->setStripePaymentIntentId($intentId);
        $order->setPaidAt(new \DateTimeImmutable());

        $this->em->flush();

        try {
            $this->mailerService->sendOrderConfirmation($order);
        } catch (\Throwable) {
        }
    }

    public function markAsShipped(Order $order, string $trackingNumber, string $carrier = 'Colissimo'): void
    {
        $order->setStatus(Order::STATUS_SHIPPED);
        $order->setShippedAt(new \DateTimeImmutable());
        $order->setTrackingNumber($trackingNumber);
        $order->setCarrier($carrier);
        $this->em->flush();

        try {
            $this->mailerService->sendShippingNotification($order);
        } catch (\Throwable) {
        }
    }

    public function markAsDelivered(Order $order): void
    {
        $order->setStatus(Order::STATUS_DELIVERED);
        $order->setDeliveredAt(new \DateTimeImmutable());
        $this->em->flush();
    }
}