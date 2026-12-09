# Plan technique — POC API Platform : un même code métier servi par le front, le backoffice et une API

> **But** : figer le comment d'une API REST (API Platform) sur `api.nevertime.wip`, et d'un code métier extrait des contrôleurs puis appelé à l'identique par les trois entrants : front client, backoffice, API.
> **Story** : `forge/story/006-t-poc-api-platform-metier-partage/`
> **Amont** : aucun
> **Statut** : livrée

## Motivation

Aujourd'hui, nevertime a deux entrants, le front client et le backoffice (story 004). Les **données** sont partagées : `DemoBankProvider` et `DemoBackofficeProvider`, en mémoire. Les **règles** ne le sont pas, elles sont écrites dans les contrôleurs :

- `Admin\CardController::status()` décide quels statuts de carte sont acceptés ;
- `Admin\ApplicationController::decide()` décide quelles décisions de dossier sont valides ;
- le parcours d'ouverture de compte (`OnboardingFlow::submit()`) valide puis passe `completed = true` : aucun dossier n'est produit.

Mesuré sur `49b82f2` : 0 route API Platform (`debug:router | grep -c _api_`), et 0 service métier appelé par plus d'un entrant pour une **action**.

Ce POC prouve qu'un même code métier (modèles, règles, exceptions, validation) sert trois entrants. Chaque entrant n'est qu'un **adaptateur mince** qui traduit sa requête, appelle le service métier et traduit le résultat ou l'erreur dans son format : flash et redirection pour le web, JSON et code HTTP pour l'API.

**Pourquoi maintenant** : c'est l'argument suivant après le backoffice (004). Il répond à l'objection « une API, c'est une seconde implémentation du métier ».

## Approche retenue

### Code métier partagé (extrait des contrôleurs et de `src/Backoffice/`)

Deux cas d'usage, **tout en mémoire** : comme en 004, une action renvoie le nouvel état mais ne le conserve pas. Une carte bloquée via l'API redevient donc active à la requête suivante. La preuve porte sur le partage du code, pas sur la persistance.

**1. Cartes — `src/Card/`**

| Classe | Rôle | Origine |
|---|---|---|
| `Card` | Modèle readonly (id, client, produit, 4 derniers chiffres, statut…) | déplacé depuis `Backoffice\BackofficeCard` |
| `CardCatalog` | `cards()`, `card(id)`, `cardsOf(customerId)` | extrait de `DemoBackofficeProvider` |
| `CardManager` | `block(Card): Card`, `unblock(Card): Card` → nouvelle instance au nouveau statut | nouveau |
| `Exception\CardStatusUnchangedException` | Règle : bloquer une carte déjà bloquée (ou débloquer une carte active) est refusé | nouveau |

**2. Dossiers d'ouverture — `src/AccountOpening/`**

| Classe | Rôle | Origine |
|---|---|---|
| `AccountApplication` | Modèle readonly | déplacé depuis `Backoffice\AccountApplication` |
| `AccountApplicationCatalog` | `applications()`, `application(reference)` | extrait de `DemoBackofficeProvider` |
| `AccountOpeningManager::submit(OnboardingData)` | Crée un dossier `Pending` : référence suivante (`OUV-2026-0419`), offre résolue via `OfferCatalog`, KYC = pièce déposée, score de risque factice et déterministe | nouveau |
| `AccountOpeningManager::decide(AccountApplication, ApplicationStatus)` | Règles : seul un dossier `Pending` se décide ; la décision est `Approved` ou `Rejected` ; **pas de validation si le KYC est incomplet** | extrait de `ApplicationController` + règle KYC nouvelle |
| `Exception\…` | `ApplicationAlreadyDecidedException`, `InvalidDecisionException`, `KycIncompleteException`, `UnknownOfferException` | nouveau |

La **validation d'entrée** est elle aussi partagée : l'API reçoit le même DTO `OnboardingData` que le formulaire du parcours, validé avec les mêmes contraintes (groupes `etape1` à `etape4`).

