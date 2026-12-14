import { mkdirSync, writeFileSync } from 'node:fs'
import AxeBuilder from '@axe-core/playwright'
import { expect, test, type Page } from '@playwright/test'
import { appReady, loginDemo } from './helpers'
import { wp } from './stack'

// axe-core (WCAG 2.0/2.1/2.2 A and AA plus best practices) on every screen and state at 320, 390 and 1440 px.
// The report goes to docs/audit/axe/.
const WIDTHS = [320, 390, 1440]
const TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice']
const results: Array<{ state: string, width: number, violations: number }> = []

interface State { name: string, role: 'klientka' | 'właścicielka' | null, open: (page: Page) => Promise<void> }

/** Hours two weeks ahead: a visit booked there never becomes the "next visit" other states rely on. */
async function openHours(p: Page): Promise<void> {
  await p.goto('/umow'); await p.getByRole('button', { name: /^Strzyżenie damskie/ }).click()
  await p.getByRole('button', { name: /^Dowolna osoba/ }).click()
  for (let i = 0; i < 2; i++) {
    await expect(p.locator('.hours')).toHaveAttribute('aria-busy', 'false')
    await p.getByRole('button', { name: 'Następny tydzień' }).click()
  }
  await expect(p.locator('.hours')).toHaveAttribute('aria-busy', 'false')
  await expect(p.locator('.hour').first()).toBeVisible()
}

