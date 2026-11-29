import { beforeEach, describe, expect, it, vi } from "vitest";
import { mount } from "@vue/test-utils";
import BookingDetails from "./BookingDetails.vue";
import type { BookingRow } from "../types";

const booking: BookingRow = { id: 7, staffId: 1, staff: "Jakub", service: "Strzyżenie", customer: "Anna K.", phone: "••• 203", phoneHref: null, email: "a•••@example.com", notes: null, price: "od 120 zł", bookedAt: "2026-11-01 12:05", remindedAt: null, date: "2026-11-09", start: "09:00", end: "10:00", minutes: 60, status: "confirmed" };
const onCancel = vi.fn();
const open = (over: Partial<BookingRow> = {}) => mount(BookingDetails, { props: { booking: { ...booking, ...over }, busy: false, onCancelBooking: onCancel } });

describe("BookingDetails", () => {
  beforeEach(() => {
    // The test DOM has no modal dialogs.
    HTMLDialogElement.prototype.showModal = vi.fn();
    HTMLDialogElement.prototype.close = vi.fn();
  });
  it("shows when, what, who, price and contact", () => {
    const text = open().text();
    for (const part of ["Anna K.", "poniedziałek, 9 listopada, 09:00–10:00", "Strzyżenie", "Jakub", "60 min", "od 120 zł", "••• 203", "a•••@example.com", "1 listopada, 12:05", "jeszcze niewysłane"]) expect(text).toContain(part);
  });
  it("tells hidden notes from missing and written ones", () => {
    expect(open().text()).toContain("ukryte na koncie demo");
    expect(open({ notes: "" }).text()).toContain("brak");
    expect(open({ notes: "Proszę o <b>kawę</b>" }).text()).toContain("Proszę o <b>kawę</b>");
  });
  it("opens as a modal and cancels only after confirmation", async () => {
    const w = open();
    expect(HTMLDialogElement.prototype.showModal).toHaveBeenCalledOnce();
    await w.get("button[aria-label^='Odwołaj wizytę']").trigger("click");
    expect(onCancel).not.toHaveBeenCalled();
    await w.findAll("button").find((b) => b.text() === "Tak, odwołaj")!.trigger("click");
    expect(onCancel).toHaveBeenCalledExactlyOnceWith(7);
  });
});
