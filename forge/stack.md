# Stack technique — nevertime

> Dernière mise à jour : 2026-12-07 — cartographie factuelle de la stack. Chaque entrée est prouvée par un fichier du dépôt (source entre parenthèses) ou marquée _non renseigné_.

## Vue d'ensemble

Template Symfony 8 **mobile-first** : un monolithe full-stack Symfony rendu en HTML/Hotwire, packagé en applications natives iOS et Android via **Hotwire Native** (la WebView affiche l'app Symfony). Backend PHP 8.5, frontend sans bundler (AssetMapper + Tailwind 4), données en SQLite (zéro infra). C'est un squelette de démarrage : la cible d'hébergement de production et la distribution mobile ne sont pas encore définies.

| Couche | Techno principale |
|---|---|
| Langage(s) | PHP 8.5, Kotlin (JVM 11), Swift, TypeScript (config Playwright) |
| Backend | Symfony 8.2 |
| Frontend | AssetMapper + Symfony UX (Stimulus, Turbo, React) + Tailwind CSS 4 |
| Mobile | Hotwire Native iOS 1.3.1 / Android 1.4.1 |
| Données | SQLite + Meilisearch (recherche) |
| Ops | Symfony CLI (local), Docker (Mailpit + Meilisearch, dev uniquement) |
| DevOps | Aucune CI (validation locale) |

## Langages & runtimes

- **PHP** `>=8.5`, épinglé `8.5` — source : `composer.json`, `.php-version`, `php.ini`
- **Node.js** `26+` requis — source : `README.md`
- **Kotlin / JVM** — `sourceCompatibility`/`targetCompatibility` Java 11 — source : `android/app/build.gradle.kts`
- **Swift** (app iOS Xcode) — source : `ios/nevertime.xcodeproj/project.pbxproj`
- **TypeScript** — uniquement pour la config de tests Playwright (`playwright.config.ts`) ; pas de TypeScript applicatif (AssetMapper sert du JS natif).

## Backend

- **Framework** : Symfony `8.2.*` full-stack (`framework-bundle`) — source : `composer.json`
- **ORM / données** : Doctrine ORM `^3.8` + DoctrineBundle `^3.4.2` + migrations `^4.0.1` — source : `composer.json`, `migrations/`
- **Libs structurantes** : Symfony Messenger (transport Doctrine), Security, Mailer, Serializer, Validator, Form, Translation, Notifier, HTTP Client, Expression Language — source : `composer.json`
- **API** : API Platform `^5.0` (`api-platform/symfony`, tests `api-platform/test`) sur l'hôte dédié `api.nevertime.wip`, préfixe `/v1`, firewall `api` stateless à jeton Bearer de démo ; ressources déclarées en YAML (`config/api_platform/`) sur les modèles métier, providers/processors dans le dossier `Api/` de chaque domaine (`src/<Domaine>/Api/`) ; support Doctrine désactivé — source : `composer.json`, `config/packages/api_platform.yaml`, story 006
- **Architecture** : `Controller → Service/Manager → Repository → Entity` ; QueryBuilder confiné aux repositories, pas de logique métier dans controller/entity — source : `CLAUDE.md`, arborescence `src/`
- **Découpage `src/`** : par domaine métier (`AccountOpening/`, `Backoffice/`, `Bank/`, `Card/`, `Sca/`, `Search/`, `Security/`, `Shared/`), puis par rôle Symfony dans chaque domaine (`Controller/`, `Api/`, `Entity/`, `Repository/`, `Model/`, `Service/`, `Enum/`, `Exception/`, `Form/`, `Twig/Components/`…) ; seul `Kernel.php` à la racine. Un mapping Doctrine par domaine à entités (`Security`, `Backoffice`, `Sca`) ; tests en miroir — source : `src/`, `config/packages/doctrine.yaml`, story 007

## Frontend

- **Méthode d'assets** : Symfony AssetMapper + importmap — **pas de bundler JS** (ni Webpack ni Vite) — source : `importmap.php`, `composer.json` (`symfony/asset-mapper`)
- **CSS** : Tailwind CSS `^4.3.5` (binaire `v4.3.5`) via `symfonycasts/tailwind-bundle` `^1.0` — source : `package.json`, `composer.json`
- **UI kit** : Flowbite `4.0.2` (drawer, toasts, datepicker) + Symfony UX Toolkit + `tales-from-a-dev/twig-tailwind-extra` (variants `html_cva`, `tailwind_merge`) — source : `package.json`, `importmap.php`, `composer.json`
- **JS interactif** : Symfony UX — Stimulus `3.2.2`, Turbo `8.0.23` (préchargement au survol actif : `data-turbo-prefetch="false"` sur les liens GET à effet de bord), Live Component, Icons, ux-native — source : `importmap.php`, `composer.json`
- **Composants React** : `symfony/ux-react` 3.8, React `19.3.1` via importmap ; JSX de `assets/react/src/` compilé par Babel CLI (`babel.config.json`, `npm run react:build`, worker `react`) vers `assets/react/build/` (gitignoré) ; composants déclarés en `React.lazy()` dans `assets/react/components.js`, contrôleur UX React en `fetch: lazy` : ReactDOM et les composants ne sont chargés que sur les pages qui en montent un (cf. ADR-0005) — source : `composer.json`, `importmap.php`, `package.json`, `.symfony.local.yaml`
- **Bridge natif** : `@hotwired/hotwire-native-bridge` `1.2.2` (communication WebView ↔ couche native) — source : `importmap.php`
- **Design system** : « Paper » — tokens (couleurs, typographies Roboto/Montserrat/PT Mono) dans `assets/styles/app.css` — source : `DESIGN.md`, `forge/adr/0001-stack-front-paper-flowbite-ux-toolkit.md`

## Mobile (Hotwire Native)

App mobile-first : la WebView charge l'application Symfony ; la couche native fournit navigation, splash screen et passkeys.

- **iOS** : app Xcode `nevertime`, bundle `$(PRODUCT_BUNDLE_IDENTIFIER)`, Hotwire Native iOS `1.3.1` (SPM) — source : `ios/nevertime.xcodeproj/.../Package.resolved`, `ios/Info.plist`
- **Android** : app Gradle/Kotlin `net.technao.nevertime`, minSdk 28 / targetSdk 36 / compileSdk 37, Hotwire Android (`dev.hotwire:core` + `navigation-fragments`) `1.4.1`, AGP `9.5.3`, Gradle `9.9.3`, `androidx.webkit` `1.18.0` — source : `android/app/build.gradle.kts`, `android/gradle/libs.versions.toml`
- **WebAuthn / passkeys** : Associated Domains `webcredentials:nevertime.wip?mode=developer` (iOS), WebAuthn activé dans la WebView Android — source : `ios/nevertime/nevertime.entitlements`, historique git récent. Études de fiabilité et arbitrage bridge natif dans `forge/webauthn-*.md`.
- **Distribution** : _non renseigné_ — PoC en exécution locale uniquement (simulateur / device dev), pas de pipeline TestFlight ni Play Store (déclaratif utilisateur)

## Données & stockage

- **Base de données** : SQLite — dev `var/data.db`, test `var/data_test.db` — source : `.env`, `.env.test`, `.env.dev`
- **File / queue** : Symfony Messenger — transport Doctrine en dev (`doctrine://default`), `sync://` en test — source : `.env`, `.env.test`
- **Recherche** : Meilisearch `v1.59` (client `meilisearch/meilisearch-php` `^1.17`, index `transactions`, réindexation `make search-reindex`) — source : `compose.yaml`, `.env`, `src/Search/`
- **Cache / sessions / stockage objet** : _aucun service externe_

## Ops / Infrastructure

- **Serveur local** : Symfony CLI (proxy HTTPS `nevertime.wip`) + workers gérés (`messenger:consume async`, `tailwind:build --watch`, `docker compose`) — source : `.symfony.local.yaml`
- **Conteneurisation** : Docker **en dev uniquement** — Mailpit `v1.34.1` (SMTP `127.0.0.1:1033`, UI `127.0.0.1:8033`) et Meilisearch `v1.59` (`127.0.0.1:7703`, `MEILI_UPGRADE_DB` pour migrer un volume existant) — pas de Dockerfile applicatif — source : `compose.yaml`
- **Hébergement de production** : _non renseigné_ — template, cible non définie (déclaratif utilisateur)
- **CDN / reverse proxy** : _non renseigné_
- **Gestion des secrets** : `.env` / `.env.local` (`APP_SECRET`) ; mode prod via `make prod` (génère `APP_SECRET`, build minifié) — source : `Makefile`. Pas de gestionnaire de secrets externe.
- **Environnements** : `dev`, `test`, `prod` (bascule `make dev` / `make prod`) — source : `Makefile`, `.env.*`

## DevOps / CI-CD

- **Pipeline CI** : _aucune_ — choix assumé, la validation se fait en local (`make ci`, `make test-e2e`)
- **Tests** : PHPUnit `^13.1` (Unit + Functional), Playwright `1.65` (E2E, sélecteurs `data-test`, Chromium) — source : `composer.json`, `package.json`, `playwright.config.ts`, `phpunit.dist.xml`
- **Analyse statique / style** : PHPStan **level 9** (+ extensions doctrine, phpunit, symfony, strict-rules) ; PHP-CS-Fixer `^3.95` — source : `phpstan.dist.neon`, `.php-cs-fixer.dist.php`, `composer.json`
- **Hooks git / automatisation deps** : _aucun_ détecté (pas de Dependabot, pas de pre-commit) ; `composer bump-after-update` activé — source : `composer.json`
- **Déploiement** : _non renseigné_
- **Validation locale** : `make ci` (lint + tests unitaires) — source : `Makefile`

## Monitoring / observabilité

- **Erreurs** : _non renseigné_ (template ; déclaratif utilisateur)
- **Métriques / traces** : _non renseigné_
- **Logs** : Monolog (`symfony/monolog-bundle`) — logging applicatif Symfony, pas de centralisation externe — source : `composer.json`

## Outillage de développement local

- **Commandes QA / build** : tout passe par `make` et la CLI `symfony` (jamais `php` direct) — `make init`, `make start`, `make db-reset`, `make test`, `make test-e2e`, `make quality`, `make ci` — source : `Makefile`, `CLAUDE.md`
- **Services de dev** : Mailpit via Docker (`make start`) — UI sur `http://localhost:8033` — source : `compose.yaml`, `README.md`
- **Assistance IA** : Symfony AI Mate en CLI (`vendor/bin/mate tools:list` / `tools:call` : profiler, logs, container ; plus de serveur MCP depuis la 0.13) + MCP Playwright + MCP Chrome DevTools — source : `.mcp.json`, `mate/`, `AGENTS.md`

## Contraintes & dette de stack connues

- **Versions Symfony figées à `8.2.*`** : tout le socle Symfony est verrouillé sur la branche 8.2 (`extra.symfony.require`, `conflict: symfony/symfony`) — montées de version à piloter globalement — source : `composer.json`
- **PHP épinglé `8.5`** : version récente, à surveiller pour la compatibilité des dépendances — source : `.php-version`, `composer.json`
- **SQLite par conception** : adapté au template/dev ; un passage en production multi-process nécessitera un arbitrage SGBD (`/tech-plan` ou `/adr`) — source : `.env`
- **Mobile en PoC** : apps `nevertime` non packagées pour distribution ; bundle Android `net.technao.nevertime` à figer avant publication.
- **Dépendances AI Mate en `^0.15`** : libs `symfony/ai-*` en versions pré-stables (`require-dev`) — source : `composer.json`

## Changelog

- 2026-06-02 — Création — inventaire initial
- 2026-12-07 — Mise à jour des dépendances — Symfony 8.2, Turbo 8, tailwind-bundle 1.0, AI Mate 0.15 (CLI), Meilisearch v1.59, ports dev dédiés, mobile (AGP 9.5, Hotwire 1.3/1.4)
- 2026-12-07 — Suppression de la CI GitHub Actions — validation locale uniquement
- 2026-12-09 — Ajout d'API Platform 5 (story 006) — API client sur `api.nevertime.wip`, métier partagé `src/Card/` et `src/AccountOpening/`
- 2026-12-09 — Rangement de `src/` par domaines métier (story 007) — architecture Symfony conventionnelle dans chaque domaine, enums par domaine
