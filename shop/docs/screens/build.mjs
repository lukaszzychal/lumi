// Builds static screen mock-ups for the shop. Run: node build.mjs
import { writeFileSync } from 'node:fs';
import { products, visits, zl, pack, row, all, total } from '../variants/build.mjs';

const here = new URL('.', import.meta.url);
const gift = `<section class="gift" id="karta"><div class="wrap gift-in"><div><h2>Karta na usługi</h2><p>Kod przychodzi mailem od razu po płatności. Ważna na każdą usługę z cennika, także na kilka wizyt.</p></div><div class="gift-buy"><span>100, 200 albo 300&nbsp;zł</span><a class="btn" href="05-karta-podarunkowa.html">Wybierz kartę</a></div></div></section>`;

function page(file, title, body, { cls = '', count = 0, footer = true } = {}) {
  writeFileSync(new URL(file, here), `<!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>${title} | Studio Lumi</title><link rel="stylesheet" href="../variants/shared.css"><link rel="stylesheet" href="screens.css"></head><body class="a ${cls}">
<header><p class="demo">Demo: fikcyjny salon, płatności tylko testowe</p><div class="top wrap"><a class="brand" href="01-sklep.html">Studio Lumi</a><nav aria-label="Główna"><a href="01-sklep.html#wszystko">Kosmetyki</a><a href="05-karta-podarunkowa.html">Karty</a><a class="bag" href="03-koszyk.html">Koszyk <span>${count}</span></a></nav></div></header>
<main>${body}</main>
${footer ? '<footer class="foot wrap"><p>Strona demonstracyjna. Salon, produkty i ceny są fikcyjne, regulamin jest przykładowy. <a href="08-odstapienie.html">Odstąp od umowy</a> <a href="#">Regulamin</a> <a href="#">Dostawa i zwroty</a> <a href="https://lumi.lukaszzychal.dev/">Wszystkie etapy projektu Lumi</a></p></footer>' : ''}</body></html>`);
}

const field = (id, label, value = '', { type = 'text', help = '', error = '', ac = '', mode = '' } = {}) => `<p class="field${error ? ' bad' : ''}"><label for="${id}">${label}</label><input id="${id}" type="${type}" value="${value}"${ac ? ` autocomplete="${ac}"` : ''}${mode ? ` inputmode="${mode}"` : ''}${help || error ? ` aria-describedby="${id}-h"` : ''}${error ? ' aria-invalid="true"' : ''}>${help || error ? `<span class="help" id="${id}-h">${error || help}</span>` : ''}</p>`;
const radio = (name, id, title, sub, price, on) => `<li><label class="opt"><input type="radio" name="${name}" id="${id}"${on ? ' checked' : ''}><span><b>${title}</b><small>${sub}</small></span>${price ? `<em>${price}</em>` : ''}</label></li>`;
const lines = rows => `<dl class="sum">${rows.map(([a, b, big]) => `<div${big ? ' class="big-sum"' : ''}><dt>${a}</dt><dd>${b}</dd></div>`).join('')}</dl>`;

// 01 shop start: variant A, with the other visits as closed slips on wide screens
const v = visits[0];
page('01-sklep.html', 'Sklep', `<div class="wrap a-in"><div class="a-head"><h1>To, co poleciliśmy przy fotelu</h1><p class="lead">Wybierz wizytę, reszta jest na kartce.</p><ul class="others" aria-label="Kartki po innych wizytach">${visits.slice(1).map(x => `<li><a href="?wizyta=${x.id}"><span>${x.title}</span><small>${zl(x.bundle ? Math.round(x.items.reduce((s, k) => s + products[k].price, 0) * 90) / 100 : x.items.reduce((s, k) => s + products[k].price, 0))}</small></a></li>`).join('')}</ul></div>
<section class="note" aria-labelledby="n"><h2 id="n" class="ask"><label for="v">Jestem po</label> <select id="v">${visits.map(x => `<option>${x.name}</option>`).join('')}</select></h2><ul class="rows">${v.items.map(row).join('')}</ul><p class="sign">Poleca ${v.by}</p>${total(v)}</section></div>${all('rest')}${gift}`, { cls: 'start' });

