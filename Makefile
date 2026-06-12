.PHONY: install exec

install:
	docker compose up -d --build
	docker compose exec app composer install
	docker compose exec app php artisan key:generate
	docker compose exec app php artisan migrate --force

exec:
	docker compose exec app $(or $(cmd),sh)
