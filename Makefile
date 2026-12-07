.DEFAULT_GOAL := help
.PHONY: help init install down serve stop db-create db-drop db-reset migrate migration fixtures \
        phpunit playwright phpstan php-cs-fix php-cs-check build quality ci prod dev \
        start search-reindex

help: ## Affiche cette aide
	@grep -E '^[a-zA-Z_-]+:.*##' $(MAKEFILE_LIST) | sort | awk -F ':.*## ' '{printf "  \033[36m%-20s\033[0m %s\n", $$1, $$2}'

## Installation

init: install db-reset ## Installation complète (deps + DB + fixtures)

install: ## Installe les dépendances PHP, JS et Playwright
	symfony composer install
	npm install
	npm run react:build
	npx playwright install chromium
	symfony console tailwind:build

## Environnement

prod: ## Bascule l'app en mode prod (env + build minifié + cache)
	@grep -q '^APP_ENV=' .env.local 2>/dev/null \
		&& sed -i '' 's/^APP_ENV=.*/APP_ENV=prod/' .env.local \
		|| echo 'APP_ENV=prod' >> .env.local
	@grep -q '^APP_SECRET=' .env.local 2>/dev/null \
		|| echo "APP_SECRET=$$(openssl rand -hex 16)" >> .env.local
	symfony console cache:clear --no-debug
	symfony console tailwind:build --minify
	npm run react:build
	symfony console asset-map:compile
	@echo "✅ Application en mode PROD"

dev: ## Rebascule l'app en mode dev (env + build + cache)
	@grep -q '^APP_ENV=' .env.local 2>/dev/null \
		&& sed -i '' 's/^APP_ENV=.*/APP_ENV=dev/' .env.local \
		|| echo 'APP_ENV=dev' >> .env.local
	@rm -rf public/assets
	symfony console cache:clear
	symfony console tailwind:build
	@echo "✅ Application en mode DEV"

## Serveur

start: ## Démarre Docker (Mailpit + Meilisearch) puis le serveur Symfony
	docker compose up -d
	symfony serve -d

serve: stop ## Lance le serveur Symfony en arrière-plan
	symfony serve

stop: ## Arrête le serveur Symfony
	symfony server:stop

## Recherche

search-reindex: ## Régénère et réindexe les 2M transactions dans Meilisearch
	symfony console app:transactions:reindex --wait

## Base de données

db-create: ## Crée le fichier SQLite si besoin (auto-créé au premier migrate)
	@mkdir -p var && touch var/data.db

db-drop: ## Supprime les fichiers SQLite (dev + test)
	@rm -f var/data.db var/data_test.db

db-reset: db-drop migrate fixtures ## Recrée la base from scratch (drop + migrate + fixtures)

migrate: ## Applique les migrations Doctrine
	symfony console doctrine:migrations:migrate -n

migration: ## Génère une nouvelle migration depuis le diff d'entités
	symfony console make:migration

fixtures: ## Charge les fixtures Doctrine
	symfony console doctrine:fixtures:load -n

## Tests

phpunit: ## Lance les tests PHPUnit (Unit + Functional)
	symfony php bin/phpunit

playwright: ## Lance les tests E2E Playwright
	npm run test:e2e

## Qualité

phpstan: ## Analyse statique PHPStan (niveau 9)
	symfony php vendor/bin/phpstan analyse --no-progress

php-cs-fix: ## Correction automatique avec PHP CS Fixer
	symfony php vendor/bin/php-cs-fixer fix

php-cs-check: ## Vérifie le code style sans modifier (mode CI)
	symfony php vendor/bin/php-cs-fixer fix --dry-run --diff

lint: php-cs-check phpstan ## Lint en lecture seule (CS-Fixer dry-run + PHPStan)

build: ## Build des assets (Tailwind + JSX React + AssetMapper)
	symfony console tailwind:build --minify
	npm run react:build
	symfony console asset-map:compile

quality: php-cs-fix phpstan build ## Lance toute la QA en mode dev (CS Fixer + PHPStan + build)

ci: lint phpunit ## Validation locale (lint + tests unitaires)
