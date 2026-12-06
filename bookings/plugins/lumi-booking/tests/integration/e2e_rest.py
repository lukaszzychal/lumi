"""Test akceptacyjny REST na działającym środowisku (make up, make wp-install, make wp ARGS="lumi seed").
Wymaga ZAIMPLEMENTOWANEGO rdzenia domenowego (AvailabilityCalculator, BookingService); przed nim endpointy zwracają 501.
Uruchomienie: make e2e. Czyści tabele rezerwacji i slotów (tylko środowisko lokalne).
"""
import datetime, json, subprocess, sys, urllib.request, urllib.error, concurrent.futures as cf

BASE = "http://localhost:8080/wp-json/lumi/v1"
# Daty testu wyliczane z dzisiejszej: pierwszy poniedziałek co najmniej 3 dni do przodu (wizyty muszą spełniać minimalne wyprzedzenie) i poniedziałek później.
_t = datetime.date.today() + datetime.timedelta(days=3)
MON = (_t + datetime.timedelta(days=(7 - _t.weekday()) % 7)).isoformat()
MON2 = (datetime.date.fromisoformat(MON) + datetime.timedelta(days=7)).isoformat()
MON_DMY = datetime.date.fromisoformat(MON).strftime("%d.%m.%Y")
import os
PROJ = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", "..", "..", ".."))  # katalog projektu (tam jest docker-compose.yml)

def sh(cmd):
    return subprocess.run(cmd, shell=True, cwd=PROJ, capture_output=True, text=True).stdout.strip()

NONCE = [l for l in sh("docker compose run --rm -T wpcli eval 'echo wp_create_nonce(\"wp_rest\");' 2>/dev/null").splitlines() if l.strip() and "Container" not in l][-1].strip()

def call(method, path, body=None, nonce=True):
    data = json.dumps(body).encode() if body is not None else None
    req = urllib.request.Request(BASE + path, data=data, method=method)
    req.add_header("Content-Type", "application/json")
    if nonce:
        req.add_header("X-WP-Nonce", NONCE)
    try:
        with urllib.request.urlopen(req, timeout=30) as r:
            return r.status, json.loads(r.read() or b"{}")
    except urllib.error.HTTPError as e:
        try:
            return e.code, json.loads(e.read() or b"{}")
        except Exception:
            return e.code, {}

ok = True
def check(name, cond, extra=""):
    global ok
    ok = ok and bool(cond)
    print(("OK   " if cond else "FAIL ") + name + (f"  [{extra}]" if extra else ""))

services = {s["name"]: s["id"] for s in call("GET", "/services", nonce=False)[1]["services"]}
haircut = services["Strzyżenie damskie z modelowaniem"]
# People by name, not by database id: ids differ between installations.
def staff_id(service, name):
    return next(p["id"] for p in call("GET", f"/services/{service}/staff", nonce=False)[1]["staff"] if p["name"] == name)
jakub = staff_id(haircut, "Jakub")
ola = staff_id(services["Manicure hybrydowy"], "Ola")
good = lambda start, **kw: {"service_id": haircut, "staff_id": jakub, "start": start, "name": "Anna Test", "phone": "+48 600 100 200", "email": "anna@example.com", "notes": "", "consent": True, **kw}

sh("docker compose run --rm -T wpcli transient delete --all 2>/dev/null")
sh("docker compose run --rm -T wpcli eval 'global $wpdb; $wpdb->query(\"DELETE FROM \".$wpdb->prefix.\"lumi_slots\"); $wpdb->query(\"DELETE FROM \".$wpdb->prefix.\"lumi_bookings\");' 2>/dev/null")

# a) dostepnosc: poniedzialek MON, Jakub 9-19 (czas lokalny; UTC+1 lub UTC+2 zaleznie od daty)
st, d = call("GET", f"/availability?service={haircut}&staff={jakub}&date={MON}", nonce=False)
starts = [s["local"] for s in d.get("starts", [])]
check("dostepnosc: 19 startow, 09:00..18:00", st == 200 and len(starts) == 19 and starts[0] == "09:00" and starts[-1] == "18:00", f"{st} {len(starts)}")

