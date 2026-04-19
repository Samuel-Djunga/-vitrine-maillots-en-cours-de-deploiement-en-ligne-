<?php

// Contrôleur réservé à l'administration du site
namespace App\Controller;

use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// Toutes les routes de ce contrôleur commencent par /admin
// Accès strictement réservé aux utilisateurs ayant le rôle ADMIN
#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class AdminController extends AbstractController
{
    // Tableau de bord principal → affiche les statistiques globales
    #[Route('', name: 'app_admin_dashboard')]
    public function index(
        UserRepository $userRepository,       // Accès aux utilisateurs en base
        OrderRepository $orderRepository,     // Accès aux commandes en base
        ProductRepository $productRepository  // Accès aux produits en base
    ): Response
    {
        // Compte le nombre total de chaque entité
        $users    = $userRepository->count([]);
        $orders   = $orderRepository->count([]);
        $products = $productRepository->count([]);

        // Envoie les statistiques au template du tableau de bord
        return $this->render('admin/index.html.twig', [
            'stats' => [
                'users'    => $users,    // Nombre total d'utilisateurs
                'orders'   => $orders,   // Nombre total de commandes
                'products' => $products, // Nombre total de produits
            ],
        ]);
    }

    // Liste des utilisateurs → affiche les 100 derniers inscrits
    #[Route('/users', name: 'app_admin_users')]
    public function users(UserRepository $userRepository): Response
    {
        return $this->render('admin/users.html.twig', [
            // Tri par ID décroissant = les plus récents en premier
            'users' => $userRepository->findBy([], ['id' => 'DESC'], 100),
        ]);
    }

    // Liste des commandes → affiche les 100 dernières commandes
    #[Route('/orders', name: 'app_admin_orders')]
    public function orders(OrderRepository $orderRepository): Response
    {
        return $this->render('admin/orders.html.twig', [
            // Tri par ID décroissant = les plus récentes en premier
            'orders' => $orderRepository->findBy([], ['id' => 'DESC'], 100),
        ]);
    }

    // Liste des produits → affiche les 120 derniers produits ajoutés
    #[Route('/products', name: 'app_admin_products')]
    public function products(ProductRepository $productRepository): Response
    {
        return $this->render('admin/products.html.twig', [
            // Tri par ID décroissant = les plus récents en premier
            'products' => $productRepository->findBy([], ['id' => 'DESC'], 120),
        ]);
    }
}
