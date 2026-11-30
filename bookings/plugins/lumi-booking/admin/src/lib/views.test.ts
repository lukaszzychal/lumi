import { describe, expect, it } from "vitest";
import { addDays, bookingsOn, dayLong, dayTimeline, dayShort, mondayOf, pluralVisits, summarize, toMinutes, todayWarsaw, weekGrid, weekRange } from "./views";
import type { Overview } from "../types";

const overview: Overview = {
  from: "2026-11-09",
  days: ["2026-11-09", "2026-11-10", "2026-11-11"],
  staff: [
    { id: 1, name: "Jakub", workMinutes: { "2026-11-09": 600, "2026-11-10": 600, "2026-11-11": 0 } },
    { id: 2, name: "Marta", workMinutes: { "2026-11-09": 600, "2026-11-10": 600, "2026-11-11": 600 } },
  ],
  bookings: [
    { id: 3, staffId: 2, staff: "Marta", service: "Balayage", customer: "Karolina P.", phone: "", phoneHref: null, email: "a@example.com", notes: "", price: "od 120 zł", bookedAt: "2026-11-01 12:00", remindedAt: null, date: "2026-11-09", start: "13:00", end: "16:30", minutes: 210, status: "confirmed" },
    { id: 1, staffId: 1, staff: "Jakub", service: "Strzyżenie", customer: "Anna K.", phone: "", phoneHref: null, email: "a@example.com", notes: "", price: "od 120 zł", bookedAt: "2026-11-01 12:00", remindedAt: null, date: "2026-11-09", start: "09:00", end: "10:00", minutes: 60, status: "confirmed" },
    { id: 2, staffId: 1, staff: "Jakub", service: "Strzyżenie", customer: "Piotr W.", phone: "", phoneHref: null, email: "a@example.com", notes: "", price: "od 120 zł", bookedAt: "2026-11-01 12:00", remindedAt: null, date: "2026-11-09", start: "09:00", end: "09:40", minutes: 40, status: "confirmed" },
    { id: 4, staffId: 2, staff: "Marta", service: "Koloryzacja", customer: "Magda S.", phone: "", phoneHref: null, email: "a@example.com", notes: "", price: "od 120 zł", bookedAt: "2026-11-01 12:00", remindedAt: null, date: "2026-11-10", start: "10:00", end: "22:00", minutes: 720, status: "confirmed" },
  ],
};

describe("daty", () => {
  it("dodaje dni przez granicę miesiąca i roku", () => {
    expect(addDays("2026-11-30", 1)).toBe("2026-12-01");
    expect(addDays("2026-12-31", 1)).toBe("2027-01-01");
    expect(addDays("2026-03-01", -1)).toBe("2026-02-28");
  });
  it("wyznacza poniedziałek tygodnia (także dla niedzieli)", () => {
    expect(mondayOf("2026-11-09")).toBe("2026-11-09"); // poniedziałek
    expect(mondayOf("2026-11-12")).toBe("2026-11-09");
    expect(mondayOf("2026-11-15")).toBe("2026-11-09"); // niedziela
  });
  it("dzisiaj w strefie Warszawy, nie UTC", () => {
    expect(todayWarsaw(new Date("2026-11-08T23:30:00Z"))).toBe("2026-11-09");
  });
  it("etykiety po polsku", () => {
    expect(dayShort("2026-11-09")).toBe("Pn 9");
    expect(dayLong("2026-11-12")).toBe("czwartek, 12 listopada");
    expect(weekRange(["2026-11-02", "2026-11-08"])).toBe("2–8 listopada");
    expect(weekRange(["2026-10-26", "2026-11-01"])).toBe("26 października – 1 listopada");
  });
  it("odmiana słowa wizyta", () => {
    expect([1, 2, 5, 12, 22, 25].map(pluralVisits)).toEqual(["wizyta", "wizyty", "wizyt", "wizyt", "wizyty", "wizyt"]);
  });
});

describe("widok A: lista dnia", () => {
  it("sortuje po godzinie, remis po id", () => {
    expect(bookingsOn(overview, "2026-11-09").map((b) => b.id)).toEqual([1, 2, 3]);
  });
  it("podsumowanie: liczba wizyt, osób i pierwsza godzina", () => {
    expect(summarize(bookingsOn(overview, "2026-11-09"))).toEqual({ count: 3, people: 2, first: "09:00" });
    expect(summarize([])).toEqual({ count: 0, people: 0, first: null });
  });
});

describe("widok C: siatka tygodnia", () => {
  const grid = weekGrid(overview);
  it("liczy wizyty i obłożenie", () => {
    expect(grid[0].cells[0]).toMatchObject({ count: 2, bookedMinutes: 100, workMinutes: 600, off: false });
    expect(grid[0].cells[0].load).toBeCloseTo(100 / 600);
  });
  it("dzień bez godzin pracy to „wolne”, bez obłożenia", () => {
    expect(grid[0].cells[2]).toMatchObject({ off: true, load: null, count: 0 });
  });
  it("obłożenie nie przekracza 100%", () => {
    expect(grid[1].cells[1].load).toBe(1);
  });
});

describe("widok B: dzień wg osób", () => {
  const tl = dayTimeline(overview, "2026-11-09");
  it("oś domyślnie 9–19 i kolumna na każdą osobę", () => {
    expect([tl.startHour, tl.endHour, tl.hours.length, tl.count]).toEqual([9, 19, 10, 3]);
    expect(tl.columns.map((c) => c.name)).toEqual(["Jakub", "Marta"]);
  });
  it("pozycja i wysokość w minutach od początku osi", () => {
    expect(tl.columns[0].items[0]).toMatchObject({ booking: { id: 1 }, top: 0, height: 60 });
    expect(tl.columns[1].items[0]).toMatchObject({ booking: { id: 3 }, top: 240, height: 210 });
  });
  it("oś rozszerza się, gdy wizyta wychodzi poza 9–19", () => {
    const wide = dayTimeline(overview, "2026-11-10"); // wizyta 10:00–22:00
    expect([wide.startHour, wide.endHour]).toEqual([9, 22]);
  });
  it("pusty dzień zachowuje oś i puste kolumny", () => {
    const empty = dayTimeline(overview, "2026-11-11");
    expect([empty.count, empty.startHour, empty.endHour]).toEqual([0, 9, 19]);
    expect(empty.columns.every((c) => c.items.length === 0)).toBe(true);
  });
  it("toMinutes", () => expect(toMinutes("13:30")).toBe(810));
});
