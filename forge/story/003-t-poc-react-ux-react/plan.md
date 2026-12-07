# Plan technique — POC React : composant React via Symfony UX React, appelant l'API du projet

> **But** : figer le comment d'une évolution technique — brique retenue, métriques, bascule et rollback.
> **Registre** : technique
> **Story** : `forge/story/003-t-poc-react-ux-react/`
> **Amont** : aucun
> **ADR** : `forge/adr/0005-composants-react-ux-react-babel-asset-mapper.md`

## Motivation

Des composants React existent déjà, écrits en **JSX** et dépendant de **bibliothèques npm**. Il peut être nécessaire de les réutiliser dans nevertime plutôt que de les réécrire en Twig/Stimulus. Or la stack front ([ADR-0001](../../adr/0001-stack-front-paper-flowbite-ux-toolkit.md), `forge/stack.md`) repose sur **AssetMapper sans bundler**. Le navigateur ne comprend pas le JSX, et aucune brique React n'est installée.

Ce POC prouve qu'un composant React « réaliste » (JSX + une lib npm + appel à l'API du projet) peut vivre comme un **îlot** dans une page Twig. Il doit fonctionner sur le web **et** dans la WebView Hotwire Native, et survivre à la navigation Turbo.

**Pourquoi maintenant** : avant d'avoir besoin d'un vrai composant, pour connaître le coût d'intégration et les limites (outil de build, résolution des libs npm, cycle de vie Turbo, mobile).

## Approche retenue

**Symfony UX React** (`symfony/ux-react` 3.8, aligné sur les autres paquets UX du projet) monte un composant React dans le DOM via un contrôleur Stimulus. Côté Twig : `{{ react_component('AccountTransactions', { … }) }}`. Le montage et le démontage suivent la connexion et la déconnexion Stimulus, donc la navigation Turbo.

**Le JSX est compilé par Babel CLI** : c'est l'approche documentée par UX React avec AssetMapper.

- Les sources vivent dans `assets/react/src/*.jsx` et sont **versionnées**.
- Babel (`@babel/preset-react`, runtime `automatic`) écrit du JS natif dans `assets/react/controllers/`. Ce dossier est celui qu'UX React scanne. Il est **ignoré par git** : c'est un artefact de build.
- En dev, un worker `.symfony.local.yaml` lance `babel --watch`, comme le worker Tailwind. `make install` et `make build` lancent une compilation unique avant `asset-map:compile`.

**Les libs npm passent par l'importmap**. `importmap:require react react-dom date-fns` télécharge les ESM jsDelivr dans `assets/vendor/`, ce qui veut dire **aucun CDN à l'exécution**, y compris en mobile. Les imports nus (`import { format } from 'date-fns'`) restent tels quels après Babel et sont résolus par l'importmap. `date-fns` (formatage des dates en français) sert de **petite lib npm anodine** représentative (choix utilisateur). L'appel API se fait en `fetch` natif dans un `useEffect`.

**L'API** est un nouvel endpoint JSON **`GET /api/comptes/{id}/transactions`**. Il est protégé par la **session existante** (même origine, cookie, `access_control` `^/` → `ROLE_USER`), sans token ni CORS. Il renvoie les transactions de `DemoBankProvider::account($id)` et répond 404 si le compte n'existe pas.

**La page labo `/react`** (dans `PageController`, sur le modèle de `/webauthn`) monte le composant avec en prop `endpoint` (URL générée par `path()` côté Twig : pas de routing JS). Le composant affiche les états chargement, erreur et liste (dates formatées par `date-fns`, locale `fr`), avec un bouton « Recharger » pour prouver le refetch. Un onglet « React » dans `bank/base.html.twig` rend la page accessible dans l'app mobile, comme l'onglet SCA.

**Impact sur les clients existants** :

- Aucun changement de comportement : nouvelle page, nouvelle route, nouvel onglet.
- `stimulus_bootstrap.js` gagne l'enregistrement des composants React (`registerReactControllerComponents()`), sans effet sur les contrôleurs existants.
- La chaîne de build gagne une étape Babel (`make install`, `make build`, worker dev).

