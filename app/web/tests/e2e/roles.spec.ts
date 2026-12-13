import { expect, test } from '@playwright/test'
import { appReady, loginDemo } from './helpers'

// Who uses which address: customers the app, staff the A2 WordPress panel.
const WP = process.env.LUMI_A4_WP_URL ?? 'http://localhost:8082'

test('the app points salon staff to their own panel', async ({ page }) => {
  await page.goto('/logowanie')
  await appReady(page)
  await expect(page.getByText('Pracownicy salonu nie logują się tutaj')).toBeVisible()
  await expect(page.getByRole('link', { name: 'panelu salonu' })).toHaveAttribute('href', `${WP}/wp-login.php`)

  await loginDemo(page, 'klientka')
  await page.getByRole('link', { name: 'Konto' }).click()
  await expect(page.getByRole('link', { name: 'panelu salonu' })).toBeVisible()
})

test('the staff login screen says where customers sign in', async ({ page }) => {
  await page.goto(`${WP}/wp-login.php`)
  await expect(page.getByText('Panel pracowników salonu')).toBeVisible()
  await expect(page.getByRole('link', { name: 'localhost:3005' })).toHaveAttribute('href', 'http://localhost:3005/logowanie')
  await expect(page.getByText('zaloguj się jako demo')).toBeVisible()
})

test('a hint opens with the keyboard and closes with Escape', async ({ page }) => {
  await loginDemo(page, 'klientka')
  await page.getByRole('link', { name: 'Punkty' }).click()
  const hint = page.getByRole('button', { name: 'Jak zbierać i wymieniać punkty?' })
  await expect(hint).toHaveAttribute('aria-expanded', 'false')

  await hint.focus()
  await page.keyboard.press('Enter')
  await expect(hint).toHaveAttribute('aria-expanded', 'true')
  await expect(page.getByText('1 punkt za 1 zł')).toBeVisible()

  await page.keyboard.press('Escape')
  await expect(hint).toHaveAttribute('aria-expanded', 'false')
  await expect(hint).toBeFocused()
})

test('home explains book again versus a new visit', async ({ page }) => {
  await loginDemo(page, 'klientka')
  await page.getByRole('button', { name: 'Czym różnią się te przyciski?' }).click()
  await expect(page.getByText('zostaje tylko wybór terminu')).toBeVisible()
  await page.getByRole('heading', { name: 'Dzień dobry' }).click() // a tap elsewhere closes it
  await expect(page.getByText('zostaje tylko wybór terminu')).toBeHidden()
})
