.PHONY: up down recover wp-install wp logs reset lint test audit stripe-listen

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

audit:
	@if command -v gitleaks >/dev/null; then gitleaks detect --no-banner --no-git --redact --source .; else echo "skip: gitleaks not installed"; fi
	@cd plugins/lumi-shop && composer audit

# Forwards Stripe test events to the local shop. Needs `stripe login`; prints the webhook secret for .env.
stripe-listen:
	stripe listen --forward-to "localhost:$${WP_PORT:-8081}/?wc-api=wc_stripe"
