import { expect, type Page } from '@playwright/test';

export type Persona = 'wlascicielka' | 'kierowniczka' | 'stylistka' | 'recepcja';

/** One-click demo login, the way a visitor enters. */
export async function loginAs(page: Page, persona: Persona): Promise<void> {
    await page.context().clearCookies();
    await page.goto('/logowanie');
    const labels: Record<Persona, string> = {
        wlascicielka: 'Właścicielka sieci',
        kierowniczka: 'Kierowniczka salonu',
        stylistka: 'Stylistka',
        recepcja: 'Recepcja',
    };
    await page.getByRole('button', { name: new RegExp(`^${labels[persona]}`) }).click();
    await page.waitForURL((url) => !url.pathname.startsWith('/logowanie'));
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
}

/** Fails the test on any console error or failed request of our own origin. */
export function watchErrors(page: Page): string[] {
    const errors: string[] = [];
    page.on('console', (m) => m.type() === 'error' && errors.push(m.text()));
    page.on('response', (r) => r.status() >= 500 && errors.push(`${r.status()} ${r.url()}`));
    return errors;
}
