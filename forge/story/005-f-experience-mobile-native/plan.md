# Plan technique — L'app bancaire adopte la navigation native sur mobile, sans perdre la cohérence desktop

> **But** : décider comment les shells Hotwire Native (iOS, Android) prennent en charge la navigation (onglets, barre de titre, modales) et comment les gabarits Twig s'adaptent selon le contexte, sans régression navigateur
> **Story** : `forge/story/005-f-experience-mobile-native/`
> **Amont** : `pitch.md`

## Approche retenue

**Trois couches, une seule source de vérité.** Le serveur reste le maître de la navigation :

1. **Path configuration (serveur → natif).** `AppNativeConfiguration` sert deux fichiers, `/config/ios_v1.json` et `/config/android_v1.json`, construits à partir de la même liste de règles. Cette liste porte le comportement de chaque URL : `context` (`default` ou `modal`), `pull_to_refresh_enabled`, et l'écran à utiliser (`view_controller` pour iOS, `uri` pour Android). La règle générique `.*` passe **en tête** : Hotwire fusionne les règles dans l'ordre et la dernière gagne. Dans l'ordre actuel, `.*` écrase la modale de `/login`. Les deux shells **chargent** cette configuration (`Hotwire.loadPathConfiguration`), ce qu'iOS ne fait pas aujourd'hui.
2. **Shells natifs.** Ils posent le chrome système :
   - **iOS** : `HotwireTabBarController` (Hotwire iOS ≥ 1.2, installé 1.3.1) avec trois `HotwireTab` (Comptes `/`, Cartes `/cartes`, Profil `/profil`), `lazyLoadTabs: true`.
   - **Android** : `HotwireBottomNavigationController` + `HotwireBottomTab` (Android ≥ 1.2, installé 1.4.1), une `NavigatorHost` par onglet, chargement paresseux.
   - **Plein écran** : par défaut, chaque écran utilise le contrôleur et le fragment standards de Hotwire, donc barre de titre système neutre alimentée par `<title>`, avec retour. Seul l'accueil (`^/$`) demande un écran plein écran (règle 11) : `FullScreenWebViewController` côté iOS, résolu dans `NavigatorDelegate.handle(proposal:)` quand `view_controller == "full_screen"` ; `FullScreenWebFragment` côté Android, dont l'URI devient spécifique (`hotwire://fragment/web/full_screen`) au lieu de remplacer la destination par défaut.
   - **Ce qui disparaît** : le `FullScreenNavigationController` global (iOS) et le `contentInsetAdjustmentBehavior = .never` appliqué à toutes les WebView. Seul l'écran plein écran bascule l'inset, à son activation, car la WebView est partagée par les écrans d'un même navigator.
3. **Gabarits Twig (serveur → web).** `ux_is_native()` (Symfony UX Native, détection par User-Agent `Hotwire Native`) sert à **ne pas rendre** le chrome que l'app affiche déjà : sidebar, barre d'onglets web, liens « retour », titres de page en double (règle 10), padding bas réservé à la barre d'onglets web. Le `<title>` se résume au nom de l'écran dans l'app (« Compte courant ») et garde son suffixe « · Nevertime Solutions » dans le navigateur. La navigation commune (Comptes, Cartes, Profil) est définie **une seule fois** dans `bank/base.html.twig` et sert à la sidebar et à la barre d'onglets web. Les libellés des onglets natifs la répètent à la main (trois chaînes par shell).

**Fermeture de l'ouverture de compte.** `/ouverture-de-compte` est déclarée `modal` dans la path configuration. Les liens « quitter » et « retour à l'accueil » du parcours pointent vers une nouvelle route de fermeture, qui répond `NativeNavigator::redirectOrToRoute(HistoricalLocation::Refresh, 'app_bank_home')` :
- dans l'app, la modale se ferme et l'écran du dessous est rafraîchi (règle 7) ;
- dans le navigateur, on obtient une redirection 303 vers l'accueil.

Pour cela, il faut importer les routes UX Native (`@UXNativeBundle/config/routes.php`), absentes aujourd'hui. Les règles `*_historical_location` sont intégrées à Hotwire iOS et Android : il n'y a rien à ajouter dans la path configuration.

**Transitions.** La view transition Turbo (`assets/turbo.js`) est désactivée quand le User-Agent contient `Hotwire Native` : dans l'app, l'animation de changement d'écran est celle de la pile native.