### Mécanismes mobilisés

- **Pattern** : îlot React piloté par Stimulus (UX React) ; endpoint JSON de lecture `Controller → DemoBankProvider` (pas de logique métier, simple exposition).
- **Lib / composant** :
  - PHP : **nouvelle dépendance** `symfony/ux-react` 3.8.
  - JS (importmap) : **nouvelles entrées** `react`, `react-dom/client`, `react/jsx-runtime`, `date-fns`, `date-fns/locale` (et leurs dépendances résolues par `importmap:require`).
  - Node (devDependencies) : **nouvelles** `@babel/cli`, `@babel/core`, `@babel/preset-react`.
- **Mécanisme d'extension** : fonction Twig `react_component()` ; route attributaire ; sérialisation via `$this->json()` (Serializer déjà installé) ; workers Symfony CLI.

### Alternatives écartées

| Alternative | Pourquoi écartée |
|---|---|
| Composant sans JSX (`htm` / `React.createElement`) | Écarté par l'utilisateur : le code ne ressemble pas aux composants existants, ça prouve moins de choses. |
| Passer à Webpack Encore ou Vite | Remplace AssetMapper (ADR-0001) pour un besoin encore hypothétique ; changement de stack disproportionné pour un POC. |
| Versionner le JS compilé (`assets/react/controllers/`) | Diffs en double et risque de désynchronisation source/compilé ; la compilation est déjà intégrée à `make install` / `make build`. |
| API avec token (JWT/API Platform) | Le composant tourne en même origine que la session : le cookie suffit. Un token n'a de sens que pour un client externe (hors scope). |
| Embarquer le composant dans `/comptes/{id}` | Mélange le POC avec la démo bancaire ; la page labo l'isole et se retire sans toucher le domaine `Bank/`. |

## Modèle de données

Aucun : les transactions viennent de `DemoBankProvider` (en mémoire). Pas de migration.

**Contrat de l'endpoint** `GET /api/comptes/{id}/transactions` → `200 application/json` :

```json
[
  { "label": "Carrefour", "amountCents": -4520, "date": "2026-12-01T00:00:00+01:00", "category": "groceries", "credit": false }
]
```

`404` si le compte est inconnu. Pour un anonyme, la réponse est une redirection 302 vers `/login` (comportement du firewall). Le composant la traite comme une erreur et ne cherche pas à parser le HTML.

## Périmètre

### Fichiers à créer

| Fichier | Rôle |
|---|---|
| `src/Controller/Api/AccountTransactionsController.php` | `GET /api/comptes/{id}/transactions`, JSON |
| `assets/react/src/AccountTransactions.jsx` | Composant React (useEffect + fetch, date-fns, états chargement / erreur / liste, bouton Recharger, attributs `data-test`) |
| `babel.config.json` | `@babel/preset-react` runtime `automatic` |
| `templates/page/react.html.twig` | Page labo, `react_component('AccountTransactions', …)` |
| `tests/Functional/Api/AccountTransactionsControllerTest.php` | Forme du JSON, 404, anonyme redirigé |
| `tests/e2e/react.spec.ts` | Liste affichée via l'API ; navigation Turbo aller-retour sans double montage |
| `forge/story/003-t-poc-react-ux-react/checklist-native.md` | Validation manuelle Android / iOS |
| `forge/story/003-t-poc-react-ux-react/metadata.json` | Métadonnées forge |

### Fichiers à modifier

| Fichier | Modification |
|---|---|
| `composer.json` / `composer.lock`, `config/bundles.php`, `symfony.lock` | `symfony/ux-react` (recette Flex) |
| `importmap.php`, `assets/controllers.json` | Entrées React / date-fns ; contrôleur UX React (via la recette) |
| `assets/stimulus_bootstrap.js` | `registerReactControllerComponents()` (via la recette, à vérifier) |
| `package.json` / `package-lock.json` | devDependencies Babel + scripts `react:build` / `react:watch` |
| `.symfony.local.yaml` | Worker `react` (`npm run react:watch`) |
| `Makefile` | `npm run react:build` dans `install` et `build` |
| `.gitignore` | `/assets/react/controllers/` |
| `src/Controller/PageController.php` | Route `/react` |
| `templates/bank/base.html.twig` | Onglet « React » |
| `forge/stack.md` | Section Frontend : îlots React + étape Babel |