`DemoBackofficeProvider` garde les clients, l'audit et les KPI. Il lit les cartes et les dossiers via les deux catalogues.

### Les trois entrants

| Cas | Front client (`nevertime.wip`) | Backoffice (`admin.nevertime.wip`) | API (`api.nevertime.wip`) |
|---|---|---|---|
| Lire les cartes | `/cartes` lit la carte principale via `CardCatalog::cardsOf()` (au lieu du `4821` codé en dur) | listes et fiche client via `CardCatalog` | `GET /v1/cards`, `GET /v1/cards/{id}` (cartes du client seulement) |
| Bloquer / débloquer | **nouveau** bouton « Bloquer ma carte » sur `/cartes` → `CardManager` | bouton existant → `CardManager` | `POST /v1/cards/{id}/block`, `POST /v1/cards/{id}/unblock` |
| Déposer un dossier | fin du parcours `/ouverture-de-compte` → `AccountOpeningManager::submit()`, la référence s'affiche à l'écran final | — | `POST /v1/account-applications` (corps = `OnboardingData`) |
| Décider d'un dossier | — | bouton existant → `AccountOpeningManager::decide()` | — (une API client ne décide pas) |
| Lire les comptes | existant (`DemoBankProvider`) | existant | `GET /v1/accounts`, `GET /v1/accounts/{id}` (avec transactions) |

Traduction des exceptions métier :

- **web** (front et backoffice) : `try/catch` → flash d'erreur + redirection ;
- **API** : `exception_to_status` d'API Platform → **409** pour une transition refusée (carte déjà bloquée, dossier déjà décidé), **422** pour une validation d'entrée.

### API Platform

- Dépendance : `api-platform/symfony` **^5.0** (5.0.13 stable, compatible Symfony 8). Pas d'`api-pack` : pas de Doctrine ni de CORS, inutiles ici.
- **Hôte dédié** sur le modèle de 004 : paramètre `app.api_host` (`api.nevertime.wip`, `api.localhost` sous `when@test`), domaine `api.nevertime` dans `.symfony.local.yaml`. Les routes API Platform portent `host: '%app.api_host%'` et le préfixe `/v1`, ce qui évite toute collision avec `/api/comptes/{id}/transactions` (POC React) sur l'hôte client.
- **Le métier ne connaît pas l'API** : les ressources sont déclarées en YAML (`config/api_platform/resources.yaml`) sur les modèles métier existants (`Account`, `Card`, `AccountApplication`), sans attribut `#[ApiResource]` dans `src/Card/` ni dans `src/AccountOpening/`. Des providers et processors (`src/Api/State/`) jouent le rôle des contrôleurs : ils appellent les catalogues et managers, rien d'autre.
- Formats : JSON-LD (défaut) et `application/json`. Swagger UI sur `/v1/docs`, publique, avec un bouton « Authorize » Bearer.
- **Sécurité** : firewall `api` (`host: ^%app.api_host%$`, `stateless`, provider `app_user_provider`) placé avant `main`, avec `access_token` et un `ApiTokenHandler`. Le jeton de démo et l'utilisateur qu'il authentifie viennent de l'environnement (`API_DEMO_TOKEN`, `API_DEMO_USER=admin@example.com`). `access_control` : `/v1/docs` public, le reste en `ROLE_USER`. La propriété des cartes est vérifiée dans le provider : la carte d'un autre client → 404.
- **Cloisonnement** : un subscriber `ApiHostSubscriber` répond 404 sur l'hôte API pour toute route dont le nom ne commence pas par `_` (les routes API Platform sont `_api_…`). Le front n'est donc pas servi sur `api.nevertime.wip`.

**Impact sur les clients existants** :

