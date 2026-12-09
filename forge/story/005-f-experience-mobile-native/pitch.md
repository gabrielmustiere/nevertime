# L'app bancaire adopte la navigation native sur mobile, sans perdre la cohérence desktop

> **But** : décider ce que devient la navigation de l'espace client dans l'app mobile (iOS et Android) et comment elle reste alignée avec le navigateur, desktop comme mobile
> **Story** : `forge/story/005-f-experience-mobile-native/`
> **Amont** : aucun
> **Statut** : livrée

## Contexte

Dans l'app mobile, l'espace client est aujourd'hui une page web affichée en plein écran. La barre d'onglets, les boutons « retour » et les en-têtes sont dessinés par la page. Ils ressemblent à du natif, sans en avoir le comportement : pas de titre système, pas de geste de retour fiable sur tous les écrans, pas de pile de navigation propre à chaque onglet, et l'ouverture de compte s'enchaîne comme un écran ordinaire au lieu de s'ouvrir par-dessus.

Pour un prospect qui manipule le téléphone, ce sont justement ces détails qui trahissent « une page web dans une app » (cf. North Star de `forge/vision.md` : « c'est natif / c'est une vraie banque ?! »).

En parallèle, la navigation principale compte six entrées (Comptes, Cartes, WebAuthn, SCA, React, Profil). Trois d'entre elles sont des démonstrations techniques qui n'ont rien à faire dans le menu d'une vraie banque, et six onglets dépassent ce que la plateforme iOS affiche dans une barre d'onglets.

Le navigateur desktop doit continuer à offrir la même app, avec les mêmes sections et les mêmes libellés : la démo se montre aussi sur un grand écran.

**Tension avec la vision, à tracer** : la vision liste « Pas d'Android » parmi ses anti-objectifs. L'app Android existe pourtant déjà (stories 002 et 003) et l'utilisateur demande la parité iOS/Android pour cette story. Ce n'est pas un pivot : iOS reste la cible de démo. Il faudra amender `forge/vision.md`.

## Règles métier

