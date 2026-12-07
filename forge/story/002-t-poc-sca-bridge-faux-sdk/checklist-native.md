# Checklist native — POC SCA (story 002)

> Plan : `forge/story/002-t-poc-sca-bridge-faux-sdk/plan.md` · ADR : `forge/adr/0004-sca-treezor-sdk-mobile-bridge-hotwire-native.md`

Parcours à dérouler sur chaque OS depuis l'onglet **SCA** de l'app (connecté en `admin@example.com` / `password`). Le panneau « Messages du bridge » de la page journalise chaque message web ↔ natif : il sert de preuve pour le critère « PIN absent ».

## Prérequis

- Serveur lancé (`make start`), base migrée.
- **iOS** : simulateur iPhone, Face ID enrôlé (menu *Features → Face ID → Enrolled* dans DeviceHub) pour tester la biométrie ; build `xcodebuild -scheme nevertime` + `simctl install/launch net.technao.nevertime`.
- **Android** : émulateur Google Play (`Pixel_10_Pro`), proxy `10.0.2.2:7080` et CA Symfony déjà en place ; empreinte enrôlée (Réglages → Sécurité) pour tester la biométrie ; `./gradlew assembleDebug` + `adb install`.

## Parcours

| # | Action | Attendu | Android (2026-12-07) | iOS |
|---|---|---|---|---|
| 1 | Ouvrir `/sca` dans un navigateur desktop | Message « Disponible uniquement dans l'app mobile », pas de boutons | ✅ (test fonctionnel) | — |
| 2 | Ouvrir l'onglet SCA dans l'app | Boutons visibles, message masqué | ✅ | ☐ |
| 3 | Activer le wallet, PIN `123456` | Écran PIN natif ; « Wallet activé » ; en base `sca_wallet.status = active` | ✅ | ☐ |
| 4 | Signer le virement | Récap natif (125.00 EUR, Alice Martin, IBAN, libellé) puis PIN ; « Virement accepté » | ✅ | ☐ |
| 5 | Inspecter « Messages du bridge » | Seuls `activationCode`/`activationUrl`, `url`/`body`, `jws`, `ok`, `error` ; **aucun PIN** | ✅ | ☐ |
| 6 | Signer puis altérer le montant | « Virement refusé : La preuve ne porte pas sur cette opération. » | ✅ | ☐ |
| 7 | Signer, puis Annuler sur le récap | « Opération annulée (499). » | ✅ | ☐ |
| 8 | Signer, 3 PIN faux | « Code incorrect. 2 / 1 essai(s) restant(s) » puis « …verrouillé (405) » | ✅ | ☐ |
| 9 | Signer à nouveau | « Wallet verrouillé… (423) » sans écran natif | ✅ | ☐ |
| 10 | Supprimer le wallet | « Wallet supprimé… » ; table `sca_wallet` vide | ✅ | ☐ |
| 11 | Réactiver (PIN `111111`), changer le PIN (`111111` → `222222`), signer avec `222222` | « PIN modifié. » puis « Virement accepté » | ✅ | ☐ |
| 12 | Activer avec biométrie cochée, signer | Invite biométrique système ; succès → « Virement accepté » ; « Utiliser le code » → écran PIN | ☐ (pas d'empreinte enrôlée) | ☐ |
| 13 | Code d'activation expiré (498) | « Code d'activation invalide… (498) » | ✅ (test fonctionnel, code déjà consommé) | — |
| 14 | Non-régression : onglet WebAuthn, navigation Comptes/Cartes/Profil | Inchangés | ✅ (navigation) | ☐ |
