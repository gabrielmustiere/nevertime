# ADR-0004 — SCA Treezor : SDK mobile via bridge component Hotwire Native

- **Statut** : proposed
- **Date** : 2026-12-07
- **Déciders** : Gabriel + CTO
- **Story liée** : — (ADR standalone)

## Contexte

Un projet client bancaire branché sur **Treezor** doit implémenter l'authentification forte (SCA, DSP2) dans des apps iOS et Android packagées en **Hotwire Native** par-dessus Symfony. `nevertime` sert de terrain de POC : les passkeys WebAuthn y fonctionnent déjà dans la WebView ([ADR-0002](0002-test-passkeys-wkwebview-compte-apple-gratuit.md) iOS, [ADR-0003](0003-webauthn-webview-android-hotwire-native.md) Android), mais avec un **RP Symfony maison** dont la preuve n'est pas reconnue par l'API Treezor.

Treezor propose deux méthodes pour produire une preuve SCA issue d'un **SCA Wallet** Treezor :

- **Web Native** : passkeys WebAuthn (rpId = notre domaine) + passcode partagé entre devices. **Uniquement de la SCA en session active.**
- **SDK mobile** (éditeur Antelop/Entrust) : wallet provisionné sur l'appareil, PIN 6-8 chiffres ou biométrie, preuve JWS signée localement, demandes d'authentification par push. Code natif uniquement — « not compatible with pure Web applications » ; wrappers React Native / Flutter / Cordova fournis, rien pour Hotwire Native.

Le projet client exige la **validation d'opérations par push / cross-device** (une opération initiée ailleurs est validée sur le téléphone), ce que Web Native ne couvre pas.

**Branches ouvertes (raison du statut `proposed`)** — Treezor n'a pas encore été contacté. Non confirmé à ce jour :

1. Support d'une intégration **WebView + bridge natif** (Hotwire Native) par le SDK.
2. Mode de **distribution** du SDK (binaires privés `xcframework` / AAR présumés, pas de SPM/Maven public) et conditions contractuelles.
3. **Versions Android validées** : la doc indique « Tested with Android versions until Android 13 ».
4. **Push Android** requis ou non ; attestation d'appareil (App Attest / Play Integrity).
5. Le SDK impose-t-il sa propre **UI de saisie du PIN** (clavier sécurisé) ou est-ce à nous de la fournir ?

**Éléments nouveaux (2026-12-07)** :

- La liste publique des SDK (section « Download SDK » de la doc, endpoint `…/prd/list`) montre des **SDK natifs iOS et Android 2.8.1** (sandbox `qualif-…` et production `prod-…`, build iOS **Xcode 26**) et un **bridge Capacitor** — un conteneur WebView + plugins natifs, soit le même schéma que Hotwire Native. Indice favorable aux points 1 et 3, pas une confirmation. Le téléchargement exige un **code fourni par Treezor**.
- Le POC sans SDK ([story 002](../story/002-t-poc-sca-bridge-faux-sdk/plan.md)) valide sur Android, de bout en bout, le contrat du bridge `sca` (`enroll` / `sign` / `changePin` / `reset`), l'appel réseau natif direct vers le serveur d'activation, le PIN et le récapitulatif natifs (PIN absent des messages du bridge), le rejet serveur d'une preuve dont le `body` a été altéré, et les codes 405 / 423 / 498 / 499. iOS compile et se lance ; sa checklist reste à dérouler.

## Decision drivers

- **D1 — Validation par push / cross-device** : besoin fonctionnel ferme du projet client.
- **D2 — Sécurité maximale** : clé en enclave, PIN propre à l'appareil, détection root/jailbreak, secret jamais exposé au JS.
- **D3 — UX plus simple que les passkeys** : PIN ou biométrie dans un flux natif, sans dépendre des gestionnaires de passkeys ni des variations de WebView.

## Options considérées

### Option A — Web Native Treezor partout

Passkeys Treezor dans la WebView Hotwire Native, en prolongement direct des ADR-0002/0003. Aucun code natif supplémentaire, aucun SDK sous contrat.

