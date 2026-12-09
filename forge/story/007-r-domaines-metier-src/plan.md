# Plan technique — Ranger src/ par domaines métier, avec une architecture Symfony conventionnelle dans chaque domaine

> **But** : figer la forme cible de `src/` (un dossier par domaine métier, puis les dossiers Symfony habituels dans chacun) et l'ordre sûr pour y aller sans changer aucun comportement.
> **Story** : `forge/story/007-r-domaines-metier-src/`
> **Amont** : aucun
> **Statut** : livrée

## Motivation

`src/` mélange deux logiques de rangement. Mesuré sur `07c3a7a` :

- 18 dossiers de premier niveau, dont 9 techniques (`Command/`, `Controller/`, `Entity/`, `Enum/`, `EventSubscriber/`, `Form/`, `Native/`, `Repository/`, `Twig/`) à côté de 9 dossiers métier (`AccountOpening/`, `Api/`, `Backoffice/`, `Bank/`, `Card/`, `Onboarding/`, `Sca/`, `Search/`, `Security/`).
- Un même domaine est éparpillé. Les cartes, par exemple, sont réparties dans 5 dossiers : `src/Card/`, `src/Enum/Type/CardStatus.php`, `src/Controller/Admin/CardController.php`, `src/Controller/BankController.php` et `src/Api/State/Card*`.
- Les dossiers métier rangent à plat modèles, services et exceptions (`src/Card/Card.php` à côté de `src/Card/CardManager.php`). Rien ne dit où va une nouvelle classe.

La story 006 a extrait un métier partagé par trois entrants. Sans rangement par domaine, chaque nouvelle story devra choisir entre les deux logiques, et le métier partagé se diluera à nouveau dans des dossiers techniques.

## Approche retenue

