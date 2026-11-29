import type { Overview, PanelConfig } from "./types";

export class PanelError extends Error {}

export async function fetchOverview(cfg: PanelConfig, from: string, days: number, signal?: AbortSignal): Promise<Overview> {
  const url = `${cfg.rest}/admin/overview?from=${encodeURIComponent(from)}&days=${days}`;
  const res = await fetch(url, { headers: { Accept: "application/json", "X-WP-Nonce": cfg.nonce }, credentials: "same-origin", signal });
  if (res.status === 401 || res.status === 403) throw new PanelError("Brak uprawnień. Zaloguj się jako administrator i odśwież stronę.");
  if (!res.ok) throw new PanelError(`Serwer odpowiedział błędem (${res.status}). Spróbuj ponownie za chwilę.`);
  return (await res.json()) as Overview;
}

/** Zwraca, czy klientka dostała wiadomość (w demo: atrapa w Mailpit). */
export async function cancelBooking(cfg: PanelConfig, id: number): Promise<boolean> {
  const res = await fetch(`${cfg.rest}/admin/bookings/${id}/cancel`, { method: "POST", headers: { Accept: "application/json", "X-WP-Nonce": cfg.nonce }, credentials: "same-origin" });
  if (res.status === 401 || res.status === 403) throw new PanelError("Brak uprawnień do odwołania wizyty.");
  if (res.status === 409) return false; // już odwołana: odświeżenie pokaże aktualny stan
  if (!res.ok) throw new PanelError(`Nie udało się odwołać wizyty (${res.status}).`);
  return ((await res.json()) as { mailed?: boolean }).mailed === true;
}
