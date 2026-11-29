.PHONY: up down wp-install wp logs ps reset mail race e2e lint test audit perf perf-ci check-template shots

REQUIRED := README.md CLAUDE.md STATUS.md BRIEF.md DESIGN.md STYLE.md CHECKLIST.md .editorconfig .gitignore .env.example docs/adr/0000-template.md docs/references docs/audit

# Środowisko lokalne (Docker): WordPress + MariaDB + Mailpit. Pierwszy raz: make up && make wp-install
up:
	docker compose up -d

down:
	docker compose down

wp-install:
	./scripts/wp-install.sh

# Użycie: make wp ARGS="plugin list"
wp:
	docker compose run --rm -T wpcli $(ARGS)

logs:
	docker compose logs -f --tail=100 wordpress

ps:
	docker compose ps

# Test wyścigu na prawdziwej bazie (8 równoległych prób zajęcia tych samych slotów). Wymaga make up.
race:
	./scripts/race-test.sh 8

# Test akceptacyjny REST (rezerwacja, kolizja, mail, odwołanie, wyścig przez HTTP).
e2e:
	python3 plugins/lumi-booking/tests/integration/e2e_rest.py

reminders: ## integration check of visit reminders (needs make up)
	docker compose run --rm -T -v "$(CURDIR)/scripts/check-reminders.php":/tmp/c.php wpcli eval-file /tmp/c.php

mail:
	@echo "Mailpit: http://localhost:$${MAIL_UI_PORT:-8025}"

# Kasuje bazę i pliki WordPressa (woluminy) i zaczyna od zera.
reset:
	docker compose down -v

# Składnia PHP (kontener php:8.4-cli) i typy panelu Vue. Wymaga Dockera i make panel-install.
lint:
	docker run --rm -v "$(CURDIR)/plugins/lumi-booking":/app -v "$(CURDIR)/theme/lumi":/theme -w /app php:8.4-cli sh -c 'set -e; for f in lumi-booking.php $$(find src blocks -name "*.php") $$(find /theme -name "*.php"); do php -l $$f >/dev/null; done; echo "php: składnia OK"'
	cd plugins/lumi-booking/admin && npm run typecheck

# Testy modułu domenowego (PHPUnit).
test:
	cd plugins/lumi-booking && composer test

# Local security/dependency audit; each tool is optional and skipped when missing.
audit:
	@if command -v gitleaks >/dev/null; then gitleaks detect --no-banner --no-git --redact --source .; else echo "skip: gitleaks not installed"; fi
	@cd plugins/lumi-booking/admin && npm audit --omit=dev --audit-level=high
	@cd plugins/lumi-booking && composer audit
	@command -v trivy >/dev/null && trivy fs --quiet --severity HIGH,CRITICAL . || echo "skip: trivy not installed"

# Szybkość i scoring (patrz Portfolio360 docs/PERF-TESTING.md). Wymaga Chrome i Node.
# Użycie: make perf URL=http://localhost:4321   (mierz build produkcyjny, nie dev server)
URL ?= http://localhost:4321
perf:
	@mkdir -p docs/audit
	npx --yes lighthouse $(URL) --form-factor=mobile --screenEmulation.mobile --chrome-flags="--headless=new" --output=html --output=json --output-path=docs/audit/lighthouse-mobile --quiet
	npx --yes lighthouse $(URL) --preset=desktop --chrome-flags="--headless=new" --output=html --output=json --output-path=docs/audit/lighthouse-desktop --quiet
	@echo "raporty: docs/audit/lighthouse-mobile.report.html, lighthouse-desktop.report.html"

perf-ci:
	npx --yes @lhci/cli autorun --config=lighthouserc.json

shots:
	@echo "configure screenshots (Playwright) at 390px and 1440px into docs/audit/shots/"

check-template:
	@missing=0; for f in $(REQUIRED); do [ -e "$$f" ] || { echo "missing: $$f"; missing=1; }; done; \
	[ $$missing -eq 0 ] && echo "template OK" || exit 1

panel-install: ## zależności panelu Vue (admin/)
	cd plugins/lumi-booking/admin && npm install --no-audit --no-fund

panel-test: ## testy i typy panelu Vue
	cd plugins/lumi-booking/admin && npm run test && npm run typecheck

panel-build: ## buduje panel Vue do admin/dist (ładowany przez AdminPage.php)
	cd plugins/lumi-booking/admin && npm run build

