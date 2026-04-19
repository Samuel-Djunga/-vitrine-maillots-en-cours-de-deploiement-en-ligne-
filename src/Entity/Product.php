<?php
// src/Entity/Product.php
namespace App\Entity;

use App\Repository\ProductRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
class Product
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 200)]
    private ?string $name = null;

    #[ORM\Column(length: 255, unique: true)]
    private ?string $slug = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $price = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $originalPrice = null;

    // 'club' | 'nation'
    #[ORM\Column(length: 20, nullable: true)]
    private ?string $clubType = null;

    // Nom du club ou de la nation
    #[ORM\Column(length: 100, nullable: true)]
    private ?string $clubName = null;

    // 'domicile' | 'exterieur' | 'third'
    #[ORM\Column(length: 30, nullable: true)]
    private ?string $version = null;

    // JSON: ["S","M","L","XL","XXL"] ou tailles chaussures ["39","40","41","42","43","44","45"]
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $sizes = [];

    // JSON: ["#001489","#D00027"]
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $colors = [];

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imageHover = null;

    #[ORM\Column]
    private int $stock = 0;

    #[ORM\Column]
    private bool $isActive = true;

    #[ORM\Column]
    private bool $isFeatured = false;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\ManyToOne(inversedBy: 'products')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Category $category = null;

    /** @var Collection<int, OrderItem> */
    #[ORM\OneToMany(mappedBy: 'product', targetEntity: OrderItem::class)]
    private Collection $orderItems;

    public function __construct()
    {
        $this->orderItems = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getName(): ?string { return $this->name; }
    public function setName(string $v): static { $this->name = $v; return $this; }

    public function getSlug(): ?string { return $this->slug; }
    public function setSlug(string $v): static { $this->slug = $v; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $v): static { $this->description = $v; return $this; }

    public function getPrice(): string { return $this->price; }
    public function setPrice(string $v): static { $this->price = $v; return $this; }

    public function getOriginalPrice(): ?string { return $this->originalPrice; }
    public function setOriginalPrice(?string $v): static { $this->originalPrice = $v; return $this; }

    public function getClubType(): ?string { return $this->clubType; }
    public function setClubType(?string $v): static { $this->clubType = $v; return $this; }

    public function getClubName(): ?string { return $this->clubName; }
    public function setClubName(?string $v): static { $this->clubName = $v; return $this; }

    public function getVersion(): ?string { return $this->version; }
    public function setVersion(?string $v): static { $this->version = $v; return $this; }

    public function getSizes(): array { return $this->sizes ?? []; }
    public function setSizes(array $v): static { $this->sizes = $v; return $this; }

    public function getColors(): array { return $this->colors ?? []; }
    public function setColors(array $v): static { $this->colors = $v; return $this; }

    public function getImage(): ?string { return $this->image; }
    public function setImage(?string $v): static { $this->image = $v; return $this; }

    public function getImageHover(): ?string { return $this->imageHover; }
    public function setImageHover(?string $v): static { $this->imageHover = $v; return $this; }

    public function getStock(): int { return $this->stock; }
    public function setStock(int $v): static { $this->stock = $v; return $this; }

    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $v): static { $this->isActive = $v; return $this; }

    public function isFeatured(): bool { return $this->isFeatured; }
    public function setIsFeatured(bool $v): static { $this->isFeatured = $v; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function getCategory(): ?Category { return $this->category; }
    public function setCategory(?Category $v): static { $this->category = $v; return $this; }

    /** @return Collection<int, OrderItem> */
    public function getOrderItems(): Collection { return $this->orderItems; }

    public function getDiscountPercent(): ?int
    {
        if ($this->originalPrice && (float)$this->originalPrice > (float)$this->price) {
            return (int) round((1 - (float)$this->price / (float)$this->originalPrice) * 100);
        }
        return null;
    }

    public function isInStock(): bool { return $this->stock > 0; }
}