1. L'espace client présente trois sections principales, dans cet ordre : **Comptes**, **Cartes**, **Profil**. Mêmes libellés et mêmes icônes dans les trois contextes : navigateur desktop, navigateur mobile, app mobile.
2. Les démonstrations techniques (WebAuthn, SCA, React) sortent de la navigation principale. Elles apparaissent sous forme de trois lignes dans une section « Labo » du Profil, et restent atteignables par leur adresse directe.
3. Dans l'app mobile, la barre d'onglets est celle du système (iOS et Android) ; la page n'en dessine aucune.
4. Dans l'app mobile, chaque onglet garde sa propre pile d'écrans. Revenir sur un onglet le retrouve dans l'état où on l'a quitté.
5. Dans l'app mobile, la barre de titre est celle du système. Elle affiche le titre de l'écran et, dès qu'on est descendu d'un niveau, un retour système (bouton et geste). La page ne dessine plus ni le retour ni ce titre.
6. Dans le navigateur, rien de ce qui est délégué au système dans l'app ne disparaît : sidebar sur desktop, barre d'onglets et retour dessinés par la page sur mobile.
7. L'ouverture de compte s'ouvre dans l'app par-dessus l'écran courant, comme une feuille qu'on ferme. À la fin du parcours, ou si on le quitte, la feuille se ferme et on retrouve l'écran d'origine, à jour.
8. Dans l'app, l'écran de connexion s'ouvre par-dessus l'écran courant, y compris au démarrage, et ne se ferme pas : tant qu'on n'est pas connecté, aucune barre d'onglets n'est visible. Une fois connecté, la feuille se ferme et l'écran du dessous s'affiche connecté ; la déconnexion ramène à cette feuille. Depuis la connexion, l'ouverture de compte s'empile dans la feuille et sa fermeture ramène à la connexion.
9. Les écrans de consultation (accueil, détail de compte, cartes, profil) se rafraîchissent par un tirer-vers-le-bas dans l'app.
10. Un écran ouvert dans l'app ne montre jamais deux fois la même information de navigation (par exemple un titre système et un titre de page identique juste en dessous, ou deux boutons retour).
11. Dans l'app, l'accueil (racine de l'onglet Comptes) fait exception à la règle 5 : il reste immersif, avec son bandeau bleu sous la barre d'état et sans barre de titre système. Tous les autres écrans ont la barre de titre système.
12. La barre de titre système garde l'apparence neutre de la plateforme (claire ou sombre selon le thème), sans teinte de marque.

## Critères d'acceptation

- [x] Sur desktop, la sidebar affiche Comptes, Cartes, Profil ; WebAuthn, SCA et React n'y figurent plus.
- [x] Dans un navigateur mobile, la barre d'onglets de la page affiche Comptes, Cartes, Profil.
- [x] Le Profil contient une section « Labo » qui mène aux pages WebAuthn, SCA et React, dans les trois contextes.
- [x] Dans l'app iOS, une barre d'onglets système affiche Comptes, Cartes, Profil, et aucune barre d'onglets dessinée par la page n'apparaît.
- [x] Dans l'app Android, une barre de navigation inférieure système affiche Comptes, Cartes, Profil, et aucune barre d'onglets dessinée par la page n'apparaît.
- [ ] Dans l'app, ouvrir un compte depuis Comptes, passer sur Cartes puis revenir sur Comptes ramène au détail du compte.
- [ ] Dans l'app, le détail d'un compte affiche le nom du compte dans la barre de titre système, avec un retour système ; le geste de retour (balayage iOS, retour Android) ramène à la liste.
- [ ] Dans l'app, « Ouvrir un compte » fait apparaître le parcours par-dessus l'accueil ; le fermer ou le terminer ramène à l'accueil.
- [ ] Dans l'app, l'accueil s'affiche sans barre de titre système, son bandeau bleu passant sous la barre d'état ; le détail d'un compte ouvert depuis l'accueil a une barre de titre système neutre.
- [ ] Dans l'app, tirer vers le bas sur l'accueil recharge l'écran.
- [x] Dans un navigateur desktop ou mobile, le détail d'un compte garde son bouton « retour » dessiné par la page.
- [ ] Sur aucun écran de l'app on ne voit deux boutons retour ou deux fois le même titre empilés.

## Impacts transverses

- **Apparence selon le contexte** : dans l'app, les écrans perdent l'en-tête dessiné par la page au profit de la barre système. Le détail de compte et le profil gardent leur bandeau bleu (solde, identité), qui se place sous la barre de titre système au lieu de passer sous la barre d'état ; l'accueil reste immersif (règle 11). Dans le navigateur, l'apparence ne change pas, à part la navigation réduite à trois sections.
- **Thème sombre** : la barre d'onglets et la barre de titre système suivent le thème clair/sombre du téléphone, comme la page.
- **Comportement par défaut** : tout écran non listé s'ouvre dans l'app comme un écran poussé dans l'onglet courant, avec titre et retour système.
- **Parcours existants** : la page SCA et ses écrans natifs (récapitulatif, code secret) continuent de fonctionner une fois déplacés dans le Labo.

## Hors scope

- **Onglet ou parcours « Virement »** : l'anti-roadmap de la vision refuse le virement jouable ; le raccourci « Virement » de l'accueil reste décoratif.
- **Boutons d'action dans la barre de titre système** (menu, bouton « Enregistrer »…) : aucun écran actuel n'en a besoin ; ce serait de la flexibilité spéculative.
- **Le backoffice admin et la page Design System** : ils ont leurs propres gabarits et ne font pas partie de l'espace client mobile.
- **Notifications push, écran de démarrage, icône d'app** : sans rapport avec la navigation.
- **Refonte visuelle des écrans** : seul le chrome de navigation change ; le contenu des écrans reste tel quel.

## Questions ouvertes

- **Amendement de la vision** : retirer « Pas d'Android » des anti-objectifs ou le nuancer (« Android maintenu à parité, pas cible de démo »). Recommandé : la nuance, via `/forge:vision`.
- (plan) Hotwire Native iOS ≥ 1.2 fournit `HotwireTabBarController` et Android ≥ 1.2 `HotwireBottomNavigationController` (installés : iOS 1.3.1, Android 1.4.1). Un navigator par onglet, avec ses URLs de départ.
- (plan) Masquer le chrome web dans l'app avec `ux_is_native()` (Symfony UX Native, détection par User-Agent) plutôt qu'en CSS, pour ne pas envoyer ce markup du tout.
- (plan) Le titre système vient du `<title>` : il faut des `<title>` courts côté app (« Compte courant » et non « Compte courant · Nevertime Solutions »), ou un bloc dédié.
- (plan) Ouverture de compte en modale : règle de path configuration `context: modal` sur `/ouverture-de-compte`. À la fin du parcours, `NativeNavigator::redirectOrToRoute(HistoricalLocation::Recede…)` ferme la feuille dans l'app et redirige dans le navigateur. À vérifier : la fin du parcours vit dans un LiveComponent, donc la redirection passe par une action Live.
- (plan) `FullScreenNavigationController` (iOS) et `FullScreenWebFragment` (Android) masquent aujourd'hui la barre système partout : il faut une propriété de path configuration (par ex. `view_controller` / `uri` ou une propriété custom) pour réserver le plein écran à l'accueil.
- (plan) La path configuration n'est servie que pour iOS (`/config/ios_v1.json`) : ajouter `/config/android_v1.json` et le brancher côté Android.
- (plan) Le `contentInsetAdjustmentBehavior = .never` iOS et les `env(safe-area-inset-top)` des en-têtes web sont à revoir pour les écrans qui ont une barre système.
