// Product illustrations for the shop, drawn in code (no third-party photos or brands).
// One geometry per pack shape, three renderings: flat (chosen at gate 1), sketch (ink drawing) and lowpoly.
// Usage: node packshots.mjs  -> writes ../docs/packshots/<style>/<sku>.svg and an index page for rendering.
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';

const here = new URL('.', import.meta.url);
const W = 800, H = 1000;

// Geometry in a 200x290 box (same as the gate 1 variants), scaled to the canvas.
const SHAPES = {
  pump: { cap: ['M84 62h32v22H84z', 'M94 40h12v24H94z', 'M68 34h48q6 0 6 6v4H62q0-10 6-10z'], body: 'M52 112q0-28 28-28h40q28 0 28 28v146q0 14-14 14H66q-14 0-14-14z', label: [52, 138, 96, 84] },
  tube: { cap: ['M72 244h56v28H72z'], body: 'M44 52h112l-10 194H54z', label: [58, 110, 84, 84] },
  jar: { cap: ['M38 138h124v38H38z'], body: 'M42 176h116v82q0 14-14 14H56q-14 0-14-14z', label: [42, 190, 116, 62] },
  drop: { cap: ['M86 108h28v32H86z', 'M90 108q-4-34 10-44 14 10 10 44z'], body: 'M60 168q0-28 28-28h24q28 0 28 28v92q0 12-12 12H72q-12 0-12-12z', label: [60, 180, 80, 66] },
  spray: { cap: ['M80 60h40v30H80z', 'M70 36h44q12 0 12 12v14H74q-8-4-4-26z'], body: 'M62 118q0-28 24-28h28q24 0 24 28v142q0 12-12 12H74q-12 0-12-12z', label: [62, 144, 76, 84] },
  // Gift card standing on its edge, with a bow on the top edge.
  card: { cap: ['M100 108q-30-42-52-22q-8 18 52 22z', 'M100 108q30-42 52-22q8 18-52 22z', 'M100 108l-26 22l8 4l18-24z', 'M100 108l26 22l-8 4l-18-24z', 'M92 98h16v14H92z'], body: 'M26 112q0-8 8-8h132q8 0 8 8v150q0 8-8 8H34q-8 0-8-8z', label: [40, 150, 120, 84] },
};

