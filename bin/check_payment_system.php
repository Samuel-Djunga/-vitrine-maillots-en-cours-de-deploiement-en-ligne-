#!/usr/bin/env php
<?php
/**
 * 🧪 Script de Test du Système de Paiement
 * Utilisation: php tests/check_payment_system.php
 */

use Symfony\Component\Dotenv\Dotenv;

require_once __DIR__ . '/../vendor/autoload.php';

// Charger .env
(new Dotenv())->loadEnv(__DIR__ . '/../.env');

$checks = [
    'Templates Twig' => function() {
        $files = [
            'templates/order/show.html.twig',
            'templates/order/checkout.html.twig',
            'templates/order/confirmation.html.twig',
            'templates/payment/index.html.twig',
        ];
        
        foreach ($files as $file) {
            if (!file_exists($file)) {
                return "❌ Manquant: $file";
            }
        }
        return '✅ Tous les templates existent';
    },
    
    'Configuration Stripe' => function() {
        $keys = ['STRIPE_PUBLIC_KEY', 'STRIPE_SECRET_KEY', 'STRIPE_WEBHOOK_SECRET'];
        foreach ($keys as $key) {
            if (empty($_ENV[$key] ?? null)) {
                return "❌ Variable d'env manquante: $key (vérifier .env.local)";
            }
        }
        return '✅ Toutes les clés Stripe configurées';
    },
    
    'Entités Doctrine' => function() {
        $files = [
            'src/Entity/Order.php',
            'src/Entity/OrderItem.php',
            'src/Entity/User.php',
            'src/Entity/Product.php',
        ];
        
        foreach ($files as $file) {
            if (!file_exists($file)) {
                return "❌ Manquant: $file";
            }
        }
        return '✅ Toutes les entités existent';
    },
    
    'Services' => function() {
        $files = [
            'src/Service/PaymentService.php',
            'src/Service/OrderService.php',
            'src/Service/CartService.php',
        ];
        
        foreach ($files as $file) {
            if (!file_exists($file)) {
                return "❌ Manquant: $file";
            }
        }
        return '✅ Tous les services existent';
    },
    
    'Contrôleurs' => function() {
        $files = [
            'src/Controller/OrderController.php',
            'src/Controller/PaymentController.php',
            'src/Controller/CartController.php',
        ];
        
        foreach ($files as $file) {
            if (!file_exists($file)) {
                return "❌ Manquant: $file";
            }
        }
        return '✅ Tous les contrôleurs existent';
    },
    
    'Formulaires' => function() {
        $files = [
            'src/Form/CheckoutFormType.php',
        ];
        
        foreach ($files as $file) {
            if (!file_exists($file)) {
                return "❌ Manquant: $file";
            }
        }
        return '✅ Les formulaires existent';
    },
    
    'Base de Données' => function() {
        try {
            $pdo = new PDO(
                'mysql:host=127.0.0.1;dbname=' . getenv('DB_NAME') ?? 'dbmaillot',
                getenv('DB_USER') ?? 'root',
                getenv('DB_PASS') ?? ''
            );
            
            // Vérifier tables
            $tables = ['order', 'order_item', 'product', 'user'];
            foreach ($tables as $table) {
                $result = $pdo->query("SHOW TABLES LIKE '$table'");
                if (!$result->fetch()) {
                    return "❌ Table manquante: $table";
                }
            }
            
            return '✅ Base de données configurée et tables présentes';
        } catch (Exception $e) {
            return "❌ Erreur BD: " . $e->getMessage();
        }
    }
];

echo "\n";
echo "╔════════════════════════════════════════════════════════════════╗\n";
echo "║  🧪 VÉRIFICATION SYSTÈME DE PAIEMENT VITRINE-MAILLOTS          ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n\n";

$allPassed = true;
foreach ($checks as $name => $check) {
    echo "  $name: ";
    $result = $check();
    echo $result . "\n";
    
    if (strpos($result, '❌') === 0) {
        $allPassed = false;
    }
}

echo "\n";
if ($allPassed) {
    echo "  ✅ TOUS LES TESTS PASSENT - Système prêt!\n\n";
    exit(0);
} else {
    echo "  ❌ PROBLÈMES DÉTECTÉS - Vérifier les erreurs ci-dessus\n\n";
    exit(1);
}
