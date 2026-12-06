# CinéTech

![PHP >= 8.4.1](https://img.shields.io/badge/PHP-%3E%3D8.4.1-777BB4?logo=php&logoColor=white)
![Symfony 8.1](https://img.shields.io/badge/Symfony-8.1-000000?logo=symfony&logoColor=white)
![PostgreSQL 16](https://img.shields.io/badge/PostgreSQL-16-4169E1?logo=postgresql&logoColor=white)
![PHPUnit 13.4](https://img.shields.io/badge/PHPUnit-13.4-366488?logo=phpunit&logoColor=white)

**CinéTech** est une application web de découverte et de gestion de contenus cinématographiques. Elle réunit un catalogue de films, des catégories, des avis de spectateurs, des collections personnelles CineUniverse et un rapport Legacy.

Le projet est construit avec Symfony et Twig. Doctrine ORM assure la persistance dans PostgreSQL ; AssetMapper sert les ressources CSS et JavaScript sans étape de compilation front-end.

## Sommaire

- [Fonctionnalités](#fonctionnalités)
- [Technologies](#technologies)
- [Installation](#installation)
- [Comptes de démonstration](#comptes-de-démonstration)
- [Architecture](#architecture)
- [Modèle de données](#modèle-de-données)
- [Sécurité et rôles](#sécurité-et-rôles)
- [Tests et qualité](#tests-et-qualité)
- [Performance du catalogue](#performance-du-catalogue)
- [Routes principales](#routes-principales)
- [Branches et versions](#branches-et-versions)
- [État de validation de cette documentation](#état-de-validation-de-cette-documentation)

## Fonctionnalités

| Domaine | Fonctionnalités disponibles |
|---|---|
| Catalogue | Parcourir, rechercher par titre et filtrer par catégorie ; consulter les détails d’un film. |
| Films et catégories | Créer, modifier et supprimer les films et catégories avec un compte administrateur. |
| Avis | Les utilisateurs connectés publient une note de 1 à 5 et un commentaire sur un film. |
| CineUniverse | Créer et gérer des collections personnelles de films, consulter leur durée totale et leur ordre chronologique. Les collections sont visibles par la communauté. |
| Rapport Legacy | Afficher un badge calculé depuis le tag du film et la moyenne de ses avis. Le service métier contient aussi le calcul du tarif réduit. |
| Comptes | Se connecter, s’inscrire et se déconnecter ; utiliser les rôles `ROLE_USER` et `ROLE_ADMIN`. |

Le catalogue accepte aussi une requête JSON en lecture seule sur `/api/catalogue`.

## Technologies

| Composant | Utilisation dans le projet |
|---|---|
| PHP | `>= 8.4.1` selon `composer.json`. |
| Symfony | Symfony 8.1 ; contraintes et versions exactes des paquets enregistrées dans `composer.lock`. |
| Doctrine ORM | Mapping des entités avec attributs PHP et accès aux données via les repositories. |
| PostgreSQL | Base de développement, PostgreSQL 16 dans Docker Compose. |
| Twig | Rendu des pages HTML, avec échappement automatique des variables. |
| AssetMapper | Chargement de `assets/styles/app.css` et `assets/app.js`, sans bundler Node requis. |
| Stimulus et Turbo | Paquets Symfony UX configurés via Importmap. |
| PHPUnit | Tests unitaires et fonctionnels ; SQLite est réservée à l’environnement de test. |
| Docker Compose | Démarrage local du service PostgreSQL. |

### Extensions PHP

Les dépendances Composer déclarent `ctype`, `iconv`, `intl` et `pdo_pgsql` pour l’application. `pdo_sqlite` est déclaré dans `require-dev` et sert aux tests. Les autres extensions nécessaires aux dépendances de développement sont vérifiées par Composer lors de l’installation.

## Installation

### Prérequis

- Git.
- PHP **8.4.1 ou supérieur** et les extensions indiquées ci-dessus.
- Composer 2.
- Docker avec Docker Compose v2.
- Symfony CLI pour lancer la commande `symfony serve`.

### Depuis un clone vierge

```bash
git clone https://github.com/nada-elaouami/CineTech.git
cd CineTech
cp .env.example .env
composer install
docker compose up -d database
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate --no-interaction
symfony serve -d
```

Symfony CLI affiche l’adresse locale du serveur. Avec la configuration par défaut, l’application est accessible sur <http://127.0.0.1:8000>.

### Configuration de la base

Les valeurs de développement de `.env.example`, `compose.yaml` et `compose.override.yaml` sont alignées : PostgreSQL 16, base `cinetech`, utilisateur `cinetech` et port hôte `5432`. Le mot de passe de développement est défini uniquement dans le modèle local `.env.example` et n’est pas reproduit ici. Ces valeurs sont réservées au développement et ne doivent pas être réutilisées en production.

Pour personnaliser le développement local, modifiez `.env` et gardez `DATABASE_URL` cohérente avec `POSTGRES_DB`, `POSTGRES_USER`, `POSTGRES_PASSWORD` et `POSTGRES_VERSION`. `.env` est ignoré par Git. Pour la production, configurez l’URL de base et les secrets dans l’environnement de déploiement ou dans `.env.local` ; n’utilisez pas les valeurs locales de Compose.

Le conteneur conserve les données dans le volume Docker `database_data`. `docker compose down` arrête les services en conservant ce volume. N’utilisez pas `docker compose down -v` si vous souhaitez garder les données locales.

### Migrations

Le dépôt contient une migration Doctrine initiale qui crée les tables des utilisateurs, catégories, films, avis, CineUniverse, de leur table d’association et des messages Messenger.

```bash
php bin/console doctrine:migrations:status
php bin/console doctrine:migrations:migrate --no-interaction
```

### Lancer et arrêter l’application

```bash
symfony serve -d
symfony server:stop
```

Pour arrêter PostgreSQL sans effacer son volume :

```bash
docker compose down
```

## Comptes de démonstration

Après la migration, créez ou renouvelez les comptes de démonstration avec :

```bash
php bin/console app:demo-users:create
```

La commande affiche les mots de passe générés dans le terminal. À chaque exécution, elle remplace le mot de passe de ces comptes ; si le compte existe déjà, elle conserve ses rôles. Traitez la sortie comme une information confidentielle et ne la publiez pas.

Un compte standard peut également être créé depuis `/inscription`.

## Architecture

```text
.
├── assets/                 # CSS, JavaScript et contrôleurs Stimulus
├── config/                 # Configuration Symfony et des bundles
├── migrations/             # Migrations Doctrine
├── public/                 # Point d’entrée HTTP et ressources publiques
├── src/
│   ├── Command/             # Commandes Symfony
│   ├── Controller/          # Actions HTTP et routes par attributs
│   ├── Entity/              # Entités Doctrine
│   ├── Form/                # Formulaires Symfony
│   ├── Repository/          # Requêtes de lecture Doctrine
│   └── Service/             # Services métier CineUniverse et Legacy
├── templates/              # Pages et composants Twig
├── tests/
│   ├── Functional/          # Tests HTTP et parcours d’application
│   └── Service/             # Tests unitaires des services
├── compose.yaml            # Service PostgreSQL
├── compose.override.yaml   # Port PostgreSQL exposé localement
└── composer.json           # Dépendances et prérequis PHP
```

## Modèle de données

Les relations ci-dessous reprennent les mappings Doctrine des entités dans `src/Entity/`.

```mermaid
erDiagram
    USER ||--o{ CINE_UNIVERSE : owns
    USER ||--o{ REVIEW : writes
    CATEGORY ||--o{ MOVIE : classifies
    MOVIE ||--o{ REVIEW : receives
    CINE_UNIVERSE }o--o{ MOVIE : contains
```

- Un utilisateur peut posséder plusieurs CineUniverse et écrire plusieurs avis.
- Un film appartient à zéro ou une catégorie ; une catégorie peut classer plusieurs films.
- Un avis concerne un film et possède un auteur utilisateur.
- Un CineUniverse associe plusieurs films, et un film peut apparaître dans plusieurs CineUniverse.

## Sécurité et rôles

- L’authentification par formulaire utilise l’e-mail comme identifiant et Doctrine comme fournisseur d’utilisateurs.
- La hiérarchie Symfony accorde `ROLE_USER` à `ROLE_ADMIN`.
- La création de CineUniverse et la publication d’avis nécessitent un utilisateur connecté. Les opérations d’administration des films et catégories nécessitent `ROLE_ADMIN`.
- Le propriétaire d’un CineUniverse est assigné côté serveur. Les contrôleurs vérifient sa propriété avant toute modification ou suppression, ce qui empêche l’accès IDOR entre utilisateurs.
- Les formulaires Symfony, l’authentification, les suppressions et la déconnexion utilisent une protection CSRF. Les routes de suppression acceptent uniquement POST.
- Les contraintes `Assert` valident notamment les noms, descriptions, durées et notes. Les champs saisis par les utilisateurs sont affichés par Twig avec son échappement automatique.
- Les tests fonctionnels couvrent le refus d’accès d’un autre propriétaire, les méthodes HTTP, la publication d’avis et l’échappement de texte HTML.

## Tests et qualité

Les tests utilisent exclusivement la base SQLite `var/cinetech_test.db`. La configuration PHPUnit et Doctrine l’impose ; une garde vérifie le pilote et le chemin avant la réinitialisation du schéma de test.

```bash
# Exécuter tous les tests
php bin/phpunit

# Vérifier les templates Twig
php bin/console lint:twig templates/

# Vérifier les services du conteneur Symfony
php bin/console lint:container

# Afficher les routes enregistrées
php bin/console debug:router

# Contrôler les avis de sécurité des dépendances verrouillées
composer audit
```

Le résultat final de `composer audit` est : `No security vulnerability advisories found.`

## Performance du catalogue

Le README précédent consignait une mesure réalisée avec le Symfony Profiler : une requête SQL, 5,18 ms, six entités gérées et aucune entité invalide lors du chargement du catalogue. Cette mesure est conservée comme référence historique ; elle n’a pas été reproduite pendant la mise à jour de la documentation.

## Routes principales

| Route | Méthodes | Accès et usage |
|---|---|---|
| `/` | GET | Accueil. |
| `/catalogue` | GET | Catalogue, recherche et filtre par catégorie. |
| `/catalogue/{id}` | GET, POST | Détail du film et publication d’un avis connecté. |
| `/api/catalogue` | GET | Catalogue au format JSON. |
| `/categories` | GET | Gestion des catégories, réservée à `ROLE_ADMIN`. |
| `/cine-universes` | GET | Collections CineUniverse de la communauté. |
| `/cine-universes/nouveau` | GET, POST | Création d’une collection, réservée à `ROLE_USER`. |
| `/cine-universes/{id}` | GET | Détail public d’une collection. |
| `/cine-universes/{id}/modifier` | GET, POST | Modification par son propriétaire. |
| `/cine-universes/{id}/supprimer` | POST | Suppression par son propriétaire avec CSRF. |
| `/legacy/rapport` | GET | Rapport des badges et moyennes. |
| `/connexion`, `/inscription` | GET, POST | Authentification et création de compte. |
| `/deconnexion` | POST | Déconnexion avec CSRF et invalidation de session. |

La commande `php bin/console debug:router` affiche la liste complète, y compris les routes d’administration des films et catégories.

## Branches et versions

La branche active au moment de la rédaction est `feature/finalisation-livraison`. Les branches `main`, `develop` et `maintenance/finalisation-technique` sont également présentes ; le dépôt conserve aussi la branche antérieure `feature/finalisation-cinetech`. Le tag `v1.1.0` est présent. La documentation de maintenance identifie `v2.0.0` comme jalon futur ; aucun tag `v2.0.0` n’est présent dans le dépôt vérifié.

Le flux de travail documenté utilise `main` pour la version stable, `develop` pour l’intégration, des branches `feature/*` pour les évolutions et `maintenance/*` pour les corrections. Les changements sont proposés en Pull Request et revus avant intégration.

## État de validation de cette documentation

Le 6 décembre 2026, les contrôles suivants ont été exécutés dans l’environnement local :

- PHPUnit : **26 tests, 62 assertions, succès**.
- Lint Twig : **14 fichiers valides**.
- Lint du conteneur Symfony : **succès**.
- `debug:router` : la liste des routes a été générée.
- `composer audit` : **succès** — `No security vulnerability advisories found.`

L’installation complète depuis un clone vierge et l’exécution des migrations n’ont pas été réalisées pendant la mise à jour de ce README. Le dépôt contient le document de captures [Capture CinéTech.pdf](<captures/Capture CinéTech.pdf>).