const STATES: State[] = [
  { name: 'logowanie', role: null, open: async (p) => { await p.goto('/logowanie'); await appReady(p) } },
  { name: 'logowanie: kod i podgląd maila', role: null, open: async (p) => {
    await p.goto('/logowanie'); await appReady(p)
    await p.getByLabel('E-mail').fill(`a11y-${Date.now()}@example.com`)
    await p.getByRole('button', { name: 'Wyślij kod' }).click()
    await expect(p.getByLabel('Kod z wiadomości')).toBeVisible()
  } },
  { name: 'logowanie: błąd', role: null, open: async (p) => {
    await p.goto('/logowanie'); await appReady(p)
    await p.getByRole('button', { name: 'Wyślij kod' }).click()
    await expect(p.getByRole('alert')).toHaveText(/Podaj adres/)
  } },
  { name: 'logowanie: adres spoza demo', role: null, open: async (p) => {
    await p.goto('/logowanie'); await appReady(p)
    await p.getByLabel('E-mail').fill('ktos@gmail.com')
    await p.getByRole('button', { name: 'Wyślij kod' }).click()
    await expect(p.getByRole('alert')).toContainText('lumi.example')
  } },
  { name: 'start', role: 'klientka', open: async (p) => { await p.goto('/'); await expect(p.getByText('Najbliższa wizyta', { exact: true })).toBeVisible() } },
  { name: 'start: okno odwołania', role: 'klientka', open: async (p) => {
    await p.goto('/'); await p.getByRole('button', { name: 'Odwołaj wizytę' }).click()
    await expect(p.getByRole('dialog')).toBeVisible()
  } },
  { name: 'wizyty', role: 'klientka', open: async (p) => { await p.goto('/wizyty'); await expect(p.getByRole('heading', { name: 'Wcześniej' })).toBeVisible() } },
  { name: 'punkty', role: 'klientka', open: async (p) => { await p.goto('/punkty'); await expect(p.getByRole('heading', { name: 'Nagrody' })).toBeVisible() } },
  { name: 'konto', role: 'klientka', open: async (p) => { await p.goto('/konto'); await expect(p.getByRole('heading', { name: 'Zalogowano jako' })).toBeVisible() } },
  { name: 'konto: okno usunięcia', role: 'klientka', open: async (p) => {
    await p.goto('/konto'); await p.getByRole('button', { name: 'Usuń konto' }).click()
    await expect(p.getByRole('dialog')).toBeVisible()
  } },
  { name: 'punkty: podpowiedź', role: 'klientka', open: async (p) => {
    await p.goto('/punkty'); await p.getByRole('button', { name: 'Jak zbierać i wymieniać punkty?' }).click()
    await expect(p.getByText('1 punkt za 1 zł')).toBeVisible()
  } },
  { name: 'start: podpowiedź', role: 'klientka', open: async (p) => {
    await p.goto('/'); await p.getByRole('button', { name: 'Czym różnią się te przyciski?' }).click()
    await expect(p.getByText('zostaje tylko wybór terminu')).toBeVisible()
  } },
  { name: 'powiadomienia: podpowiedź', role: 'klientka', open: async (p) => {
    await p.goto('/konto/powiadomienia'); await p.getByRole('button', { name: 'Jak działają powiadomienia?' }).click()
    await expect(p.getByText('Mail z przypomnieniem przychodzi zawsze')).toBeVisible()
  } },
  { name: 'punkty: potwierdzenie wymiany', role: 'klientka', open: async (p) => {
    await p.goto('/punkty'); await p.getByRole('button', { name: 'Wymień: Kawa i ekspresowe modelowanie' }).click()
    await expect(p.getByText('Odejmiemy 300 punktów.')).toBeVisible()
  } },
  { name: 'powiadomienia', role: 'klientka', open: async (p) => { await p.goto('/konto/powiadomienia'); await expect(p.getByRole('heading', { name: 'O czym powiadamiać' })).toBeVisible() } },
  { name: 'offline', role: 'klientka', open: async (p) => {
    await p.goto('/punkty'); await expect(p.getByRole('heading', { name: 'Nagrody' })).toBeVisible()
    await p.context().setOffline(true)
    await p.getByRole('link', { name: 'Wizyty' }).click()
    await expect(p.getByRole('alert').filter({ hasText: 'Brak połączenia' })).toBeVisible()
  } },
  { name: 'umów: usługa', role: 'klientka', open: async (p) => {
    await p.goto('/umow'); await expect(p.getByRole('heading', { name: 'Wybierz usługę' })).toBeVisible()
  } },
  { name: 'umów: osoba', role: 'klientka', open: async (p) => {
    await p.goto('/umow'); await p.getByRole('button', { name: /^Strzyżenie damskie/ }).click()
    await expect(p.getByRole('heading', { name: 'Kto ma Cię przyjąć?' })).toBeVisible()
  } },
  { name: 'umów: termin z wybraną godziną', role: 'klientka', open: async (p) => {
    await openHours(p)
    await p.locator('.hour').first().click()
  } },
  { name: 'umów: dane z błędami', role: 'klientka', open: async (p) => {
    await openHours(p)
    await p.locator('.hour').first().click()
    await p.getByRole('button', { name: 'Dalej' }).click()
    await p.getByLabel('Imię').fill('')
    await p.getByRole('button', { name: 'Umów wizytę' }).click()
    await expect(p.getByText('Podaj imię (2-120 znaków).')).toBeVisible()
  } },
  { name: 'umów: gotowe', role: 'klientka', open: async (p) => {
    await openHours(p)
    await p.locator('.hour').first().click()
    await p.getByRole('button', { name: 'Dalej' }).click()
    await p.getByLabel('Zgadzam się na przetwarzanie moich danych w celu obsługi wizyty.').check()
    await p.getByRole('button', { name: 'Umów wizytę' }).click()
    await expect(p.getByRole('heading', { name: 'Wizyta umówiona' })).toBeVisible()
  } },
  { name: 'statystyki z tabelami', role: 'właścicielka', open: async (p) => {
    await p.goto('/statystyki'); await expect(p.locator('.tile').first()).toBeVisible()
    for (const summary of await p.getByText('Pokaż dane w tabeli').all()) await summary.click()
  } },
]

for (const width of WIDTHS) {
  test.describe(`${width} px`, () => {
    test.use({ viewport: { width, height: width < 900 ? 844 : 900 } })
    // Every state signs in again; the demo login allows 30 per hour from one address, so each width starts afresh.
    test.beforeAll(() => wp('transient', 'delete', '--all'))
    for (const state of STATES) {
      test(state.name, async ({ page }) => {
        // Colours are checked at rest: a 300 ms background transition caught halfway is not what anyone reads.
        await page.emulateMedia({ reducedMotion: 'reduce' })
        if (state.role) await loginDemo(page, state.role)
        await state.open(page)
        const { violations } = await new AxeBuilder({ page }).withTags(TAGS).analyze()
        results.push({ state: state.name, width, violations: violations.length })
        await page.context().setOffline(false)
        expect(violations.map(v => `${v.id}: ${v.nodes.map(n => n.target.join(' ')).join(', ')}`)).toEqual([])
      })
    }
  })
}

test.afterAll(() => {
  const dir = new URL('../../../docs/audit/axe/', import.meta.url).pathname
  mkdirSync(dir, { recursive: true })
  writeFileSync(`${dir}axe-${new Date().toISOString().slice(0, 10)}.json`, JSON.stringify({ tags: TAGS, results }, null, 2) + '\n')
})
