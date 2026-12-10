import { defineConfig, devices } from '@playwright/test'

// Browser tests against the static build behind scripts/preview.mjs (the same headers and /wp-json proxy as Caddy).
// Needs the local stack: make up install build (from app/). Tests change demo data; global teardown restores it.
export default defineConfig({
  testDir: 'tests/e2e',
  fullyParallel: false,
  workers: 1,
  retries: 0,
  reporter: [['list']],
  globalSetup: './tests/e2e/global-setup.ts',
  globalTeardown: './tests/e2e/global-teardown.ts',
  use: {
    baseURL: 'http://localhost:3005',
    locale: 'pl-PL',
    timezoneId: 'Europe/Warsaw',
    trace: 'retain-on-failure',
  },
  webServer: {
    command: 'node scripts/preview.mjs',
    url: 'http://localhost:3005/logowanie',
    reuseExistingServer: true,
  },
  projects: [
    { name: 'e2e', testIgnore: /a11y\.spec\.ts/, use: { ...devices['Pixel 7'], viewport: { width: 390, height: 844 } } },
    { name: 'a11y', testMatch: /a11y\.spec\.ts/, use: { ...devices['Desktop Chrome'] } },
  ],
})
