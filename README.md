# CinéTech

Application Symfony de catalogue de films, avis et univers de visionnage partagés. Le projet utilise Symfony 8.1, Doctrine ORM 3 et PostgreSQL 16.

## Prérequis

- PHP **8.4.1 ou supérieur** (les versions Symfony verrouillées dans `composer.lock` demandent au minimum PHP 8.4.1)
- Composer 2
- Extensions PHP : `ctype`, `iconv`, `intl`, `pdo_pgsql` et `pdo_sqlite` (SQLite est utilisée par PHPUnit)
- Docker avec le plugin Docker Compose
- Symfony CLI pour la commande `symfony serve` (facultatif, mais recommandé)

Les extensions `ctype` et `iconv` sont déclarées dans `composer.json`. Les pilotes PDO PostgreSQL et SQLite sont nécessaires respectivement à l'application et aux tests.

## Installation depuis un clone vierge

À la racine du dépôt, créer le fichier d'environnement local à partir du modèle versionné :

```bash
cp .env.example .env
```

Les paramètres du modèle sont destinés au développement local. Vous pouvez ensuite installer les dépendances PHP :

```bash
composer install
```

Le fichier `.env` local correspond au service PostgreSQL de Compose : PostgreSQL 16, base `cinetech`, utilisateur `cinetech`, port local `5432`. Le mot de passe `cinetech_dev` est une valeur de développement locale, pas un secret à réutiliser en production. En production, configurez les variables d'environnement depuis votre gestionnaire de secrets.

Démarrer la base locale :

```bash
docker compose up -d database
```

Créer la base si nécessaire et appliquer les migrations :

```bash
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate --no-interaction
```

Lancer l'application avec Symfony CLI :

```bash
symfony serve -d
```

L'URL locale est affichée par Symfony CLI. Pour arrêter le serveur, utilisez `symfony server:stop`.

## Comptes de démonstration

Après les migrations, vous pouvez créer ou renouveler les comptes de démonstration :

```bash
php bin/console app:demo-users:create
```

La commande crée `demo.user@cinetech.local` (`ROLE_USER`) et `demo.admin@cinetech.local` (`ROLE_ADMIN`) s'ils n'existent pas. Si un compte existe déjà, elle conserve ce compte et ses rôles. Dans les deux cas, elle génère un nouveau mot de passe et l'affiche dans le terminal. **Chaque nouvelle exécution renouvelle les mots de passe existants** : conservez les mots de passe affichés et ne partagez pas la sortie du terminal.

Un compte standard peut également être créé depuis `/inscription`.

## Lancer les tests

```bash
php bin/phpunit
```

Les tests utilisent exclusivement SQLite dans `var/cinetech_test.db`, distincte de PostgreSQL. La configuration PHPUnit et Doctrine de l'environnement `test` épingle cette base; la suite fonctionnelle refuse d'exécuter `SchemaTool::dropSchema()` si le pilote, le chemin ou l'environnement ne correspondent pas.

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