## Hors scope

- Le portage des vrais composants existants : seul un composant représentatif est écrit.
- TypeScript / TSX (ajouterait `@babel/preset-typescript`).
- Le rendu serveur (SSR) des composants React.
- L'authentification par token, CORS, l'API publique, la pagination et les filtres de l'endpoint.
- Une réponse 401 JSON pour les appels anonymes sur `/api/*` (le firewall redirige, ce qui est accepté pour le POC).
- Le partage d'état entre îlots React ou avec Stimulus.

## Impacts transverses

- **Build** : nouvelle étape Babel. Oublier `make install` ou le worker produit une page sans composant (le contrôleur UX React ne trouve pas `AccountTransactions`). Le README ou `make install` le couvrent.
- **Poids** : React + ReactDOM font environ 60 ko gzip supplémentaires (date-fns : quelques ko, import ciblé). Ils ne sont chargés **que sur les pages qui montent un composant** si UX React charge les composants en lazy (à vérifier) ; sinon, sur toutes les pages. À mesurer, cf. Métriques.
- **Mobile** : aucun code natif modifié. Les modules ES et l'importmap sont supportés par WKWebView et la WebView Android récentes.
- **CSP** : aucune politique CSP en place, donc pas d'impact.

## Rollback et kill switch

Retrait = `composer remove symfony/ux-react`, suppression des entrées importmap, de `assets/react/`, de la route, de l'onglet, du worker et des devDeps Babel. Aucune donnée ni migration. Il n'y a pas de kill switch : c'est une page labo.

## Métriques (baseline → cible)

| Métrique | Baseline | Cible | Méthode de mesure |
|---|---|---|---|
| Composant JSX + lib npm affiché avec les données de l'API | n/a | **OK** web, Android, iOS | E2E + checklist native |
| Instances de React chargées sur `/react` | n/a | **1** | Onglet Réseau : un seul module `react` ; aucun warning « Invalid hook call » |
| Montages après aller-retour Turbo (`/react` → autre onglet → retour) | n/a | **1 liste, 0 erreur console** | E2E + checklist native |
| JS supplémentaire chargé sur une page **sans** composant React (ex. `/`) | 0 ko | **0 ko** souhaité ; sinon valeur mesurée et notée dans l'ADR | Onglet Réseau, `make prod` |
| Délai de recompilation après modification d'un `.jsx` en dev | n/a | < 2 s, rechargement manuel | Observation |

## Stratégie de test

| Code | Type | Ce qu'on vérifie |
|---|---|---|
| `AccountTransactionsController` | functional | 200 + forme JSON (clés, types, enum en string, date ISO) ; 404 compte inconnu ; anonyme → 302 `/login`. |
| Page `/react` | functional | 200 connecté, présence du conteneur `data-controller` UX React avec les props attendues. |
| Composant `AccountTransactions` | E2E | Liste rendue depuis l'API (`data-test`) ; « Recharger » relance l'appel ; aller-retour Turbo sans doublon ni erreur console. |
| WebView Android / iOS | manuel | `checklist-native.md` : affichage, rechargement, aller-retour par onglets, retour arrière natif. |

**Hors scope tests** : pas de test unitaire JS (Jest/Vitest), car il n'y a pas d'outillage de test JS dans le projet et le composant est jetable. L'E2E couvre le comportement.

## Ordre d'exécution

1. [x] **Lever le risque importmap + JSX**
   - Objectif : installer `symfony/ux-react`, `importmap:require react react-dom date-fns`, Babel. Compiler un `Hello.jsx` qui utilise un hook et `date-fns`.
   - Fichiers : composer, importmap, package.json, `babel.config.json`, `.gitignore`.
   - Vérification : le composant s'affiche sans « Invalid hook call », avec un seul `react` dans l'onglet Réseau. **Si React est dupliqué**, trancher le contournement (épingler les versions, `importmap:require` avec les sous-chemins) avant d'aller plus loin.
   - Commitable seule : oui (sans `Hello.jsx`).

