<?php
// src/Service/DeliveryService.php
// EMPLACEMENT : vitrine-maillots/src/Service/DeliveryService.php
//
// ── CORRECTION : setShipment() était souligné car cette méthode N'EXISTE PAS
// dans l'entité Order. Les bonnes méthodes à utiliser sont :
//   → setStatus()
//   → setTrackingNumber()
//   → setCarrier()
//   → setShippedAt()
//   → setDeliveredAt()
// ─────────────────────────────────────────────────────────────────────────────

namespace App\Service;

use App\Entity\Order;
use Doctrine\ORM\EntityManagerInterface;

class DeliveryService
{
    // Constantes de livraison
    public const SHIPPING_STANDARD = 5.99;
    public const SHIPPING_EXPRESS  = 12.99;
    public const FREE_THRESHOLD    = 80.0;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly MailerService          $mailerService
    ) {}

    // ─────────────────────────────────────────────────────────────────────────
    // Calculer le coût de livraison
    // ─────────────────────────────────────────────────────────────────────────
    public function calculateShipping(float $subtotal, string $method = 'standard'): float
    {
        if ($method === 'express') {
            return self::SHIPPING_EXPRESS;
        }

        return ($subtotal >= self::FREE_THRESHOLD) ? 0.0 : self::SHIPPING_STANDARD;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Marquer une commande comme EXPÉDIÉE
    // ✅ CORRECTION : setShipment() n'existe pas → méthodes correctes ci-dessous
    // ─────────────────────────────────────────────────────────────────────────
    public function markAsShipped(
        Order  $order,
        string $trackingNumber,
        string $carrier = 'Colissimo'
    ): void {
        $order->setStatus(Order::STATUS_SHIPPED);           // ✅ setStatus()
        $order->setTrackingNumber($trackingNumber);         // ✅ setTrackingNumber()
        $order->setCarrier($carrier);                       // ✅ setCarrier()
        $order->setShippedAt(new \DateTimeImmutable());     // ✅ setShippedAt()

        $this->em->flush();

        try {
            $this->mailerService->sendShippingNotification($order);
        } catch (\Exception $e) {
            // Ne pas bloquer si l'email échoue
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Marquer une commande comme LIVRÉE
    // ─────────────────────────────────────────────────────────────────────────
    public function markAsDelivered(Order $order): void
    {
        $order->setStatus(Order::STATUS_DELIVERED);
        $order->setDeliveredAt(new \DateTimeImmutable());   // ✅ setDeliveredAt()
        $this->em->flush();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Obtenir toutes les infos de suivi d'une commande
    // ─────────────────────────────────────────────────────────────────────────
    public function getTrackingInfo(Order $order): array
    {
        return [
            'reference'       => $order->getReference(),
            'status'          => $order->getStatus(),
            'status_label'    => $order->getStatusLabel(),
            'tracking_number' => $order->getTrackingNumber(),
            'carrier'         => $order->getCarrier(),
            'shipped_at'      => $order->getShippedAt(),
            'delivered_at'    => $order->getDeliveredAt(),
            'tracking_url'    => $this->getTrackingUrl($order),
            'estimated'       => $this->getEstimatedDelivery($order),
            'progress'        => $order->getTrackingProgress(),
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Calculer la date de livraison estimée
    // ─────────────────────────────────────────────────────────────────────────
    public function getEstimatedDelivery(Order $order): ?\DateTimeImmutable
    {
        if ($order->getDeliveredAt()) {
            return $order->getDeliveredAt();
        }

        // Uma commande a toujours une createdAt; l'une des dates sera non-null
        $base = $order->getShippedAt()
             ?? $order->getPaidAt()
             ?? $order->getCreatedAt();

        $days = ($order->getShippingMethod() === 'express') ? 2 : 5;

        return $base->modify('+' . $days . ' weekdays');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Générer l'URL de suivi selon le transporteur
    // ─────────────────────────────────────────────────────────────────────────
    public function getTrackingUrl(Order $order): ?string
    {
        $tn = $order->getTrackingNumber();
        if (!$tn) {
            return null;
        }

        return match (mb_strtolower($order->getCarrier() ?? '')) {
            'colissimo', 'la poste'  => 'https://www.laposte.fr/outils/suivre-vos-envois?code=' . $tn,
            'chronopost'             => 'https://www.chronopost.fr/tracking-colis?listeNumeros=' . $tn,
            'dhl', 'dhl express'     => 'https://www.dhl.com/fr-fr/home/tracking.html?tracking-id=' . $tn,
            'ups'                    => 'https://www.ups.com/track?tracknum=' . $tn,
            default                  => null,
        };
    }
}