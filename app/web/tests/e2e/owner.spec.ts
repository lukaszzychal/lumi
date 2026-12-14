import { expect, test } from '@playwright/test'
import { loginDemo } from './helpers'

test('the owner sees aggregated statistics with tables behind the charts', async ({ page }) => {
  await loginDemo(page, 'właścicielka')
  await expect(page).toHaveURL(/\/statystyki$/)
  await expect(page.getByRole('heading', { name: 'Statystyki salonu' })).toBeVisible()
  for (const label of ['Wizyty', 'Przychód (szac.)', 'Wracające klientki', 'Odwołania']) {
    await expect(page.locator('.tile').filter({ hasText: label })).toBeVisible()
  }
  await expect(page.getByRole('img', { name: /Wizyty w kolejnych tygodniach/ })).toBeVisible()
  await page.getByText('Pokaż dane w tabeli').first().click()
  await expect(page.getByRole('table').first().getByRole('row')).toHaveCount(9) // header + 8 weeks

  await page.getByRole('button', { name: '12 tygodni' }).click()
  await expect(page.getByRole('button', { name: '12 tygodni' })).toHaveAttribute('aria-pressed', 'true')
  await page.getByText('Pokaż dane w tabeli').first().click()
  await expect(page.getByRole('table').first().getByRole('row')).toHaveCount(13)
  expect(await page.locator('main').textContent()).not.toMatch(/@|\+48|Klientka \d/)
})

test('a client cannot open the statistics', async ({ page }) => {
  await loginDemo(page, 'klientka')
  await expect(page.getByRole('link', { name: 'Statystyki' })).toHaveCount(0)
  await page.goto('/statystyki')
  await expect(page.getByRole('heading', { name: 'Dzień dobry' })).toBeVisible()
})
