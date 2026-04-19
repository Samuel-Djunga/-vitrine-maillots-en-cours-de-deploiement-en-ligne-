<?php

namespace App\Command;

use App\Entity\Product;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:generate-product-images', description: 'Génère des visuels SVG pour tous les produits')]
class GenerateProductImagesCommand extends Command
{
    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $projectDir = dirname(__DIR__, 2);
        $targetDir = $projectDir . '/public/images/products';

        if (!is_dir($targetDir) && !mkdir($targetDir, 0777, true) && !is_dir($targetDir)) {
            $io->error('Impossible de créer le dossier des images produit.');
            return Command::FAILURE;
        }

        $products = $this->productRepository->findBy([], ['id' => 'ASC']);
        $generated = 0;

        foreach ($products as $product) {
            $slug = (string) $product->getSlug();
            if ($slug === '') {
                continue;
            }

            $baseFile = $targetDir . '/' . $slug . '.svg';
            $hoverFile = $targetDir . '/' . $slug . '-hover.svg';

            file_put_contents($baseFile, $this->buildSvg($product, false));
            file_put_contents($hoverFile, $this->buildSvg($product, true));

            $product->setImage('images/products/' . $slug . '.svg');
            $product->setImageHover('images/products/' . $slug . '-hover.svg');
            ++$generated;
        }

        $this->entityManager->flush();

        $io->success(sprintf('%d visuels produit générés et reliés aux fiches.', $generated));

