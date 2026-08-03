.PHONY: up
up:
	docker compose up -d --build

.PHONY: down
down:
	docker compose down

.PHONY: seed
seed:
	docker compose exec app php artisan migrate --seed

.PHONY: test
test:
	docker compose exec app php artisan test --parallel --stop-on-failure

.PHONY: analyse
analyse:
	docker compose exec app ./vendor/bin/phpstan analyse --memory-limit=1G

.PHONY: style
style:
	docker compose exec app ./vendor/bin/pint

.PHONY: shell
shell:
	docker compose exec app sh
