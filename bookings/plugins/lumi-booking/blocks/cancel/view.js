import { store } from '@wordpress/interactivity';

const ZONE = 'Europe/Warsaw';
const fmt = (iso) =>
	new Intl.DateTimeFormat('pl-PL', { timeZone: ZONE, weekday: 'long', day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' })
		.format(new Date(iso)).replace(/,? (\d{2}:\d{2})$/, ', $1');

const { state } = store('lumi/cancel', {
	state: {
		loading: true,
		busy: false,
		error: '',
		status: '',
		token: '',
		booking: { service: '', staff: '', start: '', status: '', can_cancel: false },
		done: false,
		get showDetails() { return !state.loading && !!state.booking.start; },
		get term() { return state.booking.start ? fmt(state.booking.start) : ''; },
		get canCancel() { return !state.done && state.booking.status === 'confirmed' && state.booking.can_cancel; },
		get tooLate() { return !state.done && state.booking.status === 'confirmed' && !state.booking.can_cancel; },
		get heading() {
			if (state.done || state.booking.status === 'cancelled') return 'Wizyta odwołana';
			return 'Odwołać tę wizytę?';
		},
	},
	actions: {
		async cancel() {
			state.busy = true;
			state.error = '';
			try {
				const res = await fetch(`${state.rest}/bookings/${state.token}/cancel`, { method: 'POST', headers: { 'X-WP-Nonce': state.nonce } });
				const data = await res.json().catch(() => ({}));
				if (!res.ok) { state.error = data.message || 'Nie udało się odwołać wizyty.'; return; }
				state.done = true;
				state.booking = { ...state.booking, status: 'cancelled' };
				state.status = 'Wizyta została odwołana.';
			} catch (e) {
				state.error = 'Brak połączenia. Spróbuj ponownie.';
			} finally {
				state.busy = false;
			}
		},
	},
	callbacks: {
		async init() {
			const token = new URLSearchParams(window.location.search).get('token') || '';
			state.token = token;
			if (!/^[0-9a-f]{32}$/.test(token)) {
				state.loading = false;
				state.error = 'Ten link do odwołania jest nieprawidłowy. Użyj linku z maila potwierdzającego.';
				return;
			}
			try {
				const res = await fetch(`${state.rest}/bookings/${token}`, { headers: { Accept: 'application/json' } });
				const data = await res.json().catch(() => ({}));
				if (!res.ok) { state.error = res.status === 404 ? 'Nie znaleziono wizyty. Link mógł wygasnąć.' : (data.message || 'Nie udało się pobrać wizyty.'); }
				else { state.booking = data; }
			} catch (e) {
				state.error = 'Brak połączenia. Odśwież stronę.';
			} finally {
				state.loading = false;
			}
		},
	},
});
