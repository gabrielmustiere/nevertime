# Report — POC API Platform : un même code métier servi par le front, le backoffice et une API

> **But** : ce que la story n'a pas livré, et ce qui n'a pas trouvé d'autre place.
> **Story** : `forge/story/006-t-poc-api-platform-metier-partage/`
> **Amont** : `plan.md`

## Non livré

| Élément prévu | Raison | Suite |
|---|---|---|
| Critère de sortie « `make quality` vert (CS-Fixer, PHPStan level 9, build) » | Reporté pour la seule partie `asset-map:compile`, non lancée en dev parce qu'elle écrit dans `public/assets` et fige les assets servis. CS-Fixer, PHPStan, `tailwind:build --minify` et `react:build` sont verts (`plan.md` § Écarts). | Dette ci-dessous |

## Dette

- [ ] Vérifier dans l'app iOS (DeviceHub) ou Android (AVD) que basculer « Verrouiller la carte » sur `/cartes` fait le POST, la redirection et le flash dans la WebView Hotwire Native — story 006-t-poc-api-platform-metier-partage
- [ ] Relancer `symfony serve` pour que le domaine `api.nevertime` vienne de `.symfony.local.yaml` (rattaché pour l'instant via `symfony proxy:domain:attach`) — story 006-t-poc-api-platform-metier-partage
- [ ] Rejouer `make quality` complet (avec `asset-map:compile`), par exemple via `make prod` puis `make dev` — story 006-t-poc-api-platform-metier-partage

## Leçons

- **API Platform 5 a des pièges qui ne se voient qu'à l'exécution** : le nom d'une opération devient le nom de sa route (préfixer `_api_` pour passer le cloisonnement d'`ApiHostSubscriber`) ; un `Post` avec `read: true` passe `null` au processor au lieu de répondre 404 sans `throwOnNotFound: true` ; `exception_to_status` remplace les valeurs par défaut au lieu de les compléter ; `ApiTestCase` vit dans le paquet `api-platform/test` (`ApiPlatform\Test\ApiTestCase`). → règle sur `config/api_platform/**`, `config/packages/api_platform.yaml`, `src/Api/**`, `tests/Functional/Api/**`
- **Le métier partagé ne porte aucune règle dans les entrants** : une règle d'accès ou de statut (propriété d'une carte, transition) vit dans `src/Card/` ou `src/AccountOpening/` et non dans un contrôleur ou un provider, sinon elle se duplique entre front, backoffice et API (finding ARCHI de la review). → règle sur `src/Controller/**`, `src/Api/**`, `src/Twig/Components/**`
