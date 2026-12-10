import { store, getContext, getElement } from '@wordpress/interactivity';

const MONTH_NAMES = ['stycznia', 'lutego', 'marca', 'kwietnia', 'maja', 'czerwca', 'lipca', 'sierpnia', 'września', 'października', 'listopada', 'grudnia'];
/** „24–30 listopada” albo „28 listopada – 4 grudnia” z dat pierwszego i ostatniego dnia tygodnia (RRRR-MM-DD). */
function weekRangeLabel(first, last) {
	const [, m1, d1] = first.split('-').map(Number);
	const [, m2, d2] = last.split('-').map(Number);
	return m1 === m2 ? `${d1}–${d2} ${MONTH_NAMES[m2 - 1]}` : `${d1} ${MONTH_NAMES[m1 - 1]} – ${d2} ${MONTH_NAMES[m2 - 1]}`;
}

const ZONE = 'Europe/Warsaw';
const STEP_LABELS = ['usługa', 'osoba', 'termin', 'dane', 'gotowe'];
const MAX_WEEKS = 8;
const PARTS = [
	{ name: 'Rano', range: '9–12', from: 0, to: 12 },
	{ name: 'Południe', range: '12–16', from: 12, to: 16 },
	{ name: 'Wieczór', range: '16–19', from: 16, to: 24 },
];

