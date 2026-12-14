import { expect, test, type Page } from '@playwright/test';
import { loginAs, watchErrors } from '../support';

async function chooseService(page: Page, name: string): Promise<void> {
    const value = await page.locator('#service option', { hasText: name }).first().getAttribute('value');
    await page.getByLabel('Usługa').selectOption(value ?? '');
}

async function chooseClient(page: Page, query: string): Promise<void> {
    await page.getByLabel('Klientka lub klient').fill(query);
    await page.getByRole('option').first().getByRole('button').click();
}

const slots = (page: Page) => page.getByRole('group', { name: 'Godzina' }).getByRole('radio');

/** A weekday two weeks ahead (Tue–Fri), far from the busiest seeded days. */
function freeDay(offset = 15): string {
    const d = new Date();
    d.setDate(d.getDate() + offset);
    while ([0, 1, 6].includes(d.getDay())) d.setDate(d.getDate() + 1);
    return d.toLocaleDateString('sv-SE');
}

function nextSunday(): string {
    const d = new Date();
    d.setDate(d.getDate() + ((7 - d.getDay()) % 7 || 7));
    return d.toLocaleDateString('sv-SE');
}

test('reception books from free slots only; a taken slot disappears; then she cancels', async ({ page }) => {
    const errors = watchErrors(page);
    await loginAs(page, 'recepcja');
    const day = freeDay();

    await page.goto(`/wizyty/nowa?data=${day}`);
    await chooseClient(page, 'ma');
    await chooseService(page, 'Strzyżenie męskie');
    await page.getByLabel('Stylistka').selectOption({ index: 1 });
    await expect(slots(page).first()).toBeVisible();
    const stylist = await page.getByLabel('Stylistka').locator('option:checked').textContent();
    const time = (await slots(page).last().getAttribute('value'))!;
    await slots(page).last().check();
    await page.getByRole('button', { name: 'Zapisz wizytę' }).click();
    await expect(page.getByRole('status').filter({ hasText: 'Wizyta zapisana' })).toBeVisible();

    // The same stylist on the same day no longer offers that start time.
    await page.goto(`/wizyty/nowa?data=${day}`);
    await chooseClient(page, 'ma');
    await chooseService(page, 'Strzyżenie męskie');
    await page.getByLabel('Stylistka').selectOption({ label: stylist!.trim() });
    await expect(slots(page).first()).toBeVisible();
    await expect(page.getByRole('radio', { name: time, exact: true })).toHaveCount(0);

    // Cancel the first one from the calendar.
    await page.goto(`/kalendarz?data=${day}`);
    page.on('dialog', (d) => d.accept());
    await page.locator('.cal a.cal-visit', { hasText: time }).first().click();
    await page.getByRole('button', { name: 'Odwołaj' }).click();
    await expect(page.getByRole('status').filter({ hasText: 'Odwołana' })).toBeVisible();
    expect(errors).toEqual([]);
});

test('"Dowolna stylistka" assigns whoever is free; closed days and past dates explain themselves', async ({ page }) => {
    const errors = watchErrors(page);
    await loginAs(page, 'recepcja');

    await page.goto(`/wizyty/nowa?data=${freeDay(16)}`);
    await chooseClient(page, 'an');
    await chooseService(page, 'Modelowanie');
    await page.getByLabel('Stylistka').selectOption({ label: 'Dowolna stylistka' });
    await slots(page).first().check();
    await expect(page.getByText(/Wizytę przyjmie/)).toBeVisible();
    await page.getByRole('button', { name: 'Zapisz wizytę' }).click();
    await expect(page.getByRole('status').filter({ hasText: 'Wizyta zapisana' })).toBeVisible();

    await page.goto(`/wizyty/nowa?data=${nextSunday()}`);
    await chooseService(page, 'Modelowanie');
    await expect(page.getByText('Salon jest tego dnia zamknięty. Wybierz inny dzień.')).toBeVisible();
    await expect(slots(page)).toHaveCount(0);

    const today = new Date().toLocaleDateString('sv-SE');
    await expect(page.getByLabel('Dzień')).toHaveAttribute('min', today);
    expect(errors).toEqual([]);
});

test('manager moves a visit to a free slot on another day', async ({ page }) => {
    const errors = watchErrors(page);
    await loginAs(page, 'kierowniczka');
    const day = freeDay(17);

    await page.goto(`/wizyty/nowa?data=${day}`);
    await chooseClient(page, 'ka');
    await chooseService(page, 'Strzyżenie damskie');
    await slots(page).first().check();
    await page.getByRole('button', { name: 'Zapisz wizytę' }).click();
    await expect(page.getByRole('status').filter({ hasText: 'Wizyta zapisana' })).toBeVisible();

    await page.goto(`/kalendarz?data=${day}`);
    await page.locator('.cal a.cal-visit').first().click();
    const move = page.getByRole('region', { name: 'Edytuj wizytę' });
    await move.getByLabel('Dzień').fill(freeDay(18));
    await move.getByRole('radio').nth(2).check();
    await move.getByRole('button', { name: 'Zapisz zmiany' }).click();
    await expect(page.getByRole('status').filter({ hasText: 'Zapisano zmiany wizyty' })).toBeVisible();
    expect(errors).toEqual([]);
});

test('stylist marks a no-show and goes back to her own day, not the salon calendar', async ({ page }) => {
    const errors = watchErrors(page);
    await loginAs(page, 'stylistka');
    for (let i = 0; i < 7; i++) {
        await page.goto(`/moj-dzien?data=${new Date(Date.now() + i * 86_400_000).toLocaleDateString('sv-SE')}`);
        const details = page.getByRole('link', { name: 'Szczegóły' }).first();
        if ((await details.count()) === 0) continue;
        await details.click();
        await page.waitForURL(/\/wizyty\/\d+/);
        const noShow = page.getByRole('button', { name: 'Nie przyszła' });
        if ((await noShow.count()) === 0) continue;
        await noShow.click();
        await expect(page.getByRole('status').filter({ hasText: 'Zapisano: Nieobecność' })).toBeVisible();
        await page.getByRole('link', { name: 'Wróć do mojego dnia' }).click();
        await expect(page.getByRole('heading', { level: 1 })).toHaveText('Mój dzień');
        expect(errors).toEqual([]);
        return;
    }
    throw new Error('No booked visit found in the next 7 days');
});
