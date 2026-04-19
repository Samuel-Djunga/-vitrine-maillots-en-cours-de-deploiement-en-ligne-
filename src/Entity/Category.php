<?php
// Entité Category - représente une catégorie de produits (maillots, accessoires, etc.)
namespace App\Entity;

use App\Repository\CategoryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CategoryRepository::class)]
class Category
{
    // Identifiant unique de la catégorie en base de données
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    // Nom de la catégorie affiché sur le site (ex: "Maillots des Clubs")
    #[ORM\Column(length: 120)]
    private ?string $name = null;

    // Identifiant URL unique de la catégorie (ex: "maillots-clubs", "echarpes")
    // Utilisé dans les URLs : /boutique/categorie/maillots-clubs
    #[ORM\Column(length: 80, unique: true)]
    private ?string $slug = null;

    // Type de catégorie : 'maillots' | 'shorts' | 'accessoires'
    // Permet de filtrer et grouper les catégories par type
    #[ORM\Column(length: 30)]
    private ?string $type = null;

    // Description textuelle de la catégorie (affichée sur la page)
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $description = null;

    // Chemin vers l'image de la catégorie (miniature, bannière)
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    // Collection de tous les produits appartenant à cette catégorie (relation inverse)
    #[ORM\OneToMany(mappedBy: 'category', targetEntity: Product::class)]
    private Collection $products;

    // Constructeur - initialise la collection vide de produits
    public function __construct()
    {
        $this->products = new ArrayCollection();
    }

    // Récupère l'ID unique de la catégorie
    public function getId(): ?int
    {
        return $this->id;
    }

    // Récupère le nom de la catégorie affiché
    public function getName(): ?string
    {
        return $this->name;
    }

    // Définit le nom de la catégorie
    public function setName(string $v): static
    {
        $this->name = $v;
        return $this;
    }

    // Récupère l'identifiant URL (slug) de la catégorie
    public function getSlug(): ?string
    {
        return $this->slug;
    }

    // Définit l'identifiant URL (slug) de la catégorie
    public function setSlug(string $v): static
    {
        $this->slug = $v;
        return $this;
    }

    // Récupère le type de catégorie ('maillots', 'shorts', 'accessoires')
    public function getType(): ?string
    {
        return $this->type;
    }

    // Définit le type de catégorie
    public function setType(string $v): static
    {
        $this->type = $v;
        return $this;
    }

    // Récupère la description textuelle de la catégorie
    public function getDescription(): ?string
    {
        return $this->description;
    }

    // Définit la description de la catégorie
    public function setDescription(?string $v): static
    {
        $this->description = $v;
        return $this;
    }

    // Récupère le chemin vers l'image de la catégorie
    public function getImage(): ?string
    {
        return $this->image;
    }

    // Définit le chemin vers l'image de la catégorie
    public function setImage(?string $v): static
    {
        $this->image = $v;
        return $this;
    }

    // Récupère tous les produits de cette catégorie
    public function getProducts(): Collection
    {
        return $this->products;
    }
}
