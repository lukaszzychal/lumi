// Shapes of the lumi-client/v1 API (app/plugins/lumi-client/src/Wp/Rest.php).

export interface Account { email: string, is_owner: boolean }
export interface AppConfig { demo: boolean, vapid_public_key: string | null, staff_panel_url: string }
export interface DemoMail { subject: string, text: string }

export type VisitState = 'upcoming' | 'in_progress' | 'completed' | 'cancelled'
export interface Visit {
  id: number
  service: string
  staff: string
  start: string
  end: string
  state: VisitState
  price: string
  points: number
  can_cancel: boolean
  service_id: number
  staff_id: number
  calendar?: { google: string, outlook: string, ics: string }
}

export interface Reward { id: string, name: string, cost: number, note: string, available: boolean }
export interface PointsEntry { id: number, type: 'earn' | 'redeem', points: number, at: string, label: string, expired: boolean, code: string | null }
export interface PointsView {
  balance: number
  next_expiry: { points: number, at: string } | null
  next_goal: { name: string, cost: number, missing: number } | null
  rewards: Reward[]
  entries: PointsEntry[]
}

export interface NotificationSettings { reminders: boolean, devices: number, push_ready: boolean }

export interface OwnerStats {
  from: string
  to: string
  weeks: Array<{ week: string, visits: number }>
  visits: number
  revenue: number
  returning_rate: number | null
  cancellation_rate: number | null
  top_services: Array<{ service: string, visits: number }>
  hours: Array<{ hour: number, visits: number }>
}

export interface BookingService { id: number, name: string, duration: number, price: string, group: string }
export interface BookingProfile { name: string, phone: string, email: string }
export interface BookingStaff { id: number, name: string, role: string }
export interface FreeStart { start: string, local: string, staff: number[] }
export interface BookingDay { date: string, starts: FreeStart[] }
export interface BookingWeekView { week: number, last_week: number, days: BookingDay[] }
