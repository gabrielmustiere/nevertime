# Report — Ranger src/ par domaines métier, avec une architecture Symfony conventionnelle dans chaque domaine

> **But** : ce que la story n'a pas livré, et ce qui n'a pas trouvé d'autre place.
> **Story** : `forge/story/007-r-domaines-metier-src/`
> **Amont** : `plan.md`

## Non livré

Aucun.

## Dette

- [ ] Se reconnecter une fois sur `nevertime.wip` et `admin.nevertime.wip` avec une session ouverte avant le rangement, et vérifier le retour à un état normal (FQCN de `User` et `Admin` sérialisés en session, risque accepté au plan) — story 007-r-domaines-metier-src

## Leçons

- **Changer le FQCN d'une entité utilisateur invalide les sessions ouvertes** — `User` (`App\Security\Entity\User`) et `Admin` (`App\Backoffice\Entity\Admin`) sont sérialisés en session avec leur nom de classe : un renommage ou un déplacement déconnecte tout le monde au déploiement. → ligne d'AGENTS.md
- **Un déplacement de classes par script ajoute des `use` d'après les commentaires** — la détection des références par nom court prend aussi les mots de prose (`User`, `AdminHostSubscriber`) et crée de fausses dépendances entre domaines, que ni PHPStan ni CS-Fixer ne signalent quand le nom apparaît dans un docblock. Relire les `use` ajoutés en ignorant commentaires et docblocks. → ligne d'AGENTS.md
