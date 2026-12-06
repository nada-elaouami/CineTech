# CinéTech

Application Symfony de catalogue de films, avis et univers de visionnage partagés. La base du dépôt utilise Symfony 8.1, PHP 8.4 ou supérieur, Doctrine ORM 3 et PostgreSQL.

## Prérequis

- PHP 8.4+ avec extensions PDO PostgreSQL, intl, ctype et iconv
- Composer 2
- PostgreSQL 16 (ou la version choisie dans `compose.yaml`)
- Symfony CLI (facultatif)

## Installation

```bash
composer install
```

Configurer `DATABASE_URL` dans `.env.local` avec les identifiants de votre base locale. `.env` ne contient que des valeurs par défaut et ne doit pas recevoir de secrets. Exemple de forme (remplacer les valeurs localement) :

```dotenv
DATABASE_URL="postgresql://<utilisateur>:<mot-de-passe>@127.0.0.1:5432/cinetech?serverVersion=16&charset=utf8"
```

Démarrer PostgreSQL avec Docker Compose si nécessaire : `docker compose up -d database`. Puis appliquer les migrations :

```bash
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate --no-interaction
```

Il n'y a pas de bundle de fixtures installé. Pour générer deux comptes de démonstration locaux avec des mots de passe aléatoires, exécuter `php bin/console app:demo-users:create` après les migrations. La commande affiche les mots de passe une seule fois dans le terminal; les conserver dans un gestionnaire de secrets. Elle ne modifie pas les comptes déjà existants. Un compte standard peut aussi être créé sur `/inscription`.

## Démarrage et tests

```bash
symfony serve -d
php bin/phpunit
composer audit
```

L'environnement de test utilise SQLite dans `var/cinetech_test.db` (ignoré par Git), distinct de la base applicative. La suite fonctionnelle crée son schéma et ses données de test.

## Fonctionnalités

- Catalogue public avec recherche et fiche détaillée.
- Authentification par formulaire, inscription et rôles `ROLE_USER` / `ROLE_ADMIN`.
- Gestion des films et catégories réservée aux administrateurs.
- Avis authentifiés rattachés au film et à l'auteur côté serveur.
- CineUniverse : création, association de films, ordre chronologique, durée totale, modification et suppression limitée au propriétaire.
- Rapport de maintenance Legacy sur badges et moyenne des avis.

Les formulaires Symfony activent CSRF; Twig échappe les contenus utilisateur par défaut. Les suppressions d'univers et de films passent par POST.

## Gitflow

`main` représente la base stable. Créer `develop` depuis `main`, puis une branche par lot (par exemple `feature/reviews`, `feature/cine-universe`, `fix/legacy-report`, `fix/catalogue-n-plus-one`). Ouvrir une PR vers `develop`, faire relire et valider avant intégration; promouvoir ensuite une version stable de `develop` vers `main`. Aucun push ni PR n'est effectué par cette documentation.
