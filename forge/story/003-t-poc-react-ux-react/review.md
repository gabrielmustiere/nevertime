# Review — POC React : composant React via Symfony UX React, appelant l'API du projet

> **But** : juger le diff au regard de l'intention — dire si on commite, et ce qui bloque.
> **Registre** : technique
> **Story** : `forge/story/003-t-poc-react-ux-react/`
> **Amont** : `plan.md`
> **Diff examiné** : working tree, 19 fichiers modifiés + 11 nouveaux (hors lockfiles : ~450 lignes)

## Synthèse

- **Bloquants restants** : 0 / 0
- **Importants restants** : 0 / 2
- **Mineurs restants** : 0 / 3
- **Statut** : **PRÊT À COMMITER**

Tout est corrigé pendant la passe. Le fichier est conservé pour la section « Hors review ». Prochaine étape : `/forge:sync`, puis `/forge:commit`.

## Bloquants

_(aucun)_

## Importants

- [x] **[BUG] Un appel API sans session devient la cible de redirection après login** — `assets/react/src/AccountTransactions.jsx:20` — Le `fetch` n'est pas reconnu comme XHR. Le firewall enregistre donc `/api/comptes/courant/transactions` comme `target_path`, et après un login réussi l'utilisateur y est redirigé. Turbo reçoit du JSON et l'utilisateur reste bloqué sur `/login` (reproduit dans le navigateur : logout, `fetch` de l'API, login, puis log « Authenticator successful » suivi de `api_account_transactions`). Cela arrive dès que la session expire alors que la page reste ouverte, avec « Recharger » ou avec un retour arrière qui remonte le composant. **Corrigé** : le `fetch` envoie `X-Requested-With: XMLHttpRequest`. Le test fonctionnel `testAnonymousXhrIsNotStoredAsLoginTarget` vérifie l'absence de `_security.main.target_path`, et il échoue bien sans l'en-tête. L'E2E vérifie que l'en-tête est envoyé.
- [x] **[CONV] Sélecteurs E2E hors `data-test`** — `tests/e2e/react.spec.ts:45,52` — `a[href="/"]:visible` et `[data-test="react-island"] section` contreviennent à la règle critique de CLAUDE.md (« Playwright : sélecteurs `data-test` »). **Corrigé** : `data-test="nav-{{ item.route }}"` sur les liens de navigation (barre latérale et onglets) et `data-test="react-account-transactions"` sur la racine du composant.

## Mineurs

- [x] **[BUG] Date affichée dans le fuseau de l'appareil** — `assets/react/src/AccountTransactions.jsx:67` — `parseISO` d'un minuit Europe/Paris s'affiche à la veille sur un appareil en UTC−x. **Corrigé** : `formatDay()` ne formate que `AAAA-MM-JJ`.
- [x] **[PERF] React et date-fns chargés sur toutes les pages (≈ 91 ko gzip)** — `assets/app.js:1` — **Corrigé** : contrôleur UX React en `fetch: lazy`, et registre `assets/react/components.js` en `React.lazy()` (Babel compile vers `assets/react/build/`, hors de la découverte automatique). Sur `/`, seul le cœur de React (≈ 3,7 ko gzip) est chargé ; le reste arrive au montage, Turbo compris. Vérifié sur le web et Android. ADR-0005 et `stack.md` réalignés.
- [x] **[STYLE] Helper `login()` dupliqué dans trois classes de test fonctionnel** — `tests/Functional/Api/AccountTransactionsControllerTest.php`, `tests/Functional/Page/ReactPageTest.php` — **Corrigé** : trait `tests/Functional/LogsInAdmin.php`, utilisé aussi par `ScaFlowTest` et `OnboardingPageTest` (qui dupliquait le même code).

## Points positifs

- **Risques levés avant de coder** : une seule instance de React vérifiée dans le vendoring, `date-fns/locale` (780 ko) remplacé par la locale `fr` (7 ko), et le piège `jsxDEV` de Babel 8 résolu par `development: false`.
- **Sources JSX non publiées** : `excluded_patterns` évite que `assets/react/src` se retrouve dans `public/assets`, ce qui a été vérifié après `make build`.
- **Build intégré partout où AssetMapper compile** (`install`, `build`, `prod`, plus le worker dev) : un clone propre ne peut pas livrer de page sans composant.
- **Robustesse du `fetch`** : `AbortController` au démontage (pas de `setState` après un changement de page Turbo), et `Content-Type` vérifié pour qu'une redirection HTML ne soit jamais parsée comme du JSON.
- **Validation de bout en bout** : E2E avec aller-retour Turbo, et Android contrôlé dans les logs serveur, pas seulement à l'œil.

## Hors review (à vérifier en environnement réel)

- Dérouler la checklist iOS (`checklist-native.md`, lignes 2 à 5).
- Redémarrer `symfony server` pour que le worker `react` soit pris en compte.
- **Contrepartie du chargement à la demande (vérifiée)** : sans `npm run react:build`, **toutes les pages** répondent 500 (« Unable to find asset ./build/AccountTransactions.js », `missing_import_mode: strict`), tests fonctionnels compris. Avant, seule `/react` était cassée. Couvert par `make install`, `make build`, `make prod` et le worker. Après un `git pull` qui ajoute un composant, il faut que le worker tourne ou lancer `npm run react:build`.
- `playwright.config.ts` pointe par défaut sur `https://template.wip` (préexistant) : lancer les E2E avec `PLAYWRIGHT_BASE_URL=https://nevertime.wip`.
