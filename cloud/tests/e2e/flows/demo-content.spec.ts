import { expect, test } from '@playwright/test';
import { loginAs } from '../support';

function isoDay(offset: number): string {
    const d = new Date();
    d.setDate(d.getDate() + offset);
    return d.toLocaleDateString('sv-SE');
}

test('client list pager is in Polish, with no raw translation keys', async ({ page }) => {
    await loginAs(page, 'recepcja');
    await page.goto('/klienci');
    const pager = page.getByRole('navigation', { name: 'Strony' });
    await expect(pager.getByRole('link', { name: 'Następna' })).toBeVisible();
    await expect(page.locator('body')).not.toContainText(/pagination\.|validation\.|auth\.|passwords\./);
});

test('demo stylist has visits on every open day this week and an empty day links to the next one', async ({ page }) => {
    await loginAs(page, 'stylistka');
    for (let offset = -3; offset <= 3; offset++) {
        const day = new Date();
        day.setDate(day.getDate() + offset);
        if (day.getDay() === 0) continue; // Lumi Mokotów is closed on Sundays.
        await page.goto(`/moj-dzien?data=${isoDay(offset)}`);
        await expect(page.locator('.visit-list > li').first(), `visits on ${isoDay(offset)}`).toBeVisible();
    }

    const sunday = new Date();
    sunday.setDate(sunday.getDate() + ((7 - sunday.getDay()) % 7 || 7));
    await page.goto(`/moj-dzien?data=${sunday.toLocaleDateString('sv-SE')}`);
    await expect(page.getByText('Brak wizyt tego dnia.')).toBeVisible();
    await page.getByRole('link', { name: /^poniedziałek|^wtorek/ }).click();
    await expect(page.locator('.visit-list > li').first()).toBeVisible();
});

test('product form marks its required fields', async ({ page }) => {
    await loginAs(page, 'wlascicielka');
    await page.goto('/magazyn/produkty');
    await page.getByRole('button', { name: 'Dodaj produkt' }).click();
    await expect(page.getByText('Pola oznaczone * są wymagane.')).toBeVisible();
    for (const id of ['pr-name', 'pr-brand', 'pr-sku', 'pr-category', 'pr-unit', 'pr-cost']) {
        await expect(page.locator(`#${id}`)).toHaveAttribute('aria-required', 'true');
        await expect(page.locator(`label[for="${id}"] .req`)).toBeVisible();
    }
    await expect(page.locator('#pr-retail')).not.toHaveAttribute('aria-required', 'true');
});

test('team page explains remove vs disable, and a disabled account can be turned back on', async ({ page }) => {
    await loginAs(page, 'wlascicielka');
    await page.goto('/zespol');
    await expect(page.getByText(/Wyłącz konto blokuje logowanie i nowe wizyty/)).toBeVisible();
    const row = page.getByRole('row', { name: /Lena Kowal/ });
    await expect(row.locator('.badge-off')).toHaveText('wyłączone');
    await row.getByRole('button', { name: /^Włącz konto\s*: Lena Kowal$/ }).click();
    await expect(page.getByText('Włączono konto: Lena Kowal.')).toBeVisible();
    await expect(row).toContainText('aktywne');
    await expect(row.getByRole('button', { name: /Włącz konto/ })).toHaveCount(0);
});

test('owner finds product editing from the stock list', async ({ page }) => {
    await loginAs(page, 'wlascicielka');
    await page.goto('/magazyn');
    await expect(page.getByText('Magazyn należy do salonu; zamyka się go razem z salonem w Salony.')).toBeVisible();
    await expect(page.getByRole('link', { name: 'Produkty: dodaj, edytuj, usuń' })).toBeVisible();
    const first = page.getByRole('link', { name: /\s*: edytuj$/ }).first();
    const name = (await first.textContent())?.replace(/\s*: edytuj$/, '').trim() ?? '';
    await first.click();
    await expect(page.getByRole('heading', { name: `Edycja: ${name}` })).toBeVisible();
    await expect(page.getByRole('textbox', { name: 'Nazwa', exact: true })).toHaveValue(name);
    await expect(page.getByText(/Do archiwum ukrywa produkt z historią/)).toBeVisible();
});

