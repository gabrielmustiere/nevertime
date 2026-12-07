# Plan technique — POC SCA : bridge component Hotwire Native vers un faux SDK Treezor

> **But** : figer le comment d'une évolution technique — brique retenue, métriques, bascule et rollback.
> **Registre** : technique
> **Story** : `forge/story/002-t-poc-sca-bridge-faux-sdk/`
> **Amont** : aucun
> **ADR** : `forge/adr/0004-sca-treezor-sdk-mobile-bridge-hotwire-native.md`

## Motivation

L'[ADR-0004](../../adr/0004-sca-treezor-sdk-mobile-bridge-hotwire-native.md) (statut `proposed`) retient, pour un projet client bancaire branché sur Treezor, le **SDK mobile SCA** intégré via un **bridge component Hotwire Native**, avec PIN et récapitulatif en écran natif. Aucune brique de ce choix n'existe aujourd'hui : `@hotwired/hotwire-native-bridge` est déclaré dans `importmap.php` mais **aucun `BridgeComponent`** n'est utilisé, ni côté web, ni en Swift, ni en Kotlin.

Le vrai SDK est privé (accès sur contrat Treezor ; le wrapper public `react-native-treezor-sca` a été dépublié de npm le 2024-07-14). On ne peut donc éprouver que **ce qui dépend de nous** : le contrat web ↔ natif, l'écran natif de PIN/récap, la gestion d'erreurs, et la vérification serveur que la preuve couvre bien l'opération affichée. Ce POC le fait avec un **faux SDK** qui signe réellement (ES256) derrière une interface que le SDK Treezor remplacera.

