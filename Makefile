
composer:
	docker run --rm --interactive --tty \
	--volume $$PWD:/app \
	--user $$(id -u):$$(id -g) \
	composer ${ARGS}

install: 
	make composer ARGS=install
