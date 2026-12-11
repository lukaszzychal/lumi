import { expect, test } from '@playwright/test';
import { loginAs, watchErrors, type Persona } from '../support';

const menus: Record<Persona, string[]> = {
    wlascicielka: ['Pulpit', 'Kalendarz', 'Klienci', 'Magazyn', 'Raporty', 'SMS', 'Usługi', 'Zespół', 'Salony', 'Abonament'],
    kierowniczka: ['Pulpit', 'Kalendarz', 'Klienci', 'Magazyn', 'Raporty', 'SMS', 'Usługi', 'Zespół', 'Salon'],
    stylistka: ['Mój dzień'],
    recepcja: ['Pulpit', 'Kalendarz', 'Klienci', 'SMS'],
};

for (const [persona, items] of Object.entries(menus) as [Persona, string[]][]) {
    test(`${persona}: sees only her menu and every screen opens without errors`, async ({ page }) => {
        const errors = watchErrors(page);
        await loginAs(page, persona);
        const nav = page.getByRole('navigation', { name: 'Główna' });

        await expect(nav.getByRole('link')).toHaveText(items);
        for (const label of items) {
            await nav.getByRole('link', { name: label }).click();
            await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
        }
        expect(errors).toEqual([]);
    });
}

test('a stylist cannot open reports by typing the address', async ({ page }) => {
    await loginAs(page, 'stylistka');
    await page.goto('/raporty');
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('Brak dostępu');
});
