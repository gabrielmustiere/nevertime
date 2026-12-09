# Review — POC backoffice : un second usage (admin) sur son domaine, son firewall et son type d'utilisateur

> **But** : juger le diff au regard de l'intention et dire si on commite.
> **Story** : `forge/story/004-t-poc-backoffice-admin/`
> **Amont** : `plan.md`

## Synthèse

- **Diff examiné** : working tree, 6 fichiers modifiés (+60/−1) et 32 fichiers nouveaux (~2 080 lignes, plan compris)
- **Statut** : PRÊT À COMMITER

Aucun bloquant ni important. Les métriques sont toutes atteintes et remesurées après le diff (10 routes admin, firewalls `dev`/`admin`/`main`, 200 / 403 / 404 en `curl`). Les écarts sont déclarés et justifiés. Les trois mineurs sont corrigés pendant la passe (PHPUnit 92 tests, PHPStan, CS-Fixer et E2E 10/10 verts). Le fichier est gardé pour le « Hors review » : la vérification sur appareil réel (étape 8).

## Bloquants

Aucun.

## Importants

Aucun.

## Mineurs

- [x] **[ROBUSTESSE] L'hôte admin est défini de deux façons** — `config/packages/security.yaml:27`, `config/packages/security.yaml:60-61` — Le firewall et l'`access_control` filtrent sur la regex `^admin\.`. Les routes et `AdminHostSubscriber` utilisent `%app.admin_host%` en égalité stricte. Un Host `admin.<autre>` passe donc par le firewall admin sans être cloisonné par le subscriber : pas de 404 sur les routes front, seulement une redirection vers le login admin. Si on change le paramètre, la sécurité ne suit pas. **Corrigé** : `host: '^%app.admin_host%$'` dans le firewall et les deux règles. Le paramètre est désormais la seule source. Les points de l'hôte ne sont pas échappés dans la regex : c'est sans effet pratique.
- [x] **[TEST] Chemins d'erreur des actions non couverts** — `src/Controller/Admin/CardController.php:43`, `src/Controller/Admin/ApplicationController.php:41` — Aucun test ne vérifie le 400 sur un statut ou une décision inconnus (dont `pending`, refusé volontairement), ni le 404 sur une carte ou un dossier inexistant en POST. **Corrigé** : 3 tests dans `BackofficeScreensTest` (statut inconnu → 400, décision `pending` → 400, carte ou dossier inexistant avec un jeton CSRF valide → 404).
- [x] **[STYLE] Closures non typées** — `src/Controller/Admin/DashboardController.php:23-27` — `static fn ($a)` et `static fn ($c)`. Le reste du code type ses closures, par exemple `DemoBackofficeProvider`. **Corrigé** : closures typées.

## Hors review

- Étape 8, app réelle : forcer l'app iOS (simulateur, DeviceHub) ou Android (AVD `Pixel_10_Pro`) vers `https://admin.nevertime.wip` et constater la page 403 « Disponible uniquement sur ordinateur ». Le préfixe UA `Hotwire Native` est confirmé dans les sources des deux libs, mais pas observé sur un appareil.
- Proxy local : relancer `symfony serve` pour que `.symfony.local.yaml` attache `admin.nevertime`. Pour l'instant, il est attaché via `symfony proxy:domain:attach`.
- `make quality` complet : `asset-map:compile` n'a pas été lancé en dev, volontairement (écart déclaré). À rejouer au passage en prod (`make prod`), ce qui vérifie au passage que `templates/admin/` compile avec les assets figés.