- Front : `/cartes` affiche la carte issue du catalogue (mêmes valeurs qu'aujourd'hui : Visa Premier `4821`, `09/28`), plus un bouton. L'écran final de l'onboarding affiche une référence de dossier.
- Backoffice : comportement identique, sauf la nouvelle règle KYC. Valider le dossier `OUV-2026-0416` (Clara Petit, KYC incomplet) affiche désormais une erreur au lieu d'un succès.
- `/api/comptes/{id}/transactions` (React) : inchangé.

### Alternatives écartées

| Alternative | Pourquoi écartée |
|---|---|
| `#[ApiResource]` sur les modèles métier | Plus court, mais le métier porte alors la connaissance de l'API. Le POC veut montrer l'inverse. |
| DTO de ressource API dédiés + ObjectMapper | Double chaque modèle pour un gain nul tant que la forme JSON suit le modèle. |
| API sous `/api/v1` sur l'hôte client, session | Non retenu (choix du cadrage) : moins représentatif d'une API consommée hors navigateur. |
| Persistance Doctrine des cartes | Non retenu (choix du cadrage) : tout reste en mémoire. |
| `http_basic` stateless | Zéro code, mais pas représentatif (identifiants envoyés à chaque appel). Le Bearer a été retenu au cadrage. |
| Laisser les modèles dans `src/Backoffice/` | Le front et l'API dépendraient d'un espace de noms « Backoffice » : le contraire de ce qu'on veut montrer. |

## Modèle de données

Aucune entité, aucune migration. Les modèles déplacés gardent leurs propriétés ; seul `BackofficeCard` est renommé `Card`.

## Périmètre

- `composer.json` / `symfony.lock` : `api-platform/symfony` ; recette Flex (`config/packages/api_platform.yaml`, `config/routes/api_platform.yaml`) adaptée : hôte et préfixe `/v1`.
- `.symfony.local.yaml`, `config/services.yaml` : domaine `api.nevertime`, paramètre `app.api_host` (+ `when@test`).
- `.env` : `API_DEMO_TOKEN`, `API_DEMO_USER`.
- `config/packages/security.yaml` : firewall `api` et règles `access_control` en tête, filtrées par hôte.
- `config/api_platform/resources.yaml` : ressources et opérations.
- `src/Card/`, `src/AccountOpening/` : modèles déplacés, catalogues, managers, exceptions.
- `src/Backoffice/DemoBackofficeProvider.php` : délègue cartes et dossiers aux catalogues.
- `src/Api/State/` : providers et processors.
- `src/Security/ApiTokenHandler.php`, `src/EventSubscriber/ApiHostSubscriber.php`.
- Contrôleurs : `Admin\CardController`, `Admin\ApplicationController`, `BankController` (action « bloquer ma carte ») ; `OnboardingFlow::submit()`.
- Templates : `bank/cards.html.twig`, écran final de `components/OnboardingFlow.html.twig`, et les templates admin qui référencent `BackofficeCard` ou `AccountApplication` (les propriétés ne changent pas).
- `forge/stack.md` : ligne API Platform. `CLAUDE.md` : jeton d'API de démo dans « Identifiants de test ».

## Hors scope

- Persistance de l'état (carte bloquée, dossier créé ou décidé) et effet croisé visible d'un entrant à l'autre.
- Décision de dossier par l'API, API backoffice (jeton admin), écriture d'autres ressources.
- Vraie gestion des jetons (émission, révocation, OAuth/OIDC, JWT) : un jeton de démo suffit.
- Pagination, filtres, GraphQL, CORS, rate limiting, versionnement au-delà du préfixe `/v1`.
- Bouton « bloquer » dans les apps natives au-delà de ce que la WebView affiche déjà de `/cartes`.

## Métriques (baseline → cible)

