/** Odpowiedź GET lumi/v1/admin/overview (patrz AdminRest.php). */
export interface StaffInfo {
  id: number;
  name: string;
  /** Minuty pracy w danym dniu (klucz: data YYYY-MM-DD); 0 = dzień wolny lub urlop. */
  workMinutes: Record<string, number>;
}

export interface BookingRow {
  id: number;
  staffId: number;
  staff: string;
  service: string;
  customer: string;
  phone: string;
  /** Link to call; null when the number is masked or invented. */
  phoneHref: string | null;
  email: string;
  /** null: hidden from the public demo account. */
  notes: string | null;
  price: string;
  /** Warsaw time, YYYY-MM-DD HH:MM. */
  bookedAt: string;
  remindedAt: string | null;
  date: string;
  start: string;
  end: string;
  minutes: number;
  status: string;
}

export interface Overview {
  from: string;
  days: string[];
  staff: StaffInfo[];
  bookings: BookingRow[];
}

export interface PanelConfig {
  rest: string;
  nonce: string;
  fonts: string;
}
