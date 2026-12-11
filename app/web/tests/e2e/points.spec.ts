import { expect, test } from '@playwright/test'
import { loginDemo } from './helpers'

test('redeem a reward: the code appears and the balance drops', async ({ page }) => {
  await loginDemo(page, 'klientka')
  await page.getByRole('link', { name: 'Punkty' }).click()
  await expect(page.locator('.balance__number')).toContainText('610')
  await expect(page.getByText('240 punktów wygaśnie')).toBeVisible()
  await expect(page.getByText('wygasły')).toBeVisible()
  await expect(page.getByText('Brakuje 390 punktów', { exact: true })).toBeVisible()

  await page.getByRole('button', { name: 'Wymień: Kawa i ekspresowe modelowanie' }).click()
  await expect(page.getByText('Odejmiemy 300 punktów.')).toBeVisible()
  await page.getByRole('button', { name: 'Potwierdź wymianę: Kawa i ekspresowe modelowanie' }).click()

  const result = page.getByRole('status').filter({ hasText: 'Pokaż ten kod w salonie' })
  await expect(result).toBeVisible()
  await expect(result.locator('.code-box')).toHaveText(/^LUMI-[A-Z2-9]{4}-[A-Z2-9]{4}$/)
  await expect(page.locator('.balance__number')).toContainText('310')
  await expect(page.getByRole('button', { name: /Wymień: Kuracja/ })).toHaveCount(0)
})
