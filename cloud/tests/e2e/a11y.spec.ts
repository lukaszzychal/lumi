import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { loginAs, type Persona } from './support';

/**
 * axe (WCAG 2.2 A/AA rules) on every screen and the main states, at 320, 390 and 1440 px.
 * Each entry: persona (or null for guests), path, and an optional step that puts the page in a state.
 */
type Step = (page: Page) => Promise<void>;
const screens: [string, Persona | null, string, Step?][] = [
    ['logowanie', null, '/logowanie'],
    ['logowanie-blad', null, '/logowanie', async (p) => {
        await p.getByRole('button', { name: 'Zaloguj' }).click();
        await expect(p.getByText('Podaj e-mail.')).toBeVisible();
    }],
    ['pulpit', 'wlascicielka', '/'],
    ['pulpit-tabela', 'wlascicielka', '/', async (p) => {
        await p.getByText('Pokaż dane w tabeli').first().click();
    }],
    ['menu-otwarte', 'wlascicielka', '/', async (p) => {
        const menu = p.getByRole('button', { name: 'Menu' });
        if (await menu.isVisible()) await menu.click();
    }],
    ['kalendarz', 'recepcja', '/kalendarz'],
    ['nowa-wizyta', 'recepcja', `/wizyty/nowa?data=${nextTuesday()}`, async (p) => {
        await pickShortService(p);
        await p.locator('.slot input').first().check();
    }],
    ['nowa-wizyta-dowolna', 'recepcja', `/wizyty/nowa?data=${nextTuesday()}`, async (p) => {
        await p.getByLabel('Stylistka').selectOption({ label: 'Dowolna stylistka' });
        await pickShortService(p);
        await p.locator('.slot input').first().check();
        await expect(p.getByText(/Wizytę przyjmie/)).toBeVisible();
    }],
    ['nowa-wizyta-zamkniete', 'recepcja', `/wizyty/nowa?data=${nextSunday()}`, async (p) => {
        await expect(p.getByText(/zamknięty/)).toBeVisible();
    }],
    ['nowa-wizyta-blad', 'recepcja', '/wizyty/nowa', async (p) => {
        await p.getByRole('button', { name: 'Zapisz wizytę' }).click();
        await expect(p.getByText('Wybierz klientkę lub klienta.')).toBeVisible();
        await expect(p.getByText('Wybierz godzinę z listy wolnych terminów.')).toBeVisible();
    }],
    ['wizyta', 'recepcja', '/kalendarz', async (p) => {
        await p.goto(await firstVisitHref(p));
    }],
    ['moj-dzien', 'stylistka', '/moj-dzien'],
    ['klienci', 'recepcja', '/klienci'],
    ['klienci-nowy', 'recepcja', '/klienci', async (p) => {
        await p.getByRole('button', { name: 'Dodaj klienta' }).click();
    }],
    ['klient', 'recepcja', '/klienci', async (p) => {
        await p.locator('table a').first().click();
        await expect(p.getByRole('heading', { name: 'Historia wizyt' })).toBeVisible();
    }],
    ['magazyn', 'kierowniczka', '/magazyn'],
    ['magazyn-historia', 'kierowniczka', '/magazyn', async (p) => {
        await p.getByRole('link', { name: /^historia\s*:/ }).first().click();
        await expect(p.getByRole('table')).toBeVisible();
    }],
    ['raporty', 'wlascicielka', '/raporty'],
    ['eksporty', 'wlascicielka', '/raporty/eksporty'],
    ['uslugi', 'kierowniczka', '/uslugi'],
    ['uslugi-nowa', 'wlascicielka', '/uslugi', async (p) => {
        await p.getByRole('button', { name: 'Dodaj usługę' }).click();
        await p.getByLabel('Usługa', { exact: true }).selectOption({ label: 'Nowa usługa, której nie ma w katalogu' });
        await p.getByRole('button', { name: 'Dodaj do salonu' }).click();
        await expect(p.getByText(/Podaj nazwę/).first()).toBeVisible();
    }],
    ['zespol', 'kierowniczka', '/zespol'],
    ['zespol-edycja', 'wlascicielka', '/zespol', async (p) => {
        await p.getByRole('button', { name: /^Edytuj/ }).nth(2).click();
    }],
    ['zespol-nowa-blad', 'wlascicielka', '/zespol', async (p) => {
        await p.getByRole('button', { name: 'Dodaj osobę' }).click();
        await p.getByRole('button', { name: 'Dodaj', exact: true }).click();
        await expect(p.getByText('Podaj e-mail.')).toBeVisible();
    }],
    ['salony', 'wlascicielka', '/salony'],
    ['salon-kierowniczki', 'kierowniczka', '/salony'],
    ['salon-edycja-blad', 'wlascicielka', '/salony', async (p) => {
        await p.getByRole('button', { name: /^Edytuj/ }).first().click();
        await p.getByLabel('Otwarcie: Wtorek').fill('18:00');
        await p.getByLabel('Zamknięcie: Wtorek').fill('10:00');
        await p.getByRole('button', { name: 'Zapisz zmiany' }).click();
        await expect(p.getByText(/Zamknięcie musi być później/)).toBeVisible();
    }],
    ['sms', 'recepcja', '/sms'],
    ['powiadomienia', 'wlascicielka', '/powiadomienia'],
    ['abonament', 'wlascicielka', '/abonament'],
    ['brak-strony', 'recepcja', '/wizyty/999999'],
    ['brak-dostepu', 'stylistka', '/raporty'],
    ['produkty', 'wlascicielka', '/magazyn/produkty'],
    ['produkt-nowy-blad', 'wlascicielka', '/magazyn/produkty', async (p) => {
        await p.getByRole('button', { name: 'Dodaj produkt' }).click();
        await p.getByRole('combobox', { name: 'Kategoria', exact: true }).selectOption({ label: '+ Nowa kategoria' });
        await p.getByRole('button', { name: 'Dodaj produkt' }).last().click();
        await expect(p.getByText('Podaj nazwę produktu.')).toBeVisible();
    }],
    ['produkt-edycja-z-magazynu', 'wlascicielka', '/magazyn', async (p) => {
        await p.getByRole('link', { name: /\s*: edytuj$/ }).first().click();
        await expect(p.locator('#product-form')).toBeVisible();
    }],
    ['zespol-wylaczona', 'wlascicielka', '/zespol'],
    ['zespol-podpowiedz', 'wlascicielka', '/zespol', async (p) => {
        await p.getByRole('button', { name: /^Wyjaśnienie: Wyłącz konto/ }).first().click();
        await expect(p.getByText(/dawne wizyty, raporty i prowizje zostają/)).toBeVisible();
    }],
    ['magazyn-podpowiedz', 'kierowniczka', '/magazyn', async (p) => {
        await p.getByRole('button', { name: 'Wyjaśnienie: rodzaje ruchów magazynu' }).click();
    }],
    ['produkt-progi', 'kierowniczka', '/magazyn/produkty', async (p) => {
        await p.getByRole('button', { name: /^Progi/ }).first().click();
    }],
    ['uslugi-katalog-kategorie', 'wlascicielka', '/uslugi', async (p) => {
        await expect(p.getByRole('heading', { name: 'Kategorie usług' })).toBeVisible();
    }],
    ['wizyta-edycja', 'recepcja', `/kalendarz?data=${nextTuesday()}`, async (p) => {
        // Grid on desktop, list on phones: any link to a visit of that day.
        await p.locator('main a[href^="/wizyty/"]:not([href*="nowa"]):visible').first().click();
        await expect(p.getByRole('heading', { name: 'Edytuj wizytę' })).toBeVisible();
    }],
];


