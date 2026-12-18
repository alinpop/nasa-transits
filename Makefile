.PHONY: build composer install composer-validate test e2e-test phpstan run-checks

export HOST_UID=$(shell id -u)
export HOST_GID=$(shell id -g)

build:
	docker compose build

composer:
	docker run --rm \
	--volume $$PWD:/app \
	--user $(HOST_UID):$(HOST_GID) \
	composer:2 ${ARGS}

install:
	$(MAKE) composer ARGS="install --no-interaction --prefer-dist"

composer-validate:
	$(MAKE) composer ARGS="validate --strict"

test:
	docker compose run --rm -e XDEBUG_MODE=coverage app vendor/bin/phpunit \
		-d memory_limit=-1 \
		--coverage-text --only-summary-for-coverage-text

e2e-test:
	docker compose run --rm -e NASA_HORIZONS_E2E=1 app vendor/bin/phpunit \
		-d memory_limit=-1 \
		tests/E2E

phpstan:
	docker compose run --rm app vendor/bin/phpstan analyse -l 10 src

run-checks: composer-validate phpstan test