# b) rezerwacja 10:30 (09:30Z)
st, b1 = call("POST", "/bookings", good(f"{MON}T09:30:00Z"))
check("rezerwacja 10:30 => 201 z tokenem", st == 201 and len(b1.get("token", "")) == 32, f"{st}")
token = b1.get("token", "")

# c) mail w Mailpit
msgs = json.loads(urllib.request.urlopen("http://localhost:8025/api/v1/messages", timeout=10).read())
subj = [m["Subject"] for m in msgs.get("messages", [])]
check("mail potwierdzajacy w Mailpit", any(f"Twoja wizyta w Studio Lumi: {MON_DMY} 10:30" in s for s in subj), "; ".join(subj[:2]))

# d) ten sam termin ponownie i czesciowa kolizja
st, e = call("POST", "/bookings", good(f"{MON}T09:30:00Z", email="inna@example.com"))
check("ten sam termin => 409 lumi_not_available", st == 409 and e.get("code") == "lumi_not_available", f"{st} {e.get('code')}")
st, e = call("POST", "/bookings", good(f"{MON}T09:00:00Z"))
check("kolizja czesciowa (10:00) => 409", st == 409, f"{st}")

# e) dostepnosc po rezerwacji
st, d = call("GET", f"/availability?service={haircut}&staff={jakub}&date={MON}", nonce=False)
starts = [s["local"] for s in d.get("starts", [])]
check("po rezerwacji 10:30-11:30 znikaja starty 10:00, 10:30, 11:00; zostaja 09:30 i 11:30 (16 startow)", all(x not in starts for x in ["10:00", "10:30", "11:00"]) and "09:30" in starts and "11:30" in starts and len(starts) == 16, f"{len(starts)}")

# f) walidacja, honeypot, nonce
st, e = call("POST", "/bookings", good(f"{MON}T12:00:00Z", consent=False))
check("brak zgody => 422 z mapa bledow", st == 422 and "consent" in e.get("data", {}).get("errors", {}), f"{st}")
st, e = call("POST", "/bookings", good(f"{MON}T12:00:00Z", website="http://spam.example"))
check("honeypot => 400", st == 400, f"{st}")
st, e = call("POST", "/bookings", good(f"{MON}T12:00:00Z"), nonce=False)
check("bez nonce => 403", st == 403, f"{st}")
st, e = call("POST", "/bookings", good(f"{MON}T12:00:00Z", staff_id=ola))
check("Ola nie robi strzyzen => 422", st == 422 and e.get("code") == "lumi_staff_does_not_perform_service", f"{st} {e.get('code')}")
st, e = call("POST", "/bookings", good(f"{MON}T09:15:00Z"))
check("start poza siatka 30 min => 422", st == 422 and e.get("code") == "lumi_not_on_grid", f"{st} {e.get('code')}")
st, e = call("POST", "/bookings", good(f"{MON}T19:00:00Z"))
check("poza godzinami pracy (20:00) => 409", st == 409, f"{st}")

links = b1.get('calendar_links', {})
check('linki do kalendarzy: Google i Microsoft, bez tokenu', links.get('google', '').startswith('https://calendar.google.com/') and links.get('outlook', '').startswith('https://outlook.live.com/') and links.get('office365', '').startswith('https://outlook.office.com/') and all(token not in u for u in links.values()))
st, m = call("GET", f"/bookings/{token}/mails", nonce=False)
check("podglad wiadomosci: cztery, tylko z wlasnym tokenem", st == 200 and [x["label"] for x in m["mails"]] == ["Potwierdzenie", "Przypomnienie", "Po wizycie", "Odwołanie"] and token in m["mails"][0]["html"], f"{st}")
check("podglad z obcym tokenem => 404", call("GET", "/bookings/" + "0" * 32 + "/mails", nonce=False)[0] == 404)
with urllib.request.urlopen("http://localhost:8025/api/v1/search?query=to:anna@example.com", timeout=30) as r:
    last = json.loads(r.read())["messages"][0]["ID"]
