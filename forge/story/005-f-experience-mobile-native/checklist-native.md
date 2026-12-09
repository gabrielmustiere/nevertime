# Checklist native — Navigation native mobile (story 005)

> Pitch : `forge/story/005-f-experience-mobile-native/pitch.md` · Plan : `forge/story/005-f-experience-mobile-native/plan.md`

Parcours à dérouler sur chaque OS. Le rendu natif (barres système, gestes, modales) n'est pas automatisable dans la stack du projet ; cette checklist le couvre.

## Prérequis

- Serveur lancé (`make start`).
- **iOS** : `xcodebuild -scheme nevertime -destination id=<udid>` puis `simctl install/launch net.technao.nevertime` (fenêtre DeviceHub).
- **Android** : émulateur `Pixel_10_Pro`, `./gradlew assembleDebug` puis `adb install -r app/build/outputs/apk/debug/app-debug.apk`.
- Changement de path configuration : relancer l'app deux fois (la première ouverture lit la version en cache).

## Parcours

| # | Action | Attendu | Android (2026-12-09) | iOS |
|---|---|---|---|---|
| 1 | Lancer l'app déconnecté | Connexion ouverte **en modale**, titre système « Connexion », **aucune barre d'onglets visible** | ✅ | ✅ (capture) |
| 2 | Se connecter (`admin@example.com` / `password`) | La modale se ferme, accueil plein écran rechargé (bandeau bleu sous la barre d'état, sans barre de titre) | ✅ | ☐ |
| 2b | Profil → « Se déconnecter » | Connexion en modale par-dessus le Profil, sans barre d'onglets | ✅ | ☐ |
| 2c | Sur la connexion : chercher à la fermer (croix / « OK » / balayage vers le bas / retour Android) | Impossible : ni croix ni « OK », pas de fermeture par geste ; le retour Android quitte l'app | ✅ (pas de croix, retour → lanceur) | ✅ pas de « OK » (capture) ; balayage ☐ |
| 2d | Connexion → « Ouvrir un compte », puis fermer l'onboarding | L'onboarding s'empile dans la modale ; sa croix / son retour ramènent à la connexion, jamais aux onglets | ✅ | ☐ |
| 3 | Onglet Cartes puis Profil | Chargés connectés ; titres système « Ma carte » et « Profil » ; pas de titre « Ma carte » en double dans la page | ✅ | ☐ |
| 4 | Comptes → Compte courant | Barre de titre système « Compte courant » + retour ; pas de lien « Comptes » ni de nom de compte dans le bandeau | ✅ | ☐ |
| 5 | Depuis le détail : onglet Cartes, puis onglet Comptes | Retour sur le détail du compte (pile propre à l'onglet) | ✅ | ☐ |
| 6 | Retour système (bouton Android / balayage iOS) | Retour à l'accueil plein écran ; aucun décalage du contenu (insets) | ✅ | ☐ |
| 7 | Accueil : tirer vers le bas | L'accueil se recharge | ✅ (`GET /` côté serveur) | ☐ |
| 8 | Accueil → « Ouvrir un compte » | Parcours en modale, sans barre d'onglets ; titre « Ouvrir un compte » ; fermeture système (croix Android / « OK » iOS) ; pas d'en-tête web ni de seconde croix | ✅ | ☐ |
| 9 | Terminer le parcours → « Accéder à mon espace » | La modale se ferme, l'accueil est rechargé, **une seule** requête `/ouverture-de-compte/fermer` côté serveur | ✅ via la route de fermeture (croix web, avant son masquage dans l'app) ; fin de parcours complète non rejouée | ☐ |
| 10 | Profil → section Labo | Trois lignes WebAuthn, SCA, React ; chacune s'ouvre dans la pile du Profil avec titre et retour système | ✅ | ☐ |
| 11 | Labo → SCA → « Activer le wallet » | Écran natif de code secret (bridge SCA) | ✅ (dialogue affiché, annulé) | ☐ |
| 12 | Thème sombre du téléphone | Barre d'onglets et barre de titre en sombre | ✅ | ☐ |
| 13 | Écrans avec barre de titre système (détail, Cartes, Profil, Labo) | Pas d'espace vide au-dessus du bandeau ni de contenu caché sous la barre | ✅ | ☐ |

## Observations hors périmètre

- **Android, accueil** : icônes de la barre d'état sombres sur le bandeau bleu (déjà le cas avant la story). Les passer en clair demande de suivre l'écran visible au niveau de l'activité : le changement d'onglet ne met pas l'accueil en pause.
- **Android, thème sombre** : le contenu web reste en thème clair quand le téléphone bascule en sombre à chaud (comportement web existant, non lié à la navigation).
