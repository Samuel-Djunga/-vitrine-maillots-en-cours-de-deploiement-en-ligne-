<?php

namespace App\Command;

use App\Entity\Category;
use App\Entity\Product;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:sync-catalog-2026',
    description: 'Synchronise le catalogue 2025/26 sans réinitialiser la base.'
)]
class SyncCatalog2026Command extends Command
{
    private const NATIONS = ['France', 'Brésil', 'Espagne', 'Allemagne', 'Argentine'];

    private const TEAM_PALETTES = [
        'Real Madrid' => ['#FFFFFF', '#1F3A93', '#D4AF37'],
        'FC Barcelone' => ['#A50044', '#004D98'],
        'PSG' => ['#004170', '#DA291C'],
        'Bayern Munich' => ['#DC052D', '#FFFFFF'],
        'Manchester City' => ['#6CABDD', '#1C2C5B'],
        'Liverpool FC' => ['#C8102E', '#FFFFFF'],
        'Juventus' => ['#000000', '#FFFFFF'],
        'AC Milan' => ['#FB090B', '#000000'],
        'Borussia Dortmund' => ['#FDE100', '#111111', '#C8102E'],
        'Chelsea FC' => ['#034694', '#FFFFFF'],
        'France' => ['#002395', '#FFFFFF', '#ED2939'],
        'Brésil' => ['#009C3B', '#FFDF00', '#002776'],
        'Espagne' => ['#AA151B', '#F1BF00'],
        'Allemagne' => ['#000000', '#DD0000', '#FFCE00'],
        'Argentine' => ['#74ACDF', '#FFFFFF'],
    ];

    private const SHOE_UPDATES = [
        'nike-phantom-gx-elite-fg' => [
            'name' => 'Nike Phantom GX 2 Elite FG Prism Pack',
            'slug' => 'nike-phantom-gx-2-elite-fg-prism-pack',
            'description' => 'Chaussure de football professionnelle Nike Phantom GX 2 Elite FG Prism Pack. Toucher précis et semelle FG.',
            'colors' => ['#101820', '#00AEEF', '#FFFFFF'],
        ],
        'adidas-predator-elite-fg' => [
            'name' => 'Adidas Predator Elite FG Solar Energy',
            'slug' => 'adidas-predator-elite-fg-solar-energy',
            'description' => 'Chaussure de football professionnelle Adidas Predator Elite FG Solar Energy. Contrôle et frappe sur terrain sec.',
            'colors' => ['#FF2A6D', '#FFFFFF', '#111111'],
        ],
        'nike-mercurial-superfly-10-fg' => [
            'name' => 'Nike Mercurial Superfly 10 FG Glacier Blue',
            'slug' => 'nike-mercurial-superfly-10-fg-glacier-blue',
            'description' => 'Chaussure de football professionnelle Nike Mercurial Superfly 10 FG Glacier Blue. Vitesse et maintien haute cheville.',
            'colors' => ['#8BD3FF', '#123C7A', '#FFFFFF'],
        ],
        'adidas-x-speedportal-fg' => [
            'name' => 'Adidas X Crazyfast Elite FG Volt Burst',
            'slug' => 'adidas-x-crazyfast-elite-fg-volt-burst',
            'description' => 'Chaussure de football professionnelle Adidas X Crazyfast Elite FG Volt Burst. Légèreté et accélération.',
            'colors' => ['#D8FF3E', '#0F172A', '#2EC4FF'],
        ],
        'puma-future-7-ultimate-fg-ag' => [
            'name' => 'Puma Future 7 Ultimate FG/AG Sun Stream',
            'slug' => 'puma-future-7-ultimate-fg-ag-sun-stream',
            'description' => 'Chaussure de football professionnelle Puma Future 7 Ultimate FG/AG Sun Stream. Agilité et confort premium.',
            'colors' => ['#FF5F1F', '#1B1B1B', '#FFD166'],
        ],
        'new-balance-furon-v7-pro-fg' => [
            'name' => 'New Balance Furon v7 Pro FG Electric Blue',
            'slug' => 'new-balance-furon-v7-pro-fg-electric-blue',
            'description' => 'Chaussure de football professionnelle New Balance Furon v7 Pro FG Electric Blue. Accroche et explosivité.',
            'colors' => ['#0057FF', '#FFFFFF', '#FF4757'],
        ],
        'nike-tiempo-legend-10-elite-fg' => [
            'name' => 'Nike Tiempo Legend 10 Elite FG Pearl White',
            'slug' => 'nike-tiempo-legend-10-elite-fg-pearl-white',
            'description' => 'Chaussure de football professionnelle Nike Tiempo Legend 10 Elite FG Pearl White. Toucher cuir moderne et stabilité FG.',
            'colors' => ['#F6F7EB', '#C9A227', '#1F2937'],
        ],
        'adidas-copa-pure-fg' => [
            'name' => 'Adidas Copa Pure+ FG Black Gold',
            'slug' => 'adidas-copa-pure-fg-black-gold',
            'description' => 'Chaussure de football professionnelle Adidas Copa Pure+ FG Black Gold. Élégance et confort sur terrain sec.',
            'colors' => ['#111111', '#D4AF37', '#F5F5F5'],
        ],
    ];

