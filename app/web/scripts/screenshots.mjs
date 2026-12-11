// Mobile screenshots for docs/screenshots (390 px, as on a phone). Needs the local stack and make preview.
import { mkdirSync } from 'node:fs'
import { chromium } from '@playwright/test'

const out = new URL('../../docs/screenshots/', import.meta.url).pathname
mkdirSync(out, { recursive: true })
const browser = await chromium.launch()

async function session(role, shots) {
  const context = await browser.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'pl-PL', timezoneId: 'Europe/Warsaw' })
  const page = await context.newPage()
  await page.goto('http://localhost:3005/logowanie')
  await page.getByRole('button', { name: 'Wejdź jako klientka (demo)' }).waitFor()
  if (role) {
    await page.getByRole('button', { name: `Wejdź jako ${role} (demo)` }).click()
    await page.getByRole('navigation', { name: 'Główne' }).waitFor()
  }
  for (const [name, path, ready] of shots) {
    if (path) await page.goto(`http://localhost:3005${path}`)
    await page.getByText(ready, { exact: false }).first().waitFor()
    await page.waitForLoadState('networkidle')
    await page.screenshot({ path: `${out}${name}.png` })
  }
  await context.close()
}

await session(null, [['01-logowanie', null, 'Demo bez skrzynki']])
await session('klientka', [
  ['02-start', '/', 'Najbliższa wizyta'],
  ['03-wizyty', '/wizyty', 'Wcześniej'],
  ['04-punkty', '/punkty', 'Masz teraz'],
  ['05-powiadomienia', '/konto/powiadomienia', 'O czym powiadamiać'],
  ['07-umow', '/umow', 'Wybierz usługę'],
])
await session('właścicielka', [['06-statystyki', '/statystyki', 'Wracające klientki']])
await browser.close()
console.log(`screenshots in ${out}`)
