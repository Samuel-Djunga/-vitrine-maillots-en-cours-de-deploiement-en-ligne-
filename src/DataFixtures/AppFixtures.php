<?php
// src/DataFixtures/AppFixtures.php
// EMPLACEMENT : vitrine-maillots/src/DataFixtures/AppFixtures.php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture // Fixture reconnu grace a l'import ci-dessus
{
    // ── 10 clubs européens ────────────────────────────────────────────────────
    private const CLUBS = [
        ['name' => 'Real Madrid',       'colors' => ['#FFFFFF', '#1F3A93', '#D4AF37']],
        ['name' => 'FC Barcelone',      'colors' => ['#A50044', '#004D98']],
        ['name' => 'PSG',               'colors' => ['#004170', '#DA291C']],
        ['name' => 'Bayern Munich',     'colors' => ['#DC052D', '#FFFFFF']],
        ['name' => 'Manchester City',   'colors' => ['#6CABDD', '#1C2C5B']],
        ['name' => 'Liverpool FC',      'colors' => ['#C8102E', '#FFFFFF']],
        ['name' => 'Juventus',          'colors' => ['#000000', '#FFFFFF']],
        ['name' => 'AC Milan',          'colors' => ['#FB090B', '#000000']],
        ['name' => 'Borussia Dortmund', 'colors' => ['#FDE100', '#111111', '#C8102E']],
        ['name' => 'Chelsea FC',        'colors' => ['#034694', '#FFFFFF']],
    ];

    // ── 5 nations ─────────────────────────────────────────────────────────────
    private const NATIONS = [
        ['name' => 'France',    'colors' => ['#002395', '#FFFFFF', '#ED2939']],
        ['name' => 'Brésil',    'colors' => ['#009C3B', '#FFDF00', '#002776']],
        ['name' => 'Espagne',   'colors' => ['#AA151B', '#F1BF00']],
        ['name' => 'Allemagne', 'colors' => ['#000000', '#DD0000', '#FFCE00']],
        ['name' => 'Argentine', 'colors' => ['#74ACDF', '#FFFFFF']],
    ];

    private const SIZES_MAILLOT     = ['S', 'M', 'L', 'XL', 'XXL', '3XL'];
    private const SIZES_SHORTS      = ['S', 'M', 'L', 'XL', 'XXL'];
    private const SIZES_CHAUSSURES  = ['39', '40', '41', '42', '43', '44', '45'];
    private const SIZES_CHAUSSETTES = ['34-36', '37-40', '41-44', '45-47'];

    public function __construct(
        private readonly UserPasswordHasherInterface $hasher
    ) {}

    // ─────────────────────────────────────────────────────────────────────────
    public function load(ObjectManager $manager): void
    {
        $cats = $this->createCategories($manager);
        $this->createClubProducts($manager, $cats);
        $this->createNationProducts($manager, $cats);
        $this->createAccessories($manager, $cats);
        $this->createUsers($manager);
        $manager->flush();
        echo "✅ Fixtures chargées !\n";
    }

    // ─────────────────────────────────────────────────────────────────────────
    private function createCategories(ObjectManager $manager): array
    {
        $defs = [
            'maillots-clubs'   => ['Maillots Clubs',      'maillots'],
            'maillots-nations' => ['Maillots Nations',    'maillots'],
            'shorts-clubs'     => ['Shorts Clubs',        'shorts'],
            'shorts-nations'   => ['Shorts Nations',      'shorts'],
            'echarpes'         => ['Écharpes',            'accessoires'],
            'chaussettes'      => ['Chaussettes',         'accessoires'],
            'casquettes'       => ['Casquettes',          'accessoires'],
            'chaussures'       => ['Chaussures Football', 'accessoires'],
        ];

        $cats = [];
        foreach ($defs as $slug => [$name, $type]) {
            $cat = new Category();
            $cat->setName($name)
                ->setSlug($slug)
                ->setType($type)
                ->setDescription('Collection officielle ' . $name . ' 2025/26');
            $manager->persist($cat);
            $cats[$slug] = $cat;
        }

        return $cats;
    }

    // ─────────────────────────────────────────────────────────────────────────
    private function createClubProducts(ObjectManager $manager, array $cats): void
    {
        $prices   = ['89.99', '94.99', '99.99', '109.99', '119.99'];
        $versions = ['domicile', 'extérieur', 'third'];

        foreach (self::CLUBS as $idx => $club) {
            foreach ($versions as $version) {
                $price     = $prices[array_rand($prices)];
                $origPrice = ($version !== 'domicile')
                    ? number_format((float) $price * 1.2, 2, '.', '')
                    : null;

                $manager->persist($this->buildProduct(
                    name:      'Maillot ' . $club['name'] . ' ' . ucfirst($version) . ' 2025/26',
                    slug:      $this->makeSlug('maillot-' . $club['name'] . '-' . $version . '-2025'),
                    price:     $price,
                    origPrice: $origPrice,
                    desc:      'Maillot officiel ' . $club['name'] . ' version ' . $version
                               . ' saison 2025/26. Technologie Dri-FIT. 100% polyester recyclé.',
                    category:  $cats['maillots-clubs'],
                    clubType:  'club',
                    clubName:  $club['name'],
                    version:   $version,
                    sizes:     self::SIZES_MAILLOT,
                    colors:    $club['colors'],
                    stock:     random_int(10, 60),
                    featured:  ($idx < 4 && $version === 'domicile'),
                ));
            }

            foreach (['domicile', 'extérieur'] as $version) {
                $manager->persist($this->buildProduct(
                    name:     'Short ' . $club['name'] . ' ' . ucfirst($version) . ' 2025/26',
                    slug:     $this->makeSlug('short-' . $club['name'] . '-' . $version . '-2025'),
                    price:    (string) round(random_int(3999, 5499) / 100, 2),
                    desc:     'Short officiel ' . $club['name'] . ' ' . $version . ' 2025/26.',
                    category: $cats['shorts-clubs'],
                    clubType: 'club',
                    clubName: $club['name'],
                    version:  $version,
                    sizes:    self::SIZES_SHORTS,
                    colors:   $club['colors'],
                    stock:    random_int(5, 30),
                ));
            }
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    private function createNationProducts(ObjectManager $manager, array $cats): void
    {
        foreach (self::NATIONS as $nation) {
            foreach (['domicile', 'extérieur'] as $version) {
                $manager->persist($this->buildProduct(
                    name:     'Maillot ' . $nation['name'] . ' ' . ucfirst($version) . ' 2025/26',
                    slug:     $this->makeSlug('maillot-' . $nation['name'] . '-' . $version . '-2025'),
                    price:    (string) round(random_int(8999, 11999) / 100, 2),
                    desc:     'Maillot officiel Équipe Nationale ' . $nation['name']
                              . ' version ' . $version . '. Collection 2025/26.',
                    category: $cats['maillots-nations'],
                    clubType: 'nation',
                    clubName: $nation['name'],
                    version:  $version,
                    sizes:    self::SIZES_MAILLOT,
                    colors:   $nation['colors'],
                    stock:    random_int(15, 70),
                    featured: true,
                ));
            }

            $manager->persist($this->buildProduct(
                name:     'Short ' . $nation['name'] . ' 2025/26',
                slug:     $this->makeSlug('short-' . $nation['name'] . '-2025'),
                price:    (string) round(random_int(3499, 4999) / 100, 2),
                desc:     'Short officiel ' . $nation['name'] . ' 2025/26.',
                category: $cats['shorts-nations'],
                clubType: 'nation',
                clubName: $nation['name'],
                sizes:    self::SIZES_SHORTS,
                colors:   $nation['colors'],
                stock:    random_int(8, 35),
            ));
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    private function createAccessories(ObjectManager $manager, array $cats): void
    {
        $allEntities = array_merge(
            array_map(fn($c) => ['name' => $c['name'], 'type' => 'club',   'colors' => $c['colors']], self::CLUBS),
            array_map(fn($n) => ['name' => $n['name'], 'type' => 'nation', 'colors' => $n['colors']], self::NATIONS)
        );

        foreach ($allEntities as $entity) {
            $manager->persist($this->buildProduct(
                name:     'Écharpe ' . $entity['name'] . ' Officielle',
                slug:     $this->makeSlug('echarpe-' . $entity['name']),
                price:    (string) round(random_int(1599, 2499) / 100, 2),
                desc:     'Écharpe officielle ' . $entity['name'] . '. Jacquard 100% acrylique. 140x18cm.',
                category: $cats['echarpes'],
                clubType: $entity['type'],
                clubName: $entity['name'],
                colors:   $entity['colors'],
                stock:    random_int(20, 100),
            ));

            $manager->persist($this->buildProduct(
                name:     'Chaussettes ' . $entity['name'] . ' Pack 2',
                slug:     $this->makeSlug('chaussettes-' . $entity['name']),
                price:    (string) round(random_int(999, 1499) / 100, 2),
                desc:     'Pack 2 paires chaussettes officielles ' . $entity['name'] . '.',
                category: $cats['chaussettes'],
                clubType: $entity['type'],
                clubName: $entity['name'],
                sizes:    self::SIZES_CHAUSSETTES,
                colors:   $entity['colors'],
                stock:    random_int(30, 120),
            ));

            $manager->persist($this->buildProduct(
                name:     'Casquette ' . $entity['name'] . ' Signature 2025/26',
                slug:     $this->makeSlug('casquette-' . $entity['name'] . '-2025-26'),
                price:    (string) round(random_int(1899, 2999) / 100, 2),
                desc:     'Casquette officielle ' . $entity['name'] . ' inspirée du maillot 2025/26. Visière courbée et logo brodé.',
                category: $cats['casquettes'],
                clubType: $entity['type'],
                clubName: $entity['name'],
                colors:   $entity['colors'],
                stock:    random_int(12, 55),
            ));
        }

        $chaussures = [
            ['Nike Phantom GX 2 Elite FG Prism Pack',      '239.99', null,      ['#101820', '#00AEEF', '#FFFFFF']],
            ['Adidas Predator Elite FG Solar Energy',      '249.99', '299.99',  ['#FF2A6D', '#FFFFFF', '#111111']],
            ['Nike Mercurial Superfly 10 FG Glacier Blue', '229.99', null,      ['#8BD3FF', '#123C7A', '#FFFFFF']],
            ['Adidas X Crazyfast Elite FG Volt Burst',     '199.99', '249.99',  ['#D8FF3E', '#0F172A', '#2EC4FF']],
            ['Puma Future 7 Ultimate FG/AG Sun Stream',    '219.99', null,      ['#FF5F1F', '#1B1B1B', '#FFD166']],
            ['New Balance Furon v7 Pro FG Electric Blue',  '179.99', '219.99',  ['#0057FF', '#FFFFFF', '#FF4757']],
            ['Nike Tiempo Legend 10 Elite FG Pearl White', '189.99', null,      ['#F6F7EB', '#C9A227', '#1F2937']],
            ['Adidas Copa Pure+ FG Black Gold',            '209.99', '259.99',  ['#111111', '#D4AF37', '#F5F5F5']],
            ['Mizuno Morelia Neo IV Beta Elite FG',        '214.99', null,      ['#FFFFFF', '#C8102E', '#111111']],
            ['Umbro Velocita Elixir Pro FG Crimson Ice',   '169.99', '199.99',  ['#B80F2E', '#DDEAF6', '#FFFFFF']],
        ];

        foreach ($chaussures as $i => [$nom, $prix, $origPrix, $colors]) {
            $manager->persist($this->buildProduct(
                name:      $nom,
                slug:      $this->makeSlug($nom),
                price:     $prix,
                origPrice: $origPrix,
                desc:      'Chaussure de football professionnelle ' . $nom . '. Semelle FG.',
                category:  $cats['chaussures'],
                sizes:     self::SIZES_CHAUSSURES,
                colors:    $colors,
                stock:     random_int(5, 25),
                featured:  $i < 3,
            ));
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    private function createUsers(ObjectManager $manager): void
    {
        $admin = new User();
        $admin->setEmail('admin@vitrine-maillots.fr')
              ->setFirstName('Admin')
              ->setLastName('VITRINE')
              ->setRoles(['ROLE_ADMIN', 'ROLE_USER'])
              ->setPassword($this->hasher->hashPassword($admin, 'Admin@123456'));
        $manager->persist($admin);

        $client = new User();
        $client->setEmail('test@vitrine-maillots.fr')
               ->setFirstName('Jean')
               ->setLastName('Dupont')
               ->setPhone('+33 6 12 34 56 78')
               ->setAddress('10 rue du Stade')
               ->setPostalCode('75001')
               ->setCity('Paris')
               ->setCountry('France')
               ->setPassword($this->hasher->hashPassword($client, 'Test@123456'));
        $manager->persist($client);
    }

    // ─────────────────────────────────────────────────────────────────────────
    private function buildProduct(
        string    $name,
        string    $slug,
        string    $price,
        string    $desc      = '',
        ?Category $category  = null,
        ?string   $clubType  = null,
        ?string   $clubName  = null,
        ?string   $version   = null,
        array     $sizes     = [],
        array     $colors    = [],
        int       $stock     = 10,
        bool      $featured  = false,
        ?string   $origPrice = null,
    ): Product {
        $p = new Product();
        $p->setName($name)
          ->setSlug($slug)
          ->setPrice($price)
          ->setDescription($desc)
          ->setCategory($category)
          ->setClubType($clubType)
          ->setClubName($clubName)
          ->setVersion($version)
          ->setSizes($sizes)
          ->setColors($colors)
          ->setImage('images/products/' . $slug . '.svg')
          ->setImageHover('images/products/' . $slug . '-hover.svg')
          ->setStock($stock)
          ->setIsFeatured($featured)
          ->setIsActive(true);

        if ($origPrice !== null) {
            $p->setOriginalPrice($origPrice);
        }

        return $p;
    }

    // ─────────────────────────────────────────────────────────────────────────
    private function makeSlug(string $text): string
    {
        $accents = [
            'é'=>'e','è'=>'e','ê'=>'e','ë'=>'e',
            'à'=>'a','â'=>'a','ä'=>'a',
            'î'=>'i','ï'=>'i',
            'ô'=>'o','ö'=>'o',
            'ù'=>'u','û'=>'u','ü'=>'u',
            'ç'=>'c','ñ'=>'n',
            'É'=>'e','È'=>'e','Ê'=>'e',
            'À'=>'a','Â'=>'a',
            'Î'=>'i','Ô'=>'o',
            'Ù'=>'u','Û'=>'u','Ç'=>'c',
        ];

        $text = mb_strtolower(trim($text));
        $text = strtr($text, $accents);
        $text = preg_replace('/[^a-z0-9\-]/', '-', $text);
        $text = preg_replace('/-+/', '-', $text);

        return trim($text, '-');
    }
}