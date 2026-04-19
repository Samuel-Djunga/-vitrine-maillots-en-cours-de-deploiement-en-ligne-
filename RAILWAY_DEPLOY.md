# Deployment Symfony sur Railway

## 1. Prerequis
- Le service Railway doit pointer vers le dossier du projet Symfony (celui qui contient `public/`, `src/`, `composer.json` et `Dockerfile`).
- Dans ce repo, le bon dossier est `VITRINE-MAILLOTS12`.

## 2. Connexion du repo
1. Pousser le code sur GitHub.
2. Creer un projet Railway.
3. Ajouter un service depuis GitHub.
4. Dans les settings du service, definir `Root Directory` sur `VITRINE-MAILLOTS12` si Railway prend la racine du monorepo.

## 3. Build et runtime
- Le projet est configure pour builder via `Dockerfile` (fichier `railway.json`).
- Le document root Apache est force sur `public/`.
- Le build installe Composer en mode production (`--no-dev`).

## 4. Variables d'environnement Railway
Configurer au minimum:

- `APP_ENV=prod`
- `APP_DEBUG=0`
- `APP_SECRET=<chaine-longue-securisee>`
- `DATABASE_URL=<URL fournie par le service DB Railway>`
- `MAILER_DSN=<dsn smtp/mailer de prod>`
- `STRIPE_PUBLIC_KEY=<cle publique stripe>`
- `STRIPE_SECRET_KEY=<cle secrete stripe>`
- `STRIPE_WEBHOOK_SECRET=<secret webhook stripe>`

Optionnel selon infra:
- `TRUSTED_PROXIES`
- `TRUSTED_HOSTS`

## 5. Base de donnees
1. Ajouter un service MySQL ou PostgreSQL sur Railway.
2. Recuperer son URL de connexion.
3. L'injecter dans `DATABASE_URL`.

## 6. Migrations Doctrine
Apres le premier deploy, lancer:

```bash
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
```

Tu peux l'executer via Railway Shell/CLI ou via un Job Railway dedie.

## 7. Verification post-deploy
Verifier ces pages/fonctions:
1. Home
2. Auth (login/register)
3. Panier
4. Checkout
5. Paiement Stripe
6. Confirmation commande

## 8. Stripe en production
- Mettre les cles Stripe correspondant a l'environnement cible.
- Mettre a jour les URL de retour si necessaire.
- Configurer le webhook Stripe vers l'URL Railway publique.

## 9. Bonnes pratiques prod
- Ne jamais committer de secrets dans `.env`/`.env.local`.
- Garder `APP_DEBUG=0`.
- Surveiller les logs Railway et `var/log`.
