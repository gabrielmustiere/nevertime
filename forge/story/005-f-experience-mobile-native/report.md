# Report — L'app bancaire adopte la navigation native sur mobile, sans perdre la cohérence desktop

> **But** : ce que la story n'a pas livré, et ce qui n'a pas trouvé d'autre place.
> **Story** : `forge/story/005-f-experience-mobile-native/`
> **Amont** : `pitch.md` · `plan.md`

## Non livré

| Élément prévu | Raison | Suite |
|---|---|---|
| Étape 6 du plan : lignes iOS de `checklist-native.md` cochées sur simulateur | Reporté : aucun outil de tap simulateur sur le poste (ni `idb` ni `axe`, clics DeviceHub refusés). Seuls le build et des captures iOS ont été faits. | Dette ci-dessous |
| Critères d'acceptation « dans l'app » : pile par onglet, détail avec titre et retour système, ouverture de compte par-dessus l'accueil, accueil sans barre de titre, tirer-vers-le-bas, absence de doublon | Reporté : attestés sur Android uniquement, pas encore vérifiés sur iOS | Dette ci-dessous ; cocher dans `pitch.md` après vérification |
| Critère de sortie « `checklist-native.md` entièrement cochée sur iOS et Android » | Reporté : même cause | Dette ci-dessous |

## Dette

Aucun `forge/product-backlog.md` dans le projet : la dette est consignée ici (story sans ligne de backlog).

- [ ] Dérouler les lignes iOS de `checklist-native.md` sur le simulateur, puis cocher l'étape 6 du plan et les critères restants du pitch. Points à surveiller : balayage vers le bas sur la connexion (sans effet), déconnexion depuis le Profil, icônes claires de la barre d'état sur l'accueil, espace sous la barre de titre (ligne 13) — story 005-f-experience-mobile-native
- [ ] Première ouverture après installation : sans config en cache, l'accueil peut s'afficher une fois avec une barre de titre. Piste : embarquer la path configuration dans les apps (fichier local iOS, asset Android) en plus de la version distante — story 005-f-experience-mobile-native
- [ ] Android, accueil plein écran : icônes de la barre d'état sombres sur le bandeau bleu (déjà le cas avant la story). Passer en clair demande de suivre l'écran visible au niveau de l'activité — story 005-f-experience-mobile-native
- [ ] WebView : le contenu web reste en thème clair quand le téléphone passe en sombre alors que les barres système suivent (comportement web existant) — story 005-f-experience-mobile-native
- [ ] Vision : l'anti-objectif « Pas d'Android » contredit la parité iOS/Android livrée ; à nuancer via `/forge:vision` — story 005-f-experience-mobile-native

## Leçons

- **Hotwire Native suit les redirections d'une visite de démarrage sans repasser par la path configuration** — une page protégée qui redirige vers `/login` s'affiche dans l'onglet, sans modale. Pour l'app, répondre 401 et ouvrir la connexion côté natif → règle sur `src/Security/**`, `src/Native/**`
- **Un JSON généré dans `public/config/` masque la config dynamique, et les apps le gardent en cache HTTP** — après une modification de règles, vider `public/config/` en dev et relancer l'app deux fois (lecture du cache, puis version distante) → règle sur `src/Native/**`
- **Android : un fichier de ressources ajouté dans un nouveau qualificatif (`values-night/`) peut être ignoré par un build incrémental** — faire `./gradlew clean assembleDebug` avant de conclure qu'une ressource ne s'applique pas → règle sur `android/**`