        return Command::SUCCESS;
    }

    private function buildSvg(Product $product, bool $hover): string
    {
        $colors = $product->getColors();
        $primary = $colors[0] ?? '#d4af37';
        $secondary = $colors[1] ?? '#0f1720';
        $accent = $colors[2] ?? '#f4f1de';
        $slug = (string) $product->getSlug();
        $title = htmlspecialchars((string) $product->getName(), ENT_QUOTES);
        $club = htmlspecialchars((string) ($product->getClubName() ?? $product->getCategory()?->getName() ?? 'VITRINE'), ENT_QUOTES);
        $price = number_format((float) $product->getPrice(), 2, ',', ' ') . ' EUR';
        $type = $this->resolveShape($slug, $product);
        $glow = $hover ? '0.32' : '0.18';
        $scale = $hover ? '1.06' : '1';
        $subtitle = strtoupper((string) ($product->getVersion() ?? $product->getCategory()?->getType() ?? 'COLLECTION'));

        // Déterminer si c'est Real Madrid ou Dortmund pour personnaliser les couleurs des textes
        $isRealMadrid = stripos($club, 'Real Madrid') !== false || stripos($slug, 'real') !== false;
        $isDortmund = stripos($club, 'Dortmund') !== false || stripos($club, 'BVB') !== false || stripos($slug, 'dortmund') !== false;
        
        if ($isRealMadrid) {
            $titleColor = '#FFD700';  // Or doré
            $clubColor = '#F4E4C1';
            $subtitleColor = '#FFD700';
        } elseif ($isDortmund) {
            $titleColor = '#FFD700';  // Jaune doré
            $clubColor = '#FFE135';
            $subtitleColor = '#FFD700';
        } else {
            $titleColor = '#D7B755';
            $clubColor = '#F6F7FB';
            $subtitleColor = '#B6BDC8';
        }

        $shape = match ($type) {
            'short' => $this->shortSvg($primary, $secondary, $accent),
            'sock' => $this->sockSvg($primary, $secondary, $accent),
            'scarf' => $this->scarfSvg($primary, $secondary, $accent),
          'cap' => $this->capSvg($primary, $secondary, $accent),
            'shoe' => $this->shoeSvg($primary, $secondary, $accent, $slug),
            default => $this->jerseySvg($primary, $secondary, $accent, $slug, $isRealMadrid, $isDortmund),
        };

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="1400" viewBox="0 0 1200 1400" fill="none">
  <defs>
    <linearGradient id="bg" x1="120" y1="80" x2="1040" y2="1260" gradientUnits="userSpaceOnUse">
      <stop stop-color="#09111a"/>
      <stop offset="0.45" stop-color="#0d1622"/>
      <stop offset="1" stop-color="#070b12"/>
    </linearGradient>
    <linearGradient id="shine" x1="220" y1="180" x2="960" y2="1120" gradientUnits="userSpaceOnUse">
      <stop stop-color="{$primary}" stop-opacity="0.30"/>
      <stop offset="1" stop-color="{$secondary}" stop-opacity="0.10"/>
    </linearGradient>
    <filter id="shadow" x="0" y="0" width="1200" height="1400">
      <feDropShadow dx="0" dy="30" stdDeviation="40" flood-color="#000" flood-opacity="0.45"/>
    </filter>
  </defs>

  <rect width="1200" height="1400" rx="64" fill="url(#bg)"/>
  <circle cx="260" cy="210" r="180" fill="{$primary}" fill-opacity="{$glow}"/>
  <circle cx="980" cy="1160" r="220" fill="{$secondary}" fill-opacity="0.22"/>
  <rect x="60" y="60" width="1080" height="1280" rx="52" fill="url(#shine)" stroke="rgba(255,255,255,0.08)"/>

  <g filter="url(#shadow)" transform="translate(0 20) scale({$scale})">
    {$shape}
  </g>

  <g opacity="0.95">
    <text x="100" y="1080" fill="{$clubColor}" font-family="Arial, sans-serif" font-size="54" font-weight="700">{$club}</text>
    <text x="100" y="1148" fill="{$titleColor}" font-family="Arial, sans-serif" font-size="88" font-weight="800">{$title}</text>
    <text x="100" y="1220" fill="{$subtitleColor}" font-family="Arial, sans-serif" font-size="34" letter-spacing="8">{$subtitle}</text>
    <text x="100" y="1292" fill="#FFFFFF" font-family="Arial, sans-serif" font-size="64" font-weight="700">{$price}</text>
  </g>

  <g opacity="0.16">
    <circle cx="1010" cy="210" r="96" fill="{$accent}"/>
    <path d="M958 210l52-30 52 30-15 58 45 38-59 4-23 55-23-55-59-4 45-38-15-58z" fill="#fff"/>
  </g>
</svg>
SVG;
    }

    private function resolveShape(string $slug, Product $product): string
    {
        if (str_contains($slug, 'short-')) {
            return 'short';
        }

      if (str_contains($slug, 'casquette')) {
        return 'cap';
      }

        if (str_contains($slug, 'chaussettes')) {
            return 'sock';
        }

        if (str_contains($slug, 'echarpe')) {
            return 'scarf';
        }

        if (str_contains($slug, 'chaussure') || str_contains($slug, 'nike-') || str_contains($slug, 'adidas-') || str_contains($slug, 'puma-') || str_contains($slug, 'new-balance-') || str_contains($slug, 'mizuno-') || str_contains($slug, 'umbro-')) {
            return 'shoe';
        }

        if (($product->getCategory()?->getSlug() ?? '') === 'casquettes') {
          return 'cap';
        }

        if (($product->getCategory()?->getSlug() ?? '') === 'chaussures') {
            return 'shoe';
        }

        return 'jersey';
    }

    private function jerseySvg(string $primary, string $secondary, string $accent, string $slug = '', bool $isRealMadrid = false, bool $isDortmund = false): string
    {
        // Ajouter des détails spécifiques pour Real Madrid et Dortmund
        $details = '';
      $numberColor = '#ffffff';
      $numberOpacity = '0.35';
        if ($isRealMadrid) {
            // Ajouter le badge Real Madrid avec insigne dorés
            $details = '<path d="M480 250c30 0 50-15 50-35s-20-35-50-35-50 15-50 35 20 35 50 35" fill="#FFD700" opacity="0.7"/>';
        $numberColor = '#1F3A93';
        $numberOpacity = '0.52';
        } elseif ($isDortmund) {
            // Ajouter le badge BVB avec détails jaune/noir
            $details = '<circle cx="600" cy="280" r="40" fill="#FFE135"/><circle cx="600" cy="280" r="35" fill="#000000"/><text x="600" y="295" text-anchor="middle" fill="#FFE135" font-family="Arial, sans-serif" font-size="24" font-weight="700">BVB</text>';
        $numberColor = '#111111';
        $numberOpacity = '0.56';
        }

        return <<<SVG
<g>
  <path d="M380 260L240 420l98 54 24 420h476l24-420 98-54-140-160-132 72c-52 28-124 28-176 0l-132-72z" fill="{$primary}"/>
  <path d="M524 332c44 26 108 26 152 0l64-36 28-38c-55 11-102 16-168 16s-113-5-168-16l28 38 64 36z" fill="{$secondary}"/>
  <path d="M462 296c46 14 230 14 276 0" stroke="{$accent}" stroke-width="16" stroke-linecap="round" opacity="0.8"/>
  <path d="M410 330h380" stroke="{$accent}" stroke-opacity="0.32" stroke-width="10"/>
  <path d="M332 434h536" stroke="#fff" stroke-opacity="0.14" stroke-width="10"/>
  <path d="M400 520h400" stroke="#fff" stroke-opacity="0.12" stroke-width="10"/>
  <circle cx="600" cy="576" r="88" fill="{$numberColor}" fill-opacity="0.10"/>
  <text x="600" y="620" text-anchor="middle" fill="{$numberColor}" fill-opacity="{$numberOpacity}" font-family="Arial, sans-serif" font-size="150" font-weight="800">10</text>
  {$details}
</g>
SVG;
    }

    private function capSvg(string $primary, string $secondary, string $accent): string
    {
        return <<<SVG
<g>
  <path d="M338 548c18-164 136-266 262-266 136 0 252 88 262 266-56-50-160-78-262-78s-206 28-262 78z" fill="{$primary}"/>
  <path d="M360 540c40-108 126-168 240-168 116 0 202 60 240 168-48-30-118-46-240-46s-192 16-240 46z" fill="#fff" fill-opacity="0.09"/>
  <path d="M320 588c84-74 188-112 280-112s196 38 280 112c-24 32-62 54-110 64-54 12-112 16-170 16s-116-4-170-16c-48-10-86-32-110-64z" fill="{$secondary}"/>
  <path d="M336 600c52 38 152 62 264 62s212-24 264-62" stroke="#fff" stroke-opacity="0.18" stroke-width="9" stroke-linecap="round"/>
  <path d="M430 706c72-28 142-42 170-42s98 14 170 42c-30 30-96 52-170 52s-140-22-170-52z" fill="{$accent}" fill-opacity="0.9"/>
  <path d="M388 688c48 34 120 54 212 54s164-20 212-54" stroke="#fff" stroke-opacity="0.16" stroke-width="8" stroke-linecap="round"/>
  <path d="M456 498h288" stroke="#fff" stroke-opacity="0.24" stroke-width="12" stroke-linecap="round"/>
  <path d="M482 526h236" stroke="{$accent}" stroke-opacity="0.4" stroke-width="6" stroke-linecap="round"/>

  <path d="M520 392h160a22 22 0 0 1 22 22v64a22 22 0 0 1-22 22H520a22 22 0 0 1-22-22v-64a22 22 0 0 1 22-22z" fill="rgba(0,0,0,0.28)" stroke="{$accent}" stroke-opacity="0.55" stroke-width="4"/>
  <text x="600" y="454" text-anchor="middle" fill="#ffffff" fill-opacity="0.88" font-family="Arial, sans-serif" font-size="44" font-weight="800" letter-spacing="2">VM</text>

  <path d="M396 610l28 20" stroke="#fff" stroke-opacity="0.22" stroke-width="3" stroke-linecap="round"/>
  <path d="M438 630l28 20" stroke="#fff" stroke-opacity="0.22" stroke-width="3" stroke-linecap="round"/>
  <path d="M480 646l28 20" stroke="#fff" stroke-opacity="0.22" stroke-width="3" stroke-linecap="round"/>
  <path d="M692 646l28 20" stroke="#fff" stroke-opacity="0.22" stroke-width="3" stroke-linecap="round"/>
  <path d="M734 630l28 20" stroke="#fff" stroke-opacity="0.22" stroke-width="3" stroke-linecap="round"/>
  <path d="M776 610l28 20" stroke="#fff" stroke-opacity="0.22" stroke-width="3" stroke-linecap="round"/>
</g>
SVG;
    }

    private function shortSvg(string $primary, string $secondary, string $accent): string
    {
        return <<<SVG
<g>
  <path d="M350 320h500l-46 500-166 64-152-64-136-500z" fill="{$primary}"/>
  <path d="M350 320h500l-16 92H366l-16-92z" fill="{$secondary}"/>
  <path d="M596 320v564" stroke="{$accent}" stroke-opacity="0.35" stroke-width="10"/>
  <path d="M412 468h110" stroke="#fff" stroke-opacity="0.16" stroke-width="16" stroke-linecap="round"/>
  <path d="M680 468h110" stroke="#fff" stroke-opacity="0.16" stroke-width="16" stroke-linecap="round"/>
</g>
SVG;
    }

    private function sockSvg(string $primary, string $secondary, string $accent): string
    {
        return <<<SVG
<g>
  <path d="M470 248h140l38 412-132 34 18 106h-178l-24-132 112-40-26-380 52 0z" fill="{$primary}"/>
  <path d="M610 248h126l46 422-124 46 20 84h-152l-18-122 108-44-6-386z" fill="{$secondary}"/>
  <path d="M446 366h218" stroke="{$accent}" stroke-width="16" stroke-opacity="0.55"/>
  <path d="M596 410h184" stroke="#fff" stroke-opacity="0.18" stroke-width="12"/>
</g>
SVG;
    }

    private function scarfSvg(string $primary, string $secondary, string $accent): string
    {
        return <<<SVG
<g>
  <path d="M280 360c0-44 36-80 80-80h478c44 0 80 36 80 80s-36 80-80 80H360c-44 0-80-36-80-80z" fill="{$primary}"/>
  <path d="M330 470h120v340l-70 78-50-78V470z" fill="{$secondary}"/>
  <path d="M750 470h120v340l-50 78-70-78V470z" fill="{$secondary}"/>
  <path d="M336 340h526" stroke="{$accent}" stroke-width="18" stroke-linecap="round"/>
  <path d="M338 390h524" stroke="#fff" stroke-opacity="0.16" stroke-width="12" stroke-linecap="round"/>
</g>
SVG;
    }

    private function shoeSvg(string $primary, string $secondary, string $accent, string $slug = ''): string
    {
        // Diversifier les crampons selon le type de chaussure
        $hasStuds = stripos($slug, 'crampon') !== false || stripos($slug, 'football') !== false;
        
        $studs = '';
        if ($hasStuds) {
            // Ajouter plusieurs rangées de crampons
            $studs = <<<STUDS
<circle cx="370" cy="760" r="12" fill="#888"/>
<circle cx="430" cy="760" r="12" fill="#888"/>
<circle cx="490" cy="760" r="12" fill="#888"/>
<circle cx="550" cy="760" r="12" fill="#888"/>
<circle cx="610" cy="760" r="12" fill="#888"/>
<circle cx="670" cy="760" r="12" fill="#888"/>
<circle cx="330" cy="720" r="10" fill="#999"/>
<circle cx="400" cy="720" r="10" fill="#999"/>
<circle cx="470" cy="720" r="10" fill="#999"/>
<circle cx="540" cy="720" r="10" fill="#999"/>
<circle cx="610" cy="720" r="10" fill="#999"/>
<circle cx="680" cy="720" r="10" fill="#999"/>
STUDS;
        } else {
            // Crampons simples
            $studs = <<<STUDS
<circle cx="382" cy="746" r="16" fill="#aaa"/>
<circle cx="474" cy="750" r="16" fill="#aaa"/>
<circle cx="566" cy="752" r="16" fill="#aaa"/>
STUDS;
        }

        return <<<SVG
<g>
  <path d="M274 634c120-42 214-110 264-232l108 26c8 54 45 88 112 100 62 12 120 42 170 92l82 82c26 26 16 70-20 82-48 16-110 24-186 24H316c-90 0-162-36-162-96 0-34 22-58 120-78z" fill="{$primary}"/>
  <path d="M474 486c58 34 126 56 210 66 82 10 160 36 220 84" stroke="{$secondary}" stroke-width="26" stroke-linecap="round"/>
  <path d="M404 674h466" stroke="{$accent}" stroke-width="14" stroke-linecap="round" opacity="0.75"/>
  {$studs}
</g>
SVG;
    }
}
