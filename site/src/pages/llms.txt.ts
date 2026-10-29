import type { APIRoute } from "astro";
import { allowIndexing, paths, salon, siteUrl } from "../config";

// Opcjonalny, nieformalny plik dla agentów AI (bez gwarancji wpływu). Pełna treść tylko przy ALLOW_INDEXING=true.
export const GET: APIRoute = () => {
  const body = allowIndexing
    ? [
        `# ${salon.name}`,
        "",
        `> Fryzjer i uroda, ${salon.address.city}. Cztery stanowiska, rezerwacja telefonem lub WhatsApp. (Demo: fikcyjny salon.)`,
        "",
        "## Strony",
        `- [Strona główna (PL)](${new URL(paths.home.pl, siteUrl)}): usługi, ceny, godziny, kontakt`,
        `- [Home page (EN)](${new URL(paths.home.en, siteUrl)}): services, prices, hours, contact`,
        `- [Polityka prywatności](${new URL(paths.privacy.pl, siteUrl)}): przykładowa`,
        `- [Privacy policy](${new URL(paths.privacy.en, siteUrl)}): sample`,
        "",
      ].join("\n")
    : `# ${salon.name}\n\n> Strona demonstracyjna, indeksowanie wyłączone.\n`;
  return new Response(body, { headers: { "Content-Type": "text/plain; charset=utf-8" } });
};
