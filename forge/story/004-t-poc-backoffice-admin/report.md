# Report — POC backoffice : un second usage (admin) sur son domaine, son firewall et son type d'utilisateur

> **But** : ce que la story n'a pas livré, et ce qui n'a pas trouvé d'autre place.
> **Story** : `forge/story/004-t-poc-backoffice-admin/`
> **Amont** : `plan.md`

## Non livré

| Élément prévu | Raison | Suite |
|---|---|---|
| Étape 8 « Validation réelle » : app iOS ou Android forcée vers l'URL admin → page 403 | Reporté. Aucun simulateur ni émulateur démarré pendant l'implémentation. Le refus du User-Agent `Hotwire Native` est vérifié en `curl`, en test fonctionnel et en E2E, et le préfixe UA est confirmé dans les sources Hotwire Native iOS et Android (`plan.md` § Écarts, `review.md` § Hors review). | Dette ci-dessous |
| Critère de sortie « `make quality` vert (CS-Fixer, PHPStan level 9, build) » | Reporté pour la seule partie `asset-map:compile`, non lancée en dev parce qu'elle écrit dans `public/assets` et fige les assets servis. CS-Fixer, PHPStan, `tailwind:build --minify` et `react:build` sont verts (`plan.md` § Écarts). | Dette ci-dessous |

## Dette

- [ ] Vérifier sur appareil réel (iOS via DeviceHub ou Android AVD `Pixel_10_Pro`) qu'une navigation vers `https://admin.nevertime.wip` affiche la page 403 « Disponible uniquement sur ordinateur » — story 004-t-poc-backoffice-admin
- [ ] Rejouer `make quality` complet (avec `asset-map:compile`), par exemple via `make prod` puis `make dev` — story 004-t-poc-backoffice-admin
- [ ] Relancer `symfony serve` pour que le domaine `admin.nevertime` vienne de `.symfony.local.yaml` (attaché pour l'instant via `symfony proxy:domain:attach`) — story 004-t-poc-backoffice-admin
- [ ] Toasts de flash qui recouvrent la topbar admin pendant 5 s (composant `common/flash-messages.html.twig` partagé avec le front, non modifié) — story 004-t-poc-backoffice-admin

## Leçons

- **Turbo Drive ne met pas à jour les attributs de `<html>` après une soumission de formulaire** : un thème ou un contexte posé sur `<html>` reste celui de la page précédente (tableau de bord admin violet après le login). Il faut le porter aussi sur `<body>`, que Turbo remplace toujours → règle sur `templates/**/*.html.twig`.
- **Les domaines `.wip` ne se résolvent qu'à travers le proxy Symfony CLI** : `curl` doit passer par `--proxy http://127.0.0.1:7080`, sinon il sort en code 6 → ligne d'AGENTS.md.
- **`make db-reset` supprime aussi `var/data_test.db` sans la recréer** : après un reset, il faut lancer `doctrine:migrations:migrate` et `doctrine:fixtures:load` en `--env=test`, sinon les tests fonctionnels échouent → ligne d'AGENTS.md.
