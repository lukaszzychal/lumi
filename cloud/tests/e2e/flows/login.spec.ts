import { execSync } from 'node:child_process';
import { expect, test } from '@playwright/test';
import { loginAs, watchErrors } from '../support';

const personaButton = (page: import('@playwright/test').Page, label: string) => page.getByRole('button', { name: new RegExp(`^${label}`) });

test('after the platform panel, /logowanie still offers the personas and switching works', async ({ page }) => {
    const errors = watchErrors(page);
    await page.context().clearCookies();
    await page.goto('/admin/login');
    await expect(page.getByText('platforma@lumi-cloud.test').first()).toBeVisible();
    await page.locator('input[type="email"]').fill('platforma@lumi-cloud.test');
    await page.locator('input[type="password"]').fill('lumi-demo');
    await page.locator('form button[type="submit"]').click();
    await page.waitForURL(/\/admin(\/)?$/);

    // A tenant page sends the panel account back to /admin instead of a 403.
    await page.goto('/kalendarz');
    await expect(page).toHaveURL(/\/admin/);

    await page.goto('/logowanie');
    await expect(page.getByRole('heading', { name: 'Wejdź jako' })).toBeVisible();
    await expect(page.getByText(/Jesteś zalogowana\(-y\) jako/)).toBeVisible();
    await personaButton(page, 'Recepcja').click();
    await expect(page).toHaveURL(/\/$/);
    await expect(page.getByRole('heading', { level: 1 })).not.toHaveText(/Brak dostępu/);
    expect(errors).toEqual([]);
});

test('the login page shows the test credentials in plain text', async ({ page }) => {
    await page.context().clearCookies();
    await page.goto('/logowanie');
    const credentials = page.locator('.credentials');
    for (const email of ['wlascicielka', 'kierowniczka', 'stylistka', 'recepcja', 'platforma']) {
        await expect(credentials.getByText(`${email}@lumi-cloud.test`)).toBeVisible();
    }
    await expect(credentials.getByText('lumi-demo').first()).toBeVisible();
    await expect(credentials.getByText(/tylko odczyt/)).toBeVisible();
});

test('one persona switches to another without logging out', async ({ page }) => {
    await loginAs(page, 'wlascicielka');
    await page.goto('/logowanie');
    await personaButton(page, 'Stylistka').click();
    await expect(page).toHaveURL(/\/moj-dzien/);
});

test('the error page offers login and logout', async ({ page }) => {
    await loginAs(page, 'stylistka');
    await page.goto('/raporty');
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('Brak dostępu');
    await page.getByRole('button', { name: 'Wyloguj' }).click();
    await expect(page).toHaveURL(/\/logowanie/);
    await expect(page.getByRole('heading', { name: 'Wejdź jako' })).toBeVisible();
});

test('a session from before lumi:demo-reset ends on the login page with the personas', async ({ page }) => {
    test.setTimeout(120_000);
    await loginAs(page, 'kierowniczka');
    execSync('docker compose -p lumi-cloud exec -T app php artisan lumi:demo-reset', { cwd: process.cwd(), stdio: 'ignore' });

    await expect(async () => {
        await page.goto('/kalendarz');
        await expect(page).toHaveURL(/\/logowanie/);
    }).toPass({ timeout: 30_000 });
    await expect(page.getByRole('heading', { name: 'Wejdź jako' })).toBeVisible();
    await personaButton(page, 'Kierowniczka salonu').click();
    await expect(page.getByRole('heading', { level: 1 })).not.toHaveText(/Brak dostępu|Coś poszło nie tak/);
});
