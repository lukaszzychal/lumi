const days = ['niedz.', 'pon.', 'wt.', 'śr.', 'czw.', 'pt.', 'sob.'];
const months = ['stycznia', 'lutego', 'marca', 'kwietnia', 'maja', 'czerwca', 'lipca', 'sierpnia', 'września', 'października', 'listopada', 'grudnia'];

/** "2026-12-14" -> "pon. 14.12" */
export function formatDay(iso: string): string {
    const [y, m, d] = iso.split('-').map(Number);
    const date = new Date(Date.UTC(y ?? 1970, (m ?? 1) - 1, d ?? 1));
    return `${days[date.getUTCDay()]} ${String(d).padStart(2, '0')}.${String(m).padStart(2, '0')}`;
}

/** "2026-12-14" -> "poniedziałek, 14 grudnia" */
export function formatLongDay(iso: string): string {
    const long = ['niedziela', 'poniedziałek', 'wtorek', 'środa', 'czwartek', 'piątek', 'sobota'];
    const [y, m, d] = iso.split('-').map(Number);
    const date = new Date(Date.UTC(y ?? 1970, (m ?? 1) - 1, d ?? 1));
    return `${long[date.getUTCDay()]}, ${d} ${months[(m ?? 1) - 1]}`;
}

/** Shift an ISO date by whole days without time zone surprises. */
export function addDays(iso: string, delta: number): string {
    const [y, m, d] = iso.split('-').map(Number);
    const date = new Date(Date.UTC(y ?? 1970, (m ?? 1) - 1, (d ?? 1) + delta));
    return date.toISOString().slice(0, 10);
}

/** Grosze to "1 234,50 zł" with non-breaking spaces, the same as the server's Money::format. */
export function formatMoney(grosze: number): string {
    const sign = grosze < 0 ? '-' : '';
    const abs = Math.abs(grosze);
    const zl = Math.floor(abs / 100)
        .toString()
        .replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    const rest = abs % 100;
    return `${sign}${zl}${rest === 0 ? '' : ',' + String(rest).padStart(2, '0')} zł`;
}

/** "HH:MM" -> minutes after midnight */
export function toMinutes(hhmm: string): number {
    const [h, m] = hhmm.split(':').map(Number);
    return (h ?? 0) * 60 + (m ?? 0);
}
