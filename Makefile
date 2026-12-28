COMPOSE = docker compose

.PHONY: up down logs test smoke pgadmin generate
up: generate
	$(COMPOSE) up -d --build --wait --wait-timeout 120

generate:
	$(COMPOSE) run --rm --no-deps --build -T --user "$$(id -u):$$(id -g)" generate
	@echo "Prepared api/vendor/ and api/var/generated/"

pgadmin:
	$(COMPOSE) up -d --wait --wait-timeout 120 pgadmin

down:
	$(COMPOSE) --profile tools down --timeout 3

logs:
	$(COMPOSE) logs -f web worker publisher simulator

test: up
	test -f api/vendor/autoload.php
	$(COMPOSE) exec -T web cmp var/generated/.archetype-codegen.json - < api/var/generated/.archetype-codegen.json
	$(COMPOSE) exec -T web composer validate --strict
	$(COMPOSE) exec -T web composer check-mappings
	$(COMPOSE) exec -T web php bin/console lint:container
	$(COMPOSE) exec -T web php bin/console lint:yaml config
	$(COMPOSE) exec -T web composer test

smoke:
	./tests/smoke.sh
