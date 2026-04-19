<?php


namespace App\Service;

use App\Entity\Order;
use App\Entity\Shipment;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Service de suivi logistique.
 * - Crée une expédition pour une commande
 * - Génère une timeline d'événements de suivi
 */
class TrackingService
{
    public function __construct(private EntityManagerInterface $em) {}

    /**
     * Crée une expédition et synchronise les informations utiles sur la commande.
     */
    public function createShipment(Order $order, string $trackingNumber, string $carrier = 'Colissimo'): Shipment
    {
        $shipment = new Shipment();
        $shipment->setOrder($order);
        $shipment->setTrackingNumber($trackingNumber);
        $shipment->setCarrier($carrier);
        $shipment->setStatus(Shipment::STATUS_SHIPPED);
        $shipment->setShippedAt(new \DateTimeImmutable());
        $shipment->setEstimatedDelivery(new \DateTimeImmutable('+3 days'));

        // Synchronisation minimale côté commande
        $order->setStatus(Order::STATUS_SHIPPED);
        $order->setTrackingNumber($trackingNumber);
        $order->setCarrier($carrier);
        $order->setShippedAt(new \DateTimeImmutable());

        $this->em->persist($shipment);
        $this->em->flush();

        return $shipment;
    }

    /**
     * Retourne une timeline d'événements de suivi (simulation métier).
     *
     * @return array<int, array{
     *   date: \DateTimeImmutable|null,
     *   label: string,
     *   icon: string,
     *   done: bool
     * }>
     */
    public function getTrackingEvents(Shipment $shipment): array
    {
        $events = [];
        $now = new \DateTimeImmutable();

        // Événement 1 : préparation (affiché si statut >= preparing)
        if ($this->isAtLeastStatus($shipment->getStatus(), Shipment::STATUS_PREPARING)) {
            $events[] = [
                'date' => $now->modify('-3 days'),
                'label' => 'Commande en préparation',
                'icon' => 'box',
                'done' => true,
            ];
        }

        // Événement 2 : expédition
        if ($shipment->getShippedAt()) {
            $events[] = [
                'date' => $shipment->getShippedAt(),
                'label' => 'Colis expédié par ' . ($shipment->getCarrier() ?? 'transporteur'),
                'icon' => 'truck',
                'done' => true,
            ];
        }

        // Événement 3 : transit (si statut >= in_transit)
        if ($this->isAtLeastStatus($shipment->getStatus(), Shipment::STATUS_TRANSIT)) {
            $events[] = [
                'date' => $now->modify('-1 day'),
                'label' => 'En transit',
                'icon' => 'route',
                'done' => true,
            ];
        }

        // Événement 4 : livré ou estimation
        if ($shipment->getDeliveredAt()) {
            $events[] = [
                'date' => $shipment->getDeliveredAt(),
                'label' => 'Livré',
                'icon' => 'check-circle',
                'done' => true,
            ];
        } else {
            $events[] = [
                'date' => $shipment->getEstimatedDelivery() ?? $now->modify('+3 days'),
                'label' => 'Livraison estimée',
                'icon' => 'home',
                'done' => false,
            ];
        }

        return $events;
    }

    /**
     * Compare deux statuts via un ordre métier explicite.
     * Évite les comparaisons de chaînes du type ">=" qui sont incorrectes ici.
     */
    private function isAtLeastStatus(string $currentStatus, string $targetStatus): bool
    {
        $order = [
            Shipment::STATUS_PREPARING => 1,
            Shipment::STATUS_SHIPPED   => 2,
            Shipment::STATUS_TRANSIT   => 3,
            Shipment::STATUS_DELIVERED => 4,
        ];

        $current = $order[$currentStatus] ?? 0;
        $target  = $order[$targetStatus] ?? 0;

        return $current >= $target;
    }
}