- D1 : **non** — Web Native n'autorise que la SCA en session active (« Web Native only allows for active session SCA »). Rédhibitoire.
- D2 : partiel — clé portée par le gestionnaire de passkeys, passcode partagé entre devices ; dépendance au provider WebView Android ≥ 134 + Google Play.
- D3 : **non** — c'est précisément l'UX passkeys (gestionnaires multiples, pas d'autofill en WebView Android) qu'on veut simplifier.
- Trade-off : le moins cher, mais ne répond pas au besoin.

### Option B — SDK mobile via bridge component, PIN natif *(retenue)*

La page web Symfony reste le déclencheur ; un **bridge component Hotwire Native** (contrôleur Stimulus côté web, composant Swift côté iOS, Kotlin côté Android) délègue au SDK les opérations `enroll(activationCode)`, `sign({url, body})`, `changePin`. La **saisie du PIN et le récapitulatif de l'opération** (montant, bénéficiaire, construits à partir du `body` signé) sont affichés dans un **écran natif** : le PIN ne transite jamais par le JS. Symfony crée le wallet (`POST /core-connect/sca/scawallets`), transmet l'`activationCode` à l'app via le bridge, échange la preuve JWS contre un JWT (`grant_type=delegated_end_user`) ou la place dans le champ `sca` des opérations sensibles ; le `client_secret` reste côté serveur. Sur **desktop web**, l'utilisateur initie l'opération et la **valide sur son téléphone par push** : un seul wallet par utilisateur.

- D1 : **oui** — demandes d'authentification par push et preuves passives fournies par le SDK.
- D2 : **oui** — clé en enclave locale, PIN propre à l'appareil, contrôles d'intégrité (root/jailbreak, clonage), PIN hors WebView, dynamic linking DSP2 respecté par le récap natif.
- D3 : **oui** — PIN/biométrie dans un flux natif homogène iOS/Android.
- Trade-off : SDK privé sous contrat, deux composants natifs, infra push. Reste web-first : l'UI et les parcours restent dans Symfony.

### Option C — SDK mobile avec écrans SCA 100 % natifs

Enrôlement, signature et gestion du PIN entièrement en natif, hors WebView.

- D1, D2, D3 : **oui**, au même niveau que B.
- Trade-off : duplique les parcours sur deux OS et sort du web-first qui justifie Hotwire Native — plus de code natif pour aucun gain sur les drivers par rapport à B.

### Option D — Statu quo (WebAuthn maison)

Garder les passkeys du RP Symfony maison.

- D1, D2, D3 : **non** — la preuve n'est pas un SCA Wallet Treezor et n'est donc pas acceptée par l'API Treezor. Non recevable.

## Décision

**Option retenue : B — SDK mobile Treezor via bridge component Hotwire Native, PIN et récapitulatif en natif, validation du desktop par push sur le téléphone.**

C'est la seule option qui satisfait **D1** (push / cross-device), ce qui élimine A et D. Entre B et C, les drivers sont couverts au même niveau ; B l'emporte car elle confine le natif à ce que **D2** exige (PIN, récap, appel SDK) et garde les parcours dans le web. La validation desktop par push évite un second wallet Web Native par utilisateur, dont la coexistence avec le SDK n'est pas confirmée.

### Interactions

La page web déclenche, le bridge component orchestre les écrans natifs, le SDK porte la clé et signe. Le PIN ne sort jamais du natif ; le `client_secret` Treezor ne sort jamais de Symfony.

```mermaid
sequenceDiagram
    autonumber
    actor U as Utilisateur
    participant W as Page web (Stimulus)
    participant B as Bridge natif (Swift / Kotlin)
    participant S as SDK SCA
    participant Y as Symfony
    participant T as API Treezor

    rect rgba(59, 130, 246, 0.12)
    Note over U,T: Enrôlement (une fois par appareil)
    W->>Y: POST /sca/wallet
    Y->>T: Créer le SCA wallet
    T-->>Y: activationCode (20 min)
    Y-->>W: activationCode
    W->>B: enroll {activationCode}
    B->>U: Écran natif de choix du PIN
    U->>B: PIN (reste dans le natif)
    B->>S: provision(activationCode, PIN)
    S->>T: Provisioning direct (clé publique)
    T-->>S: Wallet actif
    S-->>B: ok
    B-->>W: {ok}
    end

    rect rgba(16, 185, 129, 0.12)
    Note over U,T: Signature d'une opération sensible
    W->>B: sign {url, body}
    B->>U: Récap natif construit depuis body
    U->>B: Confirme + PIN ou biométrie
    B->>S: sign(url, body, PIN)
    S-->>B: JWS ES256 signé localement
    B-->>W: {jws}
    W->>Y: POST opération {body, sca: jws}
    Y->>T: Opération + preuve sca
    T-->>Y: Preuve valide, opération acceptée
    Y-->>W: Accepté
    end
```

Dans le POC de la [story 002](../story/002-t-poc-sca-bridge-faux-sdk/plan.md), le « SDK SCA » est le faux SDK (`FakeScaSdk`) et l'« API Treezor » est jouée par Symfony lui-même (`FakeTreezorController`, `ProofVerifier`) ; le contrat du bridge et les flèches côté app restent identiques.

La décision reste **`proposed`** tant que Treezor n'a pas levé les branches ouvertes du Contexte — en particulier le point 1 (support WebView + bridge), qui pourrait la remettre en cause.

## Conséquences

**Positives**

- Couvre le besoin push / cross-device et les preuves passives.
- Un seul wallet par utilisateur, une seule UX SCA (mobile), y compris pour les opérations initiées sur desktop.
- Le PIN ne transite jamais par la WebView : une XSS ne peut ni le lire ni faire signer à l'insu de l'utilisateur sans qu'il voie le récapitulatif natif.
- Contrat web ↔ natif unique (`enroll`, `sign`, `changePin`) ; serveur Symfony seul détenteur du `client_secret`.

**Négatives / coûts assumés**

- **SDK privé sous contrat** (binaires livrés par Treezor, doc complète sur demande) : dépendance fournisseur forte, montée de version manuelle.
- **Deux composants natifs** (Swift + Kotlin) et un écran natif de PIN/récap à maintenir sur deux OS.
- **iOS : Push Notifications, App Groups et Notification Service Extension** exigés → **compte Apple Developer payant**, ce qui rompt l'hypothèse « compte gratuit » de l'ADR-0002.
- **Android validé jusqu'à la v13** seulement selon la doc publique : risque sur le parc actuel tant que Treezor ne confirme pas.
- **Un seul wallet actif par appareil**, wallets inactifs supprimés après 6 mois : parcours de réactivation (erreur 428) et de changement d'appareil (swap) à prévoir.
- Cycle de vie imposé par le SDK : pas de singleton, reconnexion par contexte, déconnexion en arrière-plan.

**Suites obligatoires**

- [ ] Contacter Treezor avec les 5 questions ouvertes du Contexte ; repasser cet ADR en `accepted` (ou le réviser) selon les réponses.
- [ ] Obtenir l'accès au SDK (contrat, **code de téléchargement** sandbox pour les binaires iOS/Android 2.8.1, documentation Antelop).
- [ ] Souscrire le compte Apple Developer payant (Push, App Groups, Notification Service Extension).
- [ ] Concevoir le contrat du bridge component (`enroll`, `sign`, `changePin`, codes d'erreur 405/406/423/428/498/499/511).
- [ ] Côté Symfony : création du wallet, transmission de l'`activationCode`, échange `delegated_end_user`, champ `sca` des opérations sensibles, `client_secret` côté serveur uniquement.
- [ ] Cadrer la mise en œuvre via `/forge:tech-plan` (aucune story ne la porte encore).

## Links

- ADR liés : [ADR-0002](0002-test-passkeys-wkwebview-compte-apple-gratuit.md) (passkeys iOS, compte gratuit), [ADR-0003](0003-webauthn-webview-android-hotwire-native.md) (passkeys Android)
- POC étape 1 (faux SDK) : [`forge/story/002-t-poc-sca-bridge-faux-sdk/`](../story/002-t-poc-sca-bridge-faux-sdk/plan.md)
- Note d'arbitrage : [`forge/webauthn-option-b-bridge-natif.md`](../webauthn-option-b-bridge-natif.md) (bridge component Hotwire Native)
- Treezor — SDK mobile : https://docs.treezor.com/guide/strong-customer-authentication/sdk.html
- Treezor — Enrôlement : https://docs.treezor.com/guide/strong-customer-authentication/user-enrollment.html
- Treezor — Authentification : https://docs.treezor.com/guide/strong-customer-authentication/authenticating.html
- Treezor — Cycle de vie du wallet : https://docs.treezor.com/guide/strong-customer-authentication/sca-wallet-lifecycle.html
- Treezor — Sécuriser les endpoints : https://docs.treezor.com/guide/strong-customer-authentication/securing-endpoints.html
- Hotwire Native — Bridge components : https://native.hotwired.dev/overview/bridge-components
