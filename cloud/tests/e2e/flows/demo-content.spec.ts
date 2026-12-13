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