    private const EXTRA_SHOES = [
        [
            'name' => 'Mizuno Morelia Neo IV Beta Elite FG',
            'slug' => 'mizuno-morelia-neo-iv-beta-elite-fg',
            'description' => 'Chaussure de football professionnelle Mizuno Morelia Neo IV Beta Elite FG. Finition premium et toucher précis.',
            'price' => '214.99',
            'originalPrice' => null,
            'colors' => ['#FFFFFF', '#C8102E', '#111111'],
        ],
        [
            'name' => 'Umbro Velocita Elixir Pro FG Crimson Ice',
            'slug' => 'umbro-velocita-elixir-pro-fg-crimson-ice',
            'description' => 'Chaussure de football professionnelle Umbro Velocita Elixir Pro FG Crimson Ice. Profil rapide et accroche FG.',
            'price' => '169.99',
            'originalPrice' => '199.99',
            'colors' => ['#B80F2E', '#DDEAF6', '#FFFFFF'],
        ],
    ];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ProductRepository $productRepository,
        private readonly CategoryRepository $categoryRepository,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $updatedCategories = 0;
        $updatedProducts = 0;
        $createdProducts = 0;

        $categories = $this->syncCategories($updatedCategories);
        $updatedProducts += $this->syncExistingProducts();
        $createdProducts += $this->syncCaps($categories['casquettes']);
        $createdProducts += $this->syncExtraShoes($categories['chaussures']);

        $this->entityManager->flush();

        $io->success(sprintf(
            'Catalogue 2025/26 synchronisé. Catégories mises à jour : %d, produits mis à jour : %d, produits créés : %d.',
            $updatedCategories,
            $updatedProducts,
            $createdProducts,
        ));

