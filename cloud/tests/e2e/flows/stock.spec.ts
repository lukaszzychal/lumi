import { expect, test } from '@playwright/test';
import { loginAs } from '../support';

test('manager records a delivery and a stock-take, and cannot sell more than there is', async ({ page }) => {
    await loginAs(page, 'kierowniczka');
    await page.goto('/magazyn');
    const product = 'Spray z filtrem UV 150 ml';

    await page.getByLabel('Dostawa').check();
    await page.getByLabel('Produkt').selectOption({ label: product });
    await page.getByLabel(/^Ilość/).fill('5');
    await page.getByRole('button', { name: 'Zapisz ruch' }).click();
    await expect(page.getByRole('status').filter({ hasText: 'Zapisano ruch magazynowy' })).toBeVisible();

    await page.getByLabel('Sprzedaż').check();
    await page.getByLabel('Produkt').selectOption({ label: product });
    await page.getByLabel(/^Ilość/).fill('999');
    await page.getByRole('button', { name: 'Zapisz ruch' }).click();
    await expect(page.getByRole('alert').filter({ hasText: 'Za mało na stanie' })).toBeVisible();

    await page.getByLabel('Inwentaryzacja (stan policzony)').check();
    await page.getByLabel('Produkt').selectOption({ label: product });
    await page.getByLabel(/^Policzony stan/).fill('7');
    await page.getByRole('button', { name: 'Zapisz ruch' }).click();
    await expect(page.getByRole('row', { name: new RegExp(product) })).toContainText('7 szt');

    await page.getByRole('link', { name: new RegExp(`^historia\\s*: ${product}$`) }).click();
    await expect(page.getByRole('cell', { name: /Korekta po inwentaryzacji/ }).first()).toBeVisible();
});
