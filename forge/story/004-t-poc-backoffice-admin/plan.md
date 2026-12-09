# Plan technique — POC backoffice : un second usage (admin) sur son domaine, son firewall et son type d'utilisateur

> **But** : figer le comment d'un faux backoffice desktop servi par la même app Symfony sur `admin.nevertime.wip`, isolé du front client et inaccessible depuis l'app mobile.
> **Story** : `forge/story/004-t-poc-backoffice-admin/`
> **Amont** : aucun
> **Statut** : livrée

## Motivation

Aujourd'hui, nevertime n'a qu'un seul usage : l'app bancaire client, servie sur `nevertime.wip` et embarquée dans l'app Hotwire Native. Il y a un seul firewall (`main`), un seul type d'utilisateur (`App\Entity\User`) et un seul domaine dans le proxy (`.symfony.local.yaml` : `nevertime`). Mesuré sur `d5e504f`, `debug:router | grep -ci admin` donne 0 route et `debug:firewall` liste `dev` et `main`.

Ce POC prouve qu'une **même** application Symfony porte plusieurs usages en même temps, chacun avec :

- son domaine ;
- son firewall et son type d'utilisateur ;
- son thème ;
- sa cible d'appareil.

Ici, un backoffice desktop permet à un administrateur de « gérer » la banque de démo. Toutes ses fonctions sont factices.

**Pourquoi maintenant** : c'est l'argument commercial suivant après les POC SCA (002) et React (003). Il répond à l'objection « il faudra une seconde application pour le back-office ».

## Approche retenue

**Domaine.** Le proxy Symfony CLI sert aussi `admin.nevertime` (ajout dans `.symfony.local.yaml`). L'hôte admin est un **paramètre de conteneur** `app.admin_host` :

- `admin.nevertime.wip` par défaut ;
- `admin.localhost` sous `when@test`.

Ce n'est pas une variable d'environnement, parce que le routeur Symfony refuse `%env()%` dans la configuration de routage. Les contrôleurs admin vivent dans `src/Controller/Admin/`. Leurs routes portent `host: '%app.admin_host%'`, un nom préfixé `admin_` et une **`priority` positive**. La priorité est nécessaire parce que `/` (`app_bank_home`) et `/login` (`app_login`) existent déjà sans contrainte d'hôte et gagneraient sinon sur l'hôte admin.

**Sécurité.** On ajoute un firewall `admin` (`host: ^admin\.`), placé après `dev` et **avant** `main`. Il a :

- son provider `entity` sur une nouvelle entité **`App\Entity\Admin`**, distincte de `User`, avec sa table, son repository et `ROLE_ADMIN` ;
- son `form_login` (`admin_login`, CSRF, cible `admin_dashboard`) et son `logout` (`admin_logout`).

Les deux firewalls ont des contextes distincts. Les sessions sont donc séparées : un client connecté n'est pas admin, et un admin n'est pas client. Deux règles `access_control` filtrées par `host: ^admin\.` sont ajoutées **en tête** : `^/login` en `PUBLIC_ACCESS`, puis `^/` en `ROLE_ADMIN`. Le firewall `main` et ses règles ne changent pas.

**Cloisonnement et blocage mobile.** Un subscriber `kernel.request` sur l'hôte admin, placé après le routeur, applique deux règles :

1. Une route dont le nom ne commence ni par `admin_` ni par `_` (profiler, wdt) répond **404**. Le front bancaire n'est donc pas servi sur le domaine admin. Dans l'autre sens, les routes admin ne répondent pas sur le domaine client grâce à leur contrainte `host`.
2. Un User-Agent qui contient `Hotwire Native` (préfixe des apps iOS et Android) reçoit une page **403** « Backoffice disponible uniquement sur ordinateur ». L'app mobile reste purement côté client : aucun lien vers l'admin n'y est ajouté, et le serveur refuse quand même la WebView si elle y arrive. Les navigateurs mobiles classiques ne sont pas bloqués, mais le layout n'est pas responsive.

