import { expect, test } from '@playwright/test'
import { appReady, freshEmail, loginDemo, loginWithCode } from './helpers'

test('a signed-out visitor lands on the login screen', async ({ page }) => {
  await page.goto('/wizyty')
  await expect(page).toHaveURL(/\/logowanie$/)
  await expect(page.getByRole('heading', { name: 'Twoje wizyty i punkty' })).toBeVisible()
})

test('login with an e-mail code, including a wrong code first', async ({ page }) => {
  const email = freshEmail('login')
  await page.goto('/logowanie')
  await appReady(page)
  await page.getByLabel('E-mail').fill(email)
  await page.getByRole('button', { name: 'Wyślij kod' }).click()
  await expect(page.getByRole('heading', { name: 'Wiadomość, którą właśnie wysłaliśmy' })).toBeVisible()
  const code = (await page.getByText(/Kod logowania: \d{6}/).textContent())?.match(/\d{6}/)?.[0] ?? ''

  await page.getByLabel('Kod z wiadomości').fill(code === '000000' ? '111111' : '000000')
  await page.getByRole('button', { name: 'Zaloguj się' }).click()
  await expect(page.getByRole('alert').filter({ hasText: 'Kod się nie zgadza' })).toBeVisible()

  await page.getByLabel('Kod z wiadomości').fill(code)
  await page.getByRole('button', { name: 'Zaloguj się' }).click()
  await expect(page.getByRole('heading', { name: 'Dzień dobry' })).toBeVisible()
  await expect(page.getByRole('heading', { name: 'Nie masz zaplanowanej wizyty' })).toBeVisible()
})

test('the demo lists its accounts and a click fills the address', async ({ page }) => {
  await page.goto('/logowanie')
  await appReady(page)
  const box = page.getByRole('region', { name: 'Konta demo' })
  await expect(box).toContainText('prawdziwy mail nie wychodzi')

  await box.getByRole('button', { name: /klientka@lumi\.example/ }).click()
  await expect(page.getByLabel('E-mail')).toHaveValue('klientka@lumi.example')
  await page.getByRole('button', { name: 'Wyślij kod' }).click()
  await expect(page.getByRole('heading', { name: 'Wiadomość, którą właśnie wysłaliśmy' })).toBeVisible()
})

test('a real-looking address in the demo is told which addresses work', async ({ page }) => {
  await page.goto('/logowanie')
  await appReady(page)
  await page.getByLabel('E-mail').fill('ktos@gmail.com')
  await page.getByRole('button', { name: 'Wyślij kod' }).click()
  await expect(page.getByRole('alert')).toContainText('klientka@lumi.example, wlascicielka@lumi.example')
  await expect(page.getByLabel('Kod z wiadomości')).toBeHidden()
})

test('an invalid address is caught before sending', async ({ page }) => {
  await page.goto('/logowanie')
  await appReady(page)
  await page.getByLabel('E-mail').fill('nie-adres')
  await page.getByRole('button', { name: 'Wyślij kod' }).click()
  await expect(page.getByRole('alert')).toHaveText('Podaj adres e-mail, na który umawiasz wizyty.')
})

test('the session cookie is invisible to scripts', async ({ page }) => {
  await loginDemo(page, 'klientka')
  expect(await page.evaluate(() => document.cookie)).not.toContain('lumi_client')
  const cookie = (await page.context().cookies()).find(c => c.name === 'lumi_client')
  expect(cookie?.httpOnly).toBe(true)
  expect(cookie?.sameSite).toBe('Lax')
})

test('logout ends the session', async ({ page }) => {
  await loginDemo(page, 'klientka')
  await page.getByRole('link', { name: 'Konto' }).click()
  await page.getByRole('button', { name: 'Wyloguj się' }).click()
  await expect(page).toHaveURL(/\/logowanie$/)
  await page.goto('/punkty')
  await expect(page).toHaveURL(/\/logowanie$/)
})

test('export data and delete an account without visits', async ({ page }) => {
  await loginWithCode(page, freshEmail('delete'))
  await page.getByRole('link', { name: 'Konto' }).click()
  const download = page.waitForEvent('download')
  await page.getByRole('link', { name: 'Pobierz moje dane (JSON)' }).click()
  expect((await download).suggestedFilename()).toBe('studio-lumi-moje-dane.json')

  await page.getByRole('button', { name: 'Usuń konto' }).click()
  await page.getByRole('dialog').getByRole('button', { name: 'Tak, usuń konto' }).click()
  await expect(page).toHaveURL(/\/logowanie$/)
})
