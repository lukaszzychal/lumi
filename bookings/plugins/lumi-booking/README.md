# lumi-booking

Booking plugin of the fictional Studio Lumi salon.

| Path | Contents |
|---|---|
| `src/Domain` | Pure PHP: free slots, booking, cancellation and reminder rules, calendar file. No WordPress functions. |
| `src/Wp` | WordPress adapter: tables, REST API, post types, e-mails, demo data, panel access |
| `blocks` | Price list, booking and cancellation blocks (Interactivity API) |
| `admin` | Salon panel (Vue 3, TypeScript) |
| `tests` | PHPUnit, and REST and race checks on a real database |

```bash
composer install && composer test
```

Time is stored in UTC; the salon's zone (Europe/Warsaw) is used only by the schedule. Slots are 30 minutes long, and a visit occupies its duration plus the break, rounded up. The database settles races: a taken slot raises `SlotTaken`.