demo-bookings: ## wstawia 40+ wizyt demo na bieżący tydzień (do panelu)
	docker compose run --rm -T wpcli lumi demo-bookings

# Paczka ZIP wtyczki do instalacji w WordPressie (bez testów, bez źródeł panelu i bez zależności deweloperskich).
zip: panel-build
	rm -rf build/lumi-booking build/lumi-booking.zip && mkdir -p build/lumi-booking
	tar -C plugins/lumi-booking --exclude=./tests --exclude=./vendor --exclude='./phpunit.xml*' --exclude=./.phpunit.cache --exclude=./admin/node_modules --exclude=./admin/src --exclude=./admin/.gitignore -cf - . | tar -C build/lumi-booking -xf -
	cd build/lumi-booking && composer install --no-dev --optimize-autoloader --no-interaction --quiet
	cd build && zip -qr lumi-booking.zip lumi-booking && ls -la lumi-booking.zip

# Files for the demo server (docs/DEPLOY.md): production plugin build without tests and dev dependencies.
release: zip
	@test -f build/lumi-booking/vendor/autoload.php && test ! -d build/lumi-booking/vendor/phpunit && echo "release OK"

# Galeria zrzutów do portfolio: wszystkie scenariusze klienta i administratora, desktop 1440 px i telefon 390 px, bez paska adresu.
# Wymaga make up, zainstalowanego Chrome i Node. Dane testowe galerii są usuwane na końcu, a dane demo odtwarzane.
gallery:
	cd tests/gallery && npm install --no-audit --no-fund --silent
	docker compose run --rm -T wpcli transient delete --all >/dev/null 2>&1 || true
	$(MAKE) demo-bookings
	cd tests/gallery && node gallery.mjs
	docker compose run --rm -T -v "$(CURDIR)/scripts/gallery-cleanup.php":/tmp/c.php wpcli eval-file /tmp/c.php
	$(MAKE) demo-bookings

# Dostępność: axe-core (WCAG 2.0/2.1/2.2 A i AA + dobre praktyki) na każdym stanie aplikacji, klient i administrator, desktop i telefon.
# Wymaga make up. Zwraca błąd przy naruszeniach serious/critical. Raport: docs/audit/axe/axe-<data>.json
a11y:
	cd tests/a11y && npm install --no-audit --no-fund --silent
	docker compose run --rm -T wpcli transient delete --all >/dev/null 2>&1 || true
	$(MAKE) demo-bookings
	-cd tests/a11y && node axe.mjs desktop
	docker compose run --rm -T wpcli transient delete --all >/dev/null 2>&1 || true
	cd tests/a11y && node axe.mjs mobile
	docker compose run --rm -T -v "$(CURDIR)/scripts/gallery-cleanup.php":/tmp/c.php wpcli eval-file /tmp/c.php
	$(MAKE) demo-bookings

# Dostępność, warstwa ręczna w wersji zautomatyzowanej: klawiatura, fokus, reflow 320 px i 200%, ruch, drzewo dostępności (nie zastępuje VoiceOver).
a11y-manual:
	cd tests/a11y && npm install --no-audit --no-fund --silent
	docker compose run --rm -T wpcli transient delete --all >/dev/null 2>&1 || true
	cd tests/a11y && node manual.mjs
	docker compose run --rm -T -v "$(CURDIR)/scripts/gallery-cleanup.php":/tmp/c.php wpcli eval-file /tmp/c.php

# Maestro: pełna rezerwacja dotykiem w przeglądarce telefonu. Wymaga make up oraz uruchomionego symulatora lub emulatora.
# iOS: xcrun simctl boot <id iPhone'a>. Android: emulator -avd Medium_Phone_API_35, potem adb reverse tcp:8080 tcp:8080 (robi to ten cel).
# Urządzenie wskazujemy wprost: gdy działają jednocześnie symulator iOS i emulator Androida, Maestro sam wybiera pierwsze
# i uruchamia przepływ na złym. Dla iOS podaj UDID: make maestro-ios IOS_DEVICE=<udid z: xcrun simctl list devices booted>.
IOS_DEVICE ?=
maestro-ios:
	cd tests/mobile && maestro $(if $(IOS_DEVICE),--device $(IOS_DEVICE)) test rezerwacja-ios.yaml

maestro-android:
	adb reverse tcp:8080 tcp:8080
	cd tests/mobile && maestro --device emulator-5554 test rezerwacja-android.yaml
