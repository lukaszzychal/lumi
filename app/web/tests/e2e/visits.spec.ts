import { expect, test } from '@playwright/test'
import { loginDemo } from './helpers'

test('home shows the next visit, points and links to book in the app', async ({ page }) => {
  await loginDemo(page, 'klientka')
  await expect(page.getByText('Najbliższa wizyta', { exact: true })).toBeVisible()
  await expect(page.getByRole('link', { name: 'Dodaj do Kalendarza Google' })).toHaveAttribute('href', /calendar\.google\.com/)
  const rebook = page.getByRole('link', { name: /^Umów ponownie: / })
  await expect(rebook).toHaveAttribute('href', /^\/umow\?usluga=\d+&osoba=\d+$/)
  await expect(page.getByRole('link', { name: 'Umów nową wizytę' })).toHaveAttribute('href', '/umow')
  await expect(page.locator('.balance__number')).toHaveText(/^\d+$/)
})

test('history lists planned and past visits with their states and points', async ({ page }) => {
  await loginDemo(page, 'klientka')
  await page.getByRole('link', { name: 'Wizyty' }).click()
  await expect(page.getByRole('heading', { name: 'Zaplanowane' })).toBeVisible()
  await expect(page.getByText('zaplanowana')).toHaveCount(1)
  await expect(page.getByText('odbyta')).toHaveCount(6)
  await expect(page.getByText('+ 420 punktów')).toBeVisible()
})

test('cancelling the next visit goes through the A2 rules', async ({ page }) => {
  await loginDemo(page, 'klientka')
  await page.getByRole('button', { name: 'Odwołaj wizytę' }).click()
  const dialog = page.getByRole('dialog', { name: 'Odwołać wizytę?' })
  await expect(dialog).toBeVisible()
  await dialog.getByRole('button', { name: 'Tak, odwołuję' }).click()
  await expect(page.getByText('Wizyta odwołana. Salon dostał informację.').first()).toBeVisible()
  await expect(page.getByRole('heading', { name: 'Nie masz zaplanowanej wizyty' })).toBeVisible()
})
