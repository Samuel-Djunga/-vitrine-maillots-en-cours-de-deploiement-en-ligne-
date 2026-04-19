<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Order;
use Stripe\PaymentIntent;
use Stripe\Stripe;

final class PaymentService
{
    public function __construct(
        private string $stripeSecretKey,
        private string $stripePublicKey
    ) {}

    public function getStripePublicKey(): string
    {
        return $this->stripePublicKey;
    }

    /**
     * @return array{success: bool, payment_intent_id?: string, client_secret?: string, error?: string}
     */
    public function createPaymentIntent(Order $order): array
    {
        if (!extension_loaded('curl')) {
            return [
                'success' => false,
                'error' => 'L\'extension PHP cURL est requise. Activez-la dans php.ini : extension=curl',
            ];
        }

        try {
            Stripe::setApiKey($this->stripeSecretKey);

            $intent = PaymentIntent::create([
                'amount' => (int) round($order->getTotal() * 100),
                'currency' => 'eur',
                'automatic_payment_methods' => ['enabled' => true],
                'metadata' => [
                    'order_id' => (string) $order->getId(),
                    'order_reference' => $order->getReference(),
                ],
            ]);

            return [
                'success' => true,
                'payment_intent_id' => (string) $intent->id,
                'client_secret' => (string) $intent->client_secret,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function retrievePaymentIntent(string $intentId): ?PaymentIntent
    {
        if (!extension_loaded('curl')) {
            return null;
        }

        try {
            Stripe::setApiKey($this->stripeSecretKey);
            return PaymentIntent::retrieve($intentId);
        } catch (\Throwable) {
            return null;
        }
    }
}