/** A 15-minute service fits a gap on any day; the default (first) service is 180 min and a busy day may have none. */
async function pickShortService(p: Page): Promise<void> {
    await p.getByLabel('Usługa').selectOption({ label: 'Konsultacja koloru · 15 min · 0 zł' });
}

/** A day every demo salon is open, so the slot list is never empty, whatever time the suite runs. */
function nextTuesday(): string {
    const d = new Date();
    d.setDate(d.getDate() + ((9 - d.getDay()) % 7 || 7));
    return d.toLocaleDateString('sv-SE');
}

function nextSunday(): string {
    const d = new Date();
    d.setDate(d.getDate() + ((7 - d.getDay()) % 7 || 7));
    return d.toLocaleDateString('sv-SE');
}

async function firstVisitHref(page: Page): Promise<string> {
    for (let i = 0; i < 7; i++) {
        const day = new Date(Date.now() + i * 86_400_000).toISOString().slice(0, 10);
        await page.goto(`/kalendarz?data=${day}`);
        const link = page.locator('a[href^="/wizyty/"]:not([href*="nowa"])').first();
        if ((await link.count()) > 0) return (await link.getAttribute('href')) ?? '/';
    }
    return '/';
}

for (const width of [320, 390, 1440]) {
    test.describe(`${width} px`, () => {
        test.use({ viewport: { width, height: width === 1440 ? 900 : 800 } });

        for (const [name, persona, path, step] of screens) {
            test(name, async ({ page }) => {
                if (persona) await loginAs(page, persona);
                await page.goto(path);
                if (step) await step(page);
                const results = await new AxeBuilder({ page })
                    .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'])
                    .analyze();
                const summary = results.violations.map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`);
                expect(summary, `${name} @ ${width}px`).toEqual([]);
                // Reflow (WCAG 1.4.10): no horizontal page scroll at 320 px; wide tables scroll inside their own box.
                if (width <= 390) {
                    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
                    expect(overflow, `${name} horizontal overflow @ ${width}px`).toBeLessThanOrEqual(0);
                }
            });
        }
    });
}

// The platform panel (Filament) in both colour modes: its login page with the demo note, and the dashboard.
for (const scheme of ['light', 'dark'] as const) {
    test(`panel platformy, tryb ${scheme}`, async ({ page }) => {
        await page.emulateMedia({ colorScheme: scheme });
        await page.addInitScript((mode) => window.localStorage.setItem('theme', mode), scheme);
        await page.context().clearCookies();
        await page.goto('/admin/login');
        await expect(page.locator('.lumi-note').first()).toBeVisible();
        expect(await page.evaluate(() => document.documentElement.classList.contains('dark'))).toBe(scheme === 'dark');

        const tags = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
        await page.getByText('Kto czego używa').click();
        const login = await new AxeBuilder({ page }).withTags(tags).analyze();
        expect(login.violations.map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`), `login @ ${scheme}`).toEqual([]);

        await page.getByLabel('Adres e-mail').fill('platforma@lumi-cloud.test');
        await page.locator('input[type="password"]').fill('lumi-demo');
        await page.getByRole('button', { name: 'Zaloguj się' }).click();
        await expect(page.getByText('Panel operatora platformy Lumi Cloud')).toBeVisible();
        await expect(page.getByText('Nowe sieci w miesiącu')).toBeVisible();
        const dashboard = await new AxeBuilder({ page }).withTags(tags).analyze();
        expect(dashboard.violations.map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`), `dashboard @ ${scheme}`).toEqual([]);
    });
}
