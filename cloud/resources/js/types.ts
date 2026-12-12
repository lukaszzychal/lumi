export type Role = 'owner' | 'manager' | 'stylist' | 'reception';

export interface AuthProps {
    user: { id: number; name: string; role: Role; roleLabel: string; salon: string | null };
    tenant: { name: string; plan: string };
    unreadNotifications: number;
}

export interface NavItem {
    label: string;
    href: string;
}

export interface SharedProps {
    appName: string;
    demo: boolean;
    auth: AuthProps | null;
    nav: NavItem[];
    flash: { success: string | null; error: string | null };
    /** Booking rules the server owns: today's date in the salon's time zone and the grid in minutes. */
    calendar: { today: string; gridMinutes: number };
    [key: string]: unknown;
}

export interface Option {
    id: number;
    name: string;
}

export interface Visit {
    id: number;
    stylistId: number;
    stylist: string | null;
    client: string;
    service: string;
    start: string;
    end: string;
    date: string;
    minutes: number;
    status: 'booked' | 'completed' | 'cancelled' | 'no_show';
    statusLabel: string;
    price: string;
}

export interface Paginated<T> {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
    total: number;
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: SharedProps;
    }
}

/** Delete-or-archive action of a row (App\Http\Removal). */
export interface Removal { url: string; label: string; confirm: string; note: string | null; blocked: string | null }
