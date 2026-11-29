# A2: online bookings

WordPress block theme and the own `lumi-booking` plugin. Live: https://lumi-rezerwacje.lukaszzychal.dev (panel: `demo` / `lumi-demo`)

```bash
make up          # WordPress (PHP 8.4), MariaDB, Mailpit
make wp-install  # language, theme, plugin, demo data
```

Site: http://localhost:8080, e-mails: http://localhost:8025. Test credentials: `.env.example`. Tests: `make test panel-test e2e race reminders a11y a11y-manual`.

Decisions: [docs/adr](docs/adr). Deployment: [docs/DEPLOY.md](docs/DEPLOY.md). Overview: [repository README](../README.md).