const catalogue = readFileSync(new URL('../plugins/lumi-shop/src/Catalog/demo-products.php', here), 'utf8');
const products = [...catalogue.matchAll(/\['sku' => '([^']+)', 'label' => '([^|']+)\|([^']+)', 'name' => '([^']+)'.*?'shape' => '(\w+)', 'tone' => '(#[0-9a-f]{6})'/gs)]
  .map(([, sku, word, sub, name, shape, tone]) => ({ sku, name, shape, tone, word, sub }))
  .concat([{ sku: 'LUMI-GIFT', name: 'Karta na usługi', shape: 'card', tone: '#9e4f2a', word: 'Karta', sub: 'na usługi' }]);

// Deterministic pseudo-random numbers, so a rebuild gives the same picture.
function rng(seed) { let s = [...seed].reduce((a, c) => (a * 31 + c.charCodeAt(0)) >>> 0, 7); return () => ((s = (s * 1664525 + 1013904223) >>> 0) / 4294967296); }
const hex = c => [1, 3, 5].map(i => parseInt(c.slice(i, i + 2), 16));
const mix = (c, k) => { const [r, g, b] = hex(c); const t = k < 0 ? 0 : 255, a = Math.abs(k); return `rgb(${[r, g, b].map(v => Math.round(v + (t - v) * a)).join(',')})`; };

const frame = (inner, bg = '#FFF1EB') => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${W} ${H}" width="${W}" height="${H}"><rect width="${W}" height="${H}" fill="${bg}"/><g transform="translate(130 130) scale(2.7)">${inner}</g></svg>`;
const labelText = (p, [x, y, w, h], ink = '#271811', sub = '#54433c', face = 'EB Garamond') =>
  `<text x="${x + w / 2}" y="${y + h * 0.42}" text-anchor="middle" font-family="${face}" font-size="${w > 90 ? 18 : 15}" fill="${ink}">${p.word}</text>` +
  `<text x="${x + w / 2}" y="${y + h * 0.62}" text-anchor="middle" font-family="DM Sans" font-size="7.5" fill="${sub}">${p.sub}</text>` +
  (h > 70 ? `<text x="${x + w / 2}" y="${y + h * 0.86}" text-anchor="middle" font-family="DM Sans" font-size="6.5" letter-spacing=".6" fill="${sub}">LUMI</text>` : '');

function flat(p) {
  const s = SHAPES[p.shape], id = 'g' + p.sku;
  const [x, y, w, h] = s.label;
  return frame(`<defs><linearGradient id="${id}" x1="0" x2="1"><stop offset="0" stop-color="#271811" stop-opacity=".34"/><stop offset=".16" stop-color="#fff8f6" stop-opacity=".3"/><stop offset=".34" stop-color="#fff8f6" stop-opacity="0"/><stop offset=".74" stop-color="#271811" stop-opacity=".06"/><stop offset="1" stop-color="#271811" stop-opacity=".38"/></linearGradient></defs>
<ellipse cx="108" cy="274" rx="80" ry="7" fill="#271811" opacity=".13"/>${s.cap.map(d => `<path d="${d}" fill="#3e2d24"/>`).join('')}<path d="${s.body}" fill="${p.tone}"/><path d="${s.body}" fill="url(#${id})"/><rect x="${x}" y="${y}" width="${w}" height="${h}" fill="#fff1eb"/>${labelText(p, s.label)}`);
}

function sketch(p) {
  const s = SHAPES[p.shape], r = rng(p.sku), id = 'k' + p.sku;
  const [x, y, w, h] = s.label;
  const hatch = Array.from({ length: 26 }, (_, i) => { const yy = 20 + i * 10 + r() * 3; return `<path d="M${118 + r() * 6} ${yy} l${40 + r() * 8} ${-14 - r() * 4}"/>`; }).join('');
  const ink = (d, wid) => `<path d="${d}" fill="none" stroke="#271811" stroke-width="${wid}" stroke-linejoin="round" filter="url(#w${id})"/>`;
  return frame(`<defs><filter id="w${id}"><feTurbulence type="fractalNoise" baseFrequency=".035" numOctaves="2" seed="${Math.floor(r() * 90)}"/><feDisplacementMap in="SourceGraphic" scale="3.2"/></filter><clipPath id="c${id}"><path d="${s.body}"/></clipPath></defs>
<path d="${s.body}" fill="${mix(p.tone, 0.5)}"/><g clip-path="url(#c${id})" stroke="${mix(p.tone, -0.35)}" stroke-width="1.1" opacity=".75">${hatch}</g>
${s.cap.map(d => `<path d="${d}" fill="${mix('#3e2d24', 0.35)}"/>` + ink(d, 1.6)).join('')}${ink(s.body, 2)}${ink(s.body, 0.8)}
<path d="M${x + 4} ${y + 3}h${w - 8}v${h - 6}h${-(w - 8)}z" fill="#fffdfc"/>${ink(`M${x + 4} ${y + 3}h${w - 8}v${h - 6}h${-(w - 8)}z`, 1)}
<path d="M30 276 q80 -6 160 0" fill="none" stroke="#271811" stroke-width="1" opacity=".45" filter="url(#w${id})"/>${labelText(p, s.label)}`, '#FFF8F6');
}

function lowpoly(p) {
  const s = SHAPES[p.shape], r = rng(p.sku + 'lp'), id = 'l' + p.sku;
  const step = 14, pts = [];
  for (let gy = 0; gy <= 290 / step + 1; gy++) {
    pts.push([]);
    for (let gx = 0; gx <= 200 / step + 1; gx++) pts[gy].push([gx * step + (r() - 0.5) * step * 0.7, gy * step + (r() - 0.5) * step * 0.7]);
  }
  const tri = (a, b, c, base) => {
    const cx = (a[0] + b[0] + c[0]) / 3, cy = (a[1] + b[1] + c[1]) / 3;
    const light = 0.5 - Math.cos(((cx - 40) / 120) * Math.PI) * 0.5;     // bright on the left third, dark at the edges
    const k = 0.34 - light * 0.8 + (r() - 0.5) * 0.26 - cy / 2000;
    return `<path d="M${a}L${b}L${c}z" fill="${mix(base, k)}" stroke="${mix(base, k)}" stroke-width=".4"/>`;
  };
  const mesh = base => { let out = ''; for (let gy = 0; gy < pts.length - 1; gy++) for (let gx = 0; gx < pts[gy].length - 1; gx++) { const [a, b, c, d] = [pts[gy][gx], pts[gy][gx + 1], pts[gy + 1][gx], pts[gy + 1][gx + 1]]; out += tri(a, b, c, base) + tri(b, d, c, base); } return out; };
  const [x, y, w, h] = s.label;
  return frame(`<defs><clipPath id="b${id}"><path d="${s.body}"/></clipPath><clipPath id="c${id}">${s.cap.map(d => `<path d="${d}"/>`).join('')}</clipPath></defs>
<path d="M28 276 L108 266 L192 276 L108 284z" fill="#271811" opacity=".12"/><g clip-path="url(#c${id})">${mesh('#3e2d24')}</g><g clip-path="url(#b${id})">${mesh(p.tone)}</g>
<path d="M${x} ${y}h${w}v${h}h${-w}z" fill="#fff1eb"/><path d="M${x} ${y}l${w} 0l0 ${h}z" fill="#271811" opacity=".05"/>${labelText(p, s.label)}`, '#FFEAE1');
}

const styles = { flat, sketch, lowpoly };
const outDir = new URL('../docs/packshots/', here);
for (const [style, draw] of Object.entries(styles)) {
  mkdirSync(new URL(`${style}/`, outDir), { recursive: true });
  for (const p of products) writeFileSync(new URL(`${style}/${p.sku}.svg`, outDir), draw(p));
}
// Page used by render.mjs: inline SVGs with the theme fonts loaded (SVG files on their own cannot use web fonts).
const fonts = '../../../bookings/theme/lumi/assets/fonts/';
writeFileSync(new URL('render.html', outDir), `<!doctype html><meta charset="utf-8"><style>
@font-face{font-family:"EB Garamond";src:url(${fonts}eb-garamond-latin-400-normal.woff2)}@font-face{font-family:"EB Garamond";src:url(${fonts}eb-garamond-polish-400-normal.woff2);unicode-range:U+0104-0107,U+0118-0119,U+0141-0144,U+015A-015B,U+0179-017C}
@font-face{font-family:"DM Sans";src:url(${fonts}dm-sans-latin-wght-normal.woff2)}@font-face{font-family:"DM Sans";src:url(${fonts}dm-sans-polish-wght-normal.woff2);unicode-range:U+0104-0107,U+0118-0119,U+0141-0144,U+015A-015B,U+0179-017C}
body{margin:0}svg{display:block}</style>
${Object.entries(styles).flatMap(([style, draw]) => products.map(p => `<div id="${style}--${p.sku}">${draw(p)}</div>`)).join('\n')}`);
console.log(`${products.length} products x ${Object.keys(styles).length} styles`);
