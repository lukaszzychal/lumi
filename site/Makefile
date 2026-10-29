.PHONY: up down lint test audit perf perf-ci check-template shots deploy

REQUIRED := README.md CLAUDE.md STATUS.md BRIEF.md DESIGN.md STYLE.md CHECKLIST.md .editorconfig .gitignore .env.example docs/adr/0000-template.md docs/references docs/audit

up:
	docker compose up -d --build

down:
	docker compose down

lint:
	npx astro check

test:
	npm test

# Local security/dependency audit; each tool is optional and skipped when missing.
audit:
	@command -v gitleaks >/dev/null && gitleaks detect --no-banner || echo "skip: gitleaks not installed"
	@[ -f package.json ] && npm audit --audit-level=high || true
	@[ -f composer.json ] && composer audit || true
	@command -v trivy >/dev/null && trivy fs --quiet --severity HIGH,CRITICAL . || echo "skip: trivy not installed"

# Szybkość i scoring (patrz Portfolio360 docs/PERF-TESTING.md). Wymaga Chrome i Node.
# Użycie: make perf URL=http://localhost:4321   (mierz build produkcyjny, nie dev server)
URL ?= http://localhost:4321
# Lokalnie: npm run build && npm run preview, potem make perf URL=http://localhost:4321
perf:
	@mkdir -p docs/audit
	npx --yes lighthouse $(URL) --form-factor=mobile --screenEmulation.mobile --chrome-flags="--headless=new" --output=html --output=json --output-path=docs/audit/lighthouse-mobile --quiet
	npx --yes lighthouse $(URL) --preset=desktop --chrome-flags="--headless=new" --output=html --output=json --output-path=docs/audit/lighthouse-desktop --quiet
	@echo "raporty: docs/audit/lighthouse-mobile.report.html, lighthouse-desktop.report.html"

perf-ci:
	npx --yes @lhci/cli autorun --config=lighthouserc.json

# Wdrożenie na Cloudflare Pages (RĘCZNIE, po `npx wrangler login`).
# Produkcyjny build demo: indeksowanie WYŁĄCZONE (noindex), docelowy adres lumi-wizytowka.lukaszzychal.dev.
deploy:
	ALLOW_INDEXING=false SITE_URL=https://lumi-wizytowka.lukaszzychal.dev npm run build
	npx wrangler pages deploy dist --project-name lumi-wizytowka --branch main

shots:
	@echo "configure screenshots (Playwright) at 390px and 1440px into docs/audit/shots/"

check-template:
	@missing=0; for f in $(REQUIRED); do [ -e "$$f" ] || { echo "missing: $$f"; missing=1; }; done; \
	[ $$missing -eq 0 ] && echo "template OK" || exit 1