with urllib.request.urlopen("http://localhost:8025/api/v1/message/" + last, timeout=30) as r:
    full = json.loads(r.read())
check("mail ma wersje HTML i tekstowa", "Wizyta umówiona" in full["HTML"] and token in full["Text"] and "<" not in full["Text"])
# calendar file: no token inside, right type, gone after cancelling (checked below)
with urllib.request.urlopen(b1["calendar_url"], timeout=30) as r:
    ics, ctype = r.read().decode(), r.headers["Content-Type"]
check("kalendarz .ics: typ, termin, bez tokenu", ctype.startswith("text/calendar") and f"DTSTART:{MON.replace('-', '')}T093000Z\r\n" in ics and ics.startswith("BEGIN:VCALENDAR") and token not in ics, ctype)

# g) odczyt i odwolanie
st, s = call("GET", f"/bookings/{token}", nonce=False)
check("GET rezerwacji po tokenie", st == 200 and s.get("status") == "confirmed" and s.get("can_cancel") is True and s.get("staff") == "Jakub", f"{st} {s}")
st, c = call("POST", f"/bookings/{token}/cancel")
check("odwolanie => 200 cancelled", st == 200 and c.get("status") == "cancelled", f"{st}")
st, _ = call("GET", f"/bookings/{token}/calendar", nonce=False)
check("kalendarz odwolanej wizyty => 404", st == 404, f"{st}")
st, c2 = call("POST", f"/bookings/{token}/cancel")
check("drugie odwolanie => 409", st == 409, f"{st}")
st, d = call("GET", f"/availability?service={haircut}&staff={jakub}&date={MON}", nonce=False)
check("po odwolaniu terminy wracaja (19 startow)", st == 200 and len(d.get("starts", [])) == 19, f"{len(d.get('starts', []))}")
st, e = call("GET", "/bookings/" + "0" * 32, nonce=False)
check("nieznany token => 404", st == 404, f"{st}")

# h) wyscig przez HTTP: 8 rownoleglych rezerwacji tego samego slotu
sh("docker compose run --rm -T wpcli transient delete --all 2>/dev/null")
def attempt(i):
    return call("POST", "/bookings", good(f"{MON2}T13:00:00Z", email=f"k{i}@example.com", name=f"Klientka {i}"))[0]
with cf.ThreadPoolExecutor(max_workers=8) as ex:
    codes = list(ex.map(attempt, range(8)))
check("wyscig HTTP: dokladnie jedna rezerwacja 201, reszta 409", codes.count(201) == 1 and codes.count(409) == 7, str(sorted(codes)))
rows = sh("docker compose run --rm -T wpcli eval 'global $wpdb; echo $wpdb->get_var(\"SELECT COUNT(*) FROM \".$wpdb->prefix.\"lumi_bookings WHERE start_utc = \\\"" + MON2 + " 13:00:00\\\" AND status=\\\"confirmed\\\"\");' 2>/dev/null").splitlines()[-1].strip()
slots = sh("docker compose run --rm -T wpcli eval 'global $wpdb; echo $wpdb->get_var(\"SELECT COUNT(*) FROM \".$wpdb->prefix.\"lumi_slots WHERE staff_id=" + str(jakub) + " AND slot_start >= \\\"" + MON2 + " 00:00:00\\\"\");' 2>/dev/null").splitlines()[-1].strip()
check("w bazie 1 rezerwacja i 2 sloty (60 min) dla zwyciezcy", rows == "1" and slots == "2", f"rezerwacji={rows} slotow={slots}")

# sprzatanie danych testowych
sh("docker compose run --rm -T wpcli eval 'global $wpdb; $wpdb->query(\"DELETE FROM \".$wpdb->prefix.\"lumi_slots\"); $wpdb->query(\"DELETE FROM \".$wpdb->prefix.\"lumi_bookings\");' 2>/dev/null")
sh("docker compose run --rm -T wpcli transient delete --all 2>/dev/null")
print("\nWYNIK:", "WSZYSTKO OK" if ok else "SA BLEDY")
sys.exit(0 if ok else 1)
