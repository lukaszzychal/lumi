import { expect, type Page } from '@playwright/test'

export async function loginDemo(page: Page, role: 'klientka' | 'właścicielka'): Promise<void> {
  await page.goto('/logowanie')
  await page.getByRole('button', { name: `Wejdź jako ${role} (demo)` }).click()
  await expect(page.getByRole('navigation', { name: 'Główne' })).toBeVisible()
}

export async function loginWithCode(page: Page, email: string): Promise<void> {
  await page.goto('/logowanie')
  await appReady(page)
  await page.getByLabel('E-mail').fill(email)
  await page.getByRole('button', { name: 'Wyślij kod' }).click()
  const subject = await page.getByText(/Kod logowania: \d{6}/).textContent()
  const code = subject?.match(/\d{6}/)?.[0] ?? ''
  await page.getByLabel('Kod z wiadomości').fill(code)
  await page.getByRole('button', { name: 'Zaloguj się' }).click()
  await expect(page.getByRole('heading', { name: 'Dzień dobry' })).toBeVisible()
}

export function freshEmail(tag: string): string {
  return `e2e-${tag}-${Date.now().toString(36)}@example.com`
}

/** The demo buttons appear after the app has started and read its config, so typing before that is lost. */
export async function appReady(page: Page): Promise<void> {
  await expect(page.getByRole('button', { name: 'Wejdź jako klientka (demo)' })).toBeVisible()
}
