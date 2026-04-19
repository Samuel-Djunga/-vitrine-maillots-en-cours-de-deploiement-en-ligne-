<?php

// Contrôleur principal - gère l'affichage de la page d'accueil du site
namespace App\Controller;

use App\Repository\CategoryRepository; // Accès aux catégories en base
use App\Repository\ProductRepository;  // Accès aux produits en base
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    // Route principale → affiche la page d'accueil avec produits et catégories
    #[Route('/', name: 'app_home')]
    public function index(
        ProductRepository $productRepo,   // Récupère les produits depuis la base
        CategoryRepository $categoryRepo  // Récupère les catégories depuis la base
    ): Response {
        return $this->render('home/index.html.twig', [
            'featured'    => $productRepo->findFeatured(12),          // 12 produits mis en avant
            'maillots'    => $productRepo->findByType('maillots', 8), // 8 maillots à afficher
            'accessoires' => $productRepo->findAccessoires(8),        // 8 accessoires à afficher
            'categories'  => $categoryRepo->findAll(),                // Toutes les catégories du menu
            'cart_count'  => 0,                                        // Nombre d'articles dans le panier
        ]);
    }
}