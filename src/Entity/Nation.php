<?php

// Entité Nation : représente une nation (pays) avec son identité visuelle
namespace App\Entity;

use App\Repository\NationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: NationRepository::class)]
class Nation
{
    // Référentiel statique des nations supportées (clé => infos affichage)
    public const NATIONS = [
        'france'    => ['name' => 'France',    'flag' => '🇫🇷', 'color' => '#003189', 'color2' => '#ED2939'],
        'portugal'  => ['name' => 'Portugal',  'flag' => '🇵🇹', 'color' => '#006600', 'color2' => '#FF0000'],
        'espagne'   => ['name' => 'Espagne',   'flag' => '🇪🇸', 'color' => '#AA151B', 'color2' => '#F1BF00'],
        'allemagne' => ['name' => 'Allemagne', 'flag' => '🇩🇪', 'color' => '#000000', 'color2' => '#FFCE00'],
        'bresil'    => ['name' => 'Brésil',    'flag' => '🇧🇷', 'color' => '#009C3B', 'color2' => '#FFDF00'],
    ];

    // Identifiant unique en base
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Nom affiché de la nation (ex: "France")
    #[ORM\Column(length: 100)]
    private ?string $name = null;

    // Slug URL-friendly (ex: "france")
    #[ORM\Column(length: 100)]
    private ?string $slug = null;

    // Drapeau emoji (optionnel)
    #[ORM\Column(length: 10, nullable: true)]
    private ?string $flag = null;

    // Couleur principale au format hex (optionnelle, ex: "#003189")
    #[ORM\Column(length: 7, nullable: true)]
    private ?string $primaryColor = null;

    // Couleur secondaire au format hex (optionnelle, ex: "#ED2939")
    #[ORM\Column(length: 7, nullable: true)]
    private ?string $secondaryColor = null;

    // Retourne l'identifiant
    public function getId(): ?int
    {
        return $this->id;
    }

    // Retourne le nom de la nation
    public function getName(): ?string
    {
        return $this->name;
    }

    // Définit le nom de la nation
    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    // Retourne le slug
    public function getSlug(): ?string
    {
        return $this->slug;
    }

    // Définit le slug
    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    // Retourne le drapeau emoji
    public function getFlag(): ?string
    {
        return $this->flag;
    }

    // Définit le drapeau emoji
    public function setFlag(?string $flag): static
    {
        $this->flag = $flag;

        return $this;
    }

    // Retourne la couleur principale
    public function getPrimaryColor(): ?string
    {
        return $this->primaryColor;
    }

    // Définit la couleur principale
    public function setPrimaryColor(?string $c): static
    {
        $this->primaryColor = $c;

        return $this;
    }

    // Retourne la couleur secondaire
    public function getSecondaryColor(): ?string
    {
        return $this->secondaryColor;
    }

    // Définit la couleur secondaire
    public function setSecondaryColor(?string $c): static
    {
        $this->secondaryColor = $c;

        return $this;
    }
}