| Métrique | Baseline | Cible | Méthode |
|---|---|---|---|
| Routes API Platform | 0 (`49b82f2`) | ≥ 7, toutes avec l'hôte `%app.api_host%` | `symfony console debug:router \| grep _api_` |
| Firewalls | `dev`, `admin`, `main` (`49b82f2`) | `dev`, `admin`, `api`, `main` | `symfony console debug:firewall` |
| Appelants de `CardManager` | sans objet (`49b82f2`) | 3 : `BankController`, `Admin\CardController`, processor API | `grep -rl CardManager src/Controller src/Api` |
| Appelants de `AccountOpeningManager` | sans objet (`49b82f2`) | 3 : `OnboardingFlow`, `Admin\ApplicationController`, processor API | `grep -rl AccountOpeningManager src/Twig src/Controller src/Api` |
| Règles de statut ou de décision dans les contrôleurs | 2 (`CardController:43`, `ApplicationController:41`) | 0 | relecture du diff |
| API sans jeton / avec jeton | domaine inconnu du proxy (`49b82f2`) | 401 / 200 | `curl -sk --proxy http://127.0.0.1:7080 https://api.nevertime.wip/v1/cards` avec et sans `-H 'Authorization: Bearer …'` |

## Retour arrière

`git revert` + `composer install`.

## Stratégie de test

| Code | Type | Ce qu'on vérifie |
|---|---|---|
| `CardManager` | unit | bloquer une carte active → statut `Blocked` ; débloquer une carte bloquée → `Active` ; transition inchangée → `CardStatusUnchangedException`. |
| `AccountOpeningManager` | unit | `submit` → dossier `Pending`, référence suivante, offre résolue, KYC repris ; offre inconnue → exception ; `decide` sur un dossier non `Pending`, avec la décision `Pending`, ou validation avec KYC incomplet → exception dédiée. |
| Catalogues | unit | les tests existants de `DemoBackofficeProviderTest` restent verts (déplacés si besoin). |
| Backoffice | functional | tests existants verts ; nouvelle règle : valider `OUV-2026-0416` → flash d'erreur. |
| Front `/cartes` | functional | la carte s'affiche depuis le catalogue ; bloquer → redirection + flash ; carte d'un autre client → 404 ; CSRF invalide → refus. |
| Onboarding | functional / E2E | l'écran final affiche une référence `OUV-2026-…` (E2E `onboarding.spec.ts` complété). |
| API | functional (`ApiTestCase`) | sans jeton → 401 ; mauvais jeton → 401 ; `GET` comptes et cartes → 200 (JSON-LD) ; carte d'un autre client → 404 ; `block` → 200 + statut `blocked` ; `block` d'une carte bloquée → 409 ; `POST` dossier valide → 201 + `Pending` ; dossier invalide → 422 avec les messages des contraintes d'`OnboardingData` ; `/v1/docs` → 200 sans jeton. |
| Cloisonnement | functional | route front sur l'hôte API → 404 ; routes API absentes de l'hôte client. |

