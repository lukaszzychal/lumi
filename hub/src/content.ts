// Hub projektu „Studio Lumi: od wizytówki do SaaS”. Fikcyjna firma, demo; żadnych prawdziwych danych.
export type Lang = "pl" | "en";
export const langs: Lang[] = ["pl", "en"];
export const allowIndexing = process.env.ALLOW_INDEXING === "true";
export const siteUrl = process.env.SITE_URL ?? "https://lumi.lukaszzychal.dev";
export const authorUrl = { pl: "https://lukaszzychal.dev/pl/", en: "https://lukaszzychal.dev/en/" };
export const paths = { home: { pl: "/", en: "/en/" } } as const;

export type Stage = {
  n: string;
  title: string;
  stack: string;
  text: string;
  status: "live" | "planned";
  href?: string;
  /** Link text, required when the stage is live. */
  open?: string;
};

const stages = (l: Lang): Stage[] =>
  l === "pl"
    ? [
        { n: "01", title: "Wizytówka", stack: "Astro, Tailwind, PL/EN", text: "Strona salonu z cennikiem, galerią i mapą z planowaniem trasy. Lighthouse mobile 100/100/100 (pomiar z 2026-10-29), dostępna z klawiatury, bez cookies.", status: "live", href: "https://lumi-wizytowka.lukaszzychal.dev/", open: "Zobacz wizytówkę" },
        { n: "02", title: "WordPress i rezerwacje", stack: "WordPress (motyw blokowy), własny plugin", text: "Klientka wybiera usługę, osobę i wolny termin, dostaje potwierdzenie i przypomnienie. Własny plugin rezerwacji zamiast gotowca. Panel salonu do przeklikania: login demo, hasło lumi-demo. Dane wracają do początku codziennie o 3:00.", status: "live", href: "https://lumi-rezerwacje.lukaszzychal.dev/", open: "Zobacz rezerwacje" },
        { n: "03", title: "Sklep z kosmetykami", stack: "WooCommerce, własna wtyczka, Stripe w trybie testowym", text: "Kosmetyki polecane przy fotelu, z kartą od fryzjerki, zestawami, paczkomatami i kartą podarunkową na usługi. Płatność kartą lub BLIKIEM tylko w trybie testowym (karta 4242 4242 4242 4242, BLIK 123456). Dane wracają do początku codziennie o 3:00.", status: "live", href: "https://lumi-sklep.lukaszzychal.dev/sklep/", open: "Zobacz sklep" },
        { n: "04", title: "Lojalność i aplikacja na telefon", stack: "Vue, TypeScript, PWA", text: "Program punktowy i aplikacja instalowana z przeglądarki: historia wizyt, przypomnienia, szybka rezerwacja.", status: "planned" },
        { n: "05", title: "SaaS dla sieci salonów", stack: "Laravel, Vue, wiele firm w jednym systemie", text: "Jedna platforma dla wielu salonów: role, kalendarze, raporty. Testy, CI/CD i decyzje architektury opisane w ADR.", status: "planned" },
      ]
    : [
        { n: "01", title: "Brochure site", stack: "Astro, Tailwind, PL/EN", text: "The salon's site with prices, gallery and a map with route planning. Lighthouse mobile 100/100/100 (measured 2026-10-29), keyboard accessible, no cookies.", status: "live", href: "https://lumi-wizytowka.lukaszzychal.dev/", open: "View the brochure site" },
        { n: "02", title: "WordPress and bookings", stack: "WordPress (block theme), custom plugin", text: "A client picks a service, a stylist and a free slot, then gets a confirmation and a reminder. A custom booking plugin instead of an off-the-shelf one. Try the salon panel: login demo, password lumi-demo. The data resets daily at 3:00. The site is in Polish.", status: "live", href: "https://lumi-rezerwacje.lukaszzychal.dev/", open: "View the booking site" },
        { n: "03", title: "Cosmetics shop", stack: "WooCommerce, custom plugin, Stripe in test mode", text: "The cosmetics the salon recommends at the chair, with the stylist's note, sets, parcel lockers and a gift card for services. Card or BLIK payments in test mode only (card 4242 4242 4242 4242, BLIK 123456). The data resets daily at 3:00. The site is in Polish.", status: "live", href: "https://lumi-sklep.lukaszzychal.dev/sklep/", open: "View the shop" },
        { n: "04", title: "Loyalty and a phone app", stack: "Vue, TypeScript, PWA", text: "A points programme and an app installed from the browser: visit history, reminders, quick booking.", status: "planned" },
        { n: "05", title: "SaaS for salon chains", stack: "Laravel, Vue, many companies in one system", text: "One platform for many salons: roles, calendars, reports. Tests, CI/CD and architecture decisions recorded as ADRs.", status: "planned" },
      ];