**Données et écrans.** Un fournisseur en mémoire `src/Backoffice/` (sur le modèle de `DemoBankProvider`, DTO `readonly`) fabrique :

- une dizaine de clients, dont Camille Moreau, la cliente de l'app ;
- leurs cartes ;
- des dossiers d'ouverture de compte ;
- un journal d'audit ;
- des KPI.

Quatre zones d'écrans :

| Zone | Contenu |
|---|---|
| Tableau de bord | KPI et alertes |
| Clients | Liste avec filtre texte, fiche avec comptes et transactions |
| Cartes | Liste, actions bloquer / débloquer |
| Dossiers d'ouverture | File à valider ou refuser, plus le journal d'audit |

Les actions sont des **POST avec jeton CSRF** suivis d'un PRG et d'un flash. Elles sont **purement cosmétiques** : rien n'est persisté et rien ne se voit dans l'app mobile.

**Thème.** Un layout `templates/admin/base.html.twig` desktop : sidebar sombre fixe, topbar avec l'admin connecté et la déconnexion, badge « Backoffice ». L'accent change par une surcharge des tokens `--color-*brand*` sous un scope `[data-theme="admin"]` dans `assets/styles/app.css`, dans le même build Tailwind. Les composants Twig (`Button`, `Badge`…) lisent déjà ces tokens : ils changent de couleur sans être modifiés. L'accent proposé est l'émeraude, le violet restant au front.

**Impact sur les clients existants** : aucun changement côté front.

- Aucune nouvelle dépendance.
- Les seules modifications de fichiers partagés sont des ajouts : firewall, règles d'accès en tête filtrées par hôte, tokens CSS scopés, domaine proxy, fixture.

### Alternatives écartées

| Alternative | Pourquoi écartée |
|---|---|
| Même entité `User` avec `ROLE_ADMIN` | Ne démontre pas « un autre type d'utilisateur » (demande explicite) ; un admin pourrait aussi se connecter à l'app client. |
| Provider `in_memory` pour les admins | Ni table ni repository : prouve moins sur le cloisonnement réel des utilisateurs, et diverge de la façon dont un vrai backoffice serait construit. |
| Contraindre toutes les routes front par `host:` | Touche chaque contrôleur front et casse les tests fonctionnels en `localhost` et la config Playwright, pour un gain identique au subscriber. |
| Seconde app / second kernel | Contredit exactement ce que le POC veut démontrer (une seule application). |
| EasyAdmin | Nouvelle dépendance au thème imposé ; le POC veut montrer qu'un backoffice sur mesure suit le design system du projet. |

## Modèle de données

Nouvelle entité **`App\Entity\Admin`** → table `admin` :

| Champ | Type | Nullable | Contrainte |
|---|---|---|---|
| `id` | int, auto | non | PK |
| `email` | string(180) | non | unique (`UNIQ_ADMIN_EMAIL`) |
| `roles` | json | non | `getRoles()` ajoute toujours `ROLE_ADMIN` |
| `password` | string | non | haché (`PasswordAuthenticatedUserInterface`, hasher `auto` existant) |
| `fullName` | string(120) | non | affiché dans la topbar |

Aucune relation. La migration est générée par `make:migration` : création de table seule, aucune reprise de données. La table `user` n'est pas touchée.

Fixture : `backoffice@example.com` / `password` (nom « Alex Martin »), ajoutée dans `fixtures/`.

## Périmètre

