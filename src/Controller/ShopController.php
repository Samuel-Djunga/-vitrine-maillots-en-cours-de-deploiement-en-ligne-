<?php

// Contrôleur de la boutique - gère l'affichage des produits avec filtres avancés
namespace App\Controller;

use App\Entity\Product;                  // Entité produit
use App\Repository\ProductRepository;    // Accès aux produits en base
use App\Repository\CategoryRepository;   // Accès aux catégories en base
use App\Repository\ClubRepository;       // Accès aux clubs en base
use App\Repository\NationRepository;     // Accès aux nations en base
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

// Toutes les routes de ce contrôleur commencent par /boutique
#[Route('/boutique', name: 'shop_')]
class ShopController extends AbstractController
{
    // Page principale de la boutique avec filtres multiples → route /boutique
    #[Route('', name: 'index')]
    public function index(
        Request $request,               // Requête HTTP (paramètres de filtrage)
        ProductRepository $productRepo, // Accès aux produits en base
        CategoryRepository $categoryRepo, // Accès aux catégories en base
        ClubRepository $clubRepo,       // Accès aux clubs en base
        NationRepository $nationRepo    // Accès aux nations en base
    ): Response {
        // Récupère tous les paramètres de filtrage depuis l'URL
        $type     = $request->query->get('type');      // Type de produit (maillots, accessoires)
        $club     = $request->query->get('club');      // Filtre par club
        $nation   = $request->query->get('nation');    // Filtre par nation
        $category = $request->query->get('category');  // Filtre par catégorie
        $minPrice = $request->query->get('min_price'); // Prix minimum
        $maxPrice = $request->query->get('max_price'); // Prix maximum
        $sort     = $request->query->get('sort', 'newest'); // Tri (défaut: plus récents)

        // Détermine quels produits afficher selon les filtres appliqués
        if ($category) {
            // Si catégorie spécifiée → affiche les produits de cette catégorie
            $products = $productRepo->findByCategory($category);
        } elseif ($type) {
            // Si type spécifié → affiche les produits de ce type
            $products = $productRepo->findByType($type);
        } else {
            // Par défaut → affiche tous les produits actifs
            $products = $productRepo->findAll();
        }

        // Affiche la boutique avec les produits filtrés et les options de filtrage
        return $this->render('shop/index.html.twig', [
            'products'   => $products,                  // Produits à afficher
            'categories' => $categoryRepo->findAll(),  // Toutes les catégories (pour le menu)
            'clubs'      => $clubRepo->findAll(),      // Tous les clubs (pour le filtre)
            'nations'    => $nationRepo->findAll(),    // Toutes les nations (pour le filtre)
            'filters'    => compact('type', 'club', 'nation', 'category', 'minPrice', 'maxPrice', 'sort'), // Filtres actuels
        ]);
    }

    // Page des maillots par clubs → route /boutique/maillots-clubs
    #[Route('/maillots-clubs', name: 'clubs')]
    public function jerseyClubs(
        Request $request,               // Requête HTTP (paramètres de filtrage)
        ProductRepository $productRepo, // Accès aux produits en base
        ClubRepository $clubRepo        // Accès aux clubs en base
    ): Response {
        // Récupère le club sélectionné depuis l'URL
        $clubFilter = $request->query->get('club');
        // Récupère le type de filtre (défaut: jersey/maillot)
        $typeFilter = $request->query->get('type', 'jersey');

        // Affiche les produits du club sélectionné, sinon liste vide
        $products = $clubFilter ? $productRepo->findByClub($clubFilter) : [];

        // Affiche la page des maillots par club
        return $this->render('shop/clubs.html.twig', [
            'products'    => $products,         // Produits du club (maillots)
            'clubs'       => $clubRepo->findAll(), // Tous les clubs (pour la sélection)
            'activeClub'  => $clubFilter,       // Club actuellement sélectionné
            'activeType'  => $typeFilter,       // Type actuellement sélectionné
        ]);
    }

    // Page des maillots par nations → route /boutique/maillots-nations
    #[Route('/maillots-nations', name: 'nations')]
    public function jerseyNations(
        Request $request,               // Requête HTTP (paramètres de filtrage)
        ProductRepository $productRepo, // Accès aux produits en base
        NationRepository $nationRepo    // Accès aux nations en base
    ): Response {
        // Récupère la nation sélectionnée depuis l'URL
        $nationFilter = $request->query->get('nation');

        // Affiche les produits de la nation sélectionnée (stockés dans clubName actuellement)
        // Sinon retourne une liste vide
        $products = $nationFilter ? $productRepo->findByClub($nationFilter) : [];

        // Affiche la page des maillots par nation
        return $this->render('shop/nations.html.twig', [
            'products'     => $products,           // Produits de la nation (maillots)
            'nations'      => $nationRepo->findAll(), // Toutes les nations (pour la sélection)
            'activeNation' => $nationFilter,       // Nation actuellement sélectionnée
        ]);
    }

    // Page des accessoires → route /boutique/accessoires
    #[Route('/accessoires', name: 'accessories')]
    public function accessories(
        Request $request,               // Requête HTTP (paramètres de filtrage)
        ProductRepository $productRepo  // Accès aux produits en base
    ): Response {
        // Types d'accessoires disponibles
        $types = ['scarf', 'sock', 'shoe']; // Echarpe, chaussettes, chaussures

        // Récupère le type d'accessoire sélectionné depuis l'URL
        $type = $request->query->get('type');

        // Vérifie que le type demandé est valide, sinon l'ignore
        if ($type && !in_array($type, $types)) {
            $type = null;
        }

        // Affiche tous les accessoires disponibles
        $products = $productRepo->findAccessoires();

        // Affiche la page des accessoires
        return $this->render('shop/accessories.html.twig', [
            'products'    => $products,    // Tous les accessoires
            'activeType'  => $type,        // Type actuellement sélectionné
        ]);
    }

    // Page détail d'un produit avec produits similaires → route /boutique/produit/{id}
    #[Route('/produit/{id}', name: 'show')]
    public function show(
        Product $product,               // Le produit affiché (injecté automatiquement par Symfony)
        ProductRepository $productRepo  // Accès aux produits en base
    ): Response {
        // Récupère les 4 produits similaires (même catégorie que le produit affiché)
        $related = $productRepo->findByCategory($product->getCategory()?->getSlug() ?? '', 4);

        // Affiche la page détail du produit avec les produits similaires
        return $this->render('shop/show.html.twig', [
            'product' => $product,      // Produit affiché
            'related' => $related,      // Produits similaires (à afficher en bas ou à côté)
        ]);
    }
}

