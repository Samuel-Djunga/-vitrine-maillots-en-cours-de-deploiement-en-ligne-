<?php

// Entité CartItem - représente un article dans le panier
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class CartItem
{
    // Identifiant unique de l'article du panier en base de données
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Relation avec le panier (un article appartient à un seul panier)
    #[ORM\ManyToOne(targetEntity: Cart::class, inversedBy: 'items')]
    private ?Cart $cart = null;

    // Relation avec le produit (référence au produit commandé)
    #[ORM\ManyToOne(targetEntity: Product::class)]
    private ?Product $product = null;

    // Quantité de ce produit dans le panier (défaut: 1)
    #[ORM\Column]
    private int $quantity = 1;

    // Taille choisie du produit (ex: "S", "M", "L", "XL") - optionnel si pas de tailles
    #[ORM\Column(length: 10, nullable: true)]
    private ?string $size = null;

    // Récupère l'ID unique de cet article du panier
    public function getId(): ?int
    {
        return $this->id;
    }

    // Récupère le panier auquel appartient cet article
    public function getCart(): ?Cart
    {
        return $this->cart;
    }

    // Associe cet article à un panier
    public function setCart(?Cart $cart): static
    {
        $this->cart = $cart;
        return $this;
    }

    // Récupère le produit référencé par cet article
    public function getProduct(): ?Product
    {
        return $this->product;
    }

    // Associe un produit à cet article du panier
    public function setProduct(?Product $product): static
    {
        $this->product = $product;
        return $this;
    }

    // Récupère la quantité de ce produit dans le panier
    public function getQuantity(): int
    {
        return $this->quantity;
    }

    // Définit la quantité de ce produit dans le panier (minimum 1)
    public function setQuantity(int $qty): static
    {
        $this->quantity = $qty;
        return $this;
    }

    // Récupère la taille choisie pour ce produit (ex: "L" pour maillot)
    public function getSize(): ?string
    {
        return $this->size;
    }

    // Définit la taille choisie pour ce produit
    public function setSize(?string $size): static
    {
        $this->size = $size;
        return $this;
    }

    // Calcule le sous-total de cet article (prix unitaire × quantité)
    // Ex: maillot à 50€ en quantité 2 = 100€
    public function getSubtotal(): float
    {
        return (float) $this->product->getPrice() * $this->quantity;
    }
}
