.PHONY: up down recover wp-install wp logs reset lint test audit stripe-listen release

# Local environment (Docker): WordPress + WooCommerce + MariaDB + Mailpit. First run: cp .env.example .env && make up && make wp-install
up:
	docker compose up -d

down:
	docker compose down

# After pausing Docker Desktop containers can stay "paused" although Docker runs again: restart them (data stays in volumes).
recover:
	docker compose restart

wp-install:
	./scripts/wp-install.sh

# Usage: make wp ARGS="plugin list"
wp:
	docker compose run --rm -T wpcli $(ARGS)

logs:
	docker compose logs -f --tail=100 wordpress

# Deletes the database and WordPress files (volumes) and starts from scratch.
reset:
	docker compose down -v

lint:
	docker run --rm -v "$(CURDIR)/plugins/lumi-shop":/app -v "$(CURDIR)/theme/lumi-shop":/theme -w /app php:8.4-cli sh -c 'set -e; for f in lumi-shop.php $$(find src -name "*.php") $$(find /theme -name "*.php"); do php -l $$f >/dev/null; done; echo "php: syntax OK"'

test:
	cd plugins/lumi-shop && composer test

# Secrets: the whole git history, plus files not committed yet that git would accept (the ignored .env holds the
# local test keys on purpose and is skipped). Then known vulnerabilities in the plugin's dependencies.
audit:
	@if command -v gitleaks >/dev/null; then \
		gitleaks detect --no-banner --redact --source .. && \
		tmp=$$(mktemp -d) && git ls-files -co --exclude-standard -z | xargs -0 -I{} rsync -R {} "$$tmp/" && \
		gitleaks detect --no-banner --redact --no-git --source "$$tmp"; status=$$?; rm -rf "$$tmp"; exit $$status; \
	else echo "skip: gitleaks not installed"; fi
	@cd plugins/lumi-shop && composer audit

# Forwards Stripe test events to the local shop with the shop's test key from .env (passed in the environment, not
# as an argument). The webhook secret for .env comes from scripts/stripe-webhook-secret.sh.
stripe-listen:
	./scripts/stripe-listen.sh

# Files for the demo server (docs/DEPLOY.md): production build of the shop plugin, plus the bookings plugin, theme and
# server configuration of the bookings demo, which the server has no ../bookings for.
release:
	$(MAKE) -C ../bookings release
	rm -rf build && mkdir -p build/lumi-shop build/a2/docker
	tar -C plugins/lumi-shop --exclude=./tests --exclude=./vendor --exclude='./phpunit.xml*' --exclude=./.phpunit.cache -cf - . | tar -C build/lumi-shop -xf -
	cd build/lumi-shop && composer install --no-dev --optimize-autoloader --no-interaction --quiet
	cp -R ../bookings/build/lumi-booking build/a2/lumi-booking
	cp -R ../bookings/theme/lumi build/a2/theme-lumi
	cp -R ../bookings/docker/mu-plugins ../bookings/docker/php ../bookings/docker/apache build/a2/docker/
	@test -f build/lumi-shop/vendor/autoload.php && test ! -d build/lumi-shop/vendor/phpunit && test -f build/a2/lumi-booking/vendor/autoload.php && echo "release OK"
