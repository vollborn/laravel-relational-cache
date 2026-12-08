before-commit: start composer lint test destroy

composer:
	docker run --rm -v .:/app composer install --ignore-platform-reqs --no-scripts

lint:
	docker compose -f compose.testing.yaml exec -u sail laravel.test composer lint

test:
	docker compose -f compose.testing.yaml exec -u sail laravel.test composer test

bash:
	docker compose -f compose.testing.yaml exec -u sail laravel.test bash

start:
	docker compose -f compose.testing.yaml up -d

stop:
	docker compose -f compose.testing.yaml down

destroy:
	docker compose -f compose.testing.yaml down -v
