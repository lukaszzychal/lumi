import { expect, test, type Page } from '@playwright/test';
import { loginAs, watchErrors } from '../support';

/**
 * Per role, every create / edit / delete-or-archive of docs/ROLES.md: the result shows in the list,
 * forbidden actions have no button, and forcing them by request gets 403.
 */
const flash = (page: Page, text: string | RegExp) => page.getByRole('status').filter({ hasText: text });

/** A write the page does not offer, sent the way Inertia would (session cookie + XSRF header). */
async function forced(page: Page, method: 'POST' | 'PUT' | 'DELETE', url: string, data: Record<string, unknown> = {}): Promise<number> {
    const token = (await page.context().cookies()).find((c) => c.name === 'XSRF-TOKEN')?.value ?? '';
    const response = await page.request.fetch(url, {
        method,
        data,
        headers: { 'X-XSRF-TOKEN': decodeURIComponent(token), 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
        maxRedirects: 0,
    });
    return response.status();
}

function day(offset: number): string {
    return new Date(Date.now() + offset * 86_400_000).toLocaleDateString('sv-SE');
}

test.beforeEach(({ page }) => {
    page.on('dialog', (d) => d.accept());
});

test('owner: products, categories, salons, team and clients end to end', async ({ page }) => {
    const errors = watchErrors(page);
    await loginAs(page, 'wlascicielka');

    // Product: add with a new category, edit, delete (no history).
    await page.goto('/magazyn/produkty');
    await page.getByRole('button', { name: 'Dodaj produkt' }).click();
    await page.getByRole('textbox', { name: 'Nazwa', exact: true }).fill('Serum e2e 30 ml');
    await page.getByLabel('Marka').fill('Lumi Pro');
    await page.getByLabel('Kod (SKU)').fill('E2E-30');
    await page.getByRole('combobox', { name: 'Kategoria', exact: true }).selectOption({ label: '+ Nowa kategoria' });
    await page.getByLabel('Nazwa nowej kategorii').fill('Serum');
    await page.getByLabel(/^Cena zakupu/).fill('0.9');
    await page.getByLabel('Lumi Mokotów').fill('100');
    await page.getByRole('button', { name: 'Dodaj produkt' }).last().click();
    await expect(flash(page, 'Dodano produkt: Serum e2e 30 ml')).toBeVisible();
    await expect(page.getByRole('cell', { name: 'Serum', exact: true })).toBeVisible();

    await page.getByRole('button', { name: /^Edytuj\s*: Serum e2e 30 ml$/ }).click();
    await page.getByRole('textbox', { name: 'Nazwa', exact: true }).fill('Serum e2e 50 ml');
    await page.getByRole('button', { name: 'Zapisz', exact: true }).click();
    await expect(flash(page, 'Zapisano produkt: Serum e2e 50 ml')).toBeVisible();
    await page.getByRole('button', { name: /^Usuń\s*: Serum e2e 50 ml$/ }).click();
    await expect(flash(page, 'Usunięto produkt: Serum e2e 50 ml')).toBeVisible();
    await expect(page.getByRole('link', { name: 'Serum e2e 50 ml' })).toHaveCount(0);

    // A product with movements is archived and can come back.
    const used = page.getByRole('button', { name: /^Do archiwum\s*: Olejek arganowy/ });
    await expect(page.getByText('Ma historię ruchów: trafi do archiwum').first()).toBeVisible();
    await used.click();
    await expect(flash(page, /trafił do archiwum/)).toBeVisible();
    await page.getByRole('button', { name: /^Przywróć\s*: Olejek arganowy/ }).click();
    await expect(flash(page, /wrócił do magazynu/)).toBeVisible();

    // Categories: add, rename, delete the empty one; a used one is disabled with the reason.
    await page.goto('/uslugi');
    await page.getByLabel('Nowa kategoria').fill('Brwi e2e');
    await page.getByRole('button', { name: 'Dodaj kategorię' }).click();
    await expect(flash(page, 'Dodano kategorię: Brwi e2e')).toBeVisible();
    await page.getByLabel('Nazwa kategorii: Brwi e2e').fill('Brwi i rzęsy');
    await page.getByRole('region', { name: 'Kategorie usług' }).getByRole('button', { name: /^Zapisz\s*: Brwi e2e$/ }).click();
    await expect(flash(page, /Brwi i rzęsy/)).toBeVisible();
    await page.getByRole('button', { name: /^Usuń\s*: Brwi i rzęsy$/ }).click();
    await expect(flash(page, 'Usunięto kategorię: Brwi i rzęsy')).toBeVisible();
    await expect(page.getByRole('button', { name: /^Usuń\s*: Koloryzacja$/ })).toBeDisabled();

    // Salons: add, delete (empty); demo salons keep a disabled button with the reason.
    await page.goto('/salony');
    await expect(page.getByRole('button', { name: /^Zamknij salon\s*: Lumi Mokotów$/ })).toBeDisabled();
    await expect(page.getByText('Salon demo: nie można go usunąć ani zamknąć.').first()).toBeVisible();
    await page.getByRole('button', { name: 'Dodaj salon' }).click();
    await page.getByLabel('Nazwa').fill('Lumi Wola e2e');
    await page.getByLabel('Ulica i numer').fill('ul. Wolska 1');
    await page.getByLabel('Telefon').fill('22 600 10 20');
    await page.getByRole('button', { name: 'Dodaj salon' }).last().click();
    await expect(flash(page, /Dodano salon Lumi Wola e2e/)).toBeVisible();
    await page.getByRole('button', { name: /^Usuń\s*: Lumi Wola e2e$/ }).click();
    await expect(flash(page, 'Usunięto salon Lumi Wola e2e.')).toBeVisible();

    // Team: demo persona protected (visible, disabled, reason).
    await page.goto('/zespol');
    await expect(page.getByRole('button', { name: /^Usuń\s*: .*/ }).first()).toBeVisible();
    await expect(page.getByText('Konto demo: nie można usunąć.').first()).toBeVisible();

    // Forbidden for nobody here, but the platform-only and other-chain cases are covered by Pest.
    expect(errors).toEqual([]);
});

test('manager: team member and catalogue offer in her salon, thresholds, cancelled visit', async ({ page }) => {
    const errors = watchErrors(page);
    await loginAs(page, 'kierowniczka');

    await page.goto('/zespol');
    await page.getByRole('button', { name: 'Dodaj osobę' }).click();
    await page.getByLabel('Imię i nazwisko').fill('Ola Testowa');
    await page.getByLabel('E-mail').fill(`ola.${Date.now()}@lumi-cloud.test`);
    await page.getByRole('button', { name: 'Dodaj', exact: true }).click();
    await expect(flash(page, 'Dodano do zespołu: Ola Testowa')).toBeVisible();
    await page.getByRole('button', { name: /^Usuń\s*: Ola Testowa$/ }).click();
    await expect(flash(page, 'Usunięto z zespołu: Ola Testowa.')).toBeVisible();

    await page.goto('/magazyn/produkty');
    await expect(page.getByRole('button', { name: 'Dodaj produkt' })).toHaveCount(0);
    await page.getByRole('button', { name: /^Progi\s*: / }).first().click();
    await page.getByLabel('Lumi Mokotów').fill('321');
    await page.getByRole('button', { name: 'Zapisz', exact: true }).click();
    await expect(flash(page, /Zapisano progi/)).toBeVisible();
    expect(await forced(page, 'POST', '/magazyn/produkty', { name: 'X' })).toBe(403);

    await page.goto('/salony');
    await expect(page.getByRole('button', { name: 'Dodaj salon' })).toHaveCount(0);
    await expect(page.getByRole('button', { name: /^(Usuń|Zamknij salon)/ })).toHaveCount(0);

    // Cancel a visit in a few days (no SMS yet) and delete it.
    for (let i = 4; i < 12; i++) {
        await page.goto(`/kalendarz?data=${day(i)}`);
        const visit = page.locator('.cal a.cal-visit').first();
        if ((await visit.count()) === 0) continue;
        await visit.click();
        await page.waitForURL(/\/wizyty\/\d+/);
        break;
    }
    await page.getByRole('button', { name: 'Odwołaj' }).click();
    await expect(flash(page, /Odwołana/)).toBeVisible();
    await page.getByRole('button', { name: /^Usuń\s*:/ }).click();
    await expect(flash(page, 'Usunięto odwołaną wizytę.')).toBeVisible();
    expect(errors).toEqual([]);
});

test('reception: client add, edit, delete and anonymise; visit edit; no delete of visits', async ({ page }) => {
    const errors = watchErrors(page);
    await loginAs(page, 'recepcja');

    await page.goto('/klienci');
    await page.getByRole('button', { name: 'Dodaj klienta' }).click();
    await page.getByLabel('Imię').fill('Ewa');
    await page.getByLabel('Nazwisko').fill('Usuwalska');
    await page.getByRole('button', { name: 'Zapisz', exact: true }).click();
    await expect(flash(page, 'Dodano: Ewa Usuwalska')).toBeVisible();
    await page.getByLabel('Notatka (widzi ją stylistka)').fill('Woli rano');
    await page.getByRole('button', { name: 'Zapisz zmiany' }).click();
    await expect(flash(page, 'Zapisano zmiany.')).toBeVisible();
    await page.getByRole('button', { name: /^Usuń\s*: Ewa Usuwalska$/ }).click();
    await expect(flash(page, 'Usunięto kartę: Ewa Usuwalska.')).toBeVisible();

    // A client with visits is anonymised, not deleted.
    await page.goto('/klienci');
    await page.locator('table a').first().click();
    await expect(page.getByText(/Ma wizyty w historii: dane osobowe zostaną usunięte/)).toBeVisible();
    await page.getByRole('button', { name: /^Usuń dane \(RODO\)/ }).click();
    await expect(flash(page, /Dane osobowe usunięte \(RODO\)/)).toBeVisible();
    await expect(page.getByRole('heading', { level: 1 })).toContainText('Dane usunięte');

    // Edit a visit's note and keep its time.
    for (let i = 3; i < 12; i++) {
        await page.goto(`/kalendarz?data=${day(i)}`);
        const visit = page.locator('.cal a.cal-visit').first();
        if ((await visit.count()) === 0) continue;
        await visit.click();
        await page.waitForURL(/\/wizyty\/\d+/);
        break;
    }
    const edit = page.getByRole('region', { name: 'Edytuj wizytę' });
    await edit.getByLabel('Notatka').fill('Przyjdzie 5 minut później');
    await edit.getByRole('radio').first().check();
    await edit.getByRole('button', { name: 'Zapisz zmiany' }).click();
    await expect(flash(page, 'Zapisano zmiany wizyty.')).toBeVisible();
    await expect(page.getByRole('region', { name: 'Usuń wizytę' })).toHaveCount(0);
    const visitId = page.url().match(/wizyty\/(\d+)/)![1];
    expect(await forced(page, 'DELETE', `/wizyty/${visitId}`)).toBe(403);
    expect(await forced(page, 'POST', '/salony', { name: 'X' })).toBe(403);
    expect(errors).toEqual([]);
});

test('stylist: closes her visits but sees no edit, delete or management', async ({ page }) => {
    const errors = watchErrors(page);
    await loginAs(page, 'stylistka');
    let visitId: string | null = null;
    for (let i = 1; i < 10 && visitId === null; i++) {
        await page.goto(`/moj-dzien?data=${day(i)}`);
        const details = page.getByRole('link', { name: 'Szczegóły' }).first();
        if ((await details.count()) === 0) continue;
        await details.click();
        await page.waitForURL(/\/wizyty\/\d+/);
        visitId = page.url().match(/wizyty\/(\d+)/)![1]!;
    }
    expect(visitId).not.toBeNull();
    await expect(page.getByRole('region', { name: 'Edytuj wizytę' })).toHaveCount(0);
    await expect(page.getByRole('button', { name: 'Odwołaj' })).toHaveCount(0);
    await expect(page.getByRole('button', { name: 'Zakończona' })).toBeVisible();
    expect(await forced(page, 'PUT', `/wizyty/${visitId}`, { stylist_id: 1, date: day(5), time: '10:00' })).toBe(403);
    expect(await forced(page, 'DELETE', `/wizyty/${visitId}`)).toBe(403);
    expect(await forced(page, 'DELETE', '/klienci/1')).toBe(403);
    expect(await forced(page, 'POST', '/magazyn/produkty', { name: 'X' })).toBe(403);
    for (const path of ['/klienci', '/magazyn/produkty', '/zespol', '/salony', '/uslugi']) {
        await page.goto(path);
        await expect(page.getByRole('heading', { level: 1 })).toHaveText('Brak dostępu');
    }
    expect(errors.filter((e) => !e.includes('403'))).toEqual([]);
});