### Alternatives écartées

| Alternative | Pourquoi écartée |
|---|---|
| Masquer le chrome web en CSS (`[data-native] .web-tab-bar { display: none }`) | Le markup part quand même, et Turbo peut afficher un instant le chrome web avant que la classe s'applique. Rendu serveur plus propre, et testable en fonctionnel. |
| Garder `FullScreenNavigationController` et piloter la barre via un bridge component | C'est réinventer ce que la path configuration (`view_controller` / `uri`) fait déjà. Ajoute un aller-retour JS → natif à chaque écran, avec un clignotement de la barre. |
| Un seul navigator avec une barre d'onglets web (statu quo amélioré) | Pas de pile par onglet (règle 4), ni de barre d'onglets système (règle 3). |
| Barre d'onglets construite à la main (`UITabBarController` / `BottomNavigationView` + plusieurs `Navigator`) | Hotwire 1.2+ fournit exactement ce composant, avec le chargement paresseux et le routage vers l'onglet actif. |
| `HistoricalLocation::Recede` pour fermer l'onboarding | Ferme la modale sans rafraîchir l'écran du dessous, alors que le pitch demande de « retrouver l'écran d'origine, à jour ». |

## Modèle de données

Aucun impact modèle.

## Périmètre

- `src/Native/AppNativeConfiguration.php` : règles partagées (`.*` en tête, `^/$` plein écran, `/login$` et `/ouverture-de-compte$` en modale), deux configurations iOS et Android.
- `config/routes/ux_native.yaml` (nouveau) : import des routes historiques UX Native.
- `src/Controller/OnboardingController.php` : route de fermeture du parcours via `NativeNavigator`.
- `templates/bank/base.html.twig` : navigation commune réduite à trois sections, chrome conditionné par `ux_is_native()`, `<title>` court dans l'app.
- `templates/bank/{home,account,cards,profile}.html.twig`, `templates/page/{webauthn,sca,react}.html.twig` : titres d'écran, retour et titres en double masqués dans l'app ; section « Labo » (trois lignes) dans le Profil.
- `templates/onboarding/base.html.twig`, `templates/components/OnboardingFlow/_success.html.twig` : liens de sortie vers la route de fermeture.
- `assets/turbo.js` : pas de view transition dans l'app.
- `ios/nevertime/` : `SceneDelegate` (barre d'onglets), `nevertimeApp.swift` (chargement de la path configuration, retrait des réglages plein écran globaux), `FullScreenWebViewController` (nouveau), délégué de navigator ; suppression de `FullScreenNavigationController`.
- `android/app/src/main/` : `MainActivity` (barre de navigation inférieure), `activity_main.xml` (trois `NavigatorHost` + `BottomNavigationView`), menu et icônes des onglets, `NevertimeApplication` (chargement de la path configuration, destination par défaut rendue à Hotwire), `FullScreenWebFragment` (URI dédiée).

## Hors scope

- **Bridge components de barre de titre (`button`, `menu`)** : hors scope au pitch.
- **Configuration locale embarquée dans les apps** (fichier JSON en ressource, en secours du distant) : la démo tourne toujours avec le serveur joignable. La configuration distante seule suffit, comme aujourd'hui pour les assets.
- **`ux:native:build-configs` en prod** : la cible de prod n'est pas définie (`forge/stack.md`). En dev, les configurations sont servies dynamiquement.
- **Rafraîchissement des autres onglets après connexion ou déconnexion** : avec le chargement paresseux, un onglet chargé avant la déconnexion garde son contenu jusqu'au prochain tirer-vers-le-bas. Acceptable pour la démo, qui démarre connectée (vision).
- **Backoffice et page Design System** : gabarits distincts, non touchés.
- **Amendement de `forge/vision.md` (Android)** : décision produit, via `/forge:vision`.

## Stratégie de test

| Code | Type | Ce qu'on vérifie |
|---|---|---|
| `tests/Unit/Native/AppNativeConfigurationTest.php` | unit | Ordre des règles (`.*` en premier) ; `^/$` porte `view_controller: full_screen` et `uri: hotwire://fragment/web/full_screen` ; `/login$` et `/ouverture-de-compte$` en `modal` sans pull-to-refresh ; les configurations iOS et Android partagent les mêmes règles. |
| `tests/Functional/Bank/NavigationTest.php` | functional | Navigateur : la navigation liste exactement Comptes, Cartes, Profil (règles 1 et 6) ; le Profil contient la section Labo avec trois liens vers `/webauthn`, `/sca` et `/react` (règle 2) ; le détail de compte affiche le lien retour ; `<title>` suffixé. |
| `tests/Functional/Bank/NativeChromeTest.php` | functional | User-Agent Hotwire Native : pas de barre d'onglets web ni de sidebar (règle 3) ; pas de lien retour sur le détail de compte (règle 5) ; `<title>` réduit au nom de l'écran ; pas de titre de page identique au `<title>` sur Cartes (règle 10). |
| `tests/Functional/Onboarding/OnboardingCloseTest.php` | functional | Route de fermeture : 303 vers `/refresh_historical_location` avec le User-Agent natif, 303 vers `/` sans (règle 7) ; route publique comme le reste du parcours. |
| `tests/e2e/navigation.spec.ts` | E2E | Desktop : sidebar à trois entrées, Labo depuis le Profil vers SCA. Mobile (viewport iPhone) : barre d'onglets web à trois entrées. Contexte au User-Agent Hotwire Native : aucune barre d'onglets web. |
| `forge/story/005-f-experience-mobile-native/checklist-native.md` | manuel | Critères d'acceptation natifs, sur simulateur iOS (DeviceHub) et émulateur Android (`Pixel_10_Pro`) : onglets système, pile par onglet, titre et retour système (bouton et geste), accueil plein écran, onboarding en modale fermé puis accueil rafraîchi, tirer-vers-le-bas, absence de doublon, thème sombre, non-régression SCA et WebAuthn depuis le Labo. |

Les tests existants qui touchent la navigation (`tests/e2e/react.spec.ts` clique `nav-app_bank_home`, `tests/e2e/onboarding.spec.ts` utilise `onboarding-quit` et `onboarding-success-home`) restent verts. Les `data-test` sont conservés.

**Hors scope tests** :

- Rendu natif (barres système, gestes, modales) : non automatisable dans la stack du projet (pas de XCUITest ni d'Espresso). Il est couvert par la checklist native.
- Le JSON servi en HTTP (`/config/*.json`) : servi par le listener de dev de UX Native, dont on ne teste pas le comportement. Le test unitaire couvre le contenu.

## Ordre d'exécution

1. [x] **Path configuration partagée** — règles communes iOS et Android, `.*` en tête, accueil plein écran, `/login` et `/ouverture-de-compte` en modale ; ajout de `/config/android_v1.json`. Vérification : `AppNativeConfigurationTest` vert ; `curl -sk https://nevertime.wip/config/android_v1.json` renvoie les règles dans l'ordre attendu.
2. [x] **Navigation web commune et Labo** — trois sections dans `bank/base.html.twig` (sidebar et barre d'onglets web) ; section Labo (trois lignes) dans le Profil. Vérification : `NavigationTest` vert ; `make test` sans régression.
3. [x] **Chrome web conditionnel** — `ux_is_native()` dans `bank/base` et les écrans client : barre d'onglets, sidebar, padding bas, liens retour et titres en double masqués ; `<title>` court dans l'app ; pas de view transition Turbo dans l'app. Vérification : `NativeChromeTest` vert ; rendu navigateur inchangé sur `/`, `/comptes/courant`, `/cartes`, `/profil` (desktop et viewport mobile).
4. [x] **Fermeture de l'onboarding** — import des routes UX Native, route de fermeture via `NativeNavigator`, liens « quitter » et « retour à l'accueil » rebranchés. Vérification : `OnboardingCloseTest` vert ; `tests/e2e/onboarding.spec.ts` vert.
5. [x] **E2E navigation** — `tests/e2e/navigation.spec.ts`. Vérification : `make test-e2e` vert.
6. [ ] **Shell iOS** — `HotwireTabBarController` à trois onglets (SF Symbols), chargement de la path configuration distante, `FullScreenWebViewController` résolu par le délégué de navigator, retrait de `FullScreenNavigationController` et de l'inset global ; bridge `sca` toujours enregistré. Vérification : `xcodebuild -scheme nevertime` compile ; lignes iOS de la checklist native cochées sur simulateur.
7. [x] **Shell Android** — `HotwireBottomNavigationController` à trois onglets (icônes vectorielles), une `NavigatorHost` par onglet, chargement de la path configuration distante, destination par défaut rendue à `HotwireWebFragment`, `FullScreenWebFragment` sur son URI dédiée ; `WebAuthnWebView` et bridge `sca` inchangés. Vérification : `./gradlew assembleDebug` ; lignes Android de la checklist native cochées sur émulateur.
8. [x] **Qualité** — Vérification : `make quality` et `make ci` verts.

## Critères de sortie

- [x] `make ci` vert (CS-Fixer, PHPStan niveau 9, PHPUnit).
- [x] `make test-e2e` vert, sans régression sur `login`, `onboarding`, `react` et `backoffice`.
- [x] `xcodebuild -scheme nevertime` et `./gradlew assembleDebug` compilent sans erreur.
- [ ] `checklist-native.md` entièrement cochée sur iOS et Android.
- [x] Suite de tests du projet verte, sans régression.

## Risques et mitigations

| Risque | Probabilité | Mitigation |
|---|---|---|
| WebView partagée par les écrans d'un navigator iOS : basculer `contentInsetAdjustmentBehavior` sur l'accueil décale le contenu des écrans voisins | moyenne | Bascule à l'activation et à la désactivation de la WebView dans `FullScreenWebViewController` (`visitableDidActivateWebView` / `visitableWillDeactivateWebView`). Ligne dédiée dans la checklist : aller-retour accueil ↔ détail, puis tirer-vers-le-bas. |
| `env(safe-area-inset-top)` des bandeaux web, sous une barre de titre système, crée un espace vide en haut des écrans | moyenne | Dans l'app, le padding haut des bandeaux ne garde `env(safe-area-inset-top)` que sur l'accueil (étape 3). Contrôle visuel dans la checklist. |
| Connexion requise avec plusieurs onglets : plusieurs modales de connexion, ou onglets vides après connexion | moyenne | Chargement paresseux sur les deux plateformes : seul l'onglet actif se charge. Les cookies de session sont partagés entre navigators (même data store WebView). Ligne de checklist : lancement déconnecté → une seule modale → onglets Cartes et Profil chargés connectés. |
| Android : les règles `*_historical_location` intégrées n'ont pas le comportement attendu (modale non fermée, écran non rafraîchi) | faible | Vérifié dans la checklist. En repli, déclarer explicitement la règle `/refresh_historical_location` dans la configuration Android. |
| Rupture du bridge SCA : `ScaComponent` iOS présente sa modale depuis `delegate?.destination`, qui devient un écran poussé dans l'onglet Profil | faible | Ligne de checklist : enrôlement puis signature SCA depuis Profil → Labo → SCA, sur les deux plateformes. |
| Titres de page vides dans la barre système (gabarit qui ne définit pas de titre court) | faible | Le bloc de titre court reçoit un défaut (« Nevertime Solutions ») ; `NativeChromeTest` vérifie le `<title>` des quatre écrans client. |

## Questions ouvertes

- **Libellés et icônes des onglets natifs dupliqués dans trois endroits (Twig, Swift, Kotlin)** : options : (a) duplication assumée, trois chaînes par shell ; (b) le shell lit les onglets depuis un endpoint JSON du serveur. Recommandé : (a), la liste ne bouge pas et (b) ajouterait un appel réseau au démarrage avant le premier écran.
- **Amendement de la vision (Android)** : à porter par `/forge:vision`, hors implémentation. Recommandé : nuancer en « Android maintenu à parité, pas cible de démo ».

## Écarts d'implémentation

- Motif de l'accueil `^/?$` au lieu de `^/$` — l'onglet Comptes démarre sur l'URL racine sans slash : chemin vide, que `^/$` ne reconnaissait pas (accueil affiché avec barre de titre sur Android).
- Règle modale étendue de `/ouverture-de-compte$` à `^/ouverture-de-compte` — la route de fermeture doit être visitée **dans** la modale : sinon la modale se fermait d'abord, puis la redirection « refresh » rechargeait `/fermer` en boucle (~60 req/s observées sur Android).
- Connexion en modale par **401** (non prévu) — au démarrage, la redirection 302 vers `/login` était suivie par la WebView sans repasser par le routeur Hotwire : la connexion s'affichait dans l'onglet, barre d'onglets visible (règle 8 non tenue). Désormais :
  - `NativeAppEntryPoint` répond 401 à l'app (redirection inchangée pour le navigateur) ;
  - les apps ouvrent `/login` en modale sur 401 (`SceneDelegate.visitableDidFailRequest` iOS, `AppWebFragment` Android, nouveau fragment web par défaut) ;
  - `NativeAppLoginSuccessListener` redirige l'app vers `refresh_historical_location` après connexion ;
  - la déconnexion cible `app_login`.
  Le `replace_root` posé un temps sur l'accueil a été retiré : il n'est plus utile, et il aurait remplacé la racine de l'onglet Profil après une déconnexion. Tests : `NativeAppAuthenticationTest`.
- Connexion **non fermable** (choix utilisateur) — sans cela, fermer la modale de connexion révélait les onglets hors session.
  - **Configuration** : `/login` reçoit `view_controller`/`uri` `authentication`, et `modal_dismiss_gesture_enabled: false` (aussi sur l'ouverture de compte, qui peut être poussée dans la connexion).
  - **iOS** : `AppWebViewController` (écran web par défaut) ne garde le bouton « OK » qu'à la racine d'une modale fermable.
  - **Android** : `AuthenticationWebFragment` n'a pas de croix, et le retour système quitte l'app.
- Palette Android neutre (règle 12) — sans couleurs définies, Material 3 teintait la barre de titre et la barre d'onglets en lavande. Les surfaces passent en blanc (clair) ou ardoise `#0F172A` (sombre), avec un indicateur d'onglet ardoise (`values/colors.xml`, `values-night/colors.xml`, thèmes). Attention : après l'ajout d'un fichier de ressources `values-night`, un build incrémental peut l'ignorer ; faire `./gradlew clean assembleDebug`.
- Onglet sélectionné conservé quand l'activité Android est recréée (rotation, changement de thème) — sinon la barre d'onglets restaurait sa sélection alors que le contenu repartait sur Comptes.
- Page de connexion dans l'app sans marge de barre d'état (`security.html.twig`, `login.html.twig`) — sous une barre de titre système, elle laissait un grand espace vide sur Android.
- Fichier statique périmé `public/config/ios_v1.json` (ancien `ux-native:dump`, ignoré par git) supprimé — servi par le serveur web avant la config dynamique, il imposait l'ancienne règle `.*` en dernier (connexion non modale sur iOS). Son en-tête `Last-Modified` le gardait aussi en cache HTTP côté iOS : caches de l'app vidés sur le simulateur.
- Première ouverture après installation (aucune config en cache) : la première visite peut partir avant la config distante (accueil avec barre de titre jusqu'à la relance). Hors scope du plan (config locale embarquée) ; contourné en relançant l'app avant une démo.
- Routes `*_historical_location` ouvertes en `PUBLIC_ACCESS` (`security.yaml`) — l'onboarding est public : un visiteur anonyme qui le quitte aurait été redirigé vers `/login` au lieu de fermer la modale.
- En-tête web de l'onboarding (marque + croix) masqué dans l'app, et `showDoneButtonOnModals` activé sur iOS — sinon deux croix de fermeture (règle 10) et aucune fermeture système sur iOS. Test `OnboardingNativeTest` ajouté.
- `<title>` court aussi sur la page de connexion (« Connexion ») — même règle que les écrans client, la page s'affiche dans la barre système.
- Tests du détail de compte : Meilisearch remplacé par un serveur injoignable dans le conteneur de test — aucun test n'affichait cette page, qui dépend de l'index `transactions_test` (inexistant hors Docker) ; la page bascule sur son état « recherche indisponible ».
- Identifiant iOS `FullScreenWebViewController.viewControllerIdentifier` au lieu de `PathConfigurationIdentifiable` — `VisitableViewController` déclare déjà `pathConfigurationIdentifier`, non redéfinissable.
- Étape 6 non cochée — l'app iOS compile et se lance (barre d'onglets système et titre « Connexion » vérifiés par capture), mais le parcours iOS de `checklist-native.md` reste à dérouler à la main : aucun outil de tap simulateur sur ce poste (pas d'`idb` ni d'`axe`, clics DeviceHub refusés).
- Icônes claires de la barre d'état sur l'accueil Android : essayé puis retiré — le changement d'onglet ne met pas l'accueil en pause, les icônes restaient blanches sur les autres onglets. Défaut préexistant, noté dans la checklist.

