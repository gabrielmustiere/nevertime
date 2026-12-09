# Review — Ranger src/ par domaines métier, avec une architecture Symfony conventionnelle dans chaque domaine

> **But** : juger le diff au regard de l'intention et dire si on commite.
> **Story** : `forge/story/007-r-domaines-metier-src/`
> **Amont** : `plan.md`

## Synthèse

- **Diff examiné** : working tree, 112 fichiers (+816/−258), dont 81 renommages détectés par git (historique conservé)
- **Statut** : PRÊT À COMMITER

Refacto conforme : les 8 étapes sont faites. La caractérisation est verte avant (161 tests sur `07c3a7a`) et après (161 tests, 3 837 assertions). Les instantanés des routes (68), des composants Twig, des commandes et du schéma SQL sont identiques, et aucun fichier de `templates/`, `assets/` ou `migrations/` n'est touché. Les deux écarts déclarés (répartition d'`Api/`, découpage de `ClientApiTest`) sont justifiés. Les trois mineurs (deux faux imports introduits par le script de déplacement, une règle Maker incomplète) sont corrigés pendant la passe : PHPUnit 161/161, PHPStan et CS-Fixer verts. Le fichier est gardé pour le « Hors review ».

## Bloquants

Aucun.

## Importants

Aucun.

## Mineurs

- [x] **[ARCHI] Faux import `User` dans l'entité `Admin`** — `src/Backoffice/Entity/Admin.php:8` — `use App\Security\Entity\User;` a été ajouté par le script de déplacement parce que le mot `User` apparaît dans deux commentaires en prose. Il n'est utilisé ni dans le code ni dans une annotation PHPStan, et il affiche une dépendance Backoffice → Security qui n'existe pas. **Corrigé** : import retiré.
- [x] **[ARCHI] Faux import `AdminHostSubscriber` dans `ApiHostSubscriber`** — `src/Shared/EventSubscriber/ApiHostSubscriber.php:7` — même cause (« sur le modèle d'AdminHostSubscriber » en commentaire) : il affiche une dépendance Shared → Backoffice inexistante. **Corrigé** : import retiré.
- [x] **[DOC] Règle Maker limitée à `make:entity`** — `CLAUDE.md:112` — les autres commandes Maker (`make:controller`, `make:form`, `make:command`, `make:twig-component`…) génèrent par défaut dans `App\Controller\`, `App\Form\`, etc., ce qui recréerait les dossiers techniques supprimés. **Corrigé** : la règle couvre toutes les commandes `make:*`, avec des exemples pour `make:entity`, `make:controller` et `make:form`.

## Hors review

- Sessions ouvertes avant le rangement : se reconnecter une fois sur `nevertime.wip` et `admin.nevertime.wip`, et vérifier qu'on retrouve un état normal. `User` et `Admin` sont sérialisés en session avec leur FQCN, et ce risque a été accepté au plan.
