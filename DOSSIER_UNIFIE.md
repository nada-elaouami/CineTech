# Dossier unifié — CinéTech

État documentaire établi à partir du dépôt et des validations réellement exécutées le 6 décembre 2026. Les éléments marqués « proposition » ne sont pas des tickets GitHub existants. Les preuves visuelles restent à capturer.

## 1. Cadrage TMA

| # | Titre et contexte / critères d'acceptation | Type ISO 25010 | Sévérité | Priorité | Lot | Kanban proposé |
|---|---|---|---|---|---|---|
| 1 | Protéger l'administration des films. Un utilisateur standard reçoit 403 sur création/édition/suppression; un admin peut accéder aux actions. | Sécurité | Critique | P1 | v1.0.1 | Done (code); QA à confirmer |
| 2 | Réserver catégories aux administrateurs. Toutes les routes de catégorie refusent l'accès non autorisé. | Sécurité | Haute | P1 | v1.0.1 | Done (code); QA à confirmer |
| 3 | Ajouter les avis de films. Note de 1 à 5, commentaire requis, auteur et date issus du serveur, formulaire réservé aux comptes connectés. | Fonctionnalité | Haute | P1 | v1.0.1 | Done (code); QA à confirmer |
| 4 | Mettre en place connexion et inscription. Hash des mots de passe et rôle utilisateur par défaut. | Sécurité | Haute | P1 | v1.0.1 | Done (code); QA à confirmer |
| 5 | Créer CineUniverse. Nom, description, films sélectionnés et validations serveur. | Fonctionnalité | Haute | P1 | v1.1.0 | Done (code); QA à confirmer |
| 6 | Contrôler la propriété des univers. Seul leur créateur peut modifier ou supprimer; suppression POST avec CSRF. | Sécurité | Critique | P1 | v1.1.0 | Done (code); QA à confirmer |
| 7 | Proposer l'ordre chronologique et le temps total. Les films sans date apparaissent en fin de liste. | Fonctionnalité | Moyenne | P2 | v1.1.0 | Done (code); QA à confirmer |
| 8 | Explorer les univers communautaires. Liste publique, descriptions échappées, accès aux fiches. | Utilisabilité / sécurité | Haute | P1 | v1.1.0 | Done (code); QA à confirmer |
| 9 | Corriger le rapport Legacy. Badge standard si tag absent, moyenne ignorant les valeurs nulles et tarif cumulatif conforme. | Fiabilité | Haute | P1 | v1.0.1 | Done (code); QA à confirmer |
| 10 | Réduire les requêtes répétées du catalogue. Charger les relations optionnelles par jointures gauche et contrôler le profiler. | Performance | Moyenne | P2 | v1.0.1 | Review / QA |
| 11 | Couvrir les routes et les règles Legacy par PHPUnit. Résultats reproductibles en base de test séparée. | Maintenabilité | Haute | P1 | v1.0.1 | Review / QA |
| 12 | Documenter l'installation, la sécurité, les tests et la livraison Gitflow. README et dossier alignés sur le code vérifié. | Maintenabilité | Moyenne | P2 | v1.1.0 | Done (documentation); QA à confirmer |

**GitHub :** ces douze tickets sont une proposition à créer manuellement; aucun ticket n'a été créé via GitHub. Créer un Project avec les colonnes `Backlog`, `Ready`, `In Progress`, `Review / QA`, `Done`. Placer les tickets 5 à 8 en `Ready` (lot v1.1.0) pour une planification; tickets 1 à 4 et 9 sont en `Review / QA` jusqu'à validation en environnement; tickets 10 et 11 en `Review / QA`; ticket 12 en `Done` pour le livrable documentaire. Ces colonnes sont une suggestion, pas un tableau existant.

## 2. Conception v1.1.0 et Gitflow

`CineUniverse` appartient à un `User` (ManyToOne obligatoire) et contient plusieurs `Movie`; un film peut appartenir à plusieurs univers (ManyToMany). Le formulaire `CineUniverseType` expose nom, description et films, jamais le propriétaire. `CineUniverseRepository::findCommunityUniverses()` utilise QueryBuilder avec jointures gauche. `CineUniverseService` calcule durée et ordre chronologique. Les contrôles de propriété renvoient 403. Routes et suppression sont décrites dans le code; vérification de bout en bout conditionnée à l'accès base.

```mermaid
erDiagram
  USER ||--o{ CINE_UNIVERSE : owns
  CINE_UNIVERSE }o--o{ MOVIE : contains
  USER ||--o{ REVIEW : writes
  MOVIE ||--o{ REVIEW : receives
  CATEGORY o|--o{ MOVIE : classifies
```

Branches présentes à l'inspection : `main` uniquement, alignée sur `origin/main`. Le dépôt local contient des changements non commités, dont l'entité User et la configuration de sécurité déjà présentes au début de la mission. Aucun commit, branche, push ou PR n'a été créé durant cette intervention. Après vérification, créer `develop`, puis des branches `feature/reviews`, `feature/cine-universe`, `fix/legacy-report` et `fix/catalogue-n-plus-one`; soumettre des PR vers `develop` avec relecture humaine.