const pl = {
  htmlLang: "pl",
  title: "Studio Lumi: od wizytówki do SaaS (demo)",
  description: "Jedna fikcyjna firma, pięć etapów: od wizytówki po system SaaS. Projekt demonstracyjny Łukasza Zychala, dane są przykładowe.",
  banner: "Demo: fikcyjna firma, nie realizacja dla klienta",
  skip: "Przejdź do treści",
  eyebrow: "Studio Lumi",
  h1: ["Od wizytówki", "do SaaS"],
  lead: "Jeden fikcyjny salon fryzjerski rośnie z etapu na etap. Za każdym razem inna technologia, ten sam cel: strona, która działa i da się ją utrzymać.",
  stagesTitle: "Pięć etapów",
  stagesLead: "Trzy pierwsze etapy są gotowe i można je obejrzeć. Pozostałe są w planie, więc bez linków.",
  live: "Gotowe",
  planned: "W planie",
  stages: stages("pl"),
  aboutTitle: "Co to jest",
  about: [
    "Studio Lumi to wymyślona firma, a te strony to projekty demonstracyjne. Adres, telefon i ceny są przykładowe.",
    "Prawdziwe zrealizowane prace znajdziesz na stronie autora, w sekcji „Projekty”.",
  ],
  authorLink: "Strona autora: lukaszzychal.dev",
  footer: "Strona nie zbiera danych i nie używa cookies. Indeksowanie wyłączone.",
  langNames: { pl: "polski", en: "English" } as Record<Lang, string>,
  langSwitch: "Wybór języka",
  stagesNav: "Etapy projektu",
  notFound: { title: "Nie ma takiej strony", text: "Wróć do strony głównej projektu Lumi.", back: "Strona główna" },
};
const en: typeof pl = {
  htmlLang: "en",
  title: "Studio Lumi: from a brochure site to SaaS (demo)",
  description: "One fictional company, five stages: from a brochure site to a SaaS system. A demo project by Łukasz Zychal; the data is sample data.",
  banner: "Demo: fictional company, not client work",
  skip: "Skip to content",
  eyebrow: "Studio Lumi",
  h1: ["From a brochure site", "to SaaS"],
  lead: "One fictional hair salon grows from stage to stage. A different technology each time, the same goal: a site that works and can be maintained.",
  stagesTitle: "Five stages",
  stagesLead: "The first three stages are done and can be viewed. The others are planned, so no links yet.",
  live: "Live",
  planned: "Planned",
  stages: stages("en"),
  aboutTitle: "What this is",
  about: [
    "Studio Lumi is an invented company and these sites are demo projects. The address, phone and prices are sample data.",
    "My real, delivered work is on the author's site, in the “Projects” section.",
  ],
  authorLink: "Author's site: lukaszzychal.dev",
  footer: "This site collects no data and uses no cookies. Indexing is disabled.",
  langNames: { pl: "polski", en: "English" },
  langSwitch: "Language",
  stagesNav: "Project stages",
  notFound: { title: "Page not found", text: "Go back to the Lumi project home page.", back: "Home" },
};
export const dict = { pl, en };
