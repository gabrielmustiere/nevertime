# Checklist native — POC React (story 003)

> Plan : `forge/story/003-t-poc-react-ux-react/plan.md` · ADR : `forge/adr/0005-composants-react-ux-react-babel-asset-mapper.md`

Parcours à dérouler sur chaque OS depuis l'onglet **React** de l'app (connecté en `admin@example.com` / `password`). Aucun code natif n'est modifié : l'app déjà installée suffit.

## Prérequis

- Serveur lancé (`make start`, worker `react` actif) ou JS compilé (`npm run react:build`).
- **iOS** : `xcodebuild -scheme nevertime` + `simctl install/launch net.technao.nevertime` (fenêtre DeviceHub).
- **Android** : émulateur `Pixel_10_Pro`, app `net.technao.nevertime` installée.

## Parcours

| # | Action | Attendu | Android (2026-12-07) | iOS |
|---|---|---|---|---|
| 1 | Ouvrir `/react` dans un navigateur desktop | Liste des opérations, dates en français, aucune erreur console | ✅ (E2E + Playwright) | — |
| 2 | Toucher l'onglet React dans l'app | Liste des opérations du compte courant, dates « samedi 30 mai 2026 » | ✅ | ☐ |
| 3 | Toucher « Recharger » | Nouvel appel `GET /api/comptes/courant/transactions`, liste réaffichée | ✅ (log serveur) | ☐ |
| 4 | Onglet Comptes, puis retour arrière natif | Écran React restauré, **une seule** liste, nouvel appel API au remontage | ✅ (capture + log serveur) | ☐ |
| 5 | Non-régression : onglets Comptes / Cartes / WebAuthn / SCA / Profil | Inchangés | ✅ (navigation) | ☐ |