- `.symfony.local.yaml` : domaine proxy `admin.nevertime`.
- `config/services.yaml` : paramètre `app.admin_host` (+ `when@test`).
- `config/packages/security.yaml` : provider `admin_user_provider`, firewall `admin`, deux règles `access_control` en tête filtrées par hôte.
- `src/Entity/Admin.php`, `src/Repository/AdminRepository.php`, migration, fixture.
- `src/Controller/Admin/` : connexion et déconnexion, tableau de bord, clients, cartes, dossiers et audit.
- `src/Backoffice/` : fournisseur de données factices et DTO.
- `src/EventSubscriber/` (ou équivalent) : subscriber hôte admin (404 hors routes admin, 403 Hotwire Native).
- `templates/admin/` : layout, écrans, page de connexion, page « ordinateur uniquement ».
- `assets/styles/app.css` : tokens d'accent scopés `[data-theme="admin"]`.
- `CLAUDE.md` : identifiant de test admin ajouté à « Identifiants de test ».

## Hors scope

- Persistance des actions et effet croisé visible dans l'app mobile : écarté (actions cosmétiques).
- Gestion des comptes admin (CRUD, rôles fins, 2FA, passkeys admin) : une fixture suffit à la démo.
- Responsive ou blocage des navigateurs mobiles classiques : seul l'accès depuis l'app native est refusé.
- Lien vers l'admin ou règle de path configuration dans les apps iOS et Android : l'app reste côté client.
- Déploiement réel d'un sous-domaine (DNS, certificat de prod) : hébergement non défini (`forge/stack.md`).

## Métriques (baseline → cible)

| Métrique | Baseline | Cible | Méthode |
|---|---|---|---|
| Routes admin | 0 (`d5e504f`) | ≥ 8, toutes avec hôte `%app.admin_host%` | `symfony console debug:router --show-controllers \| grep admin_` |
| Firewalls | `dev`, `main` (`d5e504f`) | `dev`, `admin`, `main` | `symfony console debug:firewall` |
| Connexion admin sur le domaine admin | 404 du proxy, domaine inconnu (`d5e504f`) | 200 | `curl -sk --proxy http://127.0.0.1:7080 -o /dev/null -w '%{http_code}' https://admin.nevertime.wip/login` |
| App native sur le domaine admin | 404 du proxy, domaine inconnu (`d5e504f`) | 403 | même `curl` avec `-A 'Hotwire Native iOS; Turbo Native iOS'` |
| Front sur le domaine admin | domaine non servi (`d5e504f`) | 404 | test fonctionnel : `GET /profil` sur `admin.localhost` avec un admin connecté |
| Admin sur le domaine client | sans objet (`d5e504f`) | 404 ou login client, jamais le backoffice | test fonctionnel : routes admin absentes sur `localhost` |

## Retour arrière

`git revert` + redéploiement.

## Stratégie de test

| Code | Type | Ce qu'on vérifie |
|---|---|---|
| `src/Backoffice/` | unit | Le fournisseur rend des listes cohérentes (identifiants uniques, Camille Moreau présente, filtre client par texte). |
| Firewall et connexion admin | functional | Login `backoffice@example.com` sur `admin.localhost` → tableau de bord ; mauvais mot de passe → erreur ; anonyme → redirection vers `admin_login`. |
| Cloisonnement des utilisateurs | functional | Un `User` client connecté (trait `LogsInAdmin`, qui connecte le client fixture) n'accède pas au backoffice ; un `Admin` connecté n'est pas authentifié sur le front client. |
| Cloisonnement des domaines | functional | Route front (`/profil`) sur l'hôte admin → 404 ; `/` et `/login` sur l'hôte admin → écrans admin (priorité de route) ; le front sur `localhost` est inchangé (tests existants verts). |
| Blocage app native | functional | UA contenant `Hotwire Native` sur l'hôte admin → 403 avec la page dédiée, même anonyme ; même UA sur le front → inchangé. |
| Écrans et actions | functional | Chaque écran répond 200 pour un admin ; bloquer, débloquer, valider ou refuser → redirection + flash ; jeton CSRF invalide → refus. |
| Parcours backoffice | E2E (Playwright, `data-test`) | Connexion admin → tableau de bord → fiche client → blocage de carte → flash, sur `admin.nevertime.wip`. |

