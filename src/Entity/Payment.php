<?php

// Entité Payment - représente un enregistrement de paiement Stripe lié à une commande
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Payment
{
    // ===== CONSTANTES DES STATUTS DE PAIEMENT =====
    // "public const string" (PHP 8.3+) → visibilité + type explicites
    public const string STATUS_PENDING  = 'pending';  // En attente de confirmation Stripe
    public const string STATUS_SUCCESS  = 'success';  // Paiement confirmé et réussi
    public const string STATUS_FAILED   = 'failed';   // Paiement échoué (carte refusée, etc.)
    public const string STATUS_REFUNDED = 'refunded'; // Paiement remboursé au client

    // Identifiant unique du paiement en base de données
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Relation avec la commande liée à ce paiement (un paiement = une commande)
    #[ORM\OneToOne(targetEntity: Order::class, inversedBy: 'payment')]
    private ?Order $order = null;

    // Identifiant du PaymentIntent Stripe (ex: "pi_3OxXXXXXXXXXXXXX")
    // Permet de retrouver le paiement côté Stripe
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $stripePaymentIntentId = null;

    // Identifiant de la charge Stripe (ex: "ch_3OxXXXXXXXXXXXXX")
    // Généré par Stripe après confirmation du paiement
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $stripeChargeId = null;

    // Statut actuel du paiement (défaut: pending = en attente)
    #[ORM\Column(length: 50)]
    private string $status = self::STATUS_PENDING;

    // Montant du paiement en euros (stocké en string pour éviter les erreurs d'arrondi)
    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private ?string $amount = null;

    // Devise du paiement (défaut: "EUR")
    // Stockée pour compatibilité multi-devises future
    #[ORM\Column(length: 10, nullable: true)]
    private ?string $currency = 'EUR';

    // Date et heure de confirmation du paiement par Stripe (null si pas encore payé)
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $paidAt = null;

    // Date et heure de création de cet enregistrement de paiement (immuable)
    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    // Constructeur - initialise la date de création automatiquement
    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable(); // Date actuelle
    }

    // Récupère l'ID unique du paiement
    public function getId(): ?int
    {
        return $this->id;
    }

    // Récupère la commande associée à ce paiement
    public function getOrder(): ?Order
    {
        return $this->order;
    }

    // Associe ce paiement à une commande
    public function setOrder(?Order $order): static
    {
        $this->order = $order;
        return $this;
    }

    // Récupère l'identifiant du PaymentIntent Stripe
    public function getStripePaymentIntentId(): ?string
    {
        return $this->stripePaymentIntentId;
    }

    // Définit l'identifiant du PaymentIntent Stripe (reçu lors de la création du paiement)
    public function setStripePaymentIntentId(?string $id): static
    {
        $this->stripePaymentIntentId = $id;
        return $this;
    }

    // Récupère l'identifiant de la charge Stripe (reçu après confirmation)
    public function getStripeChargeId(): ?string
    {
        return $this->stripeChargeId;
    }

    // Définit l'identifiant de la charge Stripe (reçu via webhook après paiement)
    public function setStripeChargeId(?string $id): static
    {
        $this->stripeChargeId = $id;
        return $this;
    }

    // Récupère le statut actuel du paiement ('pending', 'success', 'failed', 'refunded')
    public function getStatus(): string
    {
        return $this->status;
    }

    // Définit le statut du paiement (mis à jour via webhook Stripe)
    public function setStatus(string $status): static
    {
        $this->status = $status;
        return $this;
    }

    // Récupère le montant du paiement (en euros, format décimal)
    public function getAmount(): ?string
    {
        return $this->amount;
    }

    // Définit le montant du paiement (copié depuis le total de la commande)
    public function setAmount(string $amount): static
    {
        $this->amount = $amount;
        return $this;
    }

    // Récupère la devise du paiement (ex: "EUR", "USD")
    public function getCurrency(): ?string
    {
        return $this->currency;
    }

    // Récupère la date/heure de confirmation du paiement (null si pas encore payé)
    public function getPaidAt(): ?\DateTimeImmutable
    {
        return $this->paidAt;
    }

    // Définit la date/heure de confirmation du paiement (renseignée via webhook Stripe)
    public function setPaidAt(?\DateTimeImmutable $paidAt): static
    {
        $this->paidAt = $paidAt;
        return $this;
    }

    // Récupère la date/heure de création de cet enregistrement de paiement
    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}