import { expect, test } from '@playwright/test';
import { loginAs, watchErrors } from '../support';

const flash = (page: import('@playwright/test').Page, text: string | RegExp) => page.getByRole('status').filter({ hasText: text });

test('reception adds a client and books her straight away', async ({ page }) => {
    const errors = watchErrors(page);
    await loginAs(page, 'recepcja');
    await page.goto('/klienci');
    await page.getByRole('button', { name: 'Dodaj klienta' }).click();
    await page.getByLabel('Imię').fill('Zuzanna');
    await page.getByLabel('Nazwisko').fill('Brzęczyszczykiewicz-Wolska');
    await page.getByLabel('Telefon komórkowy').fill('601 222 333');
    await page.getByRole('button', { name: 'Zapisz', exact: true }).click();
    await expect(flash(page, 'Dodano: Zuzanna Brzęczyszczykiewicz-Wolska')).toBeVisible();
    await page.getByRole('link', { name: 'Umów wizytę' }).click();
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('Nowa wizyta');
    expect(errors).toEqual([]);
});

test('manager transfers stock to another salon', async ({ page }) => {
    const errors = watchErrors(page);
    await loginAs(page, 'kierowniczka');
    await page.goto('/magazyn');
    await page.getByLabel('Przesunięcie do innego salonu').check();
    await page.getByLabel('Produkt').selectOption({ index: 1 });
    await page.getByLabel('Do salonu').selectOption({ index: 1 });
    await page.getByLabel(/^Ilość/).fill('1');
    await page.getByRole('button', { name: 'Zapisz ruch' }).click();
    await expect(flash(page, /Zapisano ruch magazynowy|Przesunięto/)).toBeVisible();
    expect(errors).toEqual([]);
});

test('owner adds a service, changes its price, deletes it (never booked) and it leaves the booking form', async ({ page }) => {
    const errors = watchErrors(page);
    page.on('dialog', (d) => d.accept());
    await loginAs(page, 'wlascicielka');
    await page.goto('/uslugi');
    await page.getByRole('button', { name: 'Dodaj usługę' }).click();
    await page.getByLabel('Usługa', { exact: true }).selectOption({ label: 'Nowa usługa, której nie ma w katalogu' });
    await page.getByLabel('Nazwa', { exact: true }).fill('Laminacja brwi');
    await page.getByLabel('Kategoria', { exact: true }).selectOption('Pielęgnacja');
    await page.getByLabel('Cena (zł)').fill('120');
    await page.getByLabel('Czas (min)').fill('45');
    await page.getByRole('button', { name: 'Dodaj do salonu' }).click();
    await expect(flash(page, 'Dodano usługę: Laminacja brwi')).toBeVisible();

    await page.getByLabel('Cena: Laminacja brwi').fill('130');
    await page.getByRole('button', { name: /^Zapisz\s*: Laminacja brwi$/ }).first().click();
    await expect(flash(page, 'Zapisano: Laminacja brwi')).toBeVisible();

    // Never booked, so the catalogue row offers a real delete, not the archive.
    await page.getByRole('region', { name: 'Katalog sieci' }).getByRole('button', { name: /^Usuń\s*: Laminacja brwi$/ }).click();
    await expect(flash(page, 'Usunięto usługę: Laminacja brwi')).toBeVisible();
    await page.goto('/wizyty/nowa');
    await expect(page.locator('#service option', { hasText: 'Laminacja brwi' })).toHaveCount(0);
    expect(errors).toEqual([]);
});

test('owner adds a team member within the plan and edits her role', async ({ page }) => {
    const errors = watchErrors(page);
    await loginAs(page, 'wlascicielka');
    await page.goto('/zespol');
    await page.getByRole('button', { name: 'Dodaj osobę' }).click();
    await page.getByLabel('Imię i nazwisko').fill('Marianna Testowa');
    await page.getByLabel('E-mail').fill(`marianna.${Date.now()}@example.com`);
    await page.getByLabel('Rola').selectOption({ label: 'Stylistka' });
    await page.getByLabel('Salon').selectOption({ index: 1 });
    await page.getByRole('button', { name: 'Dodaj', exact: true }).click();
    await expect(flash(page, 'Dodano do zespołu: Marianna Testowa')).toBeVisible();

    await page.getByRole('button', { name: /^Edytuj\s*: Marianna Testowa$/ }).click();
    await page.getByLabel('Rola').selectOption({ label: 'Recepcja' });
    await page.getByRole('button', { name: 'Zapisz zmiany' }).click();
    await expect(flash(page, 'Zapisano: Marianna Testowa')).toBeVisible();
    await expect(page.getByRole('row', { name: /Marianna Testowa/ })).toContainText('Recepcja');
    expect(errors).toEqual([]);
});

test('owner edits salon hours; a bad range is explained', async ({ page }) => {
    const errors = watchErrors(page);
    await loginAs(page, 'wlascicielka');
    await page.goto('/salony');
    await page.getByRole('button', { name: /^Edytuj/ }).first().click();
    await page.getByLabel('Otwarcie: Poniedziałek').fill('18:00');
    await page.getByLabel('Zamknięcie: Poniedziałek').fill('10:00');
    await page.getByRole('button', { name: 'Zapisz zmiany' }).click();
    await expect(page.getByText('Poniedziałek: Zamknięcie musi być później niż otwarcie.')).toBeVisible();

    await page.getByLabel('Otwarcie: Poniedziałek').fill('10:00');
    await page.getByLabel('Zamknięcie: Poniedziałek').fill('18:00');
    await page.getByRole('button', { name: 'Zapisz zmiany' }).click();
    await expect(flash(page, /Zapisano salon/)).toBeVisible();
    await expect(page.locator('dd', { hasText: '10:00–18:00' }).first()).toBeVisible();
    expect(errors).toEqual([]);
});

test('plan limits are visible where they matter', async ({ page }) => {
    await loginAs(page, 'wlascicielka');
    await page.goto('/salony');
    await expect(page.getByText(/\d+ z \d+ salonów w planie/)).toBeVisible();
    await page.goto('/zespol');
    await expect(page.getByText(/\d+ z \d+/).first()).toBeVisible();
    await loginAs(page, 'kierowniczka');
    await page.goto('/salony');
    await expect(page.getByRole('button', { name: 'Dodaj salon' })).toHaveCount(0);
});
