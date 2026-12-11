import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

/** Today (salon time zone) and the booking grid, both decided by the server and shared with every page. */
export function useCalendarRules() {
    const page = usePage();
    return {
        today: computed(() => page.props.calendar.today),
        gridMinutes: computed(() => page.props.calendar.gridMinutes),
    };
}
