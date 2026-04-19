<?php

namespace App\Entity;

use App\Repository\ClubRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ClubRepository::class)]
class Club
{
    // Constante contenant les 10 grands clubs européens avec leurs caractéristiques
    // Utilisée pour pré-remplir les données ou afficher les clubs disponibles
    public const CLUBS = [
        'real-madrid' => ['name' => 'Real Madrid',    'country' => 'Espagne',   'color' => '#FFFFFF', 'color2' => '#F7C107'],
        'fc-barcelona' => ['name' => 'FC Barcelone',   'country' => 'Espagne',   'color' => '#A50044', 'color2' => '#004D98'],
        'psg' => ['name' => 'PSG',             'country' => 'France',    'color' => '#004170', 'color2' => '#DA291C'],
        'manchester-city' => ['name' => 'Man. City',       'country' => 'Angleterre', 'color' => '#6CABDD', 'color2' => '#1C2C5B'],
        'liverpool' => ['name' => 'Liverpool',       'country' => 'Angleterre', 'color' => '#C8102E', 'color2' => '#F6EB61'],
        'juventus' => ['name' => 'Juventus',        'country' => 'Italie',    'color' => '#000000', 'color2' => '#FFFFFF'],
        'bayern-munich' => ['name' => 'Bayern Munich',   'country' => 'Allemagne', 'color' => '#DC052D', 'color2' => '#0066B2'],
        'chelsea' => ['name' => 'Chelsea',         'country' => 'Angleterre', 'color' => '#034694', 'color2' => '#DBA111'],
        'dortmund' => ['name' => 'Dortmund',        'country' => 'Allemagne', 'color' => '#FDE100', 'color2' => '#000000'],
        'atletico-madrid' => ['name' => 'Atlético Madrid', 'country' => 'Espagne',   'color' => '#272E61', 'color2' => '#CB3524'],
    ];

    // Identifiant unique du club en base de données
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Nom complet du club affiché sur le site (ex: "FC Barcelone")
    #[ORM\Column(length: 100)]
    private ?string $name = null;

    // Identifiant URL unique du club (ex: "fc-barcelona")
    // Utilisé dans les URLs : /boutique/maillots-clubs?club=fc-barcelona
    #[ORM\Column(length: 100)]
    private ?string $slug = null;

    // Pays d'origine du club (ex: "Espagne", "France")
    #[ORM\Column(length: 100, nullable: true)]
    private ?string $country = null;

    // Couleur primaire du club en format hexadécimal (ex: "#A50044" pour Barcelone)
    #[ORM\Column(length: 7, nullable: true)]
    private ?string $primaryColor = null;

    // Couleur secondaire du club en format hexadécimal (ex: "#004D98" pour Barcelone)
    #[ORM\Column(length: 7, nullable: true)]
    private ?string $secondaryColor = null;

    // Chemin vers le logo du club (image du fichier)
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $logo = null;

    // Récupère l'ID unique du club
    public function getId(): ?int
    {
        return $this->id;
    }

    // Récupère le nom complet du club
    public function getName(): ?string
    {
        return $this->name;
    }

    // Définit le nom complet du club
    public function setName(string $name): static
    {
        $this->name = $name;
        return $this;
    }

    // Récupère l'identifiant URL (slug) du club
    public function getSlug(): ?string
    {
        return $this->slug;
    }

    // Définit l'identifiant URL (slug) du club
    public function setSlug(string $slug): static
    {
        $this->slug = $slug;
        return $this;
    }

    // Récupère le pays d'origine du club
    public function getCountry(): ?string
    {
        return $this->country;
    }

    // Définit le pays d'origine du club
    public function setCountry(?string $country): static
    {
        $this->country = $country;
        return $this;
    }

    // Récupère la couleur primaire du club (format hexadécimal)
    public function getPrimaryColor(): ?string
    {
        return $this->primaryColor;
    }

    // Définit la couleur primaire du club (format hexadécimal)
    public function setPrimaryColor(?string $c): static
    {
        $this->primaryColor = $c;
        return $this;
    }

    // Récupère la couleur secondaire du club (format hexadécimal)
    public function getSecondaryColor(): ?string
    {
        return $this->secondaryColor;
    }

    // Définit la couleur secondaire du club (format hexadécimal)
    public function setSecondaryColor(?string $c): static
    {
        $this->secondaryColor = $c;
        return $this;
    }

    // Récupère le chemin vers le logo du club
    public function getLogo(): ?string
    {
        return $this->logo;
    }

    // Définit le chemin vers le logo du club
    public function setLogo(?string $logo): static
    {
        $this->logo = $logo;
        return $this;
    }
}

