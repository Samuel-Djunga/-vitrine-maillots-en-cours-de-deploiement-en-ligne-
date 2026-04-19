<?php

// Entité Shipment - représente un enregistrement d'expédition lié à une commande
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Shipment
{
    // ===== CONSTANTES DES STATUTS D'EXPÉDITION =====
    public const string STATUS_PREPARING = 'preparing'; // En cours de préparation/emballage
    public const string STATUS_SHIPPED   = 'shipped';   // Remis au transporteur
    public const string STATUS_TRANSIT   = 'in_transit';// En transit chez le transporteur
    public const string STATUS_DELIVERED = 'delivered'; // Livré au destinataire

    // Identifiant unique de l'expédition en base de données
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Relation avec la commande liée à cette expédition (une expédition = une commande)
    #[ORM\OneToOne(targetEntity: Order::class, inversedBy: 'shipment')]
    private ?Order $order = null;

    // Numéro de suivi fourni par le transporteur (ex: "6V12345678901" pour Colissimo)
    // Permet au client de suivre son colis sur le site du transporteur
    #[ORM\Column(length: 100, nullable: true)]
    private ?string $trackingNumber = null;

    // Nom du transporteur (défaut: "Colissimo")
    // Ex: "Colissimo", "UPS", "DHL", "Chronopost"
    #[ORM\Column(length: 100, nullable: true)]
    private ?string $carrier = 'Colissimo';

    // Statut actuel de l'expédition (défaut: preparing = en préparation)
    #[ORM\Column(length: 50)]
    private string $status = self::STATUS_PREPARING;

    // Date et heure d'expédition effective (null si pas encore expédié)
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $shippedAt = null;

    // Date de livraison estimée (calculée selon la méthode de livraison choisie)
    // Ex: J+5 pour standard, J+2 pour express
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $estimatedDelivery = null;

    // Date et heure de livraison effective (null si pas encore livré)
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $deliveredAt = null;

    // Date et heure de création de cet enregistrement d'expédition (immuable)
    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    // Constructeur - initialise la date de création automatiquement
    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable(); // Date actuelle
    }

    // Récupère l'ID unique de l'expédition
    public function getId(): ?int
    {
        return $this->id;
    }

    // Récupère la commande associée à cette expédition
    public function getOrder(): ?Order
    {
        return $this->order;
    }

    // Associe cette expédition à une commande
    public function setOrder(?Order $order): static
    {
        $this->order = $order;
        return $this;
    }

    // Récupère le numéro de suivi transporteur
    public function getTrackingNumber(): ?string
    {
        return $this->trackingNumber;
    }

    // Définit le numéro de suivi fourni par le transporteur
    public function setTrackingNumber(?string $t): static
    {
        $this->trackingNumber = $t;
        return $this;
    }

    // Récupère le nom du transporteur (ex: "Colissimo", "UPS")
    public function getCarrier(): ?string
    {
        return $this->carrier;
    }

    // Définit le transporteur utilisé pour cette expédition
    public function setCarrier(?string $c): static
    {
        $this->carrier = $c;
        return $this;
    }

    // Récupère le statut actuel de l'expédition
    public function getStatus(): string
    {
        return $this->status;
    }

    // Définit le statut de l'expédition (mis à jour lors du suivi)
    public function setStatus(string $status): static
    {
        $this->status = $status;
        return $this;
    }

    // Récupère la date/heure d'expédition effective (null si pas encore expédié)
    public function getShippedAt(): ?\DateTimeImmutable
    {
        return $this->shippedAt;
    }

    // Définit la date/heure d'expédition (renseignée quand le colis est remis au transporteur)
    public function setShippedAt(?\DateTimeImmutable $d): static
    {
        $this->shippedAt = $d;
        return $this;
    }

    // Récupère la date de livraison estimée
    public function getEstimatedDelivery(): ?\DateTimeImmutable
    {
        return $this->estimatedDelivery;
    }

    // Définit la date de livraison estimée (calculée selon la méthode choisie)
    public function setEstimatedDelivery(?\DateTimeImmutable $d): static
    {
        $this->estimatedDelivery = $d;
        return $this;
    }

    // Récupère la date/heure de livraison effective (null si pas encore livré)
    public function getDeliveredAt(): ?\DateTimeImmutable
    {
        return $this->deliveredAt;
    }

    // Définit la date/heure de livraison effective (renseignée à la réception)
    public function setDeliveredAt(?\DateTimeImmutable $d): static
    {
        $this->deliveredAt = $d;
        return $this;
    }

    // Récupère la date/heure de création de cet enregistrement d'expédition
    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    // Retourne le libellé français du statut d'expédition (pour l'affichage client)
    public function getStatusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PREPARING => 'En préparation', // Colis en cours d'emballage
            self::STATUS_SHIPPED   => 'Expédié',        // Remis au transporteur
            self::STATUS_TRANSIT   => 'En transit',     // En route vers le client
            self::STATUS_DELIVERED => 'Livré',          // Reçu par le client
            default                => $this->status,    // Statut brut si inconnu
        };
    }
}