// 02 product
const p = products.color;
page('02-produkt.html', p.name, `<div class="wrap product"><div class="stage">${pack(p)}</div><div class="buy"><h1>${p.name}</h1><p class="say">${p.use}</p>
<fieldset class="sizes"><legend>Pojemność</legend><label><input type="radio" name="s" checked><span>250 ml<b>41,65 zł</b><small>16,66 zł / 100 ml</small></span></label><label><input type="radio" name="s"><span>500 ml<b>79 zł</b><small>15,80 zł / 100 ml</small></span></label></fieldset>
<div class="promo"><p><s>49 zł</s> <b>41,65 zł</b></p><p>Najniższa cena z 30 dni przed obniżką: 49 zł</p></div>
<button class="btn wide" type="button">Dodaj do koszyka</button><p class="status" role="status">Szampon jest w koszyku. <a href="03-koszyk.html">Przejdź do koszyka</a></p>
<p class="after">Polecamy po: <a href="01-sklep.html">koloryzacji</a>, <a href="01-sklep.html">balayage</a></p>
<details open><summary>Jak używać</summary><p>Wmasuj w mokre włosy, spłucz letnią wodą. Odżywkę nałóż od połowy długości.</p></details>
<details><summary>Skład (INCI)</summary><p>Przykładowy: Aqua, Coco-Glucoside, Glycerin, Panthenol, Parfum.</p></details>
<details><summary>Dostawa i zwrot</summary><p>Paczkomat 13,99 zł, kurier 16,99 zł, odbiór w salonie bez opłat. Na zwrot masz 14 dni, jeśli zabezpieczenie opakowania jest nienaruszone.</p></details></div></div>`, { count: 1 });

// 03 cart
const cart = ['cool', 'cond', 'oil'];
page('03-koszyk.html', 'Koszyk', `<div class="wrap two"><div><h1 class="h">Koszyk</h1><ul class="rows">${cart.map(k => { const x = products[k]; return `<li class="row cartrow"><span class="thumb">${pack(x)}</span><div><h2 class="it"><a href="02-produkt.html">${x.name}</a></h2><p class="use">${x.size}</p><div class="qty" role="group" aria-label="Liczba sztuk: ${x.name}"><button type="button" aria-label="Mniej">−</button><span>1</span><button type="button" aria-label="Więcej">+</button><button type="button" class="rm">Usuń</button></div></div><p class="price">${zl(x.price)}</p></li>`; }).join('')}</ul>
<form class="code"><p class="field"><label for="kod">Kod rabatowy</label><input id="kod" autocomplete="off"></p><button class="btn ghost" type="button">Zastosuj</button></form></div>
<aside class="note side" aria-labelledby="s"><h2 id="s">Razem</h2>${lines([['Produkty', '169 zł'], ['Zestaw po balayage, 10%', '−16,90 zł'], ['Dostawa', 'od 0 zł'], ['Razem bez dostawy', '152,10 zł', 1]])}<p class="hint">Brakuje 46,90 zł do darmowej dostawy.</p><a class="btn wide" href="04-kasa.html">Dostawa i płatność</a></aside></div>`, { count: 3 });

// 04 checkout
page('04-kasa.html', 'Dostawa i płatność', `<div class="wrap two"><form><h1 class="h">Dostawa i płatność</h1>
<h2>Twoje dane</h2>${field('e', 'E-mail', 'anna@example.com', { type: 'email', ac: 'email' })}<div class="pair">${field('i', 'Imię', 'Anna', { ac: 'given-name' })}${field('n', 'Nazwisko', 'Przykładowa', { ac: 'family-name' })}</div>${field('t', 'Telefon', '000 000 000', { type: 'tel', ac: 'tel', help: 'Na ten numer przychodzi kod odbioru z paczkomatu. W demo nic nie wysyłamy.' })}
<fieldset><legend>Dostawa</legend><ul class="opts">${radio('d', 'd1', 'Paczkomat InPost', 'zwykle 1–2 dni robocze', '13,99 zł', true)}${radio('d', 'd2', 'Kurier', 'pod wskazany adres', '16,99 zł')}${radio('d', 'd3', 'Odbiór w salonie', 'ul. Przykładowa 12, pn–pt 9–19, sob 9–15', '0 zł')}</ul></fieldset>
<div class="locker">${field('q', 'Kod pocztowy albo numer paczkomatu', '00-001', { mode: 'text' })}<fieldset class="found"><legend>Najbliższe paczkomaty</legend><ul class="opts">${radio('l', 'l1', 'DEMO01A', 'ul. Przykładowa 3, całą dobę', '250 m', true)}${radio('l', 'l2', 'DEMO02B', 'ul. Przykładowa 40, całą dobę', '600 m')}${radio('l', 'l3', 'DEMO03C', 'pl. Przykładowy 1, 6–22', '900 m')}</ul></fieldset></div>
<fieldset><legend>Płatność testowa</legend><ul class="opts">${radio('p', 'p1', 'BLIK', 'w demo dowolne 6 cyfr, np. 123456', '', true)}${radio('p', 'p2', 'Karta', 'w demo 4242 4242 4242 4242')}${radio('p', 'p3', 'Przelewy24', 'strona testowa banku')}</ul></fieldset>
<p class="field code6"><label for="b">Kod BLIK</label><input id="b" inputmode="numeric" maxlength="6" value="123456" autocomplete="one-time-code"></p>
<p class="check"><label><input type="checkbox"> <span>Akceptuję <a href="#">regulamin</a> (przykładowy)</span></label></p><p class="err" role="alert">Zaznacz akceptację regulaminu, żeby złożyć zamówienie.</p></form>
<aside class="note side" aria-labelledby="s"><h2 id="s">Zamówienie</h2>${lines([['3 produkty', '169 zł'], ['Zestaw po balayage', '−16,90 zł'], ['Paczkomat DEMO01A', '13,99 zł'], ['Do zapłaty', '166,09 zł', 1]])}<button class="btn wide" type="button">Zamawiam i płacę</button><p class="hint">To demo. Nikt nie pobierze pieniędzy ani nie wyśle paczki.</p></aside></div>`, { count: 3 });

// 05 gift card purchase
page('05-karta-podarunkowa.html', 'Karta podarunkowa', `<div class="wrap two"><form><h1 class="h">Karta na usługi</h1><p class="lead">Wystarczy adres e-mail. Kod przychodzi od razu po płatności.</p>
<fieldset class="sizes three"><legend>Wartość</legend><label><input type="radio" name="w"><span><b>100 zł</b></span></label><label><input type="radio" name="w" checked><span><b>200 zł</b></span></label><label><input type="radio" name="w"><span><b>300 zł</b></span></label></fieldset>
${field('od', 'E-mail obdarowanej osoby', 'ola@example.com', { type: 'email', help: 'Możesz wpisać swój i wydrukować kartę.' })}${field('im', 'Dla kogo', 'Ola')}<p class="field"><label for="msg">Dopisek na karcie</label><textarea id="msg" rows="3" maxlength="200">Na nową fryzurę. Anna</textarea><span class="help">do 200 znaków</span></p><button class="btn wide" type="button">Dodaj do koszyka</button></form>
<div class="voucher" role="img" aria-label="Podgląd karty o wartości 200 zł dla Oli"><p class="vb">Studio Lumi</p><p class="va">200 zł</p><p>na dowolne usługi</p><p class="vm">„Na nową fryzurę. Anna”</p><p class="vc">LUMI-XXXX-XXXX-XXXX-XXXX</p></div></div>`);

// 06 booking step with a gift card
page('06-rezerwacja-z-karta.html', 'Rezerwacja z kartą', `<div class="wrap two"><form><h1 class="h">Twoje dane</h1>${field('i', 'Imię i nazwisko', 'Ola Przykładowa', { ac: 'name' })}${field('t', 'Telefon', '000 000 000', { type: 'tel' })}${field('e', 'E-mail', 'ola@example.com', { type: 'email' })}
<fieldset class="cardbox"><legend>Karta podarunkowa</legend>${field('g', 'Kod karty (nieobowiązkowo)', 'LUMI-7K2M-9QXD-4T8R-W3HC')}<p class="status" role="status">Karta przyjęta. Dostępne 200 zł, zarezerwujemy 120 zł na tę wizytę.</p></fieldset>
<button class="btn wide" type="button">Rezerwuję wizytę</button></form><aside class="note side" aria-labelledby="s"><h2 id="s">Twoja wizyta</h2>${lines([['Usługa', 'Strzyżenie damskie'], ['Osoba', 'Marta'], ['Termin', 'czw. 10 grudnia, 10:30'], ['Cena', 'od 120 zł'], ['Z karty', '120 zł', 1]])}<p class="hint">Dokładną kwotę ustalamy w salonie. Jeśli odwołasz wizytę, środki wrócą na kartę.</p></aside></div>`);

