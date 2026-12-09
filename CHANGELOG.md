# Changelog

Toutes les modifications notables de ce projet sont documentées dans ce fichier.

Le format est basé sur [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/),
et ce projet adhère au [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.12.1] - 2026-12-09 — Code rangé par domaines

### 🔧 Technique
- **`src/` rangé par domaine métier** — AccountOpening, Backoffice, Bank, Card, Sca, Search, Security et Shared, avec dans chacun les dossiers Symfony habituels (contrôleurs, entités, repositories, modèles, services, enums, exceptions, formulaires, composants Twig). Seul `Kernel.php` reste à la racine.
- **Adaptateurs API Platform dans leur domaine** — providers et processors rangés dans le domaine qu'ils servent (`Bank`, `Card`, `AccountOpening`), le cloisonnement de l'hôte API dans `Shared`.
- **Aucun changement de comportement** — mêmes routes, mêmes composants, même schéma de base, aucune migration. Les sessions ouvertes avant la mise à jour sont invalidées : il faut se reconnecter une fois.
- **Configuration** — un mapping Doctrine par domaine à entités, un namespace de composants Twig par domaine.
- **Tests rangés en miroir de `src/`** et règles du projet mises à jour dans `CLAUDE.md` (domaines, enums par domaine, commandes Maker avec nom de classe complet).
- **Story 007** (plan, review, report) : 161 tests PHPUnit, 13 parcours E2E.

## [1.12.0] - 2026-12-09 — API client & métier partagé

