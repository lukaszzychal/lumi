// Dane fikcyjnego salonu (demo). Żadnych prawdziwych firm, adresów ani opinii.
export type Lang = "pl" | "en";
export const langs: Lang[] = ["pl", "en"];
export const allowIndexing = process.env.ALLOW_INDEXING === "true";
export const siteUrl = process.env.SITE_URL ?? "https://lumi.example.dev";

export const salon = {
  name: "Studio Lumi",
  phone: "+48 000 000 000",
  phoneHref: "tel:+48000000000",
  whatsappHref: "https://wa.me/48000000000",
  email: "kontakt@studiolumi.example",
  // Przykładowy punkt w centrum Warszawy (demo). Adres „Przykładowa 12” jest fikcyjny, więc współrzędne też są tylko poglądowe.
  geo: { lat: 52.2319, lon: 21.0067, sample: true },
  address: { street: "ul. Przykładowa 12", postalCode: "00-000", city: "Warszawa", country: "PL" },
  // Godziny ujednolicone (w wariancie Stitcha pasek, kontakt i stopka miały różne wartości).
  hours: [
    { days: ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday"], opens: "09:00", closes: "19:00" },
    { days: ["Saturday"], opens: "09:00", closes: "15:00" },
  ],
} as const;

/** Ścieżki stron per język (PL bez prefiksu, EN pod /en/). */
export const paths = {
  home: { pl: "/", en: "/en/" },
  privacy: { pl: "/polityka-prywatnosci/", en: "/en/privacy-policy/" },
} as const;
export type PageKey = keyof typeof paths;

/** Hub projektu Lumi (wszystkie etapy „od wizytówki do SaaS”). */
export const hubUrl: Record<Lang, string> = { pl: "https://lumi.lukaszzychal.dev/", en: "https://lumi.lukaszzychal.dev/en/" };

// Dane strukturalne (JSON-LD) przygotowane i emitowane tylko przy ALLOW_INDEXING=true.
// Bez AggregateRating/Review: opinie są fikcyjne.
export function salonJsonLd(lang: Lang) {
  const g = salon.geo as { lat: number; lon: number; sample: boolean };
  return {
    "@context": "https://schema.org",
    "@type": "HairSalon",
    name: salon.name,
    url: new URL(paths.home[lang], siteUrl).toString(),
    inLanguage: lang === "pl" ? "pl-PL" : "en",
    telephone: salon.phone,
    address: {
      "@type": "PostalAddress",
      streetAddress: salon.address.street,
      postalCode: salon.address.postalCode,
      addressLocality: salon.address.city,
      addressCountry: salon.address.country,
    },
    openingHoursSpecification: salon.hours.map((h) => ({
      "@type": "OpeningHoursSpecification",
      dayOfWeek: [...h.days],
      opens: h.opens,
      closes: h.closes,
    })),
    areaServed: salon.address.city,
    // geo tylko dla prawdziwego salonu: nie publikujemy fikcyjnego adresu z prawdziwymi współrzędnymi
    ...(g.sample ? {} : { geo: { "@type": "GeoCoordinates", latitude: g.lat, longitude: g.lon } }),
  };
}
