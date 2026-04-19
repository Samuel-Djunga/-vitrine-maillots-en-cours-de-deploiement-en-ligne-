<?php

// Contrôleur des produits - gère l'affichage des produits, catégories et recherche
namespace App\Controller;

use App\Repository\CategoryRepository; // Accès aux catégories en base
use App\Repository\ProductRepository;  // Accès aux produits en base
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

// Toutes les routes de ce contrôleur commencent par /boutique
#[Route('/boutique')]
class ProductController extends AbstractController
{
    // Page principale de la boutique avec filtres et recherche → route /boutique/
    #[Route('/', name: 'app_shop')]
    public function index(
        ProductRepository $repo,         // Accès aux produits en base
        CategoryRepository $catRepo,     // Accès aux catégories en base
        Request $request                 // Requête HTTP (paramètres de filtrage)
    ): Response
    {
        // Récupère les paramètres de filtrage depuis l'URL
        $type   = $request->query->get('type');   // Filtre par type (maillots, accessoires, etc.)
        $search = $request->query->get('q');      // Terme de recherche

        // Détermine quels produits afficher selon les filtres
        if ($search) {
            // Si recherche textuelle → cherche dans le nom et la description
            $products = $repo->search($search);
        } elseif ($type) {
            // Si filtre par type → affiche les produits de ce type
            $products = $repo->findByType($type);
        } else {
            // Par défaut → affiche les 48 derniers produits actifs (tri récents en premier)
            $products = $repo->findBy(['isActive' => true], ['createdAt' => 'DESC'], 48);
        }

        // Affiche la boutique avec les produits filtrés
        return $this->render('product/index.html.twig', [
            'products'   => $products,                // Produits à afficher
            'categories' => $catRepo->findAll(),     // Toutes les catégories pour le menu
            'type'       => $type,                   // Type actuellement sélectionné (pour mise en évidence)
            'search'     => $search,                 // Terme de recherche actuel (affiché dans le formulaire)
        ]);
    }

    // Page d'une catégorie avec ses produits → route /boutique/categorie/{slug}
    #[Route('/categorie/{slug}', name: 'app_category')]
    public function category(
        string $slug,                   // Identifiant URL de la catégorie (ex: "maillots-equipes")
        ProductRepository $repo,        // Accès aux produits en base
        CategoryRepository $catRepo     // Accès aux catégories en base
    ): Response
    {
        // Recherche la catégorie par son slug (identifiant URL)
        $category = $catRepo->findOneBy(['slug' => $slug]);
        if (!$category) {
            throw $this->createNotFoundException('Catégorie introuvable.');
        }

        // Affiche la catégorie avec tous ses produits
        return $this->render('product/category.html.twig', [
            'category'   => $category,                              // Catégorie affichée
            'products'   => $repo->findByCategory($slug),          // Tous les produits de cette catégorie
            'categories' => $catRepo->findAll(),                  // Toutes les catégories pour le menu
        ]);
    }

    // Page détail d'un produit avec produits similaires → route /boutique/produit/{slug}
    #[Route('/produit/{slug}', name: 'app_product_show')]
    public function show(
        string $slug,                   // Identifiant URL du produit (ex: "psg-maillot-2024-2025")
        ProductRepository $repo         // Accès aux produits en base
    ): Response
    {
        // Recherche le produit par son slug et vérifie qu'il est actif
        $product = $repo->findOneBy(['slug' => $slug, 'isActive' => true]);
        if (!$product) {
            throw $this->createNotFoundException('Produit introuvable.');
        }

        // Récupère les 4 produits similaires (même catégorie)
        $related = $repo->findByCategory($product->getCategory()->getSlug(), 4);

        // Élimine le produit actuel de la liste des produits similaires
        $related = array_filter($related, fn($p) => $p->getId() !== $product->getId());

        // Affiche la page détail du produit avec produits similaires
        return $this->render('product/show.html.twig', [
            'product' => $product,              // Produit affiché
            'related' => array_values($related), // Produits similaires (à côté ou en bas)
        ]);
    }
}