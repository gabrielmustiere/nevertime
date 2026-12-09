# CLAUDE.md

Template Symfony 8 avec authentification, Tailwind CSS 4, PHPUnit 12, Playwright.

**Tradeoff :** ces directives privilégient la prudence sur la vitesse. Pour les tâches triviales, utilise ton jugement.

## 1. Réfléchir avant de coder

**Ne pas supposer. Ne pas cacher la confusion. Exposer les tradeoffs.**

Avant d'implémenter :

- Énoncer explicitement les hypothèses. En cas de doute, demander.
- Plusieurs interprétations possibles ? Les présenter — ne pas choisir en silence.
- Une approche plus simple existe ? Le dire. Pousser le débat quand c'est justifié.
- Quelque chose n'est pas clair ? S'arrêter. Nommer ce qui bloque. Demander.

Toute ambiguité → poser la question. Tout problème bloquant → remonter immédiatement.

## 2. Simplicité d'abord

**Le minimum de code qui résout le problème. Rien de spéculatif.**

- Aucune fonctionnalité au-delà de ce qui est demandé.
- Aucune abstraction pour un usage unique.
- Aucune "flexibilité" ou "configurabilité" non demandée.
- Aucune gestion d'erreur pour scénarios impossibles.
- 200 lignes alors que 50 suffisaient ? Réécrire.

Question à se poser : "Un dev sénior trouverait-il cela sur-conçu ?" Si oui, simplifier.

## 3. Modifications chirurgicales

**Ne toucher que ce qui doit l'être. Nettoyer uniquement ses propres miettes.**

- Ne pas "améliorer" le code adjacent, les commentaires, le formatage.
- Ne pas refactorer ce qui n'est pas cassé.
- Respecter le style existant, même si différent du tien.
- Code mort sans rapport repéré ? Le signaler — pas le supprimer.
- Imports/variables/fonctions devenus orphelins **par ta modif** → à supprimer.

Test : chaque ligne modifiée doit se rattacher directement à la demande utilisateur.

## 4. Exécution pilotée par l'objectif

**Définir le critère de succès. Itérer jusqu'à vérification.**

Transformer les tâches en objectifs vérifiables :

- "Ajouter une validation" → "Écrire les tests pour les entrées invalides, puis les faire passer"
- "Corriger le bug" → "Écrire un test qui le reproduit, puis le faire passer"
- "Refactor X" → "Tests verts avant et après"

Pour le multi-étapes : suivre le pipeline forge `cadrage → implem → clôture` (voir skill `/forge:help`). **Ne jamais passer à la phase suivante sans validation du user.**

## Stack

- PHP 8.5+ (`declare(strict_types=1)` partout), SQLite (`var/data.db`), Symfony 8.0, Symfony Messenger (Doctrine)
- Frontend : Tailwind CSS 4, Stimulus, Symfony UX (Live Components, Turbo, Icons)
- Tests : PHPUnit 12 + Playwright (E2E)
- Qualité : PHPStan level 9 + PHP-CS-Fixer

## Commandes

Toutes les commandes PHP passent par `symfony` CLI — jamais `php` directement.

```bash
make start                                # Démarre Docker (Mailpit) + serveur Symfony
make db-reset                             # Reset DB complet (drop + migrate + fixtures)
symfony console make:migration            # Après modif d'une entité
make test                                 # PHPUnit (Unit + Functional)
make test-e2e                             # Playwright (E2E)
make quality                              # CS-Fixer + PHPStan + build
make ci                                   # Validation locale (lint + tests unitaires)
```

## Règles critiques

