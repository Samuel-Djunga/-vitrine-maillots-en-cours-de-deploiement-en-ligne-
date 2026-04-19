<?php

// Contrôleur de suivi de commande - permet aux clients de suivre leurs commandes
namespace App\Controller;

use App\Repository\OrderRepository;     // Accès aux commandes en base
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

// Toutes les routes de ce contrôleur commencent par /suivi
#[Route('/suivi', name: 'tracking_')]
class TrackingController extends AbstractController
{
    // Page de recherche de commande par référence → route /suivi
    // Accessible à tous (pas de restriction)
    #[Route('', name: 'index')]
    public function index(
        Request $request,              // Requête HTTP (paramètre de recherche)
        OrderRepository $orderRepo     // Accès aux commandes en base
    ): Response {
        // Récupère la référence de commande saisie dans le formulaire de recherche
        $reference = $request->query->get('ref');
        $order = null;

        // Si une référence est fournie, recherche la commande correspondante
        if ($reference) {
            // Cherche la commande avec cette référence (convertie en majuscules)
            $order = $orderRepo->findOneBy(['reference' => strtoupper($reference)]);
            
            // Si la commande n'existe pas, affiche un message d'erreur
            if (!$order) {
                $this->addFlash('error', 'Commande introuvable.');
            }
        }

        // Affiche la page de recherche avec les résultats (vide ou avec la commande trouvée)
        return $this->render('tracking/index.html.twig', [
            'order'     => $order,      // Commande trouvée (null si pas de résultat)
            'reference' => $reference,  // Référence saisie (affichée dans le formulaire)
        ]);
    }

    // Page détail complète d'une commande → route /suivi/commande/{id}
    // Accessible à tous (pas de restriction)
    #[Route('/commande/{id}', name: 'detail')]
    public function detail(
        int $id,                       // ID de la commande à afficher
        OrderRepository $orderRepo     // Accès aux commandes en base
    ): Response {
        // Recherche la commande par son ID
        $order = $orderRepo->find($id);
        
        // Si la commande n'existe pas, retourne une erreur 404
        if (!$order) {
            throw $this->createNotFoundException();
        }

        // Affiche la page détail complète de la commande
        return $this->render('tracking/detail.html.twig', [
            'order' => $order, // Commande complète avec tous les détails
        ]);
    }
}