**Hors scope tests** :

- Le refus effectif dans les apps iOS et Android réelles : vérification manuelle (navigation forcée vers `https://admin.nevertime.wip` depuis l'app), étape 8.
- Le rendu visuel du thème : vérification à l'œil sur desktop.

## Ordre d'exécution

1. [x] **Domaine et paramètre d'hôte** — ajouter `admin.nevertime` au proxy, déclarer `app.admin_host` (+ `when@test`). Vérification : `symfony proxy:status` liste `admin.nevertime` ; `debug:container --parameter=app.admin_host`.
2. [x] **Entité Admin** — entité, repository, migration générée, fixture `backoffice@example.com`, ligne dans `CLAUDE.md`. Vérification : `make db-reset` passe ; `doctrine:schema:validate` OK.
3. [x] **Firewall admin et connexion** — provider, firewall `admin` avant `main`, règles `access_control` par hôte, contrôleur de connexion et déconnexion admin (routes `host` + `priority`), page de connexion minimale ; tests fonctionnels de connexion et de cloisonnement des utilisateurs. Vérification : `debug:firewall` liste `admin` ; tests verts ; tests existants verts.
4. [x] **Subscriber de l'hôte admin** — 404 hors routes `admin_`/`_`, 403 « ordinateur uniquement » pour `Hotwire Native` ; tests fonctionnels de cloisonnement des domaines et de blocage. Vérification : tests verts ; métriques `curl` 200 et 403.
5. [x] **Layout et thème admin** — `templates/admin/base.html.twig` (sidebar, topbar, badge), tokens d'accent scopés dans `app.css`, page de connexion et page 403 passées sur ce layout. Vérification : `make quality` (build Tailwind) vert ; contrôle visuel desktop.
6. [x] **Données factices** — fournisseur `src/Backoffice/` et DTO ; tests unitaires. Vérification : tests unitaires verts, PHPStan level 9.
7. [x] **Écrans** — tableau de bord, clients (liste + filtre + fiche), cartes (bloquer / débloquer), dossiers (valider / refuser) et journal d'audit ; actions POST + CSRF + PRG + flash ; tests fonctionnels par écran et par action ; E2E du parcours. Vérification : `make test` et `make test-e2e` verts.
8. [ ] **Validation réelle** — navigateur desktop sur `https://admin.nevertime.wip` (parcours complet) ; app iOS ou Android forcée vers l'URL admin → page 403 ; app client inchangée. Vérification : métriques `curl` remesurées sur HEAD et consignées.

## Critères de sortie

- [x] `debug:firewall` liste `dev`, `admin`, `main` ; `debug:router` montre les routes `admin_` contraintes à `%app.admin_host%`.
- [x] `https://admin.nevertime.wip/login` → 200 ; avec un UA `Hotwire Native` → 403.
- [x] Route front sur l'hôte admin → 404 ; backoffice non servi sur l'hôte client.
- [x] Un client ne peut pas entrer dans le backoffice, un admin n'est pas connecté côté client.
- [x] Les quatre zones d'écrans répondent et leurs actions affichent un flash sans rien persister.
- [ ] `make quality` vert (CS-Fixer, PHPStan level 9, build).
- [x] Suite de tests du projet verte, sans régression (`make test`, `make test-e2e`).

## Risques et mitigations

| Risque | Probabilité | Mitigation |
|---|---|---|
| Collision de chemins `/` et `/login` entre front et admin : la route front gagne sur l'hôte admin | élevée sans mitigation | `priority` positive sur les routes admin ; test fonctionnel dédié (étape 4). |
| Une règle `access_control` mal ordonnée ouvre ou ferme le front | moyenne | Règles admin filtrées par `host` et placées en tête ; tests front existants comme filet. |
| Le subscriber 404 attrape des routes techniques (profiler, Live Components, assets) | moyenne | Liste blanche des routes `_*` ; les assets sont servis avant le routeur ; pas de Live Component dans l'admin. |
| `%app.admin_host%` non résolu dans l'attribut `host` des routes, ou hôte de test non pris en compte | faible | Paramètre de conteneur (pas `%env()%`) ; tests fonctionnels avec `HTTP_HOST` admin dès l'étape 3. |
| Playwright ne cible qu'une seule base URL | moyenne | Le spec admin utilise des URL absolues `https://admin.nevertime.wip` (ou une base URL dédiée) sans toucher la config front. |
| Le certificat du proxy local ne couvre pas le sous-domaine | faible | `symfony proxy:domain:attach` + redémarrage du proxy à l'étape 1 ; vérifié par le `curl` 200. |

## Questions ouvertes

- **Accent du thème admin** : émeraude proposé. Options : (a) émeraude, (b) ardoise ou bleu nuit, (c) ambre. Recommandé : (a), parce qu'il contraste clairement avec le violet du front tout en restant sobre (registre bancaire).
- **Blocage des navigateurs mobiles classiques** : non retenu. Seule l'app native est refusée, comme tu l'as précisé. Si l'app ouvre un lien externe dans un navigateur in-app (UA Safari mobile), ce cas passe. Il est sans objet tant que l'app ne contient aucun lien vers l'admin.

## Écarts d'implémentation

- Méthode des métriques `curl` : ajout de `--proxy http://127.0.0.1:7080`. Sans proxy, les domaines `.wip` ne se résolvent pas (curl exit 6). Baseline remesurée sur `d5e504f` : 404 du proxy (domaine inconnu).
- Isolation front/admin vérifiée sur `/profil` au lieu de `/cartes` : `/cartes` est devenue aussi une route admin (`admin_cards`), qui répond légitimement sur l'hôte admin.
- Gabarit `templates/admin/security.html.twig` ajouté pour la connexion et la page 403. Le login étendait d'abord `security.html.twig` (front). La soumission Turbo gardait alors le `<html>` du front, et le tableau de bord s'affichait en violet jusqu'à la navigation suivante (constaté en vérification UI). `data-theme="admin"` est aussi posé sur `<body>`, que Turbo remplace toujours. L'E2E vérifie la couleur émeraude juste après la connexion.
- Étapes 3, 5 et 7 entrelacées : le tableau de bord a d'abord été un écran minimal (route requise par `default_target_path`), et le layout n'a été rendu qu'à l'étape 7, car sa navigation référence les routes des écrans.
- Journal d'audit servi par `ApplicationController` (zone « dossiers + audit » du plan) plutôt que par un contrôleur dédié.
- Énumérations `CardStatus` et `ApplicationStatus` ajoutées dans `src/Enum/Type/`, conformément à la règle du projet (enums backed string).
- Les helpers de test `BackofficeClient` (hôte `admin.localhost`, firewall `admin`) sont distincts de `LogsInAdmin`, qui connecte le client `admin@example.com`.
- Mineurs repris après la vérification UI : hauteur du champ de recherche alignée sur le bouton, lignes « dossiers à traiter » du tableau de bord cliquables. Non repris : les toasts recouvrent la topbar pendant 5 s (comportement du composant de flash partagé).
- `make quality` : `asset-map:compile` n'a pas été lancé, parce qu'il écrit dans `public/assets` et figerait les assets servis en dev. Tailwind `--minify`, `react:build`, CS-Fixer et PHPStan sont verts.
- Étape 8 partielle : le parcours desktop a été validé par un navigateur piloté, et le refus du User-Agent `Hotwire Native` vérifié en `curl` et en E2E. Le préfixe UA réel a été confirmé dans les sources Hotwire Native iOS (SPM) et Android (`core-1.4.1.aar`). Reste à faire à la main : forcer l'app iOS ou Android réelle vers `https://admin.nevertime.wip`.