        return Command::SUCCESS;
    }

    /** @return array<string, Category> */
    private function syncCategories(int &$updatedCategories): array
    {
        $definitions = [
            'maillots-clubs' => ['Maillots Clubs', 'maillots'],
            'maillots-nations' => ['Maillots Nations', 'maillots'],
            'shorts-clubs' => ['Shorts Clubs', 'shorts'],
            'shorts-nations' => ['Shorts Nations', 'shorts'],
            'echarpes' => ['Écharpes', 'accessoires'],
            'chaussettes' => ['Chaussettes', 'accessoires'],
            'chaussures' => ['Chaussures Football', 'accessoires'],
            'casquettes' => ['Casquettes', 'accessoires'],
        ];

        $categories = [];

        foreach ($definitions as $slug => [$name, $type]) {
            $category = $this->categoryRepository->findOneBy(['slug' => $slug]) ?? new Category();

            $category
                ->setName($name)
                ->setSlug($slug)
                ->setType($type)
                ->setDescription('Collection officielle ' . $name . ' 2025/26');

            if ($category->getId() === null) {
                $this->entityManager->persist($category);
            }

            $categories[$slug] = $category;
            ++$updatedCategories;
        }

        return $categories;
    }

    private function syncExistingProducts(): int
    {
        $updatedProducts = 0;

        foreach ($this->productRepository->findAll() as $product) {
            $hasChanged = false;
            $clubName = $product->getClubName();
            $categorySlug = $product->getCategory()?->getSlug();

            if ($clubName && isset(self::TEAM_PALETTES[$clubName]) && $product->getColors() !== self::TEAM_PALETTES[$clubName]) {
                $product->setColors(self::TEAM_PALETTES[$clubName]);
                $hasChanged = true;
            }

            if (in_array($categorySlug, ['maillots-clubs', 'shorts-clubs', 'maillots-nations', 'shorts-nations'], true)) {
                $newName = $this->seasonTo2026((string) $product->getName());
                $newDescription = $this->seasonTo2026((string) ($product->getDescription() ?? ''));
                $newSlug = str_replace('-2024', '-2025', (string) $product->getSlug());

                if ($newName !== $product->getName()) {
                    $product->setName($newName);
                    $hasChanged = true;
                }

                if ($newDescription !== (string) ($product->getDescription() ?? '')) {
                    $product->setDescription($newDescription);
                    $hasChanged = true;
                }

                if ($newSlug !== $product->getSlug()) {
                    $product->setSlug($newSlug);
                    $hasChanged = true;
                }
            }

            $shoeUpdate = self::SHOE_UPDATES[$product->getSlug() ?? ''] ?? null;
            if ($shoeUpdate !== null) {
                $product->setName($shoeUpdate['name']);
                $product->setSlug($shoeUpdate['slug']);
                $product->setDescription($shoeUpdate['description']);
                $product->setColors($shoeUpdate['colors']);
                $hasChanged = true;
            }

            if ($hasChanged) {
                ++$updatedProducts;
            }
        }

        return $updatedProducts;
    }

    private function syncCaps(Category $capsCategory): int
    {
        $createdProducts = 0;

        foreach (self::TEAM_PALETTES as $teamName => $colors) {
            $slug = $this->slugify('casquette-' . $teamName . '-2025-26');
            if ($this->productRepository->findOneBy(['slug' => $slug])) {
                continue;
            }

            $product = new Product();
            $product
                ->setName('Casquette ' . $teamName . ' Signature 2025/26')
                ->setSlug($slug)
                ->setDescription('Casquette officielle ' . $teamName . ' inspirée du maillot 2025/26. Visière courbée et logo brodé.')
                ->setPrice(number_format(random_int(1899, 2999) / 100, 2, '.', ''))
                ->setOriginalPrice(null)
                ->setClubType(in_array($teamName, self::NATIONS, true) ? 'nation' : 'club')
                ->setClubName($teamName)
                ->setColors($colors)
                ->setSizes([])
                ->setStock(random_int(12, 55))
                ->setIsActive(true)
                ->setIsFeatured(false)
                ->setCategory($capsCategory);

            $this->entityManager->persist($product);
            ++$createdProducts;
        }

        return $createdProducts;
    }

    private function syncExtraShoes(Category $shoesCategory): int
    {
        $createdProducts = 0;

        foreach (self::EXTRA_SHOES as $shoeData) {
            if ($this->productRepository->findOneBy(['slug' => $shoeData['slug']])) {
                continue;
            }

            $product = new Product();
            $product
                ->setName($shoeData['name'])
                ->setSlug($shoeData['slug'])
                ->setDescription($shoeData['description'])
                ->setPrice($shoeData['price'])
                ->setOriginalPrice($shoeData['originalPrice'])
                ->setColors($shoeData['colors'])
                ->setSizes(['39', '40', '41', '42', '43', '44', '45'])
                ->setStock(random_int(5, 25))
                ->setIsActive(true)
                ->setIsFeatured(false)
                ->setCategory($shoesCategory);

            $this->entityManager->persist($product);
            ++$createdProducts;
        }

        return $createdProducts;
    }

    private function seasonTo2026(string $value): string
    {
        return str_replace(
            ['2024/25', ' 2024', 'Coupe du Monde 2026.'],
            ['2025/26', ' 2025/26', 'Collection 2025/26.'],
            $value,
        );
    }

    private function slugify(string $value): string
    {
        $slug = function_exists('transliterator_transliterate')
            ? transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $value)
            : iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);

        $slug = strtolower((string) $slug);
        $slug = preg_replace('/[^a-z0-9]+/', '-', (string) $slug) ?? '';

        return trim($slug, '-');
    }
}