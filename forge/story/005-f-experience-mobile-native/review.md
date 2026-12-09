# Review — L'app bancaire adopte la navigation native sur mobile, sans perdre la cohérence desktop

> **But** : juger le diff au regard de l'intention et dire si on commite.
> **Story** : `forge/story/005-f-experience-mobile-native/`
> **Amont** : `plan.md` + `pitch.md`

## Synthèse

- **Diff examiné** : working tree (+ suppression indexée de `FullScreenNavigationController.swift`), 47 fichiers, ~1 280 lignes ajoutées / 106 retirées
- **Statut** : PRÊT À COMMITER SOUS RÉSERVE (parcours iOS de `checklist-native.md` à dérouler sur simulateur : étape 6 du plan non cochée)

Les 12 règles du pitch sont tenues côté serveur et Android, et vérifiées par tests ou par checklist. Les écarts au plan sont tous déclarés avec leur raison. La règle 8 a évolué (connexion par 401, non fermable, déconnexion vers la connexion) : le pitch est à réaligner par `/forge:sync`. Les 3 mineurs sont corrigés (115 PHPUnit, 13 E2E au vert). Ce fichier reste à cause de la réserve iOS et des vérifications hors review.

## Bloquants

Aucun.

## Importants

Aucun.

## Mineurs

- [x] **[DOC] Le docblock de la path configuration ne prévient pas qu'un JSON généré dans `public/config/` masque la config dynamique** — `src/Native/AppNativeConfiguration.php:20` — c'est la cause du bug iOS de cette story (ancien `ios_v1.json` servi à la place des nouvelles règles, puis gardé en cache HTTP). Corrigé : avertissement ajouté au docblock.
- [x] **[ROBUSTESSE] `/login` reste affiché à un utilisateur déjà connecté** — `src/Controller/SecurityController.php:16` — dans l'app, si la connexion n'a pas été ouverte en modale (première ouverture, config pas encore chargée), le `refresh` envoyé après connexion recharge `/login` et l'utilisateur, pourtant connecté, reste sur l'écran de connexion. Corrigé : un utilisateur connecté qui ouvre `/login` est redirigé vers l'accueil (`NativeAppAuthenticationTest::testLoginPageSendsAnAuthenticatedUserHome`).
- [x] **[UX] Dans l'app, le détail de compte masque aussi l'icône et le type du compte** — `templates/bank/account.html.twig:11` — la règle 10 n'interdit que le doublon du nom (déjà dans la barre de titre) ; le type (« Compte individuel ») est une information perdue. Corrigé : seuls le lien retour et le nom sont masqués, icône et type conservés (`NativeChromeTest`, vérifié sur Android).

## Hors review

- Parcours iOS de `checklist-native.md` (lignes ☐) — sur le simulateur iPhone 17 Pro (DeviceHub), à la main : pas d'outil de tap sur ce poste. Points à surveiller :
  - balayage vers le bas sur la connexion (doit être sans effet) ;
  - déconnexion depuis le Profil (connexion en modale) ;
  - icônes claires de la barre d'état sur l'accueil plein écran ;
  - absence d'espace vide ou de contenu masqué sous la barre de titre (ligne 13).
- Première ouverture après installation — sans config en cache, l'accueil peut s'afficher une fois avec une barre de titre. Méthode : désinstaller, réinstaller, lancer, observer, relancer.
- Fin complète du parcours d'ouverture de compte dans l'app (« Accéder à mon espace ») — jouer les 4 étapes sur device, vérifier une seule requête `/ouverture-de-compte/fermer` et l'accueil rechargé.
