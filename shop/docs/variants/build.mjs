// Builds the three static shop variants (a, b, c). Run: node build.mjs
import { writeFileSync } from 'node:fs';

const here = new URL('.', import.meta.url);

export const products = {
  color: { name: 'Szampon do włosów farbowanych', label: ['Szampon', 'farbowane'], size: '250 ml', price: 49, use: 'Dwa razy w tygodniu, letnią wodą.', shape: 'pump', tone: '#b9693f' },
  cool: { name: 'Szampon chłodzący odcień blond', label: ['Szampon', 'blond'], size: '250 ml', price: 56, use: 'Raz w tygodniu, 3 minuty na włosach.', shape: 'pump', tone: '#6f6480' },
  cond: { name: 'Odżywka do włosów farbowanych', label: ['Odżywka', 'farbowane'], size: '250 ml', price: 54, use: 'Po każdym myciu, od połowy długości.', shape: 'tube', tone: '#d8a283' },
  mask: { name: 'Maska z keratyną i lipidami', label: ['Maska', 'odbudowa'], size: '200 ml', price: 69, use: 'Raz w tygodniu, 10 minut pod ręcznikiem.', shape: 'jar', tone: '#8a4a2c' },
  oil: { name: 'Olejek na końcówki', label: ['Olejek', 'końcówki'], size: '50 ml', price: 59, use: 'Dwie krople na wilgotne końce.', shape: 'drop', tone: '#a8622a' },
  mist: { name: 'Mgiełka chroniąca przed ciepłem', label: ['Mgiełka', 'ciepło'], size: '150 ml', price: 52, use: 'Przed suszarką, z odległości dłoni.', shape: 'spray', tone: '#c98d72' },
  paste: { name: 'Matowa pasta do włosów', label: ['Pasta', 'mat'], size: '100 ml', price: 45, use: 'Tyle co ziarnko grochu, na suche włosy.', shape: 'jar', tone: '#4b372c' },
  cuticle: { name: 'Olejek do skórek z pestek moreli', label: ['Olejek', 'skórki'], size: '10 ml', price: 29, use: 'Wieczorem, kropla na paznokieć.', shape: 'drop', tone: '#d08a4e' },
};

export const visits = [
  { id: 'balayage', name: 'balayage', title: 'Po balayage', by: 'Marta', items: ['cool', 'cond', 'oil'], bundle: true },
  { id: 'odbudowa', name: 'głębokiej odbudowie', title: 'Po odbudowie', by: 'Ola', items: ['mask', 'oil'], bundle: true },
  { id: 'damskie', name: 'strzyżeniu damskim', title: 'Po strzyżeniu', by: 'Marta', items: ['mist', 'oil'] },
  { id: 'meskie', name: 'strzyżeniu męskim', title: 'Po strzyżeniu męskim', by: 'Jakub', items: ['paste'] },
  { id: 'manicure', name: 'manicure', title: 'Po manicure', by: 'Ola', items: ['cuticle'] },
];

export const zl = n => (Number.isInteger(n) ? String(n) : n.toFixed(2).replace('.', ',')) + ' zł';
const sumOf = v => v.items.reduce((s, k) => s + products[k].price, 0);
const totalOf = v => (v.bundle ? Math.round(sumOf(v) * 90) / 100 : sumOf(v));

