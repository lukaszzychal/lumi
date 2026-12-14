.PHONY: env up down stop wp install panel demo-data dev build preview test plugin-test plugin-integration reminders web-test typecheck lint e2e a11y lighthouse audit release

# Local A4 = the A2 bookings stack (WordPress, MariaDB, Mailpit) with the lumi-client plugin mounted, under its own
# Compose project name and ports, so it never touches a running A2 checkout (8080/8025) or the shop (8081/8026).
# First run: make env up install, then make dev (http://localhost:3004). E-mails: http://localhost:8027.
A2_DIR := $(abspath ../bookings)
export COMPOSE_PROJECT_NAME := lumi-a4
export COMPOSE_FILE := $(A2_DIR)/docker-compose.yml:$(CURDIR)/docker-compose.a2.yml
export A4_PLUGIN_DIR := $(CURDIR)/plugins/lumi-client
export WP_PORT ?= 8082
export MAIL_UI_PORT ?= 8027
# Push subscriptions in e2e and integration tests point here (.invalid never resolves, nothing leaves the machine).
export LUMI_PUSH_TEST_HOST ?= push.test.invalid
# Who uses which address (README): the app for customers, the A2 panel for staff.
export LUMI_APP_URL ?= http://localhost:3005
export LUMI_STAFF_PANEL_URL ?= http://localhost:$(WP_PORT)/wp-login.php

# Nuxt 4 needs Node 22.21+ or 24: prefer Homebrew's current Node when the default one on PATH is older.
ifneq (,$(wildcard /usr/local/opt/node/bin/node))
export PATH := /usr/local/opt/node/bin:$(PATH)
endif

# Local settings (secret, VAPID keys) from the git-ignored file written by make env.
ifneq (,$(wildcard .env))
include .env
export $(shell sed -n 's/^\([A-Z_][A-Z0-9_]*\)=.*/\1/p' .env)
endif

env:
	./scripts/make-env.sh

up:
	cd plugins/lumi-client && composer install -q --no-interaction
	docker compose up -d --wait

down:
	docker compose down

wp:
	docker compose run --rm -T wpcli $(ARGS)

# A2 install (catalogue, pages, demo week), then this plugin and its demo accounts. Idempotent.
install: panel
	$(A2_DIR)/scripts/wp-install.sh
	docker compose run --rm -T wpcli plugin activate lumi-client
	docker compose run --rm -T wpcli lumi demo-bookings
	$(MAKE) demo-data

# The A2 salon panel (Vue, built into the plugin's admin/dist); rebuilt only when its sources or lockfile changed.
PANEL_DIR := $(A2_DIR)/plugins/lumi-booking/admin
panel: $(PANEL_DIR)/dist/panel.js

$(PANEL_DIR)/node_modules/.package-lock.json: $(PANEL_DIR)/package-lock.json
	$(MAKE) -C $(A2_DIR) panel-install

$(PANEL_DIR)/dist/panel.js: $(PANEL_DIR)/node_modules/.package-lock.json $(PANEL_DIR)/vite.config.ts $(shell find $(PANEL_DIR)/src -type f)
	$(MAKE) -C $(A2_DIR) panel-build

# A4 demo accounts and the A2 panel login demo / lumi-demo (both commands are idempotent).
demo-data:
	docker compose run --rm -T wpcli lumi demo-user
	docker compose run --rm -T wpcli lumi-client demo-data

dev:
	cd web && npm run dev

build:
	cd web && npm run generate

# Serves the static build with the same /wp-json proxy as Caddy on the server (http://localhost:3005).
preview:
	cd web && npm run preview

test: plugin-test web-test

plugin-test:
	cd plugins/lumi-client && composer test

# REST over HTTP against the local stack: sessions, limits, ownership, parallel redemptions. Restores demo data after.
plugin-integration:
	docker compose run --rm -T wpcli transient delete --all
	cd plugins/lumi-client && LUMI_REQUIRE_STACK=1 composer test-integration; status=$$?; cd ../.. && docker compose run --rm -T wpcli transient delete --all && docker compose run --rm -T wpcli lumi-client demo-data; exit $$status

# A2 reminder job -> lumi_booking_reminded -> push attempt for the demo client (restores demo data after).
reminders:
	docker compose run --rm -T -v "$(CURDIR)/scripts/check-reminder-push.php":/tmp/c.php wpcli eval-file /tmp/c.php $(WPFLAGS)

web-test:
	cd web && npm test

typecheck:
	cd web && npm run typecheck

lint:
	docker run --rm -v "$(CURDIR)/plugins/lumi-client":/app -w /app php:8.4-cli sh -c 'set -e; for f in lumi-client.php $$(find src -name "*.php"); do php -l $$f >/dev/null; done; echo "php: syntax OK"'
	cd web && npm run typecheck

# Browser tests against the static build with the API proxy (needs make up install build).
e2e:
	cd web && npx playwright test --project=e2e

# axe on every screen at 320, 390 and 1440 px (needs make up install build).
a11y:
	cd web && npx playwright test --project=a11y

# Lighthouse mobile on the static build (needs make preview running in another terminal).
lighthouse:
	@echo "needs make preview running"; ./scripts/lighthouse.sh

# Secrets in the branch history and in files not committed yet, then dependency audits.
audit:
	@if command -v gitleaks >/dev/null; then gitleaks detect --no-banner --redact --source .. --log-opts="origin/main..HEAD"; else echo "skip: gitleaks not installed"; fi
	cd plugins/lumi-client && composer audit
	cd web && npm audit --audit-level=high

# Files for the demo server (docs/DEPLOY.md): static app and the plugin without tests and dev dependencies.
release: build
	rm -rf build && mkdir -p build/lumi-client
	tar -C plugins/lumi-client --exclude=./tests --exclude=./vendor --exclude='./phpunit.xml*' --exclude=./.phpunit.cache -cf - . | tar -C build/lumi-client -xf -
	cd build/lumi-client && composer install --no-dev --optimize-autoloader --no-interaction --quiet
	cp -R web/.output/public build/site && cp web/.output/csp.caddy build/csp.caddy
	@test -f build/lumi-client/vendor/autoload.php && test ! -d build/lumi-client/vendor/phpunit && test -f build/site/index.html && echo "release OK"