**Hors scope tests** : rendu de Swagger UI (vérification à l'œil).

## Ordre d'exécution

1. [x] **Extraction du métier** — `src/Card/` et `src/AccountOpening/` (modèles déplacés, catalogues, managers, exceptions), `DemoBackofficeProvider` qui délègue, tests unitaires. Vérification : `make test` vert, PHPStan level 9.
2. [x] **Backoffice branché sur le métier** — `Admin\CardController` et `Admin\ApplicationController` appellent les managers et traduisent les exceptions en flash. Vérification : tests fonctionnels admin verts, nouveau test KYC.
3. [x] **Front branché sur le métier** — `/cartes` lit le catalogue et propose « Bloquer ma carte » (POST + CSRF + PRG) ; `OnboardingFlow::submit()` appelle `submit()` et l'écran final affiche la référence. Vérification : tests fonctionnels et E2E front verts.
4. [x] **Installation d'API Platform et hôte API** — dépendance, recette, hôte, domaine proxy, firewall `api`, `ApiTokenHandler`, `ApiHostSubscriber`. Vérification : `debug:firewall`, `/v1/docs` → 200, tests 401 et cloisonnement.
5. [x] **Ressources et opérations** — YAML, providers et processors, `exception_to_status`, tests `ApiTestCase`. Vérification : `make test` vert ; métriques `debug:router` et `grep`.
6. [x] **Validation réelle** — `curl` via le proxy sur `api.nevertime.wip` (401 / 200 / 409 / 201 / 422) ; Swagger UI dans un navigateur ; parcours front et backoffice inchangés hors nouveautés. Vérification : métriques remesurées et consignées.

## Critères de sortie

- [x] `debug:firewall` liste `dev`, `admin`, `api`, `main` ; les routes `_api_` sont contraintes à `%app.api_host%` et préfixées `/v1`.
- [x] `CardManager` et `AccountOpeningManager` ont chacun trois appelants (un par entrant), et aucune règle de statut ou de décision ne reste dans un contrôleur.
- [x] La même tentative refusée (bloquer une carte déjà bloquée) donne un flash d'erreur sur le web et un 409 sur l'API.
- [x] Un dossier invalide renvoie sur l'API les mêmes messages que le formulaire d'onboarding.
- [ ] `make quality` vert (CS-Fixer, PHPStan level 9, build) — partiel, voir Écarts.
- [x] Suite de tests verte, sans régression (`make test`, `make test-e2e`).

## Risques et mitigations

| Risque | Probabilité | Mitigation |
|---|---|---|
| API Platform 5 sur PHP 8.5 / Symfony 8.2 : incompatibilité ou dépréciations | faible | Vérifié à l'installation (étape 4) ; repli sur la dernière 4.x si besoin. |
| Sérialisation des modèles readonly (enums, dates, `Account::$transactions` sans identifiant) | moyenne | `Transaction` reste une valeur imbriquée, pas une ressource ; vérifié par les tests `ApiTestCase`. |
| Désérialisation de `OnboardingData` (enum `Civility`, `DateTimeImmutable`) depuis le JSON | moyenne | Test 201/422 dédié dès l'étape 5. |
| La recette Flex ajoute des routes `/api` sans hôte, en collision avec le POC React | élevée sans mitigation | Route `api_platform` réécrite avec `host` + `prefix: /v1` ; test de non-régression React existant. |
| Firewall `api` ou règles d'accès mal ordonnés qui ouvrent ou ferment le front | moyenne | Firewall et règles filtrés par hôte, placés avant `main` ; tests existants comme filet. |
| La nouvelle règle KYC surprend en démo backoffice | faible | Annoncée ici ; message d'erreur explicite. |

## Questions ouvertes

Tranchées au lancement de l'implémentation : les trois recommandations sont retenues (règle KYC, jeton exigé sur le dépôt, bouton de verrouillage sur le front).

- **Règle KYC dans `decide()`** : c'est une règle nouvelle, qui change un comportement existant du backoffice. Options : (a) l'ajouter, (b) ne pas l'ajouter et se limiter aux règles extraites telles quelles. Recommandé : (a), parce qu'elle donne une règle métier visible et testable sur les dossiers, en plus de la simple validation de la décision.
- **`POST /v1/account-applications` sous jeton** : sur le front, l'onboarding est public. Options : (a) l'API exige le jeton comme les autres opérations, (b) l'opération est publique comme sur le web. Recommandé : (a), pour une seule règle d'accès sur l'hôte API.
- **Bouton « Bloquer ma carte » dans le front** : c'est un nouvel élément d'UI, nécessaire pour que le front appelle `CardManager`. Recommandé : un bouton sous la carte, sur le modèle du backoffice ; puisque rien n'est persisté, seul le flash confirme.

## Écarts d'implémentation

- **Bouton front** : la ligne factice « Verrouiller la carte » des réglages de `/cartes` est devenue le vrai formulaire (POST + CSRF + PRG), plutôt qu'un bouton supplémentaire qui aurait fait doublon. Comme rien n'est persisté, l'interrupteur revient sur « déverrouillé » après le flash « Votre carte est verrouillée. ».
- **Catalogues** : `DemoBackofficeProvider` ne délègue pas aux catalogues ; il perd `cards()`, `card()`, `cardsOf()`, `applications()` et `application()`, et les contrôleurs admin injectent directement `CardCatalog` et `AccountApplicationCatalog`. Il ne les lit plus que pour les KPI.
- **Tests API** : `ApiTestCase` vit en v5 dans le paquet séparé `api-platform/test` (ajouté en `require-dev`) ; la classe `ApiPlatform\Symfony\Bundle\Test\ApiTestCase` est dépréciée.
- **Recette Flex** : le support Doctrine est désactivé (`doctrine.enabled: false`), sinon `cache:clear` échoue (pas d'`api-platform/doctrine-orm`). `exception_to_status` reprend les deux valeurs par défaut d'API Platform, que la clé remplace. `symfony/uid` est arrivé en dépendance.
- **Noms d'opérations** : `_api_card_block` et `_api_card_unblock`, préfixés `_api_` pour passer le cloisonnement d'`ApiHostSubscriber` (les noms d'opération deviennent des noms de route).
- **`throwOnNotFound: true`** sur block et unblock : sans lui, un `POST` sur la carte d'un autre client passe `null` au processor (500) au lieu de répondre 404.
- **Chemins en kebab-case** (`path_segment_name_generator: …dash`) : sinon l'IRI du dossier créé est `/v1/account_applications/…` alors que le POST est sur `/v1/account-applications`.
- **Hôte client** : `/v1/cards` y répond 404 (aucune route), et non une redirection vers le login.
- **Helper CSRF** : `csrfToken()` est sorti de `BackofficeScreensTest` dans le trait `tests/Functional/GeneratesCsrfToken.php`, réutilisé par `CardLockTest` pour tester la propriété de la carte (404) avec un jeton valide.
- **`config/reference.php` et `config/schema.json`** : régénérés par Symfony avec la référence de configuration d'API Platform.
- **Jeton d'API (review)** : `API_DEMO_TOKEN` est vide dans `.env`, ce qui ferme l'API par défaut ; la valeur de démo vit dans `.env.dev` et `.env.test`, au lieu de `.env` prévu au Périmètre. `API_DEMO_USER` reste dans `.env`.
- **Règle de propriété (review)** : `CardCatalog::cardOf()` porte la règle « carte du client », appelée par `BankController` et `CardProvider`, au lieu d'un filtre réécrit dans chacun.
- **`make quality`** : `asset-map:compile` n'a pas été lancé (il écrit dans `public/assets` et fige les assets en dev, comme en 004). CS-Fixer, PHPStan, `tailwind:build --minify` et `react:build` sont verts.
- **Proxy** : `symfony proxy:domain:attach api.nevertime` lancé à la main ; le domaine viendra de `.symfony.local.yaml` au prochain `symfony serve`.

## Métriques mesurées (working tree, 2026-12-09)

| Métrique | Mesure |
|---|---|
| Routes sur `api.nevertime.wip` | 18, dont 7 opérations métier (`_api_/accounts…`, `_api_/cards…`, `_api_card_block`, `_api_card_unblock`, `_api_/account-applications_post`) |
| Firewalls | `dev`, `admin`, `api`, `main` |
| Appelants de `CardManager` | `BankController`, `Admin\CardController`, `Api\State\CardStatusProcessor` |
| Appelants de `AccountOpeningManager` | `Twig\Components\OnboardingFlow`, `Admin\ApplicationController`, `Api\State\AccountApplicationProcessor` |
| `curl` via le proxy | sans jeton 401 ; `GET /v1/cards` 200 ; block 200 ; unblock d'une carte active 409 ; dossier valide 201 ; dossier invalide 422 ; `/v1/docs` 200 ; `/profil` sur l'hôte API 404 ; logins client et admin 200 |
| Tests | PHPUnit 155/155, Playwright 13/13 |