test('hints open on click, are announced, close with Esc and return focus', async ({ page }) => {
    await loginAs(page, 'wlascicielka');
    await page.goto('/zespol');

    const seats = page.getByRole('button', { name: 'Wyjaśnienie: limit kont w planie' });
    await seats.click();
    await expect(seats).toHaveAttribute('aria-expanded', 'true');
    await expect(page.getByRole('status').filter({ hasText: 'Wyłączone konta się nie liczą' })).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(seats).toHaveAttribute('aria-expanded', 'false');
    await expect(seats).toBeFocused();

    // A disable action explains what stays; a demo-protected one explains why it is off.
    await page.getByRole('button', { name: /^Wyjaśnienie: Wyłącz konto: Ewa Sosnowska$/ }).click();
    await expect(page.getByText(/dawne wizyty, raporty i prowizje zostają/)).toBeVisible();
    await page.mouse.click(5, 5);
    await expect(page.getByText(/dawne wizyty, raporty i prowizje zostają/)).toHaveCount(0);
    await page.getByRole('button', { name: /^Wyjaśnienie: Usuń: Joanna Lis$/ }).click();
    await expect(page.getByText(/Konta i salony demo są chronione/)).toBeVisible();
});

test('stock movement types and free slots have hints', async ({ page }) => {
    await loginAs(page, 'kierowniczka');
    await page.goto('/magazyn');
    await page.getByRole('button', { name: 'Wyjaśnienie: rodzaje ruchów magazynu' }).click();
    await expect(page.getByText(/Inwentaryzacja ustawia stan na policzony/)).toBeVisible();

    await page.goto('/wizyty/nowa');
    await page.getByRole('button', { name: 'Wyjaśnienie: skąd są wolne godziny' }).click();
    await expect(page.getByText(/jest wolna przez cały czas usługi/)).toBeVisible();
});

test('login pages say who uses which address', async ({ page }) => {
    await page.context().clearCookies();
    await page.goto('/logowanie');
    const guide = page.getByRole('list', { name: 'Kto czego używa' });
    await expect(guide.getByRole('listitem')).toHaveCount(5);
    await expect(guide).toContainText('Operator platformy');
    await expect(guide).toContainText('recepcja@lumi-cloud.test');
    await expect(page.getByText(/Pozostałe etapy Studio Lumi/)).toBeVisible();

    await page.goto('/admin/login');
    await page.getByText('Kto czego używa').click();
    await expect(page.getByText('stylistka@lumi-cloud.test')).toBeVisible();
});

test('the operator dashboard shows revenue, plans, new chains and plan usage from the data', async ({ page }) => {
    await page.context().clearCookies();
    await page.goto('/admin/login');
    await page.locator('input[type="email"]').fill('platforma@lumi-cloud.test');
    await page.locator('input[type="password"]').fill('lumi-demo');
    await page.locator('form button[type="submit"]').click();
    await page.waitForURL(/\/admin$/);

    await expect(page.getByText('Panel operatora platformy Lumi Cloud')).toBeVisible();
    await expect(page.getByText('2 325 zł', { exact: true })).toBeVisible(); // MRR of the seeded paying chains
    await expect(page.getByText('27 900 zł', { exact: true })).toBeVisible(); // ARR
    await expect(page.getByText('7 z 10 zakończonych prób płaci')).toBeVisible();
    await expect(page.getByText('Płacące abonamenty według planu')).toBeVisible();
    await expect(page.getByText('Nowe sieci w miesiącu')).toBeVisible();
    await expect(page.locator('canvas')).toBeVisible();
    const usage = page.getByRole('row', { name: /Fryzjernie Wisła/ });
    await expect(usage).toContainText('41 / 60');
    await expect(usage).toContainText('1630 / 2000');
});