## 3. Sécurité et tests

- Validation : contraintes `Assert` sur les champs de domaine et vérification de longueur du mot de passe à l'inscription.
- Accès : hiérarchie `ROLE_ADMIN` → `ROLE_USER`; attributs `IsGranted` sur écriture films/catégories/univers.
- CSRF : formulaires Symfony, connexion, inscription et suppressions POST.
- Anti-IDOR : propriétaire assigné par le contrôleur; contrôle d'identité sur édition/suppression.
- XSS : sorties Twig auto-échappées, aucun `raw` appliqué au texte utilisateur.
- Base de test : SQLite `var/cinetech_test.db`, distincte de PostgreSQL applicative; migration exécutée sur SQLite temporaire et `doctrine:schema:validate` a confirmé la synchronisation.
- `composer audit` : non terminé, Composer n'a pas pu joindre `repo.packagist.org` (erreur DNS/réseau). Aucun résultat de vulnérabilité ne peut être affirmé.
- PHPUnit : `php bin/phpunit --no-coverage` — `OK (14 tests, 28 assertions)`. Couverture inclut Legacy, logique CineUniverse, pages principales, film inexistant, accès admin, propriété IDOR, suppression GET 405, formulaire invalide (422), publication d'avis et échappement XSS.
- Sabotage du badge : PHPUnit ciblé a échoué comme prévu après remplacement temporaire de `[STANDARD]` par `[BROKEN]` (`1 test, 1 assertion, 1 failure`); la règle a été restaurée et toute la suite a repassé (`13 tests, 26 assertions`) avant l'ajout du test unitaire CineUniverse; la suite finale est à 14 tests/28 assertions.

### Captures à réaliser

| # | Fichier ou écran | Légende proposée |
|---|---|---|
| 1 | `src/Entity/Movie.php`, `Review.php`, `CineUniverse.php`, `Category.php` | « Les entités du catalogue et leurs relations Doctrine. » |
| 2 | `src/Form/ReviewType.php`, `CineUniverseType.php` et formulaire univers dans le navigateur | « Les champs autorisés et la validation serveur des formulaires. » |
| 3 | `MovieController.php`, `CineUniverseController.php`, `security.yaml` | « Les actions protégées et le contrôle de propriété appliqués côté serveur. » |
| 4 | Fiche film et avis publié | « Une fiche publique présente les avis et associe chaque nouvel avis au compte connecté. » |
| 5 | Liste et fiche CineUniverse | « Un univers partagé présente ses films dans l'ordre chronologique et le temps total. » |
| 6 | Sortie `php bin/phpunit --no-coverage` | « Les 14 tests et 28 assertions passent sur la base de test SQLite. » |
| 7 | Sortie `composer audit --locked --no-interaction` | « L'audit n'a pas pu accéder à Packagist à cause d'une erreur DNS/réseau. » |
| 8 | Web Profiler, onglet Doctrine, page `/catalogue` | « À capturer après démarrage sur une base accessible pour documenter les requêtes. » |
| 9 | Terminal `git branch -avv` | « État des branches au moment du rendu; seul `main` existe actuellement. » |
| 10 | GitHub Projects | « Tableau Kanban CinéTech après création manuelle des tickets et colonnes. » |

### État synthétique

| Statut | Éléments |
|---|---|
| Terminé et vérifié | Entités et migration vérifiée sur SQLite; contrôleur/routes; vues Twig lintées; tests PHPUnit 14/28; test sabotage/restauration; container linté. |
| Partiellement réalisé | Connexion/migrations pas validées sur PostgreSQL local; N+1 optimisé par QueryBuilder mais Web Profiler non consultable; `composer audit` bloqué par DNS; comptes de démonstration prévus par commande mais non créés. |
| À faire manuellement | Démarrer PostgreSQL et appliquer la migration; créer/consulter les comptes; relancer audit en réseau; créer tickets et Kanban GitHub; créer branches/PR; réaliser captures et revue métier. |

## 4. Plan de maintenance et bilan client

Workflow proposé : enregistrer le ticket et son impact; reproduire sur une base de test; identifier la cause; corriger sur une branche dédiée; ajouter ou actualiser les tests; exécuter validation et revue; fusionner après accord; déployer selon la procédure du projet; documenter le résultat et surveiller les erreurs.

**Message au référent métier**

Le catalogue CinéTech dispose maintenant d'une base fonctionnelle pour les comptes, les avis et les univers de films. Les règles d'accès distinguent les utilisateurs et les administrateurs, et chaque univers reste modifiable par son créateur. Le rapport Legacy applique les règles de badge, de moyenne et de réduction demandées. Les tests passent sur une base SQLite temporaire et la migration a été vérifiée sur cette base. L'audit des dépendances n'a pas pu interroger Packagist depuis l'environnement. Les tickets et le tableau GitHub restent à créer manuellement. Une validation sur PostgreSQL et une revue métier restent nécessaires avant déploiement.
