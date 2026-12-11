.PHONY: up down install migrate-seed dev build test e2e a11y shots crawl lint audit stripe-prices stripe-listen

# Local stack (project lumi-cloud): app 8090, postgres 5433, redis 6380, mailpit 8028, vite 5174 (host).
# First run: make install && make up && make migrate-seed, then open http://localhost:8090
COMPOSE = docker compose -p lumi-cloud --profile workers

up:
	$(COMPOSE) up -d --wait

down:
	$(COMPOSE) down

# Dependencies and the local .env (an existing .env is kept).
install:
	composer install
	npm ci
	[ -f .env ] || { cp .env.example .env && php artisan key:generate; }
	npm run build

# Golden demo state: fresh schema, two chains, eight weeks of history (same command as the nightly reset).
migrate-seed:
	$(COMPOSE) exec -T app php artisan lumi:demo-reset

# Vite with hot reload on 127.0.0.1:5174; the app keeps running in Docker.
dev:
	npm run dev

build:
	npm run build

# Pest (unit, feature, concurrency) on the lumi_cloud_test database, then Vitest.
test:
	vendor/bin/pest
	npm test

# Playwright against the running stack with fresh demo data (needs `make build` for production assets).
e2e: migrate-seed
	npx playwright test --project=e2e --project=e2e-mobile

a11y:
	npx playwright test --project=a11y

shots: migrate-seed
	npx playwright test --project=shots

# Every link and button for each role, no 403/404/500 or console errors (fresh demo data).
crawl: migrate-seed
	npx playwright test --project=crawl

# Stripe TEST mode (README, "Płatności testowe"). First put STRIPE_KEY=pk_test_… and STRIPE_SECRET=sk_test_… in .env.
# stripe-prices: finds or creates the three plan prices, writes their ids to .env and restarts the app.
stripe-prices:
	./scripts/stripe-prices.sh
	$(COMPOSE) up -d --force-recreate app queue

# stripe-listen: forwards webhooks through the Stripe CLI (after `stripe login`); keeps running, stop with Ctrl+C.
stripe-listen:
	./scripts/stripe-listen.sh

lint:
	vendor/bin/pint --test
	vendor/bin/phpstan analyse --memory-limit=1G --no-progress
	npm run typecheck

# Secrets in the whole repository history and in files not committed yet (the ignored .env is skipped),
# then known vulnerabilities in PHP and production npm dependencies.
audit:
	@if command -v gitleaks >/dev/null; then \
		gitleaks detect --no-banner --redact --source .. && \
		tmp=$$(mktemp -d) && git ls-files -co --exclude-standard -z | tar --null -T - -cf - | tar -C "$$tmp" -xf - && \
		gitleaks detect --no-banner --redact --no-git --source "$$tmp"; status=$$?; rm -rf "$$tmp"; exit $$status; \
	else echo "gitleaks not installed: skipping the secrets scan"; fi
	composer audit
	npm audit --omit=dev --audit-level=high
