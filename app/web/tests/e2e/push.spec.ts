import { generateKeyPairSync, randomBytes } from 'node:crypto'
import { expect, test } from '@playwright/test'
import { loginDemo } from './helpers'

// Headless Chromium has no push service, so the browser's subscribe() is replaced by a subscription with real
// P-256 keys and an endpoint that refuses connections: the app, the API and the server-side sending all run.
function fakeSubscription() {
  const { publicKey } = generateKeyPairSync('ec', { namedCurve: 'prime256v1' })
  const jwk = publicKey.export({ format: 'jwk' })
  const point = Buffer.concat([Buffer.from([4]), Buffer.from(jwk.x!, 'base64url'), Buffer.from(jwk.y!, 'base64url')])
  return { endpoint: 'https://push.test.invalid/push/e2e', keys: { p256dh: point.toString('base64url'), auth: randomBytes(16).toString('base64url') } }
}

test('turn notifications on, send a test one, turn them off', async ({ page, context }) => {
  await context.grantPermissions(['notifications'], { origin: 'http://localhost:3005' })
  const sub = fakeSubscription()
  await page.addInitScript((s) => {
    const fake = { endpoint: s.endpoint, toJSON: () => s, unsubscribe: async () => true }
    // Headless Chromium answers "denied" for notifications whatever the context grants.
    Object.defineProperty(Notification, 'permission', { get: () => 'granted' })
    Notification.requestPermission = async () => 'granted'
    let current: unknown = null
    PushManager.prototype.subscribe = async function () { current = fake; return fake as unknown as PushSubscription }
    PushManager.prototype.getSubscription = async function () { return current as PushSubscription | null }
  }, sub)
  await loginDemo(page, 'klientka')
  await page.goto('/konto/powiadomienia')

  await page.getByRole('button', { name: 'Włącz powiadomienia' }).click()
  await expect(page.getByText('Powiadomienia włączone na tym urządzeniu.').first()).toBeVisible()
  await expect(page.getByText('Urządzenia z włączonymi powiadomieniami: 1.')).toBeVisible()

  await page.getByRole('button', { name: 'Wyślij powiadomienie testowe' }).click()
  // The fake endpoint cannot receive it: the app says so instead of failing silently.
  await expect(page.getByRole('alert').filter({ hasText: 'Nie udało się dostarczyć powiadomienia' })).toBeVisible()

  await page.getByRole('button', { name: 'Wyłącz na tym urządzeniu' }).click()
  await expect(page.getByText('Urządzenia z włączonymi powiadomieniami: 0.')).toBeVisible()
})

test('reminder preference is saved', async ({ page }) => {
  await loginDemo(page, 'klientka')
  await page.goto('/konto/powiadomienia')
  const reminders = page.getByRole('checkbox', { name: /Przypomnienie o wizycie/ })
  await expect(reminders).toBeChecked()
  await reminders.uncheck()
  await expect(page.getByText('Zapisano.').first()).toBeVisible()
  await page.reload()
  await expect(page.getByRole('checkbox', { name: /Przypomnienie o wizycie/ })).not.toBeChecked()
  await page.getByRole('checkbox', { name: /Przypomnienie o wizycie/ }).check()
})

test('browsers without push get a plain explanation', async ({ page }) => {
  await page.addInitScript(() => { delete (window as { PushManager?: unknown }).PushManager })
  await loginDemo(page, 'klientka')
  await page.goto('/konto/powiadomienia')
  await expect(page.getByText('Ta przeglądarka nie obsługuje powiadomień. Przypomnienie dostaniesz mailem.')).toBeVisible()
})

test('iPhone in Safari is told to add the app to the home screen', async ({ browser }) => {
  const context = await browser.newContext({ userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1', viewport: { width: 390, height: 844 } })
  const page = await context.newPage()
  await page.addInitScript(() => { delete (window as { PushManager?: unknown }).PushManager })
  await loginDemo(page, 'klientka')
  await page.goto('/konto/powiadomienia')
  await expect(page.getByText(/Do ekranu początkowego/)).toBeVisible()
  await context.close()
})
