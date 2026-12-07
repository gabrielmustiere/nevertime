# ADR-0005 — Composants React dans Symfony : UX React + JSX compilé par Babel, sans bundler

- **Statut** : proposed
- **Date** : 2026-12-07
- **Déciders** : Gabriel
- **Story liée** : [003-t-poc-react-ux-react](../story/003-t-poc-react-ux-react/plan.md)

## Contexte

Des composants React existent déjà (JSX + bibliothèques npm) et il peut être nécessaire de les réutiliser dans nevertime au lieu de les réécrire en Twig/Stimulus. La stack front ([ADR-0001](0001-stack-front-paper-flowbite-ux-toolkit.md)) repose sur **AssetMapper sans bundler** : le navigateur ne comprend pas le JSX et rien ne gère aujourd'hui les dépendances npm côté JS applicatif. L'app est aussi servie dans une WebView **Hotwire Native**, avec la navigation Turbo.

## Decision drivers

- **D1 — Réutiliser du code React tel quel** : JSX et imports npm, sans réécriture.
- **D2 — Garder la stack sans bundler** (ADR-0001) : pas de Webpack/Vite pour un besoin encore ponctuel.
- **D3 — Compatibilité Turbo et Hotwire Native** : montage/démontage corrects, aucune ressource CDN à l'exécution.

## Options considérées

### Option A — UX React + Babel CLI + importmap *(retenue)*

`symfony/ux-react` monte les composants via Stimulus (`<div {{ react_component('Nom', props) }}>`). Les sources `assets/react/src/*.jsx` sont compilées par Babel (`@babel/preset-react`, runtime `automatic`, `development: false`) vers `assets/react/build/*.js` (gitignoré). Un registre `assets/react/components.js` les déclare en `React.lazy()`, et le contrôleur UX React est en `fetch: lazy`. Les libs npm passent par `importmap:require` et sont vendorisées dans `assets/vendor/`.

- ✅ D1, D2, D3 (POC validé, cf. Conséquences).
- ❌ Une étape de build en plus (worker dev, `make install` / `make build` / `make prod`).
- ❌ Chaque lib doit exister en ESM résoluble par jsDelivr ; pas de tree-shaking.

### Option B — React sans JSX (`htm` / `createElement`)

- ✅ Zéro outil de build.
- ❌ D1 : le code existant doit être réécrit.

### Option C — Remplacer AssetMapper par Encore ou Vite

- ✅ Écosystème npm complet (CSS importé, TS, tree-shaking).
- ❌ D2 : changement de stack global pour un besoin ponctuel ; à rouvrir si les limites de l'option A sont atteintes.

## Décision

**Option A.** Elle permet de monter des composants JSX dans les pages Twig en gardant AssetMapper. Le POC (story 003) la valide : un composant JSX qui utilise `date-fns` et appelle `GET /api/comptes/{id}/transactions` (session, même origine) fonctionne sur le web et dans la WebView Android. Il reste correct après un aller-retour Turbo et après un retour arrière natif. Une seule instance de React est chargée.

## Conséquences

**Positives**

- Les composants s'écrivent en JSX standard ; les imports nus (`react`, `date-fns`…) sont résolus par l'importmap. Il n'y a aucun appel CDN à l'exécution, y compris en mobile.
- Le cycle de vie UX React (démontage au `disconnect` Stimulus) est compatible avec le cache Turbo et le retour arrière Hotwire Native : il n'y a pas de double montage.
- **Chargement à la demande** : une page sans composant ne charge que le cœur de React (≈ 3,7 ko gzip). ReactDOM (≈ 64 ko gzip), le composant et ses libs (date-fns ≈ 21 ko gzip) ne sont téléchargés qu'au montage, y compris lors d'une visite Turbo. Vérifié sur le web et sur Android.

**Négatives / limites constatées**

- **La découverte automatique d'UX React est écartée.** Avec la recette telle quelle, le loader importe statiquement chaque composant de `assets/react/controllers/`, ce qui charge React, ReactDOM et leurs libs (≈ 91 ko gzip) sur **toutes** les pages. Babel compile donc vers `assets/react/build/`, hors de ce dossier, et **chaque nouveau composant doit être déclaré à la main** dans `assets/react/components.js`.
- **Le JS compilé doit exister** : `components.js` l'importe par chemin et AssetMapper est en `missing_import_mode: strict`. Sans `npm run react:build` (fait par `make install` et par le worker), **toutes les pages** répondent 500, tests fonctionnels compris (vérifié).
- `date-fns` est livré en bundle complet par jsDelivr (pas de tree-shaking) : ≈ 21 ko gzip, chargés seulement au montage.
- **L'importmap télécharge ce qu'on lui demande, sans tri** : `date-fns/locale` pèse 780 ko (toutes les locales). Il faut cibler `date-fns/locale/fr` (7 ko). Il faut surveiller chaque `importmap:require`.
- **Babel 8 émet `jsxDEV` par défaut** hors `NODE_ENV=production`, et `react/jsx-dev-runtime` n'est pas dans l'importmap : il faut fixer `development: false`.
- **`react_component()` ne génère que des attributs** : il faut l'écrire à l'intérieur d'une balise (`<div {{ react_component(...) }}></div>`).
- Les composants qui importent du CSS, utilisent `process.env` ou dépendent d'API Node ne passeront pas tels quels. C'est le signal pour reconsidérer l'option C.
- Pour un appel anonyme, l'API répond par une redirection HTML vers `/login` : le composant doit vérifier le `Content-Type` **et envoyer `X-Requested-With: XMLHttpRequest`**. Sans cet en-tête, Symfony retient l'URL de l'API comme cible après login, et l'utilisateur atterrit sur du JSON (trouvé en review).

**Reste à faire avant `accepted`** : dérouler la checklist iOS (`forge/story/003-t-poc-react-ux-react/checklist-native.md`), puis tester un vrai composant existant et ses dépendances réelles.

## Links

- Plan : [story 003](../story/003-t-poc-react-ux-react/plan.md) · checklist : [checklist-native.md](../story/003-t-poc-react-ux-react/checklist-native.md)
- [ADR-0001](0001-stack-front-paper-flowbite-ux-toolkit.md) — stack front AssetMapper
- Symfony UX React : https://symfony.com/bundles/ux-react/current/index.html
