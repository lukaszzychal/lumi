// Shapes of the lumi-client/v1 API (app/plugins/lumi-client/src/Wp/Rest.php).

export interface Account { email: string, is_owner: boolean }
export interface AppConfig { demo: boolean, vapid_public_key: string | null, booking_url: string }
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
  rebook_url: string
  calendar?: { google: string, outlook: string, ics: string }
}

export interface Reward { id: string, name: string, cost: number, note: string, available: boolean }
export interface PointsEntry { type: 'earn' | 'redeem', points: number, at: string, label: string, expired: boolean, code: string | null }
export interface PointsView {
  balance: number
  next_expiry: { points: number, at: string } | null
  next_goal: { name: string, cost: number, missing: number } | null
  rewards: Reward[]
  entries: PointsEntry[]
}

export interface NotificationSettings { reminders: boolean, points: boolean, devices: number, push_ready: boolean }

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
