<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\OrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\OrderItem;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: '`order`')]
class Order
{
    public const STATUS_PENDING = 'en_attente';
    public const STATUS_PAID = 'payee';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_SHIPPED = 'expediee';
    public const STATUS_DELIVERED = 'livree';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30, unique: true)]
    private string $reference;

    #[ORM\ManyToOne(inversedBy: 'orders')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\Column(length: 30)]
    private string $status = self::STATUS_PENDING;

    #[ORM\Column(type: 'float')]
    private float $subtotal = 0.0;

    #[ORM\Column(type: 'float')]
    private float $shippingCost = 0.0;

    #[ORM\Column(type: 'float')]
    private float $total = 0.0;

    #[ORM\Column(length: 20, options: ['default' => 'standard'])]
    private string $shippingMethod = 'standard';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $shippingFirstName = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $shippingLastName = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $shippingAddress = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $shippingPostalCode = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $shippingCity = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $shippingCountry = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $shippingPhone = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $stripePaymentIntentId = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $paidAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $shippedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $deliveredAt = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $trackingNumber = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $carrier = null;

    #[ORM\OneToMany(mappedBy: 'order', targetEntity: OrderItem::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $items;

    #[ORM\Column(type: 'datetime_immutable', options: ['default' => 'CURRENT_TIMESTAMP'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->items = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();

        $this->reference = sprintf(
            'VM-%s-%04d',
            (new \DateTimeImmutable())->format('Ymd'),
            random_int(1000, 9999)
        );
    }

    public function getId(): ?int { return $this->id; }

    public function getReference(): string { return $this->reference; }
    public function setReference(string $reference): self { $this->reference = $reference; return $this; }

    public function getUser(): ?User { return $this->user; }
    public function setUser(?User $user): self { $this->user = $user; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): self { $this->status = $status; return $this; }

    public function getSubtotal(): float { return $this->subtotal; }
    public function setSubtotal(float $subtotal): self { $this->subtotal = $subtotal; return $this; }

    public function getShippingCost(): float { return $this->shippingCost; }
    public function setShippingCost(float $shippingCost): self { $this->shippingCost = $shippingCost; return $this; }

    public function getTotal(): float { return $this->total; }
    public function setTotal(float $total): self { $this->total = $total; return $this; }

    public function getShippingMethod(): string { return $this->shippingMethod; }
    public function setShippingMethod(string $shippingMethod): self { $this->shippingMethod = $shippingMethod; return $this; }

    public function getShippingFirstName(): ?string { return $this->shippingFirstName; }
    public function setShippingFirstName(?string $value): self { $this->shippingFirstName = $value; return $this; }

    public function getShippingLastName(): ?string { return $this->shippingLastName; }
    public function setShippingLastName(?string $value): self { $this->shippingLastName = $value; return $this; }

    public function getShippingAddress(): ?string { return $this->shippingAddress; }
    public function setShippingAddress(?string $value): self { $this->shippingAddress = $value; return $this; }

    public function getShippingPostalCode(): ?string { return $this->shippingPostalCode; }
    public function setShippingPostalCode(?string $value): self { $this->shippingPostalCode = $value; return $this; }

    public function getShippingCity(): ?string { return $this->shippingCity; }
    public function setShippingCity(?string $value): self { $this->shippingCity = $value; return $this; }

    public function getShippingCountry(): ?string { return $this->shippingCountry; }
    public function setShippingCountry(?string $value): self { $this->shippingCountry = $value; return $this; }

    public function getShippingPhone(): ?string { return $this->shippingPhone; }
    public function setShippingPhone(?string $value): self { $this->shippingPhone = $value; return $this; }

    public function getStripePaymentIntentId(): ?string { return $this->stripePaymentIntentId; }
    public function setStripePaymentIntentId(?string $value): self { $this->stripePaymentIntentId = $value; return $this; }

    public function getPaidAt(): ?\DateTimeImmutable { return $this->paidAt; }
    public function setPaidAt(?\DateTimeImmutable $value): self { $this->paidAt = $value; return $this; }

    public function getShippedAt(): ?\DateTimeImmutable { return $this->shippedAt; }
    public function setShippedAt(?\DateTimeImmutable $value): self { $this->shippedAt = $value; return $this; }

    public function getDeliveredAt(): ?\DateTimeImmutable { return $this->deliveredAt; }
    public function setDeliveredAt(?\DateTimeImmutable $value): self { $this->deliveredAt = $value; return $this; }

    public function getTrackingNumber(): ?string { return $this->trackingNumber; }
    public function setTrackingNumber(?string $value): self { $this->trackingNumber = $value; return $this; }

    public function getCarrier(): ?string { return $this->carrier; }
    public function setCarrier(?string $value): self { $this->carrier = $value; return $this; }

    /** @return Collection<int, OrderItem> */
    public function getItems(): Collection { return $this->items; }

    public function addItem(OrderItem $item): self
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setOrder($this);
        }

        return $this;
    }

    public function removeItem(OrderItem $item): self
    {
        if ($this->items->removeElement($item) && $item->getOrder() === $this) {
            $item->setOrder(null);
        }

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $createdAt): self { $this->createdAt = $createdAt; return $this; }

    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): self { $this->updatedAt = $updatedAt; return $this; }

    public function getTrackingProgress(): int
    {
        return match ($this->status) {
            self::STATUS_DELIVERED, 'delivered' => 100,
            self::STATUS_SHIPPED, 'shipped' => 80,
            self::STATUS_PROCESSING, 'processing' => 60,
            self::STATUS_PAID, 'paid' => 40,
            self::STATUS_PENDING, 'pending', 'en_attente' => 20,
            default => 20,
        };
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING, 'pending', 'en_attente' => 'En attente',
            self::STATUS_PAID, 'paid', 'payee' => 'Payee',
            self::STATUS_PROCESSING, 'processing' => 'En preparation',
            self::STATUS_SHIPPED, 'shipped', 'expediee' => 'Expediee',
            self::STATUS_DELIVERED, 'delivered', 'livree' => 'Livree',
            default => $this->status,
        };
    }

    public function getStatusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING, 'pending', 'en_attente' => 'secondary',
            self::STATUS_PAID, 'paid', 'payee' => 'warning',
            self::STATUS_PROCESSING, 'processing' => 'primary',
            self::STATUS_SHIPPED, 'shipped', 'expediee' => 'info',
            self::STATUS_DELIVERED, 'delivered', 'livree' => 'success',
            default => 'secondary',
        };
    }
}