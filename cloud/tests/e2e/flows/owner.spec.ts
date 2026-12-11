import { expect, test } from '@playwright/test';
import { loginAs } from '../support';

test('owner sees the chain, queues a CSV export and downloads it', async ({ page }) => {
    await loginAs(page, 'wlascicielka');
    await expect(page.getByRole('heading', { name: 'Pulpit' })).toBeVisible();
    await expect(page.getByText('Cała sieć')).toBeVisible();

    await page.getByRole('navigation', { name: 'Główna' }).getByRole('link', { name: 'Raporty' }).click();
    await page.getByRole('button', { name: 'Eksport wizyt do CSV' }).click();
    await expect(page.getByRole('heading', { name: 'Eksporty' })).toBeVisible();
    // The queue worker writes the file; the list refreshes itself.
    const link = page.getByRole('link', { name: /Pobierz CSV/ }).first();
    await expect(link).toBeVisible({ timeout: 30_000 });
    const download = await Promise.all([page.waitForEvent('download'), link.click()]).then(([d]) => d);
    expect(download.suggestedFilename()).toMatch(/^wizyty-\d{8}-\d{8}-\d+\.csv$/);
});

test('owner sees the billing sandbox state and the plan limits', async ({ page }) => {
    await loginAs(page, 'wlascicielka');
    await page.goto('/abonament');
    await expect(page.getByRole('heading', { name: 'Abonament' })).toBeVisible();
    await expect(page.getByText(/Zmiana planu jest w tym demo wyłączona|Zmianę planu możesz przetestować/)).toBeVisible();
    await expect(page.getByRole('row', { name: /Salony/ })).toContainText('3 z 10');
});

test('the SMS outbox shows sandbox reminders', async ({ page }) => {
    await loginAs(page, 'recepcja');
    await page.goto('/sms');
    await expect(page.getByRole('heading', { name: 'Skrzynka SMS (demo)' })).toBeVisible();
    await expect(page.getByRole('cell', { name: /przypominamy o wizycie/ }).first()).toBeVisible();
});

test('stylist closes a visit from her day', async ({ page }) => {
    await loginAs(page, 'stylistka');
    await expect(page.getByRole('heading', { name: 'Mój dzień' })).toBeVisible();
    // Find a day with a booked visit (today may be over or a day off).
    for (let i = 0; i < 7; i++) {
        const day = new Date(Date.now() + i * 86_400_000).toISOString().slice(0, 10);
        await page.goto(`/moj-dzien?data=${day}`);
        const done = page.getByRole('button', { name: 'Zakończona' }).first();
        if ((await done.count()) > 0) {
            await done.click();
            await expect(page.getByRole('status').filter({ hasText: 'Zapisano: Zakończona' })).toBeVisible();
            return;
        }
    }
    throw new Error('No booked visit found in the next 7 days');
});