let uid = 0;
export function pack(p, cls = '') {
  const id = 'g' + (++uid);
  const shapes = {
    pump: ['<path d="M84 62h32v22H84zM94 40h12v24H94z" fill="#3e2d24"/><path d="M68 34h48q6 0 6 6v4H62q0-10 6-10z" fill="#3e2d24"/>', '<path d="M52 112q0-28 28-28h40q28 0 28 28v146q0 14-14 14H66q-14 0-14-14z"', [52, 148, 138]],
    tube: ['<rect x="72" y="244" width="56" height="28" rx="4" fill="#3e2d24"/>', '<path d="M44 52h112l-10 194H54z"', [58, 142, 110]],
    jar: ['<rect x="38" y="138" width="124" height="38" rx="5" fill="#3e2d24"/>', '<path d="M42 176h116v82q0 14-14 14H56q-14 0-14-14z"', [42, 158, 190]],
    drop: ['<path d="M86 108h28v32H86z" fill="#3e2d24"/><path d="M90 108q-4-34 10-44 14 10 10 44z" fill="#54433c"/>', '<path d="M60 168q0-28 28-28h24q28 0 28 28v92q0 12-12 12H72q-12 0-12-12z"', [60, 140, 180]],
    spray: ['<path d="M80 60h40v30H80z" fill="#3e2d24"/><path d="M70 36h44q12 0 12 12v14H74q-8-4-4-26z" fill="#3e2d24"/>', '<path d="M62 118q0-28 24-28h28q24 0 24 28v142q0 12-12 12H74q-12 0-12-12z"', [62, 138, 144]],
  };
  const [cap, body, [x1, x2, y]] = shapes[p.shape];
  const small = p.shape === 'jar' ? 62 : p.shape === 'drop' ? 66 : 84;
  return `<svg class="pack ${cls}" viewBox="0 0 200 290" aria-hidden="true"><defs><linearGradient id="${id}" x1="0" x2="1"><stop offset="0" stop-color="#271811" stop-opacity=".34"/><stop offset=".16" stop-color="#fff8f6" stop-opacity=".3"/><stop offset=".34" stop-color="#fff8f6" stop-opacity="0"/><stop offset=".74" stop-color="#271811" stop-opacity=".06"/><stop offset="1" stop-color="#271811" stop-opacity=".38"/></linearGradient></defs><ellipse cx="112" cy="273" rx="78" ry="7" fill="#271811" opacity=".13"/>${cap}${body} fill="${p.tone}"/>${body} fill="url(#${id})"/><rect x="${x1}" y="${y}" width="${x2 - x1}" height="${small}" fill="#fff1eb"/><text x="100" y="${y + 28}" text-anchor="middle" font-family="EB Garamond" font-size="22" fill="#271811">${p.label[0]}</text><text x="100" y="${y + 46}" text-anchor="middle" font-family="DM Sans" font-size="10" fill="#54433c">${p.label[1]}</text>${small > 70 ? `<text x="100" y="${y + 70}" text-anchor="middle" font-family="DM Sans" font-size="9" fill="#54433c">LUMI · ${p.size}</text>` : ''}</svg>`;
}

const page = (v, title, body, script = '') => `<!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>${title}</title><link rel="stylesheet" href="shared.css"></head><body class="${v}">
<header><p class="demo">Demo: fikcyjny salon, płatności tylko testowe</p><div class="top wrap"><a class="brand" href="#">Studio Lumi</a><nav aria-label="Główna"><a href="#wszystko">Kosmetyki</a><a href="#karta">Karty</a><a class="bag" href="#koszyk">Koszyk <span id="count">0</span></a></nav></div></header>
<main>${body}
<section class="gift" id="karta"><div class="wrap gift-in"><div><h2>Karta na usługi</h2><p>Kod przychodzi mailem od razu po płatności. Ważna na każdą usługę z cennika, także na kilka wizyt.</p></div><div class="gift-buy"><span>100, 200 albo 300&nbsp;zł</span><button class="btn" type="button">Wybierz kartę</button></div></div></section></main>
<footer class="foot wrap"><p>Strona demonstracyjna. Salon, produkty i ceny są fikcyjne. <a href="https://lumi.lukaszzychal.dev/">Wszystkie etapy projektu Lumi</a></p></footer>
${script ? `<script>${script}</script>` : ''}</body></html>`;