**Pourquoi maintenant** : arriver chez Treezor (premier contact à venir, cf. suites de l'ADR-0004) avec une intégration qui tourne sur iOS et Android et des questions précises, et lever avant tout engagement contractuel les risques d'intégration Hotwire Native qui ne dépendent pas de Treezor.

## Approche retenue

Une **page labo `/sca`** (sur le modèle de `/webauthn`, `src/Controller/PageController.php`) déclenche quatre actions via un **bridge component `sca`** : un contrôleur Stimulus `BridgeComponent` côté web, un `BridgeComponent` Swift et un Kotlin côté natif. Chaque composant natif délègue à une interface **`ScaSdk`** dont l'unique implémentation est **`FakeScaSdk`** : clé P-256 (Secure Enclave, repli Keychain sur simulateur ; AndroidKeyStore), PIN 6 chiffres haché, biométrie au choix (`LAContext` / `BiometricPrompt`), compteur de 3 essais. La saisie du PIN et le récapitulatif (montant, bénéficiaire, IBAN **lus depuis le `body` signé**) s'affichent dans des **écrans natifs** : le PIN ne transite jamais par le JS. À l'enrôlement, comme le vrai SDK, le faux SDK appelle **lui-même** un endpoint « faux Treezor » avec `{activationCode, publicKey}` ; le bridge ne renvoie que succès/erreur.

Côté Symfony, un domaine `src/Sca/` porte une entité **`ScaWallet`** (un par utilisateur : statut, code d'activation 20 min, clé publique), un `ScaWalletManager` (créer / activer / supprimer) et un **`FakeTreezor\ProofVerifier`** qui joue le rôle de l'API Treezor : il vérifie la signature ES256 du JWS avec `openssl` et contrôle que le payload `{url, body}` est **exactement** l'opération soumise (dynamic linking). Dans la cible réelle, ce vérificateur et l'endpoint d'activation disparaissent au profit de l'API Treezor ; l'interface `ScaSdk` et le contrat du bridge restent.

**Contrat du bridge `sca`** (identique iOS/Android, calqué sur le vrai SDK) :

| Événement | Données envoyées | Réponse |
|---|---|---|
| `enroll` | `{activationCode, activationUrl}` | `{ok: true}` ou `{error: 498 \| 499 \| "network"}` |
| `sign` | `{url, body}` | `{jws}` ou `{error: 405 \| 423 \| 499}` |
| `changePin` | — | `{ok: true}` ou `{error: 405 \| 423 \| 499}` |
| `reset` | — | `{ok: true}` |

Codes : `405` 3ᵉ PIN faux (le wallet passe verrouillé), `423` wallet verrouillé, `498` code d'activation invalide/expiré/déjà utilisé, `499` annulation par l'utilisateur.

**Impact sur les clients existants** :

- Aucun : nouvelle page, nouvelles routes, nouveaux composants natifs. `webauthn_controller.js`, `/webauthn`, `WebAuthnWebView` et la configuration Hotwire existante ne changent pas de comportement.
- `AppDelegate` (iOS) et `NevertimeApplication` (Android) gagnent un enregistrement de bridge component, sans effet sur les écrans existants.

### Mécanismes mobilisés

- **Pattern** : bridge component Hotwire Native (message web → natif → réponse) ; interface + implémentation factice remplaçable (`ScaSdk` / `FakeScaSdk`) ; service manager + repository côté serveur (`Controller → Manager → Repository → Entity`).
- **Lib / composant** :
  - Web : `@hotwired/hotwire-native-bridge` 1.2.2, **déjà dans l'importmap**.
  - iOS : CryptoKit, Security (Keychain), LocalAuthentication — frameworks système, aucune dépendance SPM ajoutée.
  - Android : **nouvelle dépendance** `androidx.biometric:biometric` (Gradle, `libs.versions.toml`) ; AndroidKeyStore et client HTTP de la plateforme.
  - PHP : extension `openssl` (déjà chargée) — **aucune lib JOSE ajoutée**, conversion de la signature JWS brute (r‖s) en DER faite à la main.
- **Mécanisme d'extension** : `Hotwire.registerBridgeComponents(...)` des deux SDK Hotwire Native ; contrôleurs Stimulus auto-chargés par le StimulusBundle ; route attributaire, entité Doctrine + migration générée ; règle `access_control` pour l'endpoint public. Aucune modification de dépendance tierce.

### Alternatives écartées

| Alternative | Pourquoi écartée |
|---|---|
| JWS factice non signé (payload réel, signature bidon) | Écarté par l'utilisateur au profit d'une vraie signature ES256, pour que le refus d'une preuve falsifiée soit réellement démontré. |
| Clé publique transmise via le JS (bridge → JS → Symfony) | Le contrat du bridge divergerait du vrai SDK (qui parle directement à Treezor) et devrait changer à la bascule. |
| État du wallet en session uniquement | La clé serait perdue au logout alors que l'appareil garde son wallet : désynchronisation qui fausse le test du flux. |
| Virement factice intégré à la démo bancaire | Ajoute une feature au périmètre (relève de `/forge:feature-pitch`) ; la page labo isole le POC du domaine `Bank/`. |
| Lib JOSE PHP (`web-token/jwt-library`) | Le vérificateur est du code « faux Treezor » jetable : `openssl` suffit, pas de dépendance pour un usage unique. |
| Écrans SCA 100 % natifs | Écarté par l'ADR-0004 : duplique les parcours et sort du web-first. |

## Modèle de données

Nouvelle entité **`App\Entity\ScaWallet`** (table `sca_wallet`), une ligne par utilisateur :

| Champ PHP | Colonne | Type | Contrainte |
|---|---|---|---|
| `id` | `id` | int | PK |
| `user` | `user_id` | OneToOne → `User` | unique, NOT NULL, `onDelete: CASCADE` |
| `status` | `status` | `ScaWalletStatus` (backed string enum `src/Enum/Type/`) : `pending`, `active` | NOT NULL |
| `activationCode` | `activation_code` | string(64) | nullable, unique — vidé une fois consommé |
| `activationCodeExpiresAt` | `activation_code_expires_at` | datetime_immutable | nullable |
| `publicKey` | `public_key` | text (PEM) | nullable tant que `pending` |
| `createdAt` | `created_at` | datetime_immutable | NOT NULL |

Migration générée par `symfony console make:migration`. Table neuve : aucun backfill. Le verrouillage (405/423) est un état **du faux SDK sur l'appareil**, comme avec le vrai SDK ; il n'est pas modélisé côté serveur.

## Périmètre

### Fichiers à créer

| Fichier | Rôle |
|---|---|
| `src/Entity/ScaWallet.php` | Entité wallet SCA factice (statut, code d'activation, clé publique). |
| `src/Repository/ScaWalletRepository.php` | `findOneByUser()`, `findOneByActivationCode()`. |
| `src/Enum/Type/ScaWalletStatus.php` | Enum `pending` / `active`. |
| `src/Sca/ScaWalletManager.php` | Créer un wallet `pending` (code aléatoire, expiration 20 min, remplace l'existant), activer (code valide → `active` + clé publique, sinon exception 498), supprimer. |
| `src/Sca/FakeTreezor/ProofVerifier.php` | Vérifie un JWS ES256 avec la clé publique du wallet actif et que `{url, body}` du payload égale l'opération soumise. |
| `src/Sca/Exception/InvalidActivationCodeException.php` | Code d'activation inconnu, expiré ou consommé (→ 498). |
| `src/Sca/Exception/InvalidProofException.php` | Signature invalide, payload divergent ou wallet absent/inactif. |
| `src/Controller/ScaController.php` | `GET /sca`, `POST /sca/wallet`, `DELETE /sca/wallet`, `POST /sca/transfer`. |
| `src/Controller/FakeTreezorController.php` | `POST /fake-treezor/sca/activate` (appelé par le faux SDK natif). |
| `migrations/VersionXXXX.php` | Création de `sca_wallet` (générée). |
| `templates/page/sca.html.twig` | Page labo : état du wallet, boutons Activer / Signer un virement factice / Changer le PIN / Supprimer, zone de résultat (`data-test`). |
| `assets/controllers/bridge/sca_controller.js` | `BridgeComponent` (`component = "sca"`) : orchestre fetch Symfony ↔ `send()` natif ; message « disponible uniquement dans l'app » si `!enabled`. |
| `ios/nevertime/Sca/ScaSdk.swift` | Protocole du SDK + erreurs (`ScaError` 405/423/498/499/network). |
| `ios/nevertime/Sca/FakeScaSdk.swift` | Clé P-256 (Secure Enclave ou Keychain sur simulateur), hash PIN, compteur, `LAContext`, POST d'activation, signature JWS ES256. |
| `ios/nevertime/Sca/ScaComponent.swift` | `BridgeComponent` `sca` : route les 4 événements vers `ScaSdk` et les écrans natifs, répond au web. |
| `ios/nevertime/Sca/ScaPinViewController.swift` | Saisie/création du PIN (6 chiffres) et option biométrie. |
| `ios/nevertime/Sca/ScaRecapViewController.swift` | Récapitulatif construit depuis `body` (montant, bénéficiaire, IBAN) avant signature. |
| `android/app/src/main/java/net/technao/nevertime/sca/ScaSdk.kt` | Interface du SDK + erreurs. |
| `android/app/src/main/java/net/technao/nevertime/sca/FakeScaSdk.kt` | Clé EC P-256 AndroidKeyStore, hash PIN, compteur, `BiometricPrompt`, POST d'activation, JWS ES256. |
| `android/app/src/main/java/net/technao/nevertime/sca/ScaComponent.kt` | `BridgeComponent` `sca`. |
| `android/app/src/main/java/net/technao/nevertime/sca/ScaPinDialog.kt` | Saisie/création du PIN natif. |
| `android/app/src/main/java/net/technao/nevertime/sca/ScaRecapDialog.kt` | Récapitulatif natif depuis `body`. |
| `tests/Unit/Sca/ProofVerifierTest.php` | JWS valide ; signature d'une autre clé ; payload `body` modifié ; `url` différente ; JWS malformé. |
| `tests/Unit/Sca/ScaWalletManagerTest.php` | Création (code + expiration), activation nominale, code expiré, code déjà consommé, code inconnu. |
| `tests/Functional/Sca/ScaFlowTest.php` | Endpoints : création wallet, activation, 498, virement accepté, `body` altéré rejeté, suppression, accès anonyme refusé sur `/sca/*`. |
| `forge/story/002-t-poc-sca-bridge-faux-sdk/checklist-native.md` | Checklist manuelle iOS + Android (critères de sortie natifs). |

### Fichiers à modifier

| Fichier | Modification |
|---|---|
| `config/packages/security.yaml` | `access_control` : `^/fake-treezor/` en `PUBLIC_ACCESS` (le code d'activation est le credential), avant la règle `^/`. |
| `ios/nevertime/nevertimeApp.swift` | `Hotwire.registerBridgeComponents([ScaComponent.self])`. |
| `android/app/src/main/java/net/technao/nevertime/NevertimeApplication.kt` | `Hotwire.registerBridgeComponents(BridgeComponentFactory("sca", ::ScaComponent))`. |
| `android/gradle/libs.versions.toml` | Version + alias `androidx-biometric`. |
| `android/app/build.gradle.kts` | `implementation(libs.androidx.biometric)`. |
| `forge/adr/0004-sca-treezor-sdk-mobile-bridge-hotwire-native.md` | Lier ce POC dans `Links` et consigner ses enseignements dans le contexte. |

Les nouveaux fichiers Swift sont pris en compte sans édition du `project.pbxproj` (groupes synchronisés `PBXFileSystemSynchronizedRootGroup`).

## Hors scope

- **Vrai SDK Treezor et API Treezor** : accès sur contrat, non obtenu (étape 2 du POC).
- **Push et cross-device desktop** : dépend du vrai SDK et d'un compte Apple payant.
- **Compte Apple Developer payant** : non requis ici (pas de push, pas d'App Groups).
- **Erreurs `406` / `428` / `511`** : non simulées (pas de déclencheur naturel).
- **Déverrouillage par preuve, swap d'appareil, suppression après 6 mois** : cycle de vie du vrai wallet.
- **Intégration à la démo bancaire** (virement réel dans `Bank/`) : relèverait d'une feature.
- **Tests natifs automatisés** (XCTest / JUnit) : le faux SDK est jetable ; vérification manuelle.

## Impacts transverses

- **Modules clients impactés** : aucun module existant ; ajout d'un enregistrement dans `AppDelegate` et `NevertimeApplication`.
- **Migration de données** : création de la table `sca_wallet`, sans reprise de données.
- **Impacts prod / infra** : aucun (POC local, aucune distribution). Le code natif doit joindre `https://nevertime.wip` **hors WebView** (proxy + CA Symfony) — risque levé en étape 1.
- **Droits d'accès** : `/sca/*` derrière `ROLE_USER` (règle `^/` existante) ; `/fake-treezor/*` public, protégé par le code d'activation aléatoire, à usage unique, 20 min.
- **Sécurité** :
  - Le PIN ne quitte jamais le natif : aucun champ PIN dans les messages du bridge (vérifié en checklist).
  - Le serveur rejette toute preuve dont le payload diffère de l'opération soumise (test fonctionnel dédié).
  - Les endpoints JSON `/sca/*` appelés en `fetch` passent par la protection CSRF same-origin existante (`csrf_protection_controller.js`).
  - Le faux SDK hache le PIN (pas de stockage en clair) ; le faux vérificateur ne doit jamais être réutilisé hors POC.

## Rollback et kill switch

- **Kill switch** : aucun nécessaire — POC exécuté en local uniquement (pas de distribution, cf. `forge/stack.md`), sans chemin critique touché. Hors de l'app, le bridge component est inactif (`enabled = false`) et la page l'indique ; retirer le POC = revert du commit + rollback de la migration.
- **Comportement en panne de dépendance** : aucune dépendance d'infra nouvelle ; si l'endpoint d'activation est injoignable depuis le natif, `enroll` répond `{error: "network"}` et la page l'affiche.
- **Cohabitation ancienne/nouvelle version** : sans objet (ajout pur, `/webauthn` intact).
- **Sessions / cookies** : aucun impact.

## Métriques (baseline → cible)

Pas de métrique chiffrable : la capacité n'existe pas aujourd'hui. Critères **binaires vérifiables** :

| Métrique | Baseline | Cible | Méthode de mesure |
|---|---|---|---|
| Flux enrôlement → signature → vérification serveur | n/a (inexistant) | **OK sur simulateur iOS et émulateur Android**, même page web | Checklist manuelle |
| Occurrences du PIN dans les messages du bridge | n/a | **0** | Web Inspector Safari / `chrome://inspect` sur les messages `sca` |
| Preuve acceptée avec un `body` altéré après signature | n/a | **0** (rejet systématique) | `tests/Functional/Sca/ScaFlowTest.php` + checklist |
| Codes 405, 423, 498, 499 affichés clairement dans la page | n/a | **4 / 4** sur chaque OS | Checklist manuelle |

## Stratégie de test

| Code | Type | Ce qu'on vérifie |
|---|---|---|
| `src/Sca/FakeTreezor/ProofVerifier.php` | unit | JWS valide accepté ; signature d'une autre clé, `body` ou `url` modifiés, JWS malformé, wallet non actif → rejet. |
| `src/Sca/ScaWalletManager.php` | unit | Création (code unique, expiration +20 min), activation nominale, code expiré / consommé / inconnu → 498, recréation remplace l'existant. |
| `src/Controller/ScaController.php`, `FakeTreezorController.php` | functional | Parcours HTTP complet avec une clé de test générée en PHP : création, activation, virement accepté, `body` altéré rejeté, 498, suppression, anonyme redirigé sur `/sca`. |
| Bridge + faux SDK iOS / Android | manuel | `checklist-native.md` : 4 critères de §Métriques sur chaque OS, biométrie et PIN, changement de PIN, reset après 423. |

**Hors scope tests** :

- Le comportement natif (écrans, Keychain/Keystore, biométrie) ne se teste qu'en simulateur/émulateur — checklist manuelle (étape 7).
- L'E2E Playwright ne peut pas piloter le bridge natif : la page `/sca` hors app est seulement vérifiée en fonctionnel (message « disponible uniquement dans l'app »).

## Ordre d'exécution

1. [ ] **Lever le risque réseau natif**
   - Objectif : prouver qu'un appel HTTP natif (URLSession sur simulateur iOS, client HTTP sur émulateur Android) atteint `https://nevertime.wip` (proxy + CA Symfony). Sinon, trancher un contournement avant d'aller plus loin.
   - Fichiers : aucun commit (essai jetable).
   - Vérification : réponse 200 d'une route existante depuis le code natif sur les deux OS.
   - Commitable seule : non (exploratoire).

2. [ ] **Modèle et services serveur**
   - Objectif : `ScaWallet`, enum, repository, migration, `ScaWalletManager`, `ProofVerifier` + tests unitaires.
   - Fichiers : `src/Entity/`, `src/Repository/`, `src/Enum/Type/`, `src/Sca/`, `migrations/`, `tests/Unit/Sca/`.
   - Vérification : `make test`, `make quality` verts.
   - Commitable seule : oui.

3. [ ] **Endpoints et page labo**
   - Objectif : `ScaController`, `FakeTreezorController`, règle `access_control`, template `/sca`, contrôleur Stimulus bridge + tests fonctionnels.
   - Fichiers : `src/Controller/`, `config/packages/security.yaml`, `templates/page/sca.html.twig`, `assets/controllers/bridge/sca_controller.js`, `tests/Functional/Sca/`.
   - Vérification : `make test` vert ; `/sca` dans un navigateur affiche « disponible uniquement dans l'app ».
   - Commitable seule : oui.

4. [ ] **iOS : faux SDK + bridge component + écrans natifs**
   - Objectif : `ScaSdk`, `FakeScaSdk`, `ScaComponent`, écrans PIN/récap, enregistrement dans `AppDelegate`.
   - Fichiers : `ios/nevertime/Sca/`, `ios/nevertime/nevertimeApp.swift`.
   - Vérification : build Xcode OK ; flux complet sur simulateur (enrôlement, signature, virement accepté côté Symfony).
   - Commitable seule : oui.

5. [ ] **Android : faux SDK + bridge component + écrans natifs**
   - Objectif : idem iOS, dépendance `androidx.biometric`, enregistrement dans `NevertimeApplication`.
   - Fichiers : `android/app/src/main/java/net/technao/nevertime/sca/`, `NevertimeApplication.kt`, `libs.versions.toml`, `build.gradle.kts`.
   - Vérification : `./gradlew installDebug` ; flux complet sur émulateur Google Play.
   - Commitable seule : oui.

6. [ ] **Checklist native**
   - Objectif : rédiger `checklist-native.md` (critères de §Métriques par OS).
   - Fichiers : `forge/story/002-t-poc-sca-bridge-faux-sdk/checklist-native.md`.
   - Commitable seule : oui.

7. [ ] **Validation manuelle iOS + Android**
   - Objectif : dérouler la checklist sur les deux OS, y compris inspection des messages du bridge (PIN absent) et `body` altéré.
   - Vérification : checklist cochée.
   - Commitable seule : oui (checklist cochée).

8. [ ] **Retour sur l'ADR-0004**
   - Objectif : consigner les enseignements du POC (contrat du bridge validé, points durs rencontrés) et lier cette story.
   - Fichiers : `forge/adr/0004-sca-treezor-sdk-mobile-bridge-hotwire-native.md`.
   - Commitable seule : oui.

## Critères de sortie

- [ ] Suite de tests du projet verte (`make test`).
- [ ] Analyse statique et style conformes (`make quality` : PHP-CS-Fixer, PHPStan level 9, build).
- [ ] Flux enrôlement → signature → vérification serveur OK sur simulateur iOS **et** émulateur Android.
- [ ] Aucune occurrence du PIN dans les messages du bridge `sca` (inspection sur les deux OS).
- [ ] Une preuve dont le `body` a été altéré est rejetée par le serveur (test fonctionnel + vérification manuelle).
- [ ] Codes 405, 423, 498 et 499 affichés clairement dans la page, sur les deux OS.
- [ ] Changement de PIN et reset du wallet fonctionnels sur les deux OS.
- [ ] `/webauthn` et la navigation Hotwire existante inchangés (non-régression manuelle).
- [ ] ADR-0004 mis à jour avec les enseignements du POC.

## Risques et mitigations

| Risque | Probabilité | Mitigation |
|---|---|---|
| Le code natif ne résout pas `nevertime.wip` (proxy/CA propres à la WebView) | moyenne | Étape 1 dédiée avant tout développement ; repli : passer l'URL d'activation en IP + port du proxy, ou router l'activation via le JS (contrat divergent assumé et noté dans l'ADR). |
| Secure Enclave absent sur simulateur iOS | élevée (certaine) | Repli explicite sur une clé P-256 logicielle dans le Keychain quand `SecureEnclave.isAvailable` est faux. |
| Conversion JWS ES256 (r‖s) ↔ DER erronée, preuves valides rejetées | moyenne | Tests unitaires avec une clé générée en PHP et signature produite au même format brut que le natif ; vérification croisée sur un JWS issu du simulateur. |
| Biométrie indisponible sur émulateur sans empreinte enrôlée | moyenne | Prérequis noté dans la checklist (empreinte via les réglages de l'émulateur) ; le PIN reste toujours disponible. |
| Le faux SDK s'écarte du comportement réel du SDK Treezor | moyenne | Contrat calqué sur la doc publique (provisioning par code, JWS `{url, body}`, codes d'erreur) ; écarts à confirmer en étape 2 avec la doc Antelop. |
| Faux vérificateur réutilisé par erreur hors POC | faible | Namespace `FakeTreezor` explicite ; à supprimer au passage du vrai SDK. |

## Questions ouvertes

_(aucune)_