### ✨ Fonctionnel
- **API client** — une API REST sur `api.nevertime.wip/v1` : lire ses comptes et ses cartes, bloquer ou débloquer une carte, déposer un dossier d'ouverture de compte. Accès par jeton, documentation interactive sur `/v1/docs`.
- **Verrouiller sa carte** — l'interrupteur de l'écran Cartes agit réellement et confirme par un message (rien n'est conservé).
- **Référence de dossier** — à la fin de l'ouverture de compte, la référence du dossier s'affiche.
- **Validation d'un dossier plus stricte** — le backoffice refuse de valider un dossier dont la vérification d'identité est incomplète.

### 🔧 Technique
- **Métier partagé par trois entrants** — `CardManager` et `AccountOpeningManager` portent les règles, appelées à l'identique par le front, le backoffice et l'API, avec des erreurs traduites en message (web) ou en 409/422 (API).
- **API Platform 5 déclarée en YAML**, sans attribut dans le code métier ; hôte dédié cloisonné et pare-feu à jeton, fermé tant qu'aucun jeton n'est configuré.
- **Story 006** (plan, review, report) et **tests** : 160 tests PHPUnit, 13 parcours E2E.

## [1.11.0] - 2026-12-09 — Navigation native iOS & Android

### ✨ Fonctionnel
- **Navigation native dans l'app** — barre d'onglets système (Comptes, Cartes, Profil), chaque onglet garde son historique ; barre de titre et retour système, accueil en plein écran ; tirer vers le bas pour rafraîchir.
- **Connexion et ouverture de compte en feuille** — la connexion s'ouvre par-dessus l'app et ne se ferme pas tant qu'on n'est pas connecté ; l'ouverture de compte se ferme sur l'accueil rechargé.
- **Une navigation commune** — Comptes, Cartes, Profil partout (desktop, navigateur mobile, app) ; WebAuthn, SCA et React passent dans une section « Labo » du Profil.
- **Android au même niveau qu'iOS** — barre de navigation inférieure, thème neutre clair et sombre.

### 🔧 Technique
- **Configuration de navigation partagée** — un seul jeu de règles servi par Symfony à iOS (`/config/ios_v1.json`) et Android (`/config/android_v1.json`).
- **Non connecté = 401 pour l'app** — redirection inchangée pour le navigateur ; `NativeAppEntryPoint` et `NativeAppLoginSuccessListener`.
- **Fermeture de feuille** — routes « historical location » de Symfony UX Native, ouvertes en accès public.
- **Chrome web conditionnel** — `ux_is_native()` masque ce que le système affiche déjà ; titres courts dans l'app.
- **Story 005** (pitch, plan, review, report, checklist native) et **tests** : 115 tests PHPUnit, 13 parcours E2E.
- **Validation iOS sur simulateur** reportée en dette (`report.md`).

## [1.10.0] - 2026-12-09 — Backoffice admin multi-usage

### ✨ Fonctionnel
- **Backoffice administrateur** — un espace réservé aux équipes sur `admin.nevertime.wip` : tableau de bord (KPI, dossiers à traiter, clients sous surveillance), clients avec recherche et fiche, cartes à bloquer ou débloquer, dossiers d'ouverture à valider ou refuser, journal d'audit. Les actions sont factices : elles affichent une confirmation sans rien modifier.
- **Compte administrateur distinct** — les administrateurs ont leur propre connexion, séparée de celle des clients (démo : `backoffice@example.com` / `password`). Un client ne peut pas entrer dans le backoffice, et inversement.
- **Réservé à l'ordinateur** — l'app mobile affiche « Disponible uniquement sur ordinateur » si elle ouvre le backoffice. Le thème est émeraude, pour le distinguer de l'app client.

### 🔧 Technique
- **Un second usage dans la même application Symfony** — domaine et routes dédiés (paramètre `app.admin_host`), firewall `admin`, entité `Admin` avec sa table et sa migration. Les routes admin passent avant celles du front, qui partagent `/` et `/login`.
- **Cloisonnement par hôte** — sur le domaine admin, une page du front répond 404 et les WebViews Hotwire Native reçoivent un 403.
- **Thème par tokens CSS** — surcharge de l'accent sous `[data-theme="admin"]`, sans modifier les composants Twig. `data-theme` est aussi posé sur `<body>`, parce que Turbo ne met pas à jour `<html>` après une soumission de formulaire.
- **Données factices** — `DemoBackofficeProvider` en mémoire, dans le style de `DemoBankProvider`.
- **Domaine local** — `admin.nevertime` ajouté dans `.symfony.local.yaml`. Il faut relancer `symfony serve` pour qu'il soit pris en compte.
- **Story 004** (plan, review, report) et **tests** : 33 tests fonctionnels et 7 unitaires, 3 parcours E2E Playwright.

## [1.9.0] - 2026-12-07 — Labo React & composants UX React

### ✨ Fonctionnel
- **Page « Labo React »** — un nouvel onglet React, visible sur le web et dans les apps iOS et Android, affiche les opérations du compte courant avec leurs dates en français, un état de chargement, un message d'erreur et un bouton « Recharger ».

### 🔧 Technique
- **Composants React via Symfony UX React** — les composants s'écrivent en JSX dans `assets/react/src/`, compilés par Babel vers `assets/react/build/`. React, ReactDOM et `date-fns` passent par l'importmap. Aucun bundler n'est ajouté.
- **Chargement à la demande** — une page sans composant ne charge que le cœur de React (≈ 3,7 ko gzip). ReactDOM et le composant arrivent au montage. Chaque nouveau composant se déclare dans `assets/react/components.js`.
- **API JSON** `GET /api/comptes/{id}/transactions`, protégée par la session. Le composant envoie `X-Requested-With` pour qu'un appel sans session ne devienne pas la page de retour après login.
- **Build** : `npm run react:build` est intégré à `make install`, `make build` et `make prod`, avec un worker `react` en dev. Sans le JS compilé, toutes les pages répondent 500.
- **ADR-0005** (statut `proposed`) et story 003 : choix d'UX React + Babel CLI sans bundler, avec les limites constatées.
- **Tests** : 5 tests fonctionnels (API, page, contrat XHR), 3 tests E2E Playwright, trait `LogsInAdmin` pour mutualiser le login.

## [1.8.0] - 2026-12-07 — Labo SCA & bridge natif Treezor

### ✨ Fonctionnel
- **Page « Labo SCA »** — un nouvel onglet SCA, visible dans les apps iOS et Android, permet d'activer un wallet, de signer un virement factice, de changer le PIN et de supprimer le wallet. Hors de l'app mobile, la page indique qu'elle n'y est pas disponible.
- **PIN et récapitulatif natifs** — le virement s'affiche dans un écran de l'app (montant, bénéficiaire, IBAN, libellé), puis se valide par PIN à 6 chiffres ou par biométrie. Le PIN ne passe jamais par la page web.
- **Verrouillage du wallet** — après 3 PIN erronés, le wallet est verrouillé et doit être supprimé puis réactivé.

### 🔧 Technique
- **Bridge component `sca`** (Swift et Kotlin) entre la page web et un faux SDK SCA qui signe en ES256 ; l'interface `ScaSdk` pourra accueillir le vrai SDK Treezor.
- **Faux « Treezor » côté Symfony** : entité `ScaWallet` avec sa migration, activation par code à usage unique valable 20 minutes, vérification de la signature et du contenu signé. L'endpoint d'activation est public (sans session).
- **ADR-0004** (statut `proposed`) et story 002 : choix du SDK mobile Treezor via bridge Hotwire Native, avec diagramme d'interactions.
- **Tests** : 18 tests unitaires et 7 fonctionnels sur le flux SCA ; dépendance Android `androidx.biometric` ajoutée.

## [1.7.1] - 2026-12-07 — Renommage du projet en Nevertime

### ✨ Fonctionnel
- **Nouveau nom** — le projet s'appelle désormais Nevertime. Le site local passe sur `nevertime.wip`, et la page de démo des passkeys s'appelle « Nevertime Demo ».
- **Apps mobiles** — les apps Android et iOS portent l'identifiant `net.technao.nevertime`. Il faut les réinstaller et recréer les passkeys.

### 🔧 Technique
- **Dépôt GitHub** renommé en `nevertime`, avec les liens du CHANGELOG mis à jour.
- **Projets Android et iOS** renommés (package, application, thèmes, projet Xcode, scheme, entitlements).
- **Routes `.well-known`** alignées sur les nouveaux identifiants des apps.
- **Documentation** (stack, vision, ADR 0002 et 0003) mise à jour.

## [1.7.0] - 2026-12-07 — Démo bancaire, recherche & clients mobiles

### ✨ Fonctionnel
- **Démo bancaire Nevertime Solutions** — opérations consultables avec recherche et filtres en direct.
- **Recherche Meilisearch** — les transactions sont indexées et filtrables par type.
- **Onboarding bancaire** — démo d'ouverture de compte en 4 étapes.
- **Passkeys (WebAuthn)** — page de démo, utilisable aussi dans l'app Android.
- **Apps mobiles Hotwire Native** — clients Android et iOS, écrans web affichés en plein écran.
- **Transitions de page** — activées, et désactivées si l'animation réduite est demandée.
- **Préchargement des liens** — les liens à effet de bord ne sont plus préchargés.
- **Montant nul** — un montant à zéro n'est plus compté comme un crédit.
- **Interface mobile** — espacements resserrés.

### 🔧 Technique
- **Outillage AI Mate** — passé en CLI (0.15).
- **Docker** — Meilisearch et Mailpit montés, ports de dev dédiés.
- **Dépendances** — PHP, JS, Android et iOS mises à jour.
- **Atelier de docs** — migré de `docs/` vers `forge/`.
- **Commandes Makefile** — bascule prod/dev, `tailwind:build` ajouté à `install`.
- **CI GitHub Actions** — workflow supprimé.
- **Tests** — bootstrap PHPUnit corrigé.

## [1.6.0] - 2026-05-29

### Added
- Page Design System listant tous les composants UX Toolkit Flowbite 4 avec leurs variants et exemples interactifs.
- Intégration de `tales-from-a-dev/flowbite-bundle` comme form theme Symfony pour styler automatiquement les formulaires avec les classes Flowbite/Tailwind.

### Changed
- Alignement des tokens couleur sur les valeurs par défaut Flowbite (blue→violet, emerald→green, rose→red, orange→amber).
- Mise à jour de la typographie : Roboto (corps), Montserrat (display), PT Mono (mono) via Google Fonts.

## [1.5.1] - 2026-05-26

### Changed
- Uniformisation des cibles Makefile : `test-unit` → `phpunit`, `test-e2e` → `playwright`, `cs-fix` → `php-cs-fix`, `cs-check` → `php-cs-check`. Alias `lint` et `ci` clarifiés.

### Removed
- Worker `mate` retiré de `.symfony.local.yaml` (l'extension tourne désormais via MCP, pas via un worker Symfony CLI).

## [1.5.0] - 2026-05-26

### Added
- Intégration de Symfony UX Toolkit avec dépendances `tales-from-a-dev/twig-tailwind-extra` et `twig/html-extra`.
- Composant Twig `<twig:Button>` (`templates/components/Button.html.twig`) avec variants `html_cva` (brand, secondary, outline, ghost, etc.), tailles, formes et fusion intelligente via `tailwind_merge`.
- ADR-0001 documentant la stack front du template (Paper + Tailwind 4 + Flowbite 4 + UX Toolkit).

### Changed
- Page d'accueil (`templates/page/index.html.twig`) : boutons inline migrés vers `<twig:Button>`.

## [1.4.0] - 2026-05-26

### Added
- Design system "Paper" documenté dans `DESIGN.md` (tokens couleurs, typographie Roboto/Montserrat/PT Mono, radius, spacing).
- Intégration Flowbite 4 (drawer sidebar, toasts flash, datepicker) via importmap (`flowbite`, `@popperjs/core`, `flowbite-datepicker`).

### Changed
- Redesign complet des templates `base.html.twig`, `security/login.html.twig`, `page/index.html.twig`, `common/flash-messages.html.twig` autour du design system "Paper".
- Réécriture de `assets/styles/app.css` avec variables `@theme` issues du design system et `@source` Flowbite.
- Bumps de dépendances : Tailwind 4.3, Symfony UX 3.x (stimulus-bundle, icons, live-component, turbo), PHPUnit 13, phpdocumentor 6, ai-mate 0.9, Playwright 1.60.

## [1.3.0] - 2026-05-15

### Added
- Industrialisation du repo en template GitHub publiable (fichiers `.github/`, instructions de bootstrap, métadonnées de template).

## [1.2.0] - 2026-04-20

### Changed
- BREAKING : bascule de PostgreSQL vers SQLite (`var/data.db`). `DATABASE_URL` mis à jour dans `.env`, `.env.dev` et `.env.test`.
- Migrations régénérées pour les types SQLite (`INTEGER PRIMARY KEY AUTOINCREMENT`, `CLOB`).
- `compose.yaml` ne lance plus que Mailpit ; volume `db-dev-data` retiré.
- Cibles `Makefile` `db-create`, `db-drop`, `db-reset` adaptées au fichier SQLite.

### Removed
- Service `database` (PostgreSQL 18) et migration PostgreSQL `Version20260128202734.php`.
- Clés `identity_generation_preferences` et `dbname_suffix` PostgreSQL dans `config/packages/doctrine.yaml`.

## [1.1.0] - 2026-04-20

### Added
- Cible `Makefile init` couvrant `composer install`, `npm install`, `playwright install`, `tailwind:build`, `db-reset`.
- Cibles `Makefile` Docker (`up`, `down`), tests découpés (`test-unit`, `test-e2e`) et base (`db-create`, `db-drop`, `db-reset`, `migrate`, `migration`, `fixtures`).
- Worker `mate` dans `.symfony.local.yaml` pour démarrer automatiquement le serveur MCP `symfony/ai-mate`.

### Changed
- `make serve` lance désormais Symfony en arrière-plan (`symfony serve -d`).

### Removed
- Outillage GSD (`.claude/agents/gsd-*`, `.claude/commands/gsd/*`, `.claude/get-shit-done/`, hooks `gsd-*.js`).
- Skills Symfony locaux (`.agents/skills/symfony-*`, `skills-lock.json`) — le template s'appuie désormais sur les skills installés dans `~/.claude/`.

## [1.0.0] - 2026-03-17

### Added
- Tests E2E Playwright : `playwright.config.ts` (baseURL `https://template.wip`), `tests/e2e/login.spec.ts`, `package.json` avec script `test:e2e`.
- Serveurs MCP pour Claude Code (`.mcp.json`) : Symfony AI Mate (profiler, logs, services), Playwright MCP, Chrome DevTools MCP.
- Packages `symfony/ai-mate`, `symfony/ai-monolog-mate-extension`, `symfony/ai-symfony-mate-extension` et répertoire `mate/`.

### Changed
- BREAKING : remplacement de Symfony Panther par Playwright pour les tests E2E.
- `CLAUDE.md` restructuré : section Architecture & Responsabilités (couches, arbre de décision, anti-patterns) à la place du glossaire encyclopédique.
- `README.md` mis à jour avec les nouvelles commandes et la section MCP.

### Removed
- Symfony Panther, `php-webdriver`, `bdi` et configuration Panther dans `phpunit.dist.xml`.
- Fichier `.env.test` (configuration déplacée dans `phpunit.dist.xml`).

## [0.6.0] - 2026-01-29

### Added
- Entité `User` (`UserInterface`, `PasswordAuthenticatedUserInterface`) et `SecurityController` pour login/logout.
- Configuration `security.yaml` avec `form_login` et hachage de mot de passe.
- Templates de connexion (`templates/security/login.html.twig`).
- Utilisateur de test `admin@example.com` dans `AppFixtures`.
- Test E2E Panther `tests/Panther/LoginTest.php` validant le flux de connexion en navigateur réel.

## [0.5.0] - 2026-01-27

### Added
- Route `/test-email` (`PageController`) déclenchant un envoi via `symfony/mailer`.
- Test fonctionnel `MailpitTest.php` qui vérifie la réception de l'e-mail via l'API Mailpit.

### Changed
- `MESSENGER_TRANSPORT_DSN=sync://` en environnement de test pour exécuter les e-mails de façon synchrone.
- `.env` aligné sur les identifiants de `compose.yaml`.

## [0.4.0] - 2026-01-27

### Changed
- Migration de tous les SVG vers Symfony UX Icon (jeu d'icônes Tabler), avec syntaxe composant Twig `<twig:ux:icon name="..." />`.
- Sidebar simplifiée : seules `Dashboard` et `Settings` conservées ; menu utilisateur réduit à `Sign out`.
- Uniformisation desktop/mobile de la mise en page.
- Noms de contrôleurs Stimulus alignés sur les conventions Symfony (underscores → tirets).

### Fixed
- Notifications flash : fermeture automatique et via bouton désormais fonctionnelles ; animations d'entrée/sortie corrigées.

## [0.3.0] - 2026-01-26

### Added
- Symfony Panther pour les tests E2E avec support JavaScript, extension Panther dans PHPUnit et premier test fonctionnel.
- `bdi` (Browser Driver Installer) pour gérer les drivers de navigateur.
- DoctrineFixturesBundle pour la génération de données de test.

### Changed
- `phpunit.dist.xml` et `.env.test` adaptés à Panther.

## [0.2.0] - 2026-01-26

### Added
- PHPStan (niveau élevé) pour l'analyse statique et PHP-CS-Fixer pour un style de code cohérent.
- Template `base.html.twig` enrichi : sidebar responsive, header de navigation, zone de contenu principale.
- Composants UI Tailwind Elements.

### Changed
- `.gitignore` optimisé et dépendances de développement mises à jour.

## [0.1.0] - 2026-01-26

### Added
- Première version : Symfony 8.0 sur PHP 8.4.
- Stack locale : PostgreSQL 18 et Mailpit via Docker Compose.
- Frontend Tailwind CSS avec Symfony UX (Stimulus, AssetMapper).
- Automatisation via Symfony CLI (watch Tailwind, services Docker).

[Unreleased]: https://github.com/gabrielmustiere/nevertime/compare/v1.12.1...HEAD
[1.12.1]: https://github.com/gabrielmustiere/nevertime/compare/v1.12.0...v1.12.1
[1.12.0]: https://github.com/gabrielmustiere/nevertime/compare/v1.11.0...v1.12.0
[1.11.0]: https://github.com/gabrielmustiere/nevertime/compare/v1.10.0...v1.11.0
[1.10.0]: https://github.com/gabrielmustiere/nevertime/compare/v1.9.0...v1.10.0
[1.9.0]: https://github.com/gabrielmustiere/nevertime/compare/v1.8.0...v1.9.0
[1.8.0]: https://github.com/gabrielmustiere/nevertime/compare/v1.7.1...v1.8.0
[1.7.1]: https://github.com/gabrielmustiere/nevertime/compare/v1.7.0...v1.7.1
[1.7.0]: https://github.com/gabrielmustiere/nevertime/releases/tag/v1.7.0
[1.6.0]: https://github.com/gabrielmustiere/symfony-template/compare/v1.5.1...v1.6.0
[1.5.1]: https://github.com/gabrielmustiere/symfony-template/compare/v1.5.0...v1.5.1
[1.5.0]: https://github.com/gabrielmustiere/symfony-template/compare/v1.4.0...v1.5.0
[1.4.0]: https://github.com/gabrielmustiere/symfony-template/compare/v1.3.0...v1.4.0
[1.3.0]: https://github.com/gabrielmustiere/symfony-template/compare/v1.2.0...v1.3.0
[1.2.0]: https://github.com/gabrielmustiere/symfony-template/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/gabrielmustiere/symfony-template/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/gabrielmustiere/symfony-template/compare/v0.6.0...v1.0.0
[0.6.0]: https://github.com/gabrielmustiere/symfony-template/compare/v0.5.0...v0.6.0
[0.5.0]: https://github.com/gabrielmustiere/symfony-template/compare/v0.4.0...v0.5.0
[0.4.0]: https://github.com/gabrielmustiere/symfony-template/compare/v0.3.0...v0.4.0
[0.3.0]: https://github.com/gabrielmustiere/symfony-template/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/gabrielmustiere/symfony-template/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/gabrielmustiere/symfony-template/releases/tag/v0.1.0