export const row = k => { const p = products[k]; return `<li class="row"><span class="thumb">${pack(p)}</span><div><h3><a href="#">${p.name}</a></h3><p class="use">${p.use}</p></div><p class="price">${zl(p.price)}<small>${p.size}</small></p></li>`; };
export const all = cls => `<section class="wrap ${cls}" id="wszystko"><h2>Wszystkie kosmetyki</h2><ul class="grid">${Object.values(products).map(p => `<li><a href="#"><span class="shot">${pack(p)}</span><span class="nm">${p.name}</span><span class="mt">${p.size} <b>${zl(p.price)}</b></span></a></li>`).join('')}</ul></section>`;
export const total = v => `<div class="total"><p>${v.bundle ? `<s>${zl(sumOf(v))}</s> ` : ''}<b>${zl(totalOf(v))}</b><small>${v.bundle ? 'zestaw, 10% taniej niż osobno' : 'razem'}</small></p><button class="btn add" type="button">Dodaj ${v.items.length > 1 ? 'zestaw' : 'do koszyka'}</button></div>`;

// A: one note, one sentence with a service picker
const a = page('a', 'Wariant A: jedna kartka', `<div class="wrap a-in"><div class="a-head"><h1>To, co poleciliśmy przy fotelu</h1><p class="lead">Wybierz wizytę, reszta jest na kartce.</p></div>
<section class="note" aria-labelledby="n"><h2 id="n" class="ask"><label for="v">Jestem po</label> <select id="v">${visits.map(v => `<option value="${v.id}">${v.name}</option>`).join('')}</select></h2>
${visits.map((v, i) => `<div class="sheet" data-v="${v.id}"${i ? ' hidden' : ''}><ul class="rows">${v.items.map(row).join('')}</ul><p class="sign">Poleca ${v.by}</p>${total(v)}</div>`).join('')}</section></div>${all('rest')}`,
`const s=document.getElementById('v');s.addEventListener('change',()=>document.querySelectorAll('.sheet').forEach(e=>e.hidden=e.dataset.v!==s.value));document.querySelectorAll('.add').forEach(b=>b.addEventListener('click',()=>{b.closest('.sheet').classList.add('done');b.textContent='Dodane';document.getElementById('count').textContent=b.closest('.sheet').querySelectorAll('.row').length}))`);

// B: a pile of notes on the reception desk, one per visit
const b = page('b', 'Wariant B: kartki na ladzie', `<div class="wrap"><h1>To, co poleciliśmy przy fotelu</h1><p class="lead">Jedna kartka na każdą wizytę. Otwórz swoją.</p></div>
<div class="wrap pile">${visits.map((v, i) => `<details name="slip" class="slip"${i ? '' : ' open'}><summary><h2 class="st">${v.title}</h2><span class="sm">${v.items.length === 1 ? '1 produkt' : v.items.length + ' produkty'}, ${zl(totalOf(v))}</span></summary><div class="slip-in"><ul class="rows">${v.items.map(row).join('')}</ul><p class="sign">Poleca ${v.by}</p>${total(v)}</div></details>`).join('')}</div>${all('rest')}`);

// C: large products with the stylist's remark in the margin
const c = page('c', 'Wariant C: dopiski na marginesie', `<div class="c-hero"><div class="wrap"><h1>To, co poleciliśmy przy fotelu</h1><nav class="tabs" aria-label="Wizyta">${visits.map((v, i) => `<a href="#${v.id}"${i ? '' : ' aria-current="true"'}>${v.title}</a>`).join('')}</nav></div></div>
${visits.slice(0, 2).map(v => `<section class="wrap spread" id="${v.id}"><h2>${v.title}</h2><ol class="big">${v.items.map(k => { const p = products[k]; return `<li><span class="shot">${pack(p)}</span><div class="margin"><p class="quote">${p.use}</p><h3><a href="#">${p.name}</a></h3><p class="mt">${p.size} <b>${zl(p.price)}</b></p></div></li>`; }).join('')}</ol>${total(v)}</section>`).join('')}${all('rest')}`);

writeFileSync(new URL('a-jedna-kartka.html', here), a);
writeFileSync(new URL('b-kartki-na-ladzie.html', here), b);
writeFileSync(new URL('c-dopiski.html', here), c);
