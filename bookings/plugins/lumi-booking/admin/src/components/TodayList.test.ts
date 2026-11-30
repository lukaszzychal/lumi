import { describe, expect, it, vi } from "vitest";
import { mount } from "@vue/test-utils";
import TodayList from "./TodayList.vue";
import type { Overview } from "../types";

const base: Overview = {
  from: "2026-11-09", days: ["2026-11-09"], staff: [{ id: 1, name: "Jakub", workMinutes: { "2026-11-09": 600 } }],
  bookings: [{ id: 1, staffId: 1, staff: "Jakub", service: "Strzyżenie damskie", customer: "Anna K.", phone: "+48 500 000 001", phoneHref: null, email: "a@example.com", notes: "", price: "od 120 zł", bookedAt: "2026-11-01 12:00", remindedAt: null, date: "2026-11-09", start: "09:00", end: "10:00", minutes: 60, status: "confirmed" }],
};

describe("TodayList", () => {
  it("pokazuje wizytę z godziną, usługą, osobą i ceną", () => {
    const w = mount(TodayList, { props: { overview: base, date: "2026-11-09", isToday: true } });
    expect(w.text()).toContain("Wizyty na dziś");
    expect(w.text()).toContain("1 wizyta · 1 osoba · pierwsza o 09:00");
    expect(w.text()).toContain("Strzyżenie damskie");
    expect(w.text()).toContain("Jakub · 60 min · od 120 zł");
  });
  it("calls only a real number: masked and invented ones are plain text", async () => {
    const w = mount(TodayList, { props: { overview: base, date: "2026-11-09", isToday: true } });
    expect(w.find("a.lp-phone").exists()).toBe(false);
    const real = { ...base, bookings: [{ ...base.bookings[0], phoneHref: "tel:+48600100200" }] };
    await w.setProps({ overview: real });
    expect(w.get("a.lp-phone").attributes("href")).toBe("tel:+48600100200");
  });
  it("opens the details of the clicked visit", async () => {
    const onShow = vi.fn();
    const w = mount(TodayList, { props: { overview: base, date: "2026-11-09", isToday: true, onShowDetails: onShow } });
    await w.get("button[aria-label^='Szczegóły wizyty']").trigger("click");
    expect(onShow).toHaveBeenCalledExactlyOnceWith(base.bookings[0]);
  });
  it("pusty dzień ma komunikat zamiast listy", () => {
    const w = mount(TodayList, { props: { overview: { ...base, bookings: [] }, date: "2026-11-09", isToday: false } });
    expect(w.text()).toContain("Brak wizyt tego dnia.");
    expect(w.find("ol").exists()).toBe(false);
    expect(w.text()).toContain("Wizyty: poniedziałek, 9 listopada");
  });
  it("odwołanie wymaga potwierdzenia w stronie i dopiero wtedy emituje zdarzenie", async () => {
    const onCancel = vi.fn();
    const w = mount(TodayList, { props: { overview: base, date: "2026-11-09", isToday: true, onCancelBooking: onCancel } });
    await w.get("button[aria-label^='Odwołaj wizytę']").trigger("click");
    expect(onCancel).not.toHaveBeenCalled();
    expect(w.text()).toContain("Odwołać tę wizytę?");
    await w.findAll("button").find((b) => b.text() === "Nie")!.trigger("click");
    expect(w.text()).not.toContain("Odwołać tę wizytę?");
    await w.get("button[aria-label^='Odwołaj wizytę']").trigger("click");
    await w.findAll("button").find((b) => b.text() === "Tak, odwołaj")!.trigger("click");
    expect(onCancel).toHaveBeenCalledExactlyOnceWith(1);
  });
});