const pad = (n) => String(n).padStart(2, '0');
const todayIso = () => new Intl.DateTimeFormat('en-CA', { timeZone: ZONE }).format(new Date());
const addDays = (iso, n) => {
	const [y, m, d] = iso.split('-').map(Number);
	return new Date(Date.UTC(y, m - 1, d + n)).toISOString().slice(0, 10);
};
const civil = (iso) => {
	const [y, m, d] = iso.split('-').map(Number);
	return new Date(Date.UTC(y, m - 1, d));
};
const dow = (iso) => new Intl.DateTimeFormat('pl-PL', { timeZone: 'UTC', weekday: 'short' }).format(civil(iso)).replace('.', '');
const dayNum = (iso) => String(Number(iso.slice(8)));
const formatTerm = (startIso) =>
	new Intl.DateTimeFormat('pl-PL', { timeZone: ZONE, weekday: 'short', day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' })
		.format(new Date(startIso))
		.replace(/,? (\d{2}:\d{2})$/, ', $1');
const duration = (m) => (m >= 120 && m % 30 === 0 ? `${String(m / 60).replace('.', ',')} godz.` : `${m} min`);
const plural = (n) => (n === 1 ? '1 wolna' : n % 10 >= 2 && n % 10 <= 4 && !(n % 100 >= 12 && n % 100 <= 14) ? `${n} wolne` : `${n} wolnych`);

const EMPTY_ERRORS = () => ({ name: '', phone: '', email: '', consent: '' });
const EMPTY_FORM = () => ({ name: '', phone: '', email: '', notes: '', consent: false, website: '' });

const { state, actions } = store('lumi/booking', {
	state: {
		step: 1,
		serviceId: 0,
		staffChoice: null, // id osoby albo 'any'
		staffOptions: [],
		weekOffset: 0,
		date: '',
		days: [],
		parts: [],
		selected: null,
		loading: false,
		busy: false,
		message: '',
		status: '',
		fieldErrors: EMPTY_ERRORS(),
		form: EMPTY_FORM(),
		extras: {}, // fields added by other plugins (name => value)
		extraErrors: {},
		result: null,
		mails: [],
		mailIndex: 0,
		mailError: '',
		cache: {},

		get serviceGroups() {
			const map = new Map();
			for (const s of state.services) {
				const g = s.group || 'Inne';
				if (!map.has(g)) map.set(g, []);
				map.get(g).push({ id: s.id, name: s.name, time: duration(s.duration), price: s.price, ariaLabel: `${s.name}, ${s.price}, ${duration(s.duration)}` });
			}
			return [...map].map(([name, items]) => ({ name, items }));
		},
		get service() {
			return state.services.find((s) => s.id === state.serviceId) || null;
		},
		get isStep1() { return state.step === 1; },
		get isStep2() { return state.step === 2; },
		get isStep3() { return state.step === 3; },
		get isStep4() { return state.step === 4; },
		get isStep5() { return state.step === 5; },
		get progressWidth() { return `${state.step * 20}%`; },
		get stepLabel() { return `Krok ${state.step} z 5: ${STEP_LABELS[state.step - 1]}`; },
		get isSvcChecked() { return getContext().svc.id === state.serviceId; },
		get isPersonChecked() { return state.staffChoice !== null && String(getContext().person.id) === String(state.staffChoice); },
		get isDaySelected() { return getContext().day.date === state.date; },
		get isSlotSelected() { return !!state.selected && getContext().slot.start === state.selected.start; },
		get weekLabel() { return state.days.length ? weekRangeLabel(state.days[0].date, state.days[state.days.length - 1].date) : ''; },
		get staffLead() { return state.service ? `${state.service.name}: wybierz osobę. Po wyborze od razu przejdziesz do wyboru terminu.` : ''; },
		get termLead() {
			const who = state.staffChoice === 'any' ? 'Pokazujemy wolne godziny wszystkich osób.' : `Pokazujemy tylko wolne godziny: ${state.staffName}.`;
			return `${who} Wizyta trwa ${state.service ? duration(state.service.duration) : ''}.`;
		},
		get staffName() {
			if (state.staffChoice === 'any') return 'dowolna osoba';
			const p = state.staffOptions.find((o) => String(o.id) === String(state.staffChoice));
			return p ? p.name : '';
		},
		get noPrevWeek() { return state.weekOffset <= 0; },
		get noNextWeek() { return state.weekOffset >= MAX_WEEKS - 1; },
		get noSlotsThisDay() { return state.step === 3 && !state.loading && !!state.date && state.parts.every((p) => p.slots.length === 0); },
		get partEmpty() { return getContext().part.slots.length === 0; },
		get hideArc0() { return getContext().part.idx !== 0; },
		get hideArc1() { return getContext().part.idx !== 1; },
		get hideArc2() { return getContext().part.idx !== 2; },
		get hasSlot() { return !!state.selected; },
		get showBar() { return state.step === 3; },
		get summaryTerm() { return state.selected ? formatTerm(state.selected.start) : 'nie wybrano'; },
		get extraError() { return state.extraErrors[getContext().extra] || ''; },
		get extraInvalid() { return !!state.extraErrors[getContext().extra]; },
		get notes() { return (state.result && state.result.notes) || []; },
		get hasNotes() { return state.notes.length > 0; },
		get invalidName() { return !!state.fieldErrors.name; },
		get invalidPhone() { return !!state.fieldErrors.phone; },
		get invalidEmail() { return !!state.fieldErrors.email; },
		get invalidConsent() { return !!state.fieldErrors.consent; },
		get cancelUrl() { return state.result ? state.result.cancel_url : '#'; },
		get calendarUrl() { return state.result ? state.result.calendar_url : '#'; },
		get googleUrl() { return state.result ? state.result.calendar_links.google : '#'; },
		get outlookUrl() { return state.result ? state.result.calendar_links.outlook : '#'; },
		get office365Url() { return state.result ? state.result.calendar_links.office365 : '#'; },
		get mailReady() { return state.mails.length > 0; },
		get isMailPicked() { return getContext().mail === state.mailIndex; },
		get mailSubject() { return state.mailReady ? state.mails[state.mailIndex].subject : ''; },
		// Links open in a new tab: the frame has no scripts and cannot navigate.
		get mailHtml() { return state.mailReady ? state.mails[state.mailIndex].html.replace('<head>', '<head><base target="_blank">') : ''; },
		get mailNote() {
			if (!state.mailReady) return state.mailError ? '' : 'Ładujemy wiadomości…';
			return state.mailIndex === 0 ? 'Ta wiadomość trafiła do skrzynki testowej.' : 'Przykład: tak wyglądałaby ta wiadomość dla Twojej wizyty.';
		},
		get confirmLine() {
			return state.result ? `${state.result.service} u osoby: ${state.result.staff}.` : '';
		},
	},

	actions: {
		pickService(event) {
			const { svc } = getContext();
			state.serviceId = svc.id;
			state.selected = null;
			state.date = '';
			state.message = '';
			actions.loadStaff();
		},

		async loadStaff() {
			try {
				const data = await api(`/services/${state.serviceId}/staff`);
				const people = data.staff.map((p) => ({ id: p.id, name: p.name, role: p.role || '', initial: p.name.slice(0, 1), ariaLabel: p.name }));
				state.staffOptions = people.length > 1 ? [{ id: 'any', name: 'Dowolna osoba', role: 'Pierwszy wolny termin, bez wyboru', initial: 'D', ariaLabel: 'Dowolna osoba' }, ...people] : people;
				if (people.length === 1) {
					state.staffChoice = people[0].id;
					actions.goTo(3);
					await actions.loadWeek(true);
				} else {
					state.staffChoice = null;
					actions.goTo(2);
				}
			} catch (e) {
				state.message = e.message;
			}
		},

		async pickStaff() {
			const { person } = getContext();
			state.staffChoice = person.id;
			state.selected = null;
			state.date = '';
			actions.goTo(3);
			await actions.loadWeek(true);
		},

		async loadWeek(pickFirst, keepMessage = false) {
			state.loading = true;
			if (!keepMessage) state.message = ''; // po kolizji terminu komunikat ma zostać widoczny
			const base = addDays(todayIso(), state.weekOffset * 7);
			const dates = [0, 1, 2, 3, 4, 5, 6].map((i) => addDays(base, i));
			state.days = dates.map((d) => ({ date: d, dow: dow(d), num: dayNum(d), count: 0, text: '…', disabled: true }));
			try {
				const staffIds = state.staffChoice === 'any' ? state.staffOptions.filter((o) => o.id !== 'any').map((o) => o.id) : [state.staffChoice];
				const results = await Promise.all(dates.map((d) => dayAvailability(d, staffIds)));
				const days = dates.map((d, i) => {
					const n = results[i].length;
					state.cache[`${state.serviceId}|${state.staffChoice}|${d}`] = results[i];
					return { date: d, dow: dow(d), num: dayNum(d), count: n, text: n ? plural(n) : 'brak wolnych', disabled: n === 0 };
				});
				state.days = days;
				const current = days.find((d) => d.date === state.date && !d.disabled);
				const first = days.find((d) => !d.disabled);
				state.date = current ? current.date : pickFirst && first ? first.date : first ? first.date : '';
				buildParts();
			} catch (e) {
				state.message = e.message;
				state.parts = [];
			} finally {
				state.loading = false;
			}
		},

		prevWeek() { if (state.weekOffset > 0) { state.weekOffset -= 1; state.selected = null; actions.loadWeek(true); } },
		nextWeek() { if (state.weekOffset < MAX_WEEKS - 1) { state.weekOffset += 1; state.selected = null; actions.loadWeek(true); } },

		pickDay() {
			const { day } = getContext();
			if (day.disabled) return;
			state.date = day.date;
			state.selected = null;
			buildParts();
		},

		pickSlot() {
			const { slot } = getContext();
			state.selected = slot;
			state.message = '';
		},

		toDetails() {
			if (!state.selected) return;
			actions.goTo(4);
		},

		back() {
			if (state.step === 4) actions.goTo(3);
			else if (state.step === 3) actions.goTo(state.staffOptions.length > 1 && state.staffOptions[0].id === 'any' ? 2 : 1);
			else if (state.step === 2) actions.goTo(1);
		},

		goTo(n) {
			state.step = n;
			state.status = `Krok ${n} z 5: ${STEP_LABELS[n - 1]}`;
			requestAnimationFrame(() => requestAnimationFrame(() => {
				const h = document.querySelector(`.lumi-booking [data-lumi-step="${n}"] h2`);
				// Gdy jest komunikat (np. termin zajęty), przewijamy do niego, żeby był widoczny; fokus zostaje na nagłówku kroku.
				const alert = state.message ? document.querySelector('.lumi-booking .lumi-note--alert') : null;
				if (h) { h.focus({ preventScroll: true }); (alert || h).scrollIntoView({ block: 'start', behavior: 'auto' }); }
			}));
		},

		setField(event) {
			const t = event.target;
			state.form[t.name] = t.type === 'checkbox' ? t.checked : t.value;
			if (state.fieldErrors[t.name]) state.fieldErrors[t.name] = '';
		},

		setExtra(event) {
			const t = event.target;
			state.extras = { ...state.extras, [t.name]: t.value };
			if (state.extraErrors[t.name]) state.extraErrors = { ...state.extraErrors, [t.name]: '' };
		},
		async submit(event) {
			event.preventDefault();
			if (state.busy) return;
			const errors = validate(state.form);
			state.fieldErrors = errors;
			const firstBad = Object.keys(errors).find((k) => errors[k]);
			if (firstBad) {
				const el = document.querySelector(`.lumi-booking [name="${firstBad}"]`);
				if (el) el.focus();
				return;
			}
			if (!state.selected) { state.message = 'Wybierz termin.'; actions.goTo(3); return; }
			const staffId = state.staffChoice === 'any' ? state.selected.staff[0] : state.staffChoice;
			state.busy = true;
			state.message = '';
			try {
				const res = await fetch(`${state.rest}/bookings`, {
					method: 'POST',
					headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': state.nonce },
					body: JSON.stringify({
						service_id: state.serviceId, staff_id: staffId, start: state.selected.start,
						name: state.form.name, phone: state.form.phone, email: state.form.email, notes: state.form.notes,
						consent: state.form.consent, website: state.form.website, extras: state.extras,
					}),
				});
				const data = await res.json().catch(() => ({}));
				if (res.status === 201) {
					state.result = data;
					actions.goTo(5);
					return;
				}
				const code = data.code || '';
				if (code === 'lumi_invalid') {
					const all = (data.data && data.data.errors) || {};
					const own = Object.keys(EMPTY_ERRORS());
					state.fieldErrors = { ...EMPTY_ERRORS(), ...Object.fromEntries(Object.entries(all).filter(([k]) => own.includes(k))) };
					state.extraErrors = Object.fromEntries(Object.entries(all).filter(([k]) => !own.includes(k)));
					if (!Object.keys(all).length) state.message = data.message || 'Popraw zaznaczone pola.';
				} else if (code === 'lumi_slot_taken' || code === 'lumi_not_available') {
					state.message = 'Ten termin przed chwilą zajęła inna osoba. Wybierz inny. Twoje dane zostały w formularzu.';
					state.selected = null;
					actions.goTo(3);
					await actions.loadWeek(false, true);
				} else {
					state.message = data.message || 'Nie udało się umówić wizyty. Spróbuj ponownie.';
				}
			} catch (e) {
				state.message = 'Brak połączenia. Sprawdź internet i spróbuj ponownie.';
			} finally {
				state.busy = false;
			}
		},

		async openMails() {
			const dialog = document.querySelector('.lumi-mails');
			dialog.showModal(); // keeps focus inside and returns it on close
			state.mailIndex = 0;
			state.mailError = '';
			if (state.mailReady) return;
			try {
				state.mails = (await api(`/bookings/${state.result.token}/mails`)).mails;
			} catch (e) {
				state.mailError = 'Nie udało się wczytać wiadomości. Spróbuj ponownie.';
			}
		},
		pickMail() { state.mailIndex = getContext().mail; },
		closeMails() { document.querySelector('.lumi-mails').close(); },
		closeMailsOnBackdrop(event) { if (event.target === event.currentTarget) event.currentTarget.close(); },

		restart() {
			state.mails = [];
			state.serviceId = 0; state.staffChoice = null; state.selected = null; state.date = ''; state.result = null;
			state.form = EMPTY_FORM(); state.fieldErrors = EMPTY_ERRORS(); state.message = ''; state.weekOffset = 0;
			state.extras = {}; state.extraErrors = {};
			actions.goTo(1);
		},
	},

	callbacks: {
		init() {
			state.status = 'Krok 1 z 5: usługa';
			preselect();
			// Zdejmujemy rezerwację wysokości (patrz style.css), gdy lista usług jest już narysowana.
			const { ref } = getElement();
			setTimeout(() => ref.classList.add("is-ready"), 0);
		},
	},
});

// Links like /rezerwacja/?usluga=12&osoba=34 ("book again" in the customer app) start at the right step.
// Unknown ids are ignored and the wizard starts from the first step.
async function preselect() {
	const params = new URLSearchParams(window.location.search);
	const serviceId = Number(params.get('usluga'));
	if (!serviceId || !state.services.some((s) => s.id === serviceId)) return;
	state.serviceId = serviceId;
	await actions.loadStaff();
	const staffId = Number(params.get('osoba'));
	if (state.step === 2 && state.staffOptions.some((o) => o.id === staffId)) {
		state.staffChoice = staffId;
		actions.goTo(3);
		await actions.loadWeek(true);
	}
}

async function api(path) {
	const res = await fetch(`${state.rest}${path}`, { headers: { Accept: 'application/json' } });
	const data = await res.json().catch(() => ({}));
	if (!res.ok) {
		const err = new Error(res.status === 501 ? 'Rezerwacja online będzie dostępna wkrótce. Zadzwoń do salonu: +48 000 000 000.' : data.message || 'Nie udało się pobrać danych.');
		err.status = res.status;
		throw err;
	}
	return data;
}

async function dayAvailability(date, staffIds) {
	const lists = await Promise.all(staffIds.map((id) => api(`/availability?service=${state.serviceId}&staff=${id}&date=${date}`).then((d) => ({ id, starts: d.starts }))));
	const map = new Map();
	for (const { id, starts } of lists) {
		for (const s of starts) {
			if (!map.has(s.start)) map.set(s.start, { start: s.start, local: s.local, staff: [] });
			map.get(s.start).staff.push(id);
		}
	}
	return [...map.values()].sort((a, b) => (a.start < b.start ? -1 : 1));
}

function buildParts() {
	const slots = state.cache[`${state.serviceId}|${state.staffChoice}|${state.date}`] || [];
	state.parts = PARTS.map((p, idx) => {
		const list = slots.filter((s) => {
			const h = Number(s.local.slice(0, 2));
			return h >= p.from && h < p.to;
		});
		return { idx, name: p.name, meta: `${p.range} · ${plural(list.length)}`, slots: list };
	});
}

function validate(f) {
	const e = EMPTY_ERRORS();
	if (f.name.trim().length < 2) e.name = 'Podaj imię (co najmniej 2 znaki).';
	const digits = f.phone.replace(/\D/g, '');
	if (!/^[0-9 +()\-]+$/.test(f.phone) || digits.length < 9 || digits.length > 15) e.phone = 'Numer jest za krótki. Wpisz 9 cyfr.';
	if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(f.email.trim())) e.email = 'Podaj poprawny adres e-mail.';
	if (!f.consent) e.consent = 'Zgoda jest wymagana do umówienia wizyty.';
	return e;
}
