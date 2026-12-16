export HOST_UID=$(shell id -u)
export HOST_GID=$(shell id -g)

build:
	docker compose build

composer:
	docker run --rm --interactive --tty \
	--volume $$PWD:/app \
	--user $(HOST_UID):$(HOST_GID) \
	composer ${ARGS}

install: 
	make composer ARGS=install

composer-validate:
	docker compose run --rm app composer validate --strict

test:
	docker compose run --rm app vendor/bin/phpunit \
		-d memory_limit=-1 \
		--coverage-text --only-summary-for-coverage-text

e2e-test:
	docker compose run --rm -e NASA_HORIZONS_E2E=1 app vendor/bin/phpunit \
		-d memory_limit=-1 \
		tests/E2E

phpstan:
	docker compose run --rm app vendor/bin/phpstan analyse -l 10 src
