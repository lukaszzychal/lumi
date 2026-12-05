// Server-side check without the browser form: Store API checkout with locker delivery and a missing or made-up locker
// must be refused before any payment. Usage: node store-api-parcel.mjs [baseUrl]
const base = process.argv[2] ?? 'http://localhost:8081';
let cookie = '';
let nonce = '';
let failed = 0;
const check = (ok, msg) => { console.log(`${ok ? 'ok  ' : 'FAIL'} ${msg}`); if (!ok) failed++; };

async function api(path, method = 'GET', body) {
  const res = await fetch(`${base}/wp-json/wc/store/v1/${path}`, {
    method,
    headers: { 'Content-Type': 'application/json', Nonce: nonce, Cookie: cookie },
    body: body ? JSON.stringify(body) : undefined,
  });
  const set = res.headers.getSetCookie?.() ?? [];
  if (set.length) cookie = set.map(c => c.split(';')[0]).join('; ');
  nonce = res.headers.get('Nonce') ?? nonce;
  return { status: res.status, data: await res.json() };
}

await api('cart'); // gives the session cookie and the Nonce needed for writes
const products = await api('products?sku=LUMI-OIL-ENDS');
const added = await api('cart/add-item', 'POST', { id: products.data[0].id, quantity: 1 });
check(added.status === 201, `added to cart: ${added.status} ${added.data.code ?? ''}`);
const address = { first_name: 'Anna', last_name: 'Test', address_1: 'ul. Przykładowa 1', city: 'Warszawa', postcode: '00-001', country: 'PL', email: 'api@example.com' };
const cart = await api('cart/update-customer', 'POST', { billing_address: address, shipping_address: address });
const rates = cart.data.shipping_rates[0].shipping_rates;
const locker = rates.find(r => r.method_id === 'lumi_parcel_locker');
check(Boolean(locker), `locker rate offered (${locker?.price} gr)`);
await api('cart/select-shipping-rate', 'POST', { package_id: 0, rate_id: locker.rate_id });

for (const [label, point] of [['missing locker', undefined], ['made-up locker', 'ZZZ999Z'], ['injection attempt', 'WAW1M&status=All']]) {
  const res = await api('checkout', 'POST', {
    billing_address: address, shipping_address: address, payment_method: 'stripe',
    extensions: point === undefined ? {} : { 'lumi-shop': { parcel_point: point } },
  });
  check(res.status === 400 && /lumi_parcel_point_(missing|invalid)/.test(res.data.code ?? ''), `${label}: ${res.status} ${res.data.code ?? ''}`);
}
process.exitCode = failed ? 1 : 0;