2. [x] **Outillage de build**
   - Objectif : scripts npm, worker `.symfony.local.yaml`, `make install` / `make build`.
   - Vérification : `make build` produit `assets/react/controllers/*.js` puis compile AssetMapper ; le worker recompile à l'édition.
   - Commitable seule : oui.

3. [x] **Endpoint API + tests fonctionnels**
   - Fichiers : `src/Controller/Api/`, `tests/Functional/Api/`.
   - Vérification : `make test`, `make quality` verts.
   - Commitable seule : oui.

4. [x] **Composant + page labo + onglet**
   - Fichiers : `assets/react/src/AccountTransactions.jsx`, `templates/page/react.html.twig`, `PageController`, `bank/base.html.twig`, test fonctionnel de la page.
   - Vérification : `/react` dans le navigateur affiche la liste ; Recharger fonctionne.
   - Commitable seule : oui.

5. [x] **E2E Playwright**
   - Fichiers : `tests/e2e/react.spec.ts`.
   - Vérification : `make test-e2e` vert.
   - Commitable seule : oui.

6. [~] **Validation mobile** (Android ✅, iOS à dérouler à la main)
   - Objectif : rédiger et dérouler `checklist-native.md` sur l'émulateur Android et le simulateur iOS (DeviceHub).
   - Vérification : checklist cochée ; les écarts sont notés.
   - Commitable seule : oui.

7. [x] **Mesures + ADR-0005 + stack.md**
   - Objectif : relever les métriques (poids, lazy loading, instances React) et rédiger l'ADR « îlots React via UX React + Babel CLI » (statut `proposed`) avec les limites rencontrées. Mettre à jour `forge/stack.md`.
   - Commitable seule : oui.

## Critères de sortie

- [x] `make test` vert.
- [x] `make quality` vert (PHP-CS-Fixer, PHPStan level 9, build incluant Babel).
- [x] `make test-e2e` vert, dont `tests/e2e/react.spec.ts`.
- [ ] Composant JSX + `date-fns` affiché avec les données de l'API sur le web ✅, l'émulateur Android ✅ et le simulateur iOS ☐.
- [x] Une seule instance de React, aucune erreur console, y compris après un aller-retour Turbo.
- [x] Poids JS ajouté sur les pages sans composant mesuré et consigné.
- [x] Pages existantes et navigation Hotwire inchangées (non-régression E2E existante).
- [x] ADR-0005 rédigé, `forge/stack.md` à jour.

## Risques et mitigations

| Risque | Probabilité | Mitigation |
|---|---|---|
| Duplication de React (deux copies résolues par l'importmap) → « Invalid hook call » | faible | Étape 1 dédiée ; vérifier que les imports réécrits par `importmap:require` pointent vers l'entrée nue `react` ; épingler les versions. |
| React 19 n'est publié qu'en CJS ; la conversion ESM de jsDelivr pose problème | faible | Constaté dès l'étape 1 ; repli : React 18. |
| Turbo restaure un snapshot avec le DOM React déjà rendu → flash de contenu périmé ou double rendu | moyenne | Vérifié en E2E ; si besoin, `data-turbo-temporary` sur le conteneur ou vidage au `turbo:before-cache`. |
| Oubli de la compilation Babel → composant absent sans erreur claire | moyenne | Intégration à `make install` / `make build` + worker ; message d'erreur UX React à vérifier dans la console. |
| Une vraie lib des composants existants n'est pas résoluble par jsDelivr ESM (CSS importé, imports Node, `process.env`) | moyenne | Hors périmètre du POC, mais limite à documenter dans l'ADR ; c'est le signal pour reconsidérer un bundler. |
| Appel anonyme : redirection HTML au lieu de JSON | faible | Le composant traite toute réponse non `application/json` comme une erreur ; 401 JSON hors scope. |

## Questions ouvertes

_(aucune — lib représentative : `date-fns`, choix utilisateur)_