// 07 owner panel: settle a visit with a card
page('07-panel-rozliczenie.html', 'Rozliczenie karty', `<div class="wrap two"><div><h1 class="h">Rozlicz wizytę</h1>${lines([['Wizyta', 'czw. 10 grudnia, 10:30'], ['Usługa', 'Strzyżenie damskie, Marta'], ['Karta', 'LUMI-••••-••••-••••-W3HC'], ['Saldo karty', '200 zł'], ['Zarezerwowane', '120 zł']])}
${field('k', 'Cena wizyty', '140', { mode: 'decimal', help: 'Wpisz kwotę ustaloną z klientką.' })}${lines([['Z karty', '140 zł'], ['Do dopłaty', '0 zł'], ['Zostanie na karcie', '60 zł', 1]])}<button class="btn wide" type="button">Rozlicz</button></div>
<section class="note side" aria-labelledby="h"><h2 id="h">Historia karty</h2><ol class="log"><li><b>+200 zł</b><span>zakup, zamówienie 1031<small>28 listopada</small></span></li><li><b>120 zł</b><span>zarezerwowane na wizytę<small>30 listopada</small></span></li></ol></section></div>`, { footer: false });

// 08 withdrawal
page('08-odstapienie.html', 'Odstąpienie od umowy', `<div class="wrap two"><form><h1 class="h">Odstąp od umowy</h1><p class="lead">Masz 14 dni od odebrania paczki. Nie musisz podawać powodu.</p><h2>Krok 2 z 2: sprawdź i potwierdź</h2>${lines([['Zamówienie', '1042'], ['Odebrane', '3 grudnia'], ['Termin', 'do 17 grudnia'], ['E-mail', 'anna@example.com']])}
<fieldset class="cardbox"><legend>Co zwracasz</legend><p class="check"><label><input type="checkbox" checked> <span>Olejek na końcówki, 53,10 zł</span></label></p><p class="check"><label><input type="checkbox"> <span>Odżywka do włosów farbowanych, 48,60 zł</span></label></p></fieldset><p class="hint">Kwoty po rabacie za zestaw. Kosmetyku po zerwaniu zabezpieczenia nie można zwrócić ze względów higienicznych.</p><button class="btn wide" type="button">Potwierdzam odstąpienie</button></form>
<aside class="note side"><h2>Co dalej</h2><ol class="next"><li>Od razu dostajesz mail z potwierdzeniem, datą i godziną.</li><li>Odsyłasz paczkę w ciągu 14 dni.</li><li>Oddajemy pieniądze tą samą metodą płatności.</li></ol></aside></div>`);

// 09 order e-mail (body of the message)
page('09-mail-zamowienie.html', 'Mail: zamówienie', `<div class="wrap mail"><article class="note"><h1 class="h">Dziękujemy, Anno</h1><p>Zamówienie 1042 jest opłacone (płatność testowa). Paczkę wyślemy do paczkomatu DEMO01A.</p><ul class="rows">${cart.map(k => { const x = products[k]; return `<li class="mrow"><div><h2 class="it">${x.name}</h2><p class="use">${x.use}</p></div><p class="price">${zl(x.price)}</p></li>`; }).join('')}</ul>${lines([['Zestaw po balayage', '−16,90 zł'], ['Dostawa', '13,99 zł'], ['Zapłacono', '166,09 zł', 1]])}<p><a class="btn" href="#">Zobacz zamówienie</a></p><p class="hint">Zmieniasz zdanie? <a href="08-odstapienie.html">Odstąp od umowy</a>.</p></article></div>`, { footer: false });
