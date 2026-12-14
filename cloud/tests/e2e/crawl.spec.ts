import { expect, test, type Page } from '@playwright/test';
import { loginAs, type Persona } from './support';

/**
 * Role crawler: each demo persona follows every link it is shown and presses every plain button,
 * and nothing may answer 403, 404 or 5xx or log a console error. A link a role cannot open is a bug.
 * Visits of the same shape (e.g. /wizyty/123 and /wizyty/456) are sampled, not all followed.
 */
const personas: Persona[] = ['wlascicielka', 'kierowniczka', 'stylistka', 'recepcja'];
const SKIP = /^\/(admin|logowanie|wyloguj|stripe)|\/pobierz$/;
const RISKY_BUTTON = /Wyloguj|archiwum|Usuń|Wyłącz konto|Zamknij salon|Przywróć|Otwórz ponownie|Wybierz ten plan|Opłać ten plan|Faktury/i;
const PER_SHAPE = 2;
const MAX_PAGES = 70;

function shape(url: URL): string {
    return url.pathname.replace(/\/\d+/g, '/:id') + (url.searchParams.has('data') ? '?data' : '');
}

function watch(page: Page, problems: string[], where: () => string): void {
    page.on('console', (m) => {
        if (m.type() === 'error') problems.push(`console on ${where()}: ${m.text()}`);
    });
    page.on('response', (r) => {
        const url = new URL(r.url());
        if (url.origin === new URL(page.url() || 'http://x').origin && [403, 404].includes(r.status()) || r.status() >= 500) {
            problems.push(`${r.status()} ${url.pathname}${url.search} (from ${where()})`);
        }
    });
    page.on('dialog', (d) => void d.dismiss());
}

async function linksOn(page: Page): Promise<string[]> {
    const hrefs = await page.locator('a[href]').evaluateAll((as) => as.map((a) => (a as HTMLAnchorElement).href));
    const origin = new URL(page.url()).origin;
    return hrefs.filter((h) => h.startsWith(origin)).map((h) => new URL(h)).filter((u) => !SKIP.test(u.pathname)).map((u) => u.pathname + u.search);
}

for (const persona of personas) {
    test(`${persona}: every link and button opens without 403/404/500 or console errors`, async ({ page }) => {
        test.setTimeout(240_000);
        const problems: string[] = [];
        let current = '';
        watch(page, problems, () => current);
        await loginAs(page, persona);

        const queue = [new URL(page.url()).pathname, ...(await linksOn(page))];
        const seen = new Set<string>();
        const perShape = new Map<string, number>();
        let visited = 0;

        while (queue.length > 0 && visited < MAX_PAGES) {
            const path = queue.shift()!;
            const key = shape(new URL(path, page.url()));
            if (seen.has(path) || (perShape.get(key) ?? 0) >= PER_SHAPE) continue;
            seen.add(path);
            perShape.set(key, (perShape.get(key) ?? 0) + 1);
            visited++;

            current = path;
            const response = await page.goto(path);
            expect(response?.status(), `GET ${path}`).toBeLessThan(400);
            await expect(page.getByRole('heading', { level: 1 })).not.toHaveText(/Brak dostępu|Nie ma takiej strony|Coś poszło nie tak/);
            queue.push(...(await linksOn(page)));

            // Plain buttons (not form submits): toggles, "Edytuj", filters. Each from a fresh page.
            const count = await page.locator('main button[type="button"]:visible').count();
            for (let i = 0; i < Math.min(count, 12); i++) {
                await page.goto(path);
                const button = page.locator('main button[type="button"]:visible').nth(i);
                if (!(await button.count()) || !(await button.isEnabled()) || RISKY_BUTTON.test((await button.textContent()) ?? '')) continue;
                current = `${path} [${((await button.textContent()) ?? '').trim().slice(0, 30)}]`;
                await button.click();
                await page.waitForLoadState('networkidle');
            }
        }

        expect(visited).toBeGreaterThan(3);
        expect(problems).toEqual([]);
    });
}
