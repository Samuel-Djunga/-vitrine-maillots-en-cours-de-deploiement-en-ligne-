// assets/js/app.js
// EMPLACEMENT : vitrine-maillots/assets/js/app.js

// Import Bootstrap CSS + JS
import 'bootstrap/dist/css/bootstrap.min.css';
import 'bootstrap';

// Import Swiper
import 'swiper/swiper-bundle.css';

// Import Font Awesome
import '@fortawesome/fontawesome-free/css/all.min.css';

// Import styles personnalisés (doit être en dernier pour surcharger)
import '../styles/app.scss';

// Comportements front globaux (navbar, cookies, panier, toasts)
import './site.js';

// Swiper est chargé via CDN dans base.html.twig
// Bootstrap est initialisé automatiquement via l'import ci-dessus

console.log('VITRINE-MAILLOTS assets chargés.');