- Fixtures dans `fixtures/` (PSR-4 : `DataFixtures\`) — **PAS** dans `src/DataFixtures/`
- Ne jamais modifier une migration commitée — en créer une nouvelle
- Ne jamais modifier `vendor/`
- Pas de `dump()`, `var_dump()`, `dd()` dans le code commité
- Toute modif de schéma = migration générée par `symfony console make:migration`
- PHPUnit 12 : `createStub()` sans attentes, `createMock()` avec `expects()`
- Playwright : sélecteurs `data-test="..."`, config dans `playwright.config.ts`
- Enums : backed string enums dans `src/<Domaine>/Enum/`
- Mailer : classes dédiées dans `src/<Domaine>/Mailer/` avec `TemplatedEmail`

## Identifiants de test

- `admin@example.com` / `password` (ROLE_USER) — client, app bancaire
- `backoffice@example.com` / `password` (ROLE_ADMIN) — backoffice sur `admin.nevertime.wip` (entité `Admin`)
- `Authorization: Bearer nevertime-demo-token` — API client sur `api.nevertime.wip/v1` (authentifie `admin@example.com`, cf. `API_DEMO_TOKEN`), doc sur `/v1/docs`

## Architecture

```
Request → Controller → Service/Manager → Repository → Entity → Response
```

`src/` est rangé **par domaine métier**, puis par rôle Symfony dans chaque domaine. Seul `src/Kernel.php` reste à la racine :

```
src/<Domaine>/   Controller/ Api/ Entity/ Repository/ Form/ EventSubscriber/ EventListener/ Command/
                 Twig/Components/ Model/ (objets non persistés) Service/ (managers, catalogues)
                 Enum/ Exception/
```

- Domaines : `AccountOpening`, `Backoffice`, `Bank`, `Card`, `Sca`, `Search`, `Security`, `Shared` (transverse : pages, `.well-known`, Hotwire Native, Twig, cloisonnement de l'hôte API).
- Un entrant vit dans le domaine qu'il sert : contrôleur dans `Controller/`, provider/processor API Platform dans `Api/`, composant Live dans `Twig/Components/`.
- Une règle métier vit dans le `Service/` de son domaine, jamais dans un entrant (contrôleur, provider/processor API, composant Live).
- Tests en miroir : `tests/Unit/<Domaine>/<Rôle>/…`, `tests/Functional/<Domaine>/…`.
- Maker : toujours passer le FQCN complet, sinon `make:*` génère dans les anciens dossiers techniques (`src/Controller/`, `src/Form/`…). Exemples : `symfony console make:entity '\App\<Domaine>\Entity\<Nom>'`, `make:controller '\App\<Domaine>\Controller\<Nom>Controller'`, `make:form '\App\<Domaine>\Form\<Nom>Type'`. Un nouveau domaine à entités ajoute son mapping dans `config/packages/doctrine.yaml`.
- Composant Twig dans un domaine : déclarer `App\<Domaine>\Twig\Components\` dans `config/packages/twig_component.yaml`.

**Interdit** : QueryBuilder hors repository, logique métier dans controller/entity/repository, `new Service()`, entity qui injecte un service.

## Skills disponibles

Le projet utilise deux plugins : `forge` (marketplace `forge`) et `symfony` (marketplace `gabrielmustiere/skills`).

### Plugin `forge` — pipeline de développement

Cycle complet décor → cadrage → implem → clôture. Artifacts dans `forge/` (vision, stack, backlog, `story/NNN-<f|r|t>-slug/`, `adr/`).

| Skill                    | Usage                                                |
|--------------------------|------------------------------------------------------|
| `/forge:help`, `/forge:status` | Vue d'ensemble du pipeline, point de reprise   |
| `/forge:vision`, `/forge:product-backlog`, `/forge:stack`, `/forge:agents-md` | Phase 0 : poser le décor |
| `/forge:feature-interview`, `/forge:feature-pitch`, `/forge:feature-plan`, `/forge:feature-implem` | Track feature |
| `/forge:refactor-plan`, `/forge:refactor-implem` | Track refacto                       |
| `/forge:tech-plan`, `/forge:tech-implem` | Track technique                              |
| `/forge:review`, `/forge:sync`, `/forge:commit`, `/forge:release` | Clôture & livraison  |
| `/forge:test-scenario`   | Jouer un parcours E2E dans un vrai navigateur        |
| `/forge:adr`, `/forge:grill`, `/forge:estimate`, `/forge:glossary` | Décisions & cadrage  |
| `/forge:doc-feature`, `/forge:user-doc`, `/forge:rules` | Documentation             |

### Plugin `symfony` — recettes framework

À invoquer quand on touche au domaine concerné (controllers, doctrine, forms, events, messenger, validation, etc.).

| Domaine        | Skills                                                                                          |
|----------------|-------------------------------------------------------------------------------------------------|
| HTTP           | `/symfony:routing-define`, `/symfony:controller-action`                                         |
| Doctrine       | `/symfony:doctrine-entity`, `/symfony:doctrine-migration`, `/symfony:doctrine-query`            |
| Forms          | `/symfony:form-type`, `/symfony:form-render`, `/symfony:form-handle`, `/symfony:form-advanced`  |
| Events         | `/symfony:event-dispatch`, `/symfony:event-listen`, `/symfony:event-subscribe`                  |
| Services / DI  | `/symfony:service-define`, `/symfony:service-wire`, `/symfony:service-tags`                     |
| Validation     | `/symfony:validation-constraints`, `/symfony:validation-groups`, `/symfony:validation-use`      |
| HTTP Client    | `/symfony:http-client-request`, `/symfony:http-client-async`, `/symfony:http-client-response`, `/symfony:http-client-test` |
| Messenger      | `/symfony:messenger-async`                                                                      |
| Serializer / Mapper | `/symfony:serializer-use`, `/symfony:object-mapper`                                        |

Préfèrer ces skills aux conventions ad hoc — elles encodent les patterns retenus pour ce template.

---

**Ces directives fonctionnent si :** moins de modifications inutiles dans les diffs, moins de réécritures dues à la sur-conception, et les questions de clarification arrivent **avant** l'implémentation plutôt qu'après les erreurs.

<!-- BEGIN AI_MATE_AGENTS_IMPORT -->
@AGENTS.md
<!-- END AI_MATE_AGENTS_IMPORT -->
