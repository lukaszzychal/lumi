import type { BookingRow, Overview } from "../types";

const DAYS_SHORT = ["Nd", "Pn", "Wt", "Śr", "Czw", "Pt", "Sob"];
const MONTHS_GEN = ["stycznia", "lutego", "marca", "kwietnia", "maja", "czerwca", "lipca", "sierpnia", "września", "października", "listopada", "grudnia"];
const DAYS_LONG = ["niedziela", "poniedziałek", "wtorek", "środa", "czwartek", "piątek", "sobota"];

/** Data YYYY-MM-DD jako lokalna (bez przesunięć strefy). */
function parts(date: string): [number, number, number] {
  const [y, m, d] = date.split("-").map(Number);
  return [y, m, d];
}

export function addDays(date: string, n: number): string {
  const [y, m, d] = parts(date);
  const t = new Date(Date.UTC(y, m - 1, d + n));
  return t.toISOString().slice(0, 10);
}

/** Poniedziałek tygodnia, w którym leży data. */
export function mondayOf(date: string): string {
  const [y, m, d] = parts(date);
  const dow = new Date(Date.UTC(y, m - 1, d)).getUTCDay(); // 0 = nd
  return addDays(date, dow === 0 ? -6 : 1 - dow);
}

export function todayWarsaw(now: Date = new Date()): string {
  return new Intl.DateTimeFormat("sv-SE", { timeZone: "Europe/Warsaw" }).format(now);
}

export function dayShort(date: string): string {
  const [y, m, d] = parts(date);
  return `${DAYS_SHORT[new Date(Date.UTC(y, m - 1, d)).getUTCDay()]} ${d}`;
}

export function dayLong(date: string): string {
  const [y, m, d] = parts(date);
  return `${DAYS_LONG[new Date(Date.UTC(y, m - 1, d)).getUTCDay()]}, ${d} ${MONTHS_GEN[m - 1]}`;
}

/** „2–8 listopada” albo „28 października – 3 listopada”. */
export function weekRange(days: string[]): string {
  const [, m1, d1] = parts(days[0]);
  const [, m2, d2] = parts(days[days.length - 1]);
  return m1 === m2 ? `${d1}–${d2} ${MONTHS_GEN[m2 - 1]}` : `${d1} ${MONTHS_GEN[m1 - 1]} – ${d2} ${MONTHS_GEN[m2 - 1]}`;
}

export function pluralVisits(n: number): string {
  if (n === 1) return "wizyta";
  const last = n % 10;
  const tens = n % 100;
  return last >= 2 && last <= 4 && !(tens >= 12 && tens <= 14) ? "wizyty" : "wizyt";
}

export function pluralPeople(n: number): string {
  if (n === 1) return "osoba";
  const last = n % 10;
  const tens = n % 100;
  return last >= 2 && last <= 4 && !(tens >= 12 && tens <= 14) ? "osoby" : "osób";
}

/** „2026-11-28 14:05” -> „28 listopada, 14:05”. */
export function dateTimeLabel(value: string): string {
  const [date, time] = value.split(" ");
  const [, m, d] = parts(date);
  return `${d} ${MONTHS_GEN[m - 1]}, ${time}`;
}

export function bookingsOn(overview: Overview, date: string): BookingRow[] {
  return overview.bookings
    .filter((b) => b.date === date)
    .sort((a, b) => (a.start === b.start ? a.id - b.id : a.start < b.start ? -1 : 1));
}

export interface DaySummary {
  count: number;
  people: number;
  first: string | null;
}

export function summarize(bookings: BookingRow[]): DaySummary {
  return { count: bookings.length, people: new Set(bookings.map((b) => b.staffId)).size, first: bookings[0]?.start ?? null };
}

export interface WeekCell {
  date: string;
  count: number;
  bookedMinutes: number;
  workMinutes: number;
  /** 0..1; null, gdy dzień wolny. */
  load: number | null;
  off: boolean;
}

export interface WeekRow {
  staffId: number;
  name: string;
  cells: WeekCell[];
}

export function weekGrid(overview: Overview): WeekRow[] {
  return overview.staff.map((s) => ({
    staffId: s.id,
    name: s.name,
    cells: overview.days.map((date) => {
      const mine = overview.bookings.filter((b) => b.staffId === s.id && b.date === date);
      const bookedMinutes = mine.reduce((sum, b) => sum + b.minutes, 0);
      const workMinutes = s.workMinutes[date] ?? 0;
      const off = workMinutes === 0;
      return { date, count: mine.length, bookedMinutes, workMinutes, off, load: off ? null : Math.min(1, bookedMinutes / workMinutes) };
    }),
  }));
}

export function toMinutes(time: string): number {
  const [h, m] = time.split(":").map(Number);
  return h * 60 + m;
}

export interface TimelineItem {
  booking: BookingRow;
  /** Minuty od początku osi czasu. */
  top: number;
  height: number;
}

export interface TimelineColumn {
  staffId: number;
  name: string;
  off: boolean;
  items: TimelineItem[];
}

export interface Timeline {
  startHour: number;
  endHour: number;
  hours: number[];
  count: number;
  columns: TimelineColumn[];
}

/** Dzień wg osób: oś godzin (domyślnie 9–19, rozszerzana, gdy wizyta wychodzi poza) i kolumny osób. */
export function dayTimeline(overview: Overview, date: string): Timeline {
  const list = bookingsOn(overview, date);
  const starts = list.map((b) => toMinutes(b.start));
  const ends = list.map((b) => toMinutes(b.end));
  const startHour = Math.min(9, ...starts.map((m) => Math.floor(m / 60)));
  const endHour = Math.max(19, ...ends.map((m) => Math.ceil(m / 60)));
  const origin = startHour * 60;
  return {
    startHour,
    endHour,
    hours: Array.from({ length: endHour - startHour }, (_, i) => startHour + i),
    count: list.length,
    columns: overview.staff.map((s) => ({
      staffId: s.id,
      name: s.name,
      off: (s.workMinutes[date] ?? 0) === 0,
      items: list
        .filter((b) => b.staffId === s.id)
        .map((b) => ({ booking: b, top: toMinutes(b.start) - origin, height: Math.max(20, toMinutes(b.end) - toMinutes(b.start)) })),
    })),
  };
}
