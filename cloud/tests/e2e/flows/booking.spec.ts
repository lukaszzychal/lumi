import { expect, test, type Page } from '@playwright/test';
import { loginAs, watchErrors } from '../support';

async function chooseService(page: Page, name: string): Promise<void> {
    const value = await page.locator('#service option', { hasText: name }).first().getAttribute('value');
    await page.getByLabel('Usługa').selectOption(value ?? '');
}

/** A date two weeks ahead on a weekday, far from seeded visits filling the calendar most. */
function freeDay(): string {
    const d = new Date();
    d.setDate(d.getDate() + 15);
    while (d.getDay() === 0 || d.getDay() === 6 || d.getDay() === 1) d.setDate(d.getDate() + 1);
    return d.toISOString().slice(0, 10);
}

test('reception books a visit, the same slot is refused, then she cancels it', async ({ page }) => {
    const errors = watchErrors(page);
    await loginAs(page, 'recepcja');
    const day = freeDay();

    await page.goto(`/wizyty/nowa?data=${day}`);
    await page.getByLabel('Klientka lub klient').fill('ma');
    await page.getByRole('option').first().getByRole('button').click();
    await chooseService(page, 'Strzyżenie męskie');
    await page.getByLabel('Godzina').fill('19:30');
    await page.getByRole('button', { name: 'Zapisz wizytę' }).click();
    await expect(page.getByRole('status').filter({ hasText: 'Wizyta zapisana' })).toBeVisible();

    // Second attempt in the same slot for the same stylist: the database refuses, the form explains.
    await page.goto(`/wizyty/nowa?data=${day}`);
    await page.getByLabel('Klientka lub klient').fill('ma');
    await page.getByRole('option').first().getByRole('button').click();
    await chooseService(page, 'Strzyżenie męskie');
    await page.getByLabel('Godzina').fill('19:30');
    await page.getByRole('button', { name: 'Zapisz wizytę' }).click();
    await expect(page.getByRole('alert').filter({ hasText: 'ma już wizytę w tym czasie' })).toBeVisible();

    // Cancel the first one from the calendar list.
    await page.goto(`/kalendarz?data=${day}`);
    page.on('dialog', (d) => d.accept());
    await page.locator('.cal a.cal-visit', { hasText: '19:30' }).first().click();
    await page.getByRole('button', { name: 'Odwołaj' }).click();
    await expect(page.getByRole('status').filter({ hasText: 'Odwołana' })).toBeVisible();
    expect(errors).toEqual([]);
});
