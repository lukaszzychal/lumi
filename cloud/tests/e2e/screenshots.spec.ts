import { expect, test, type Page } from '@playwright/test';
import { loginAs, type Persona } from './support';

/**
 * Portfolio screenshots of the main screens at 390 px (phone) and 1440 px (desktop), saved to docs/screenshots/.
 * Run on fresh demo data: `make shots`.
 */
const out = 'docs/screenshots';
const screens: [string, Persona | null, string][] = [
    ['01-logowanie', null, '/logowanie'],
    ['02-pulpit-wlascicielki', 'wlascicielka', '/'],
    ['03-kalendarz-recepcji', 'recepcja', '/kalendarz'],
    ['04-moj-dzien-stylistki', 'stylistka', '/moj-dzien'],
    ['05-nowa-wizyta', 'recepcja', '/wizyty/nowa'],
    ['06-klienci', 'recepcja', '/klienci'],
    ['07-magazyn', 'kierowniczka', '/magazyn'],
    ['08-raporty', 'wlascicielka', '/raporty'],
    ['09-skrzynka-sms', 'recepcja', '/sms'],
    ['10-abonament', 'wlascicielka', '/abonament'],
    ['12-uslugi', 'wlascicielka', '/uslugi'],
    ['13-zespol', 'wlascicielka', '/zespol'],
    ['14-salony', 'wlascicielka', '/salony'],
];

/** The busiest weekday ahead, so the calendar shows a real day rather than a Sunday. */
async function busyDay(page: Page): Promise<void> {
    for (let i = 1; i < 7; i++) {
        const day = new Date(Date.now() + i * 86_400_000);
        if (day.getDay() === 0) continue;
        await page.goto(`/kalendarz?data=${day.toISOString().slice(0, 10)}`);
        if ((await page.locator('a[href^="/wizyty/"]:not([href*="nowa"])').count()) > 6) return;
    }
}

for (const [label, width, height] of [['mobile', 390, 844], ['desktop', 1440, 900]] as const) {
    test.describe(label, () => {
        test.use({ viewport: { width, height }, deviceScaleFactor: label === 'mobile' ? 2 : 1 });

        for (const [name, persona, path] of screens) {
            test(name, async ({ page }) => {
                if (persona) await loginAs(page, persona);
                await page.goto(path);
                if (path === '/kalendarz') await busyDay(page);
                if (path === '/wizyty/nowa') await page.locator('.slot, .empty-slots').first().waitFor();
                await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
                await page.evaluate(() => document.fonts.ready);
                await page.screenshot({ path: `${out}/${name}-${label}.png`, fullPage: label === 'desktop' });
            });
        }
    });
}

test('platform panel (desktop)', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/admin/login');
    await page.getByLabel('Adres e-mail').fill('platforma@lumi-cloud.test');
    await page.getByRole('textbox', { name: 'Hasło' }).fill('lumi-demo');
    await page.getByRole('button', { name: 'Zaloguj się' }).click();
    await page.waitForURL((url) => !url.pathname.endsWith('/login'));
    await page.goto('/admin/tenants');
    await expect(page.getByText('Studio Lumi').first()).toBeVisible();
    await page.screenshot({ path: `${out}/11-panel-platformy-desktop.png` });
});
