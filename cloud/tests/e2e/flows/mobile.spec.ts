import { expect, test } from '@playwright/test';
import { loginAs } from '../support';

test('owner dashboard works on a phone with the menu behind a button', async ({ page }) => {
    await loginAs(page, 'wlascicielka');
    await expect(page.getByRole('heading', { name: 'Pulpit' })).toBeVisible();
    const menu = page.getByRole('button', { name: 'Menu' });
    await menu.click();
    await page.getByRole('navigation', { name: 'Główna' }).getByRole('link', { name: 'Kalendarz' }).click();
    await expect(page).toHaveURL(/\/kalendarz/);
    // A weekday all demo salons are open (on Sundays the calendar only says "closed").
    const tuesday = new Date();
    tuesday.setDate(tuesday.getDate() + ((9 - tuesday.getDay()) % 7 || 7));
    await page.goto(`/kalendarz?data=${tuesday.toLocaleDateString('sv-SE')}`);
    await expect(page.locator('.cal-list')).toBeVisible();
    const width = await page.evaluate(() => document.documentElement.scrollWidth);
    expect(width).toBeLessThanOrEqual(page.viewportSize()!.width);
});

test('stylist day fits a phone screen', async ({ page }) => {
    await loginAs(page, 'stylistka');
    await expect(page.getByRole('heading', { name: 'Mój dzień' })).toBeVisible();
    const width = await page.evaluate(() => document.documentElement.scrollWidth);
    expect(width).toBeLessThanOrEqual(page.viewportSize()!.width);
});
