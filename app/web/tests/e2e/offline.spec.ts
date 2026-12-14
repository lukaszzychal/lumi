import { expect, test } from '@playwright/test'
import { loginDemo } from './helpers'

test('the installed shell opens offline and data screens explain why they are empty', async ({ page, context }) => {
  await loginDemo(page, 'klientka')
  await page.evaluate(async () => { await navigator.serviceWorker.ready })
  await page.reload() // now controlled by the worker
  await expect.poll(() => page.evaluate(() => Boolean(navigator.serviceWorker.controller))).toBe(true)

  await context.setOffline(true)
  await page.goto('/punkty')
  await expect(page.getByText('Jesteś offline.')).toBeVisible()
  await expect(page.getByRole('heading', { name: 'Punkty' })).toBeVisible()
  await expect(page.getByRole('alert').filter({ hasText: 'Brak połączenia' })).toBeVisible()

  await context.setOffline(false)
  await page.getByRole('button', { name: 'Spróbuj ponownie' }).click()
  await expect(page.locator('.balance__number')).toBeVisible()
})

test('the app is installable: manifest and icons', async ({ request }) => {
  const manifest = await (await request.get('/manifest.webmanifest')).json()
  expect(manifest.display).toBe('standalone')
  expect(manifest.icons.map((i: { sizes: string }) => i.sizes)).toEqual(expect.arrayContaining(['192x192', '512x512']))
  expect(manifest.icons.some((i: { purpose?: string }) => i.purpose === 'maskable')).toBe(true)
  expect((await request.get('/icons/icon-512.png')).ok()).toBe(true)
})

test('security headers and noindex on the app', async ({ request }) => {
  const res = await request.get('/logowanie')
  const csp = res.headers()['content-security-policy'] ?? ''
  expect(csp).toContain("script-src 'self' 'sha256-")
  expect(csp).not.toContain('unsafe-inline')
  expect(res.headers()['x-robots-tag']).toContain('noindex')
  expect(await res.text()).toContain('<meta name="robots" content="noindex, nofollow">')
})