On déplace les classes (`git mv`, pour garder l'historique) dans un dossier par domaine métier. À l'intérieur, on applique les dossiers conventionnels de Symfony : `Controller/`, `Entity/`, `Repository/`, `Form/`, `EventSubscriber/`, `EventListener/`, `Command/` et `Twig/Components/`. On y ajoute `Model/` pour les objets non persistés (DTO et objets readonly), `Service/` pour les catalogues, managers et fournisseurs, `Enum/` et `Exception/`. Le namespace suit le chemin (`App\Card\Service\CardManager`). Seul `src/Kernel.php` reste à la racine.

Rien d'autre ne bouge que ce qu'impose le changement de FQCN :

- **Doctrine** : un mapping par domaine qui contient des entités (Security, Backoffice, Sca) remplace le mapping unique sur `src/Entity`. Les noms de tables dérivent du nom court de la classe : aucune migration.
- **Composants Twig** : `twig_component.yaml` déclare le namespace `Twig/Components/` de chaque domaine qui en a (AccountOpening, Search) vers `components/`. Les noms (`OnboardingFlow`, `TransactionSearch`), les templates et les URLs `/_components/…` restent donc identiques.
- **Routes** : aucun changement. `config/routes.yaml` charge déjà les contrôleurs par `resource: routing.controllers`, où qu'ils vivent.
- **Configuration qui cite des FQCN** : `services.yaml` (services Search), `security.yaml` (providers, token handler, entry point), `config/api_platform/resources.yaml` et `exception_to_status` d'`api_platform.yaml`, `fixtures/`.
- **Enums** : backed string enums dans `src/<Domaine>/Enum/`. La règle de `CLAUDE.md` est mise à jour.
- **Tests** : rangés en miroir de `src/`.

### Forme cible

```
src/
├── Kernel.php
├── AccountOpening/   Controller/OnboardingController · Model/{AccountApplication, Offer, OnboardingData}
│                     Service/{AccountApplicationCatalog, AccountOpeningManager, OfferCatalog}
│                     Enum/{ApplicationStatus, Civility} · Exception/* · Form/OnboardingType
│                     Twig/Components/OnboardingFlow
├── Api/              State/{AccountProvider, CardProvider, CardStatusProcessor, AccountApplicationProcessor}
│                     EventSubscriber/ApiHostSubscriber
├── Backoffice/       Controller/{Application, Card, Customer, Dashboard, Security}Controller
│                     Entity/Admin · Repository/AdminRepository · EventSubscriber/AdminHostSubscriber
│                     Model/{AuditEntry, BackofficeCustomer, Kpi} · Service/DemoBackofficeProvider
├── Bank/             Controller/{BankController, AccountTransactionsController}
│                     Model/{Account, Customer, Transaction} · Service/{DemoBankProvider, MerchantCatalog}
│                     Enum/{TransactionCategory, TransactionType}
├── Card/             Model/Card · Service/{CardCatalog, CardManager} · Enum/CardStatus · Exception/*
├── Sca/              Controller/{ScaController, FakeTreezorController} · Entity/ScaWallet
│                     Repository/ScaWalletRepository · Model/ScaTransferPayload · Service/ScaWalletManager
│                     Enum/ScaWalletStatus · Exception/* · FakeTreezor/{ActivationPayload, ProofVerifier}
├── Search/           Command/ReindexTransactionsCommand · Model/TransactionDocument
│                     Service/{MeilisearchClientFactory, TransactionFactory, TransactionIndex}
│                     Twig/Components/TransactionSearch
├── Security/         Controller/SecurityController · Entity/User · Repository/UserRepository
│                     Authentication/{NativeAppEntryPoint, ApiTokenHandler}
│                     EventListener/NativeAppLoginSuccessListener
└── Shared/           Controller/{PageController, WellKnownController}
                      Native/AppNativeConfiguration · Twig/FormatExtension
```

Les anciens appelants consomment la nouvelle forme par leurs `use`, mis à jour dans le même diff. Il n'y a ni alias de classe ni ancien namespace conservé.

### Alternatives écartées

| Alternative | Pourquoi écartée |
|---|---|
| Classes métier à la racine du domaine (`Card/CardManager.php`) | Mélange deux conventions dans un même domaine ; choix du cadrage : `Model/` + `Service/`. |
| Un seul mapping Doctrine sur `src/` (`prefix: App`) | Doctrine parcourrait tout `src/` pour trouver les entités ; choix du cadrage : un mapping explicite par domaine. |
| Enums partagés dans `src/Enum/Type/` | Recouple les domaines à un dossier commun ; choix du cadrage : `Enum/` par domaine. |
| Alias de classes (`class_alias`) pour une transition douce | Aucun client externe au dépôt : une coexistence n'apporterait que du code mort. |
| Ranger aussi `templates/` par domaine | Hors de la demande (`src/`), et cela changerait les chemins de templates sans gain pour le code. |

## Modèle de données

Aucun impact modèle.

## Périmètre

- `src/` : déplacement de 73 fichiers PHP sur 74, namespaces et `use` mis à jour ; suppression des dossiers techniques vides et de leurs `.gitignore` de Maker (`Controller/`, `Entity/`, `Repository/`).
- `config/packages/doctrine.yaml` : un mapping par domaine à entités.
- `config/packages/twig_component.yaml` : un namespace de composants par domaine qui en a.
- `config/services.yaml`, `config/packages/security.yaml`, `config/packages/api_platform.yaml`, `config/api_platform/resources.yaml` : FQCN.
- `fixtures/` : `use` des entités.
- `tests/` : rangement en miroir et namespaces `App\Tests\…`.
- `CLAUDE.md` : section Architecture (forme par domaine), règle des enums, création d'entité avec Maker dans un domaine ; `forge/stack.md` : ligne « Découpage `src/` ».

### Clients identifiés

- **Contrôleurs et routes** — affectés par le FQCN seulement : chargement par `routing.controllers`, noms et chemins de routes définis par attributs, donc inchangés.
- **Configuration Symfony** (`services.yaml`, `security.yaml`, `doctrine.yaml`, `twig_component.yaml`) — affectée.
- **API Platform** (`resources.yaml`, `exception_to_status`) — affectée. `shortName` est explicite, donc les IRI et `@type` sont inchangés.
- **Fixtures** — affectées (`use` de `User` et `Admin`).
- **Tests PHPUnit** — affectés (déplacement en miroir et `use`).
- **Templates Twig** — non affectés : aucun FQCN cité ; les composants gardent leur nom.
- **E2E Playwright** — non affectés : ils ne voient que des URLs et des `data-test`.
- **Migrations** — non affectées : SQL brut, noms de tables inchangés.
- **Sessions ouvertes** — affectées : `User` et `Admin` sont sérialisés en session avec leur FQCN (voir Risques).
- **Apps natives iOS et Android** — non affectées : elles consomment des URLs et `/config/*_v1.json`.
- **Outillage** (`phpstan.dist.neon`, `.php-cs-fixer.dist.php`, `composer.json` PSR-4 `App\` → `src/`, `mate/`) — non affecté : il vise `src/` en entier.

## Hors scope

- `templates/`, `assets/`, `fixtures/` (hors `use`), `migrations/` : non restructurés.
- Renommage de classes (seul le namespace change). Exception : aucune ; `BackofficeCustomer`, `DemoBankProvider`, etc. gardent leur nom.
- Toute évolution fonctionnelle ou correction repérée en route : signalée, pas embarquée.
- Couches supplémentaires (interfaces de repository, ports et adaptateurs) : le domaine reste en architecture Symfony classique.

## Comportement externe à préserver

- **Routes** (nom, chemin, méthodes, hôte, priorité), sur les trois hôtes : inchangé.
- **Réponses HTTP** (statuts, redirections, flashs, contenu des pages) du front, du backoffice et de l'API : inchangé.
- **API** : IRI, `@type`, formats, codes 401, 404, 409 et 422, documentation `/v1/docs` : inchangé.
- **Composants Live** : noms `OnboardingFlow` et `TransactionSearch`, URLs `/_components/…`, templates : inchangé.
- **Firewalls et cloisonnement** (`dev`, `admin`, `api`, `main` ; 404 hors hôte ; 403 Hotwire Native sur l'admin) : inchangé.
- **Schéma de base** (tables, colonnes, enums persistés) : inchangé, aucune migration.
- **Commande** `app:transactions:reindex` : nom et options inchangés.
- **Configuration de navigation native** `/config/ios_v1.json` et `/config/android_v1.json` : inchangé.

## Stratégie de test

| Code | Type | Ce qu'on vérifie |
|---|---|---|
| Suite PHPUnit existante (160 tests) | unit + functional | Filet principal : écrans, actions, API, sécurité, cloisonnement, onboarding, SCA. Verte à chaque étape. |
| Suite Playwright existante (13 parcours) | E2E | Parcours front, backoffice, onboarding, React, inchangés. Verte avant et après. |
| Instantanés de caractérisation (ci-dessous) | outillage | Identiques avant et après. |
| `doctrine:schema:validate`, `doctrine:migrations:diff` | outillage | Mapping valide, aucun diff de schéma. |
| PHPStan level 9, CS-Fixer | statique | Aucun FQCN orphelin, aucun `use` mort. |

**Hors scope tests** :

- Invalidation des sessions ouvertes au déploiement : constatée à la main (reconnexion), risque accepté.
- Apps natives : non affectées (URLs seules), pas de vérification sur appareil.

### Tests de caractérisation

| Test à créer | Entrée → sortie actuelle | Type |
|---|---|---|
| Instantané des routes (scratchpad, hors dépôt) | `debug:router --format=json` → nom, chemin, méthodes, hôte, conditions de chaque route, sans la colonne contrôleur | outillage |
| Instantané des composants Twig (scratchpad) | `debug:twig-component` → liste des noms de composants et de leurs templates | outillage |
| Instantané des commandes et du mapping (scratchpad) | `list app` et `doctrine:mapping:info` → noms de commandes ; 3 entités, nom court et table | outillage |
| `tests/Functional/Search/TransactionSearchComponentTest.php` | `createLiveComponent('TransactionSearch', ['accountId' => 'courant'])` avec Meilisearch injoignable → rendu de l'état « recherche indisponible » | functional |

## Ordre d'exécution

1. [x] **Caractérisation** — prendre les trois instantanés sur `07c3a7a` et écrire le test `TransactionSearchComponentTest`, vu vert sur l'ancien code. Vérification : `make phpunit` vert (161 tests) ; instantanés enregistrés dans le scratchpad.
2. [x] **Card, Bank, AccountOpening** — domaines sans entité : modèles, services, enums, exceptions, contrôleurs, formulaire, composant `OnboardingFlow` (namespace déclaré dans `twig_component.yaml`), FQCN d'API Platform ; `Onboarding/` fusionné dans `AccountOpening/`. Vérification : `make phpunit`, `make phpstan` verts ; instantané des composants identique.
3. [x] **Search** — services, modèle, commande, composant `TransactionSearch` ; `services.yaml`. Vérification : `make phpunit` vert ; instantanés des commandes et des composants identiques.
4. [x] **Security, Backoffice, Sca** — domaines à entités : entités, repositories, contrôleurs, abonnés et écouteurs, authentification ; `doctrine.yaml` (un mapping par domaine), `security.yaml`, `fixtures/`. Vérification : `make phpunit` vert ; `doctrine:schema:validate` OK ; `doctrine:migrations:diff` sans changement ; `make db-reset` passe.
5. [x] **Api et Shared, nettoyage** — `Api/` mis à la forme cible, `Shared/` créé ; anciens dossiers techniques supprimés avec leurs `.gitignore`. Vérification : `find src -maxdepth 1` ne liste que `Kernel.php` et les 9 domaines ; `make phpunit` et `make phpstan` verts.
6. [x] **Tests en miroir** — `tests/Unit/<Domaine>/…` et `tests/Functional/<Domaine>/…`, namespaces alignés ; les traits partagés (`LogsInAdmin`, `GeneratesCsrfToken`) restent à la racine de `tests/Functional/`. Vérification : `make phpunit` vert, même nombre de tests (161).
7. [x] **Documentation** — `CLAUDE.md` (Architecture, règle des enums, `make:entity` avec un FQCN de domaine), `forge/stack.md` (Découpage `src/`). Vérification : relecture ; aucune mention de `src/Entity/`, `src/Enum/Type/` ou `src/Controller/` comme emplacement de règle.
8. [x] **Vérification finale** — instantanés repris sur HEAD et comparés ; QA et E2E. Vérification : `diff` des trois instantanés vide ; `make php-cs-fix`, `make phpstan`, `make phpunit` et `npx playwright test` verts.

Il n'y a jamais de coexistence : chaque étape déplace entièrement ses domaines et met à jour tous leurs clients, la suite reste verte entre deux étapes.

## Critères de sortie

- [x] `src/` ne contient que `Kernel.php` et les dossiers `AccountOpening/`, `Api/`, `Backoffice/`, `Bank/`, `Card/`, `Sca/`, `Search/`, `Security/` et `Shared/`.
- [x] Les instantanés de routes, de composants Twig, de commandes et de mapping sont identiques avant et après.
- [x] `doctrine:migrations:diff` ne génère aucune migration ; `doctrine:schema:validate` est OK.
- [x] Les tests sont rangés en miroir de `src/`, avec le même nombre de tests avant et après la mise en miroir.
- [x] `CLAUDE.md` et `forge/stack.md` décrivent la forme par domaine.
- [x] Caractérisation verte avant et après.
- [x] Suite de tests du projet verte, sans régression (`make phpunit`, `npx playwright test`), PHPStan et CS-Fixer verts.

## Risques et mitigations

| Risque | Probabilité | Mitigation |
|---|---|---|
| Un composant Live change de nom (URL `/_components/…`, template introuvable) | moyenne | Namespace de chaque domaine déclaré dans `twig_component.yaml` ; instantané `debug:twig-component` ; test `TransactionSearchComponentTest` et `OnboardingFlowTest`. |
| Sessions ouvertes invalidées (FQCN de `User` et `Admin` sérialisés) | élevée | Risque accepté (POC) : une reconnexion. Signalé dans le compte rendu d'implémentation. |
| Un FQCN cité en YAML (sécurité, API Platform, services) reste sur l'ancien namespace | moyenne | `cache:clear` échoue ou un test fonctionnel tombe à l'étape concernée ; `grep -rn 'App\\\\' config` relu à chaque étape. |
| Doctrine ne trouve plus une entité, ou propose une migration | faible | `doctrine:schema:validate` et `doctrine:migrations:diff` à l'étape 4 ; instantané `doctrine:mapping:info`. |
| Cache de conteneur ou de métadonnées périmé qui masque une erreur | faible | `cache:clear` avant chaque vérification. |

## Questions ouvertes

- **Simulateur `FakeTreezor/` dans Sca** : il simule l'API d'un tiers (story 002). Options : (a) le garder comme sous-dossier nommé `Sca/FakeTreezor/`, (b) le répartir dans `Sca/Model/` et `Sca/Service/`. Recommandé : (a), parce que le simulateur reste isolé et facile à retirer le jour où le vrai SDK arrive.
- **Configuration native dans Shared** : `AppNativeConfiguration` n'est ni un service métier ni un contrôleur. Options : (a) `Shared/Native/`, (b) `Shared/Service/`. Recommandé : (a), parce que le nom du dossier dit l'intégration (Hotwire Native) qu'il porte.

## Écarts d'implémentation

- **Caractérisation de `TransactionSearch`** : le test connecte la fixture client (`actingAs`), parce que le composant est réservé à `ROLE_USER`. Le test capture ce comportement tel quel (vu vert sur `07c3a7a`, 161 tests).
- **Instantané des routes** : la clé `_api_resource_class` est retirée en plus de `_controller` avant comparaison, parce qu'elle contient le FQCN de la ressource API Platform, qui change par construction. Les 68 routes (nom, chemin, méthodes, hôte, conditions) sont identiques.
- **Instantané du schéma** : comparé trié. L'ordre des `CREATE TABLE` suit désormais l'ordre de chargement des trois mappings Doctrine ; les instructions sont identiques, et `doctrine:migrations:diff` répond « No changes detected ».
- **Outil de déplacement** : un script hors dépôt (scratchpad) fait `git mv`, la réécriture des namespaces et des FQCN (PHP et YAML), puis ajoute les `use` devenus nécessaires entre classes d'un même ancien namespace ; CS-Fixer trie et élague les imports. L'historique git des fichiers est conservé (renommages détectés).
- **Questions ouvertes appliquées selon la recommandation** : `Sca/FakeTreezor/` gardé comme sous-dossier nommé ; `AppNativeConfiguration` dans `Shared/Native/`.
- **Tests fonctionnels** : `AccountTransactionsControllerTest` passe de `Functional/Api/` à `Functional/Bank/` (il teste un contrôleur de Bank, pas l'API Platform) ; `CardLockTest` reste dans `Functional/Bank/` (il teste l'écran `/cartes` de `BankController`). Le helper `JwsSigner` reste à la racine de `tests/Unit/Sca/`, parce qu'il sert des tests unitaires et fonctionnels.
- **Base de test** : après `make db-reset` (étape 4), migrations et fixtures rejouées en `--env=test` (leçon déjà connue, story 004).
- **Sessions** : non constatées à la main ; les sessions ouvertes avant le rangement sont invalidées (FQCN de `User` et `Admin`), risque accepté au plan.
- **`Api/` réparti dans les domaines (au lieu d'un domaine `Api/`)** : le plan faisait de `Api/` un domaine, alors que c'est un entrant au même titre que les contrôleurs. Garder `Api/` à la racine laissait le métier des cartes servi par `Card/` côté web et par `Api/State/` côté API, c'est-à-dire l'éparpillement que la story supprime. Décidé avec l'utilisateur après l'étape 8 : providers et processors dans `src/<Domaine>/Api/` (`Bank`, `Card`, `AccountOpening`), `ApiHostSubscriber` dans `Shared/EventSubscriber/` (cloisonnement d'hôte transverse). `src/` compte donc 8 domaines et non 9 ; le critère de sortie sur la liste des dossiers se lit sans `Api/`. `CLAUDE.md` pose la règle « un entrant vit dans le domaine qu'il sert ».
- **`ClientApiTest` découpé par domaine** : pour garder les tests en miroir sans dossier `Functional/Api/`, ses 16 tests sont répartis sans changement d'assertion dans `Bank/AccountApiTest`, `Card/CardApiTest`, `AccountOpening/AccountApplicationApiTest` et `Shared/ApiHostTest` ; le helper `api()` devient le trait `tests/Functional/CallsClientApi.php`. Toujours 161 tests et 3 837 assertions.
