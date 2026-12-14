import { expect, type Page, test } from '@playwright/test'
import { loginDemo, loginWithCode, freshEmail } from './helpers'
import { resetDemo } from './stack'

// Booking again adds a visit to the demo customer; later specs expect her seeded visits.
test.afterAll(() => {
  test.setTimeout(120_000)
  resetDemo()
})

async function pickFirstFreeHour(page: Page): Promise<string> {
  // The first week can be full; move on until a day has a free hour (the horizon is 8 weeks).
  for (let i = 0; i < 8; i++) {
    const hour = page.locator('.hour').first()
    if (await hour.isVisible().catch(() => false)) {
      const text = (await hour.textContent()) ?? ''
      await hour.click()
      await expect(hour).toHaveAttribute('aria-pressed', 'true')
      return text.trim()
    }
    await page.getByRole('button', { name: 'Następny tydzień' }).click()
  }
  throw new Error('No free hour in the booking horizon')
}

async function waitForHours(page: Page) {
  await expect(page.locator('.hours')).toHaveAttribute('aria-busy', 'false')
}

test('a new customer books a visit from scratch', async ({ page }) => {
  // Arrange: an address without earlier bookings, so nothing is filled in
  await loginWithCode(page, freshEmail('book'))

  // Act
  await page.getByRole('link', { name: 'Umów nową wizytę' }).click()
  await expect(page.getByText('Krok 1 z 4: usługa')).toBeVisible()
  await page.getByRole('button', { name: /^Strzyżenie damskie/ }).click()
  await expect(page.getByRole('heading', { name: 'Kto ma Cię przyjąć?' })).toBeFocused()
  await page.getByRole('button', { name: /^Dowolna osoba/ }).click()
  await waitForHours(page)
  await expect(page.getByRole('button', { name: 'Poprzedni tydzień' })).toBeDisabled()
  const hour = await pickFirstFreeHour(page)
  await page.getByRole('button', { name: 'Dalej' }).click()
  await expect(page.getByRole('heading', { name: 'Sprawdź i potwierdź' })).toBeVisible()
  await page.getByRole('button', { name: 'Umów wizytę' }).click()
  await expect(page.getByText('Podaj imię (2-120 znaków).')).toBeVisible()
  await expect(page.getByText('Zgoda na przetwarzanie danych jest wymagana do umówienia wizyty.')).toBeVisible()
  await page.getByLabel('Imię').fill('Ola')
  await page.getByLabel('Telefon').fill('600 100 200')
  await page.getByLabel('Zgadzam się na przetwarzanie moich danych w celu obsługi wizyty.').check()
  await page.getByRole('button', { name: 'Umów wizytę' }).click()

  // Assert
  await expect(page.getByRole('heading', { name: 'Wizyta umówiona' })).toBeVisible()
  await expect(page.getByText(`, ${hour}`).first()).toBeVisible()
  await expect(page.getByRole('link', { name: 'Dodaj do Kalendarza Google' })).toHaveAttribute('href', /calendar\.google\.com/)
  await page.getByRole('link', { name: 'Wróć na start' }).click()
  await expect(page.getByText('Najbliższa wizyta', { exact: true })).toBeVisible()
  await expect(page.getByText(/Strzyżenie damskie/).first()).toBeVisible()
})

test('book again opens the flow with the service and person chosen and the details filled in', async ({ page }) => {
  await loginDemo(page, 'klientka')
  await page.getByRole('link', { name: /^Umów ponownie: / }).click()

  await expect(page.getByText('Krok 3 z 4: termin')).toBeVisible()
  await waitForHours(page)
  await pickFirstFreeHour(page)
  await page.getByRole('button', { name: 'Dalej' }).click()
  await expect(page.getByLabel('Imię')).not.toHaveValue('')
  await expect(page.getByLabel('Telefon')).not.toHaveValue('')
  await expect(page.getByText('klientka@lumi.example')).toBeVisible()
  await page.getByLabel('Zgadzam się na przetwarzanie moich danych w celu obsługi wizyty.').check()
  await page.getByRole('button', { name: 'Umów wizytę' }).click()
  await expect(page.getByRole('heading', { name: 'Wizyta umówiona' })).toBeVisible()
})

test('an hour taken meanwhile sends the customer back to the hours with a message', async ({ page }) => {
  await loginDemo(page, 'klientka')
  await page.goto('/umow')
  await page.getByRole('button', { name: /^Strzyżenie damskie/ }).click()
  await page.getByRole('button', { name: /^Dowolna osoba/ }).click()
  await waitForHours(page)
  await pickFirstFreeHour(page)
  await page.getByRole('button', { name: 'Dalej' }).click()
  await page.getByLabel('Zgadzam się na przetwarzanie moich danych w celu obsługi wizyty.').check()
  // Somebody else books the same hour first: the API answers 409 as A2 does.
  await page.route('**/wp-json/lumi-client/v1/booking', route => route.fulfill({ status: 409, contentType: 'application/json', body: JSON.stringify({ code: 'lumi_slot_taken', message: 'Ten termin przed chwilą zajęła inna osoba. Wybierz inny.', data: { status: 409 } }) }))
  await page.getByRole('button', { name: 'Umów wizytę' }).click()

  await expect(page.getByRole('alert')).toContainText('Ten termin przed chwilą zajęła inna osoba')
  await expect(page.getByRole('heading', { name: 'Wybierz termin' })).toBeVisible()
})
