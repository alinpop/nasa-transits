
composer:
	docker run --rm --interactive --tty \
	--volume $$PWD:/app \
	--user $$(id -u):$$(id -g) \
	composer ${ARGS}

install: 
	make composer ARGS=install

test:
	docker compose run --rm app vendor/bin/phpunit tests/Client

e2e-test:
	docker compose run --rm -e NASA_HORIZONS_E2E=1 app vendor/bin/phpunit tests/E2E

phpstan:
	docker compose run --rm app vendor/bin/phpstan analyse src
