// Refreshes the bundled fallback list of parcel lockers (used only when the carrier's API does not answer).
// Public data of the carrier's points API; a few areas of Warsaw, where the fictional salon is.
// Usage: node parcel-fallback.mjs
import { writeFileSync } from 'node:fs';

const API = 'https://api-pl-points.easypack24.net/v1/points';
const areas = ['00-001', '02-495', '01-494', '03-901'];
const fields = 'name,type,status,address,location_description,opening_hours';
const items = new Map();
for (const postcode of areas) {
  const url = `${API}?relative_post_code=${postcode}&type=parcel_locker&status=Operating&per_page=8&fields=${fields}`;
  const data = await (await fetch(url, { headers: { Accept: 'application/json' } })).json();
  for (const item of data.items ?? []) if (item.status === 'Operating') items.set(item.name, item);
}
const out = new URL('../plugins/lumi-shop/assets/parcel-points-fallback.json', import.meta.url);
writeFileSync(out, JSON.stringify({ source: API, fetched: new Date().toISOString().slice(0, 10), items: [...items.values()] }, null, 1) + '\n');
console.log(`${items.size} lockers saved`);
