# Review — POC API Platform : un même code métier servi par le front, le backoffice et une API

> **But** : juger le diff au regard de l'intention et dire si on commite.
> **Story** : `forge/story/006-t-poc-api-platform-metier-partage/`
> **Amont** : `plan.md`

## Synthèse

- **Diff examiné** : working tree, 28 fichiers modifiés (+1 878/−151, dont `config/reference.php` et `config/schema.json` générés) et 18 entrées nouvelles (code, config, tests, story)
- **Statut** : PRÊT À COMMITER

Conformité au plan bonne : les 6 étapes sont faites, les métriques sont mesurées après le diff (18 routes sur l'hôte API, 4 firewalls, 3 appelants par manager, `curl` 401/200/409/201/422/404) et les écarts sont déclarés. Les 2 importants et les 5 mineurs sont corrigés pendant la passe (PHPUnit 160/160, Playwright 13/13, PHPStan et CS-Fixer verts). Le fichier est gardé pour le « Hors review » : vérifications sur l'app native et le proxy.

## Bloquants

Aucun.

## Importants

- [x] **[ARCHI] La règle « carte du client » est dupliquée entre le front et l'API** — `src/Controller/BankController.php:97`, `src/Api/State/CardProvider.php:40` — `BankController::ownCard()` et `CardProvider::provide()` réécrivent chacun le même filtre (`customerId === customerNumber`). C'est exactement ce que le POC veut éliminer, et cela contredit le critère « aucune règle dans un contrôleur ». **Corrigé** : `CardCatalog::cardOf(string $customerId, string $id): ?Card`, appelé par les deux, avec un test unitaire (`CardCatalogTest`).
- [x] **[SECU] Le jeton d'API de démo est actif dans tout environnement** — `.env:31` — `API_DEMO_TOKEN=nevertime-demo-token` est commité dans `.env`, qui sert aussi de défaut en prod. Un déploiement sans surcharge exposerait l'API avec un jeton public (documenté dans `CLAUDE.md`), connecté en tant que `admin@example.com`. **Corrigé** : valeur vide dans `.env`, jeton de démo dans `.env.dev` et `.env.test`, et `ApiTokenHandler` qui refuse tout jeton si aucun n'est configuré (API fermée par défaut). Test unitaire `ApiTokenHandlerTest`. Écart déclaré dans le plan.

## Mineurs

- [x] **[ROBUSTESSE] Capture trop large de `\DomainException`** — `src/Controller/Admin/ApplicationController.php:58` — toute exception métier future levée sous `decide()` deviendrait un flash silencieux. **Corrigé** : capture explicite de `ApplicationAlreadyDecidedException|KycIncompleteException`, comme `CardController`.
- [x] **[CONV] Mapping d'exception sans usage** — `config/packages/api_platform.yaml:29` — `ApplicationAlreadyDecidedException: 409` alors qu'aucune opération d'API ne décide d'un dossier (hors scope). Configuration spéculative (CLAUDE.md §2). **Corrigé** : ligne retirée.
- [x] **[DOC] Commentaire rendu inexact** — `src/Backoffice/DemoBackofficeProvider.php:18` — « les actions du backoffice sont cosmétiques » : bloquer une carte ou décider d'un dossier passe désormais par les règles partagées. Seule la non-persistance reste vraie. **Corrigé** : commentaire réécrit.
- [x] **[TEST] Payload API malformé non couvert** — `tests/Functional/Api/ClientApiTest.php` — un type invalide (`birthDate` non date, `civility` inconnue) renvoie 400, vérifié seulement en `curl` pendant la review. **Corrigé** : `testMalformedApplicationIsABadRequest`.
- [x] **[PLAN] `config/schema.json` modifié, écart non déclaré** — `config/schema.json` — fichier régénéré par Symfony avec la configuration d'API Platform, comme `config/reference.php` (déclaré). **Corrigé** : ajouté aux écarts du plan.

## Hors review

- App native : ouvrir `/cartes` dans l'app iOS (DeviceHub) ou Android (AVD), basculer « Verrouiller la carte » et vérifier le POST, la redirection et le flash dans la WebView Hotwire Native.
- Proxy : relancer `symfony serve` et vérifier que `api.nevertime` vient de `.symfony.local.yaml` (rattaché pour l'instant via `symfony proxy:domain:attach`).
- `make quality` complet avec `asset-map:compile`, par exemple via `make prod` puis `make dev`.
