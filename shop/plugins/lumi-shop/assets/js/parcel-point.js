/**
 * Parcel locker picker and the free delivery hint in the WooCommerce checkout block (ADR 0005). No build step: wp.element without JSX.
 * Shown only when "Paczkomat InPost" is the chosen delivery. The code goes to the order through Store API
 * extension data and is checked again on the server; the search runs through the shop's own endpoint.
 */
(function () {
	const { createElement: el, useState, useEffect, useRef } = window.wp.element;
	const { useSelect, dispatch } = window.wp.data;
	const { registerPlugin } = window.wp.plugins;
	const { ExperimentalOrderShippingPackages, ExperimentalOrderMeta } = window.wc.blocksCheckout;
	const config = window.lumiParcel;
	const ERROR_ID = 'lumi-parcel-point';

	function chosenMethod(select) {
		const packages = select('wc/store/cart').getShippingRates() || [];
		const rate = packages.flatMap((p) => p.shipping_rates || []).find((r) => r.selected);
		return rate ? rate.method_id : null;
	}

	function setPoint(code) {
		dispatch('wc/store/checkout').setExtensionData(config.namespace, { parcel_point: code });
		const validation = dispatch('wc/store/validation');
		if (code) {
			validation.clearValidationError(ERROR_ID);
		} else {
			validation.setValidationErrors({ [ERROR_ID]: { message: 'Wybierz paczkomat, do którego mamy wysłać paczkę.', hidden: true } });
		}
	}

	function distance(m) {
		if (m === null || m === undefined) return '';
		return m < 1000 ? `${m} m` : `${(m / 1000).toFixed(1).replace('.', ',')} km`;
	}

	function Picker() {
		const [query, setQuery] = useState('');
		const [points, setPoints] = useState([]);
		const [chosen, setChosen] = useState(null);
		const [status, setStatus] = useState('');
		const [busy, setBusy] = useState(false);
		const [fallback, setFallback] = useState(false);
		const error = useSelect((select) => select('wc/store/validation').getValidationError(ERROR_ID));
		const input = useRef(null);

		useEffect(() => {
			setPoint(null);
			return () => {
				dispatch('wc/store/checkout').setExtensionData(config.namespace, { parcel_point: null });
				dispatch('wc/store/validation').clearValidationError(ERROR_ID);
			};
		}, []);

		async function search(event) {
			event.preventDefault();
			setBusy(true);
			setStatus('Szukam paczkomatów…');
			try {
				const res = await fetch(`${config.endpoint}?q=${encodeURIComponent(query.trim())}`, { headers: { Accept: 'application/json' } });
				const data = await res.json();
				if (!res.ok) {
					setPoints([]);
					setStatus(data.message || 'Nie udało się wyszukać paczkomatów.');
					return;
				}
				setPoints(data.points);
				setFallback(Boolean(data.fallback));
				setStatus(data.points.length ? `Znaleziono paczkomatów: ${data.points.length}.` : 'Brak paczkomatów w pobliżu. Spróbuj innego kodu pocztowego.');
			} catch (e) {
				setStatus('Nie udało się połączyć. Spróbuj ponownie.');
			} finally {
				setBusy(false);
			}
		}

		function choose(point) {
			setChosen(point);
			setPoint(point.code);
		}

		return el('fieldset', { className: 'lumi-parcel' },
			el('legend', null, 'Paczkomat'),
			el('div', { className: 'lumi-parcel__search', role: 'search' },
				el('label', { htmlFor: 'lumi-parcel-q' }, 'Kod pocztowy albo numer paczkomatu'),
				el('div', { className: 'lumi-parcel__row' },
					el('input', {
						id: 'lumi-parcel-q', ref: input, type: 'text', value: query, autoComplete: 'postal-code', inputMode: 'text',
						maxLength: 20, 'aria-describedby': 'lumi-parcel-status',
						onChange: (e) => setQuery(e.target.value),
						onKeyDown: (e) => { if (e.key === 'Enter') search(e); },
					}),
					el('button', { type: 'button', className: 'wc-block-components-button wp-element-button lumi-parcel__go', onClick: search, disabled: busy || !query.trim() }, 'Szukaj')
				)
			),
			el('p', { id: 'lumi-parcel-status', className: 'lumi-parcel__status', role: 'status' }, status),
			fallback ? el('p', { className: 'lumi-parcel__note' }, 'Wyszukiwarka przewoźnika nie odpowiada, pokazujemy listę zapasową.') : null,
			points.length ? el('ul', { className: 'lumi-parcel__list' }, points.map((p) =>
				el('li', { key: p.code },
					el('label', { className: 'lumi-parcel__option' },
						el('input', { type: 'radio', name: 'lumi-parcel-point', value: p.code, checked: chosen ? chosen.code === p.code : false, onChange: () => choose(p) }),
						el('span', null,
							el('b', null, p.code),
							el('small', null, [p.address, p.hint, p.hours].filter(Boolean).join(' · '))
						),
						p.distance !== null ? el('em', null, distance(p.distance)) : null
					)
				)
			)) : null,
			chosen ? el('p', { className: 'lumi-parcel__chosen' }, `Wybrany paczkomat: ${chosen.code}, ${chosen.address}`) : null,
			error && !error.hidden ? el('p', { className: 'lumi-parcel__error', role: 'alert' }, error.message) : null
		);
	}

	function ParcelSlot() {
		const method = useSelect(chosenMethod);
		if (method !== config.method) return null;
		return el(ExperimentalOrderShippingPackages, null, el(Picker));
	}

	/** "X zł do darmowej dostawy" under the totals; the threshold comes from the PHP domain module. */
	function FreeDeliveryHint() {
		const totals = useSelect((select) => select('wc/store/cart').getCartTotals());
		if (!totals || !config.freeFrom) return null;
		const unit = Math.pow(10, totals.currency_minor_unit || 2);
		// Set discounts are negative fees, so they lower the goods value like coupons do.
		const goods = (Number(totals.total_items) + Number(totals.total_items_tax || 0) - Number(totals.total_discount) - Number(totals.total_discount_tax || 0) + Math.min(0, Number(totals.total_fees || 0))) / unit * 100;
		const missing = Math.max(0, config.freeFrom - Math.round(goods));
		const text = missing > 0
			? `Brakuje ${(missing / 100).toFixed(2).replace('.', ',')} zł do darmowej dostawy kurierem i do paczkomatu.`
			: 'Dostawa kurierem i do paczkomatu jest bezpłatna.';
		return el(ExperimentalOrderMeta, null, el('p', { className: 'lumi-free-delivery', role: 'status' }, text));
	}

	if (document.querySelector('.wp-block-woocommerce-checkout')) {
		registerPlugin('lumi-parcel-point', { render: ParcelSlot, scope: 'woocommerce-checkout' });
		registerPlugin('lumi-free-delivery-checkout', { render: FreeDeliveryHint, scope: 'woocommerce-checkout' });
	}
	if (document.querySelector('.wp-block-woocommerce-cart')) {
		registerPlugin('lumi-free-delivery-cart', { render: FreeDeliveryHint, scope: 'woocommerce-checkout' });
	}
})();
