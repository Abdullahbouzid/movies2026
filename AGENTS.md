# AGENTS.md

## Project

"سينما بلاس" (Cinema Plus) — Laravel 13 / PHP 8.4 cinema + entertainment venue system.
Public site (movies, games, club, cafe) plus a **custom Arabic RTL admin console** at
`/admin` (Filament was removed), a QR check-in screen, a cash treasury with daily
closing, and a lobby TV screen.

## Stack & commands

```bash
composer install
php artisan migrate:fresh --seed   # SQLite by default (database/database.sqlite)
php artisan storage:link           # needed for uploaded posters/videos
php artisan serve --port=8000
php artisan test                   # 35 feature tests
```

Seeded admin: `admin@cinema.test` / `password`. Seeder is idempotent
(`firstOrCreate` / `updateOrCreate`) and safe to re-run.

## Layout (where things live)

```
app/Http/Controllers/Admin/     custom panel controllers (one per resource)
app/Http/Controllers/           public: Movie, Game, Club, Cafe, Tv, Verify, Qr, Media
app/Http/Middleware/            EnsureAdmin, EnsureTreasuryAccess, EnsureContentManager
app/Services/                   BookingService, PaymentService, TreasuryService, QrCodeService
app/Support/                    TournamentDraw, Countries, BookingLookup
resources/views/admin/          panel layout + one folder per resource
resources/views/{movies,games,tv,verify}/  public views
public/site/{index,club,cafe}.html         legacy static pages served via response()->file()
public/css/admin.css            panel stylesheet (guide typography included)
docs/SYSTEM-GUIDE-AR.md         Arabic operating scenario, rendered at /admin/guide
```

## Theming & i18n

- Day/night: `data-theme="light|dark"` on `<html>`, toggled by `[data-theme-set]`
  buttons in `public/js/cp-shell.js` (persisted in `localStorage['cp-theme']`,
  defaults to `prefers-color-scheme`). Tokens live in `public/css/admin.css`
  (`:root` = day, `[data-theme="dark"]` = night) and `public/css/cp-public.css`
  (public pages) / inline `<style>` in the TV + static pages.
- Language: `/locale/{ar|en}` stores `session('locale')` + cookie `cp_locale`
  (`SetLocale` middleware reads both). Server-rendered chrome uses `lang/{ar,en}/ui.php`
  via `__('ui.*')`; views still authored in Arabic are translated at runtime by
  `public/js/cp-i18n.js` (exact-match dictionary, skips `[data-no-i18n]` subtrees).
- Direction: `<html dir>` follows the locale; layouts use logical properties.
- Brand: `public/logonew1.png` is shown on a white chip everywhere (works in both themes).

## Admin console

- Routes: `routes/web.php` → `Route::prefix('admin')->name('admin.')`; guests are
  redirected to `admin.login` via `redirectGuestsTo` in `bootstrap/app.php`.
- Roles (`User::ROLES`): `admin` (everything), `cashier` (treasury + bookings),
  `staff` (bookings + scan). Middleware aliases `admin`, `treasury`, `content`.
- `BookingHubController` serves four booking types from one controller:
  `movie|game|club|cafe` via `{type}` route param; list routes use
  `->defaults('type', …)`.
- Blade views use shared partial classes from `public/css/admin.css`
  (`.card`, `.data`, `.kv`, `.badge`, `.empty`, `.guide`).

## Booking integrity, privacy & assets

- `app/Support/SeatAvailability.php` — `sold()`, `remaining()`, `hasRoomFor()`,
  `weekGrid()`. Capacity lives on `Showtime.seats_capacity`; sold seats are the
  sum of `Booking.seats`. `MovieController@book` re-checks capacity inside a DB
  transaction, so a full slot returns 422 (`ok: false`) instead of overselling.
- Payload `times` is **keyed by day index**, and each day is a list of slots:
  `times[0][0].seatsLeft`. Full slots render disabled with the label `مكتمل`.
- `app/Support/Mask.php` — `Mask::phone()` for ticket/verify pages. Never print
  a full customer phone on a page reachable by reference.
- `HasBookingQr::whatsappUrl()` — strips the trunk zero from local numbers
  (`0925…` → `218925…`) before building the `wa.me` link.
- Check-in: `POST /verify/{type}/{ref}/check-in` (`verify.check-in`). Type
  segments are `ticket` (cinema, what QR codes encode), `game`, `club`, `event`;
  `cinema` remains a legacy alias for the POST route.
- `@versioned('css/movies.css')` — Blade directive appending `?v=<filemtime>`
  (`app/Support/AssetVersion.php`). Use it for every `public/` asset.
- `resources/views/partials/meta.blade.php` — description/canonical/OG/Twitter
  tags. Standalone pages `@include` it; layout pages fill `@section('meta')`.
- Upload limits live in `config/uploads.php` (`movie_video_max_kb`,
  `image_max_kb`) and must match Livewire's temporary-upload rule.
- `.github/workflows/tests.yml` runs the suite on PHP 8.3 and 8.4.

## Treasury & revenue reporting

- `paid_at` (nullable datetime) on `bookings`, `game_bookings`, `club_bookings`,
  `event_bookings` — stamped automatically when a row flips to
  `payment_status = paid`, cleared when it flips back. Never set it by hand:
  call `markPaid()` / `markPending()`.
- `app/Models/Concerns/HasPaymentState` — model-level `saving` hook that stamps
  `paid_at`, plus `markPaid()`, `markPending()` and the `paidBetween($from, $to)`
  scope. Included in all four booking models, so resource actions, edit forms
  and seeders all record a cash-in date.
- `app/Support/Treasury` — the single source of truth for money figures.
  `activities()` maps `cinema|games|club|events` → label/model/icon/color;
  `forActivity()`, `summary($from, $to, $branchId)`, `dailySeries($from, $to)`,
  `todayTotal()`, `stalePending($days)`. Revenue is derived from the booking
  tables; there is no separate ledger to drift.
- Admin pages under `/admin` in the `الخزينة والتقارير` nav group:
  `treasury` (overview), `cinema-treasury`, `games-treasury`, `club-treasury`,
  `events-treasury`, `revenue-report`. Base class
  `app/Filament/Pages/Treasury/ActivityTreasury.php`; concrete pages only set
  `$activity`.
- `TreasuryOverview` unions the four booking tables into `treasury_rows` and
  queries it through the read-only `App\Models\TreasuryEntry` model. Each union
  branch computes `row_id` (`activity || '-' || id` on SQLite,
  `concat(...)` on MySQL) because the tables share id values and Filament needs
  a unique key to paginate/sort/search.
- `app/Support/CsvExport` — dependency-free CSV stream with a UTF-8 BOM so Excel
  renders Arabic. The report page also links to a printable view
  (`/admin/revenue-report/print`, registered via
  `Panel::authenticatedRoutes`) that the browser saves as PDF.
- Dashboard widgets: `TreasuryStatsOverview`, `RevenueChart`,
  `ActivityRevenueChart`. They are lazy-loaded, so their content only appears
  once mounted — assert on them with `Livewire::test(...)`, not `get('/admin')`.

## Conventions & gotchas

- All UI text is Arabic, `dir="rtl"`.
- Currency is **Libyan dinar (LYD)** — symbol `د.ل`, from `config/currency.php`.
  Store decimals; never hardcode the symbol. Format with `App\Support\Money`:
  `Money::format()` for exact amounts (Filament columns, tables), `Money::short()`
  for compact hero/card figures, `Money::label('السعر')` for form labels.
  Avoid Filament's `->money('LYD')` — it renders `LYD 15.000`, not `د.ل`.
- Customer booking is a **3-step wizard** in the movies modal: `data-panel="1|2|3"`
  (ticket → details → review), driven by `currentBooking.step` in `public/js/movies.js`.
  Step 2 blocks on incomplete fields; step 3 renders `#reviewCard` before POSTing.
- **Capacity**: `showtimes.seats_capacity` (per slot, default 60) guards cinema;
  `club_packages.capacity` / `event_packages.capacity` guard venue slots and are
  **0 = unlimited** so legacy packages keep working. Helpers live in
  `App\Support\SeatAvailability` (cinema) and `App\Support\SlotAvailability`
  (club/event). Club/Event bookings wrap the create in `DB::transaction` with
  `lockForUpdate()` on the package row so concurrent requests cannot oversell.
- **Rolling schedule**: showtimes are stored per concrete date, so the public grid
  expires once the seeded range runs out. `showtimes:generate --prune` tops up
  `config('cinema.schedule_horizon_days')` days and is scheduled nightly at 02:00
  in `routes/console.php`. Slots/seat capacity come from `config/cinema.php`.
- **WhatsApp links**: `HasBookingQr::internationalNumber()` normalizes phone input.
  Customers paste `+218…` while the country selector still shows +218, so the dial
  code is dropped when the number already starts with it (prevents `218218…`).
- `age_rating` options: الجميع, +7, +12, +16, +18.
- Blade: do NOT call `@json(...)` with a closure/arrow-fn — the parser breaks on
  `[...]` inside. Precompute JSON in a `@php` block instead.
- Filament resources need `User` to implement `FilamentUser` (`canAccessPanel`) or
  non-local environments return 403.
- Repeater state in tests is keyed by UUID, not numeric index.
- `composer.json` pins `config.platform.php` to `8.3.31` so the lock resolves
  Symfony 7.4; without it `composer install` fails on PHP 8.3.

## Data model (highlights)

- `Genre`, `Package` (name, seats_count, includes), `Movie` (status
  `available|coming_soon`, badge, poster gradients, accent_icon, release_date),
  `movie_package` pivot carries the per-movie `price`.
- `Showtime` — movie_id, day_of_week (0=Sunday..6=Saturday), start/end time, capacity.
- `Booking` — `booking_ref` (`CP-`), show_date, seats, price, payment_status,
  attendance_status. `GameBooking` (`GM-`), `ClubBooking` (`CL-`), `CafeBooking` (`CF-`).
- `Game` + `GamePrice` (duration tiers) + `PlayTime`; `Tournament` +
  `TournamentParticipant` + `TournamentMatch` (bracket built by `TournamentDraw`).
- `Payment` (polymorphic `paymentable`), `TreasuryTransaction`
  (direction in/out, category movie|game|club|cafe|…), `TreasuryClosing`.
- `Setting` (currency, treasury opening balance, TV rotate/refresh seconds),
  `Announcement`, `Video` (movie trailers/features, streamed via `MediaController`).

## Tests

- `tests/Feature/CinemaFlowTest.php` — public movies, booking validation, payload,
  admin pages render.
- `tests/Feature/GamesFlowTest.php` — public games, booking, draw bracket.
- `tests/Feature/AdminConsoleTest.php` — login/roles, every admin GET page, scan
  lookup, payment→treasury, refund, attendance gate, QR SVG, signed verify, daily
  closing, TV screen, public booking QR URL.
- `UserFactory` defaults to `role=admin`, `is_active=true`; use `->staff()` /
  `->cashier()` states for permission tests.

## Environment gotchas

- The sandbox exports `APP_ENV`, `APP_KEY`, `DB_CONNECTION` into `$_SERVER`. Laravel's
  env repository reads `$_SERVER` before `$_ENV`, so PHPUnit's `<env force="true">` alone
  is not enough — `phpunit.xml` therefore also pins them with `<server ... force="true">`.
  Without that, tests run as `APP_ENV=local`, CSRF is enforced and POST tests fail with 419.
- Run the app with `php artisan serve --host=0.0.0.0 --port=12000` (log: `storage/logs/serve.log`);
  `php-cli` may need reinstalling after an environment reset.

## Public design system (approved)

- Approved concept: **design 05 «زجاج ناعم» / Soft Glass** (`public/designs/05.html`).
- Implemented as a CSS layer `public/css/cp-public.css` loaded after `movies.css` /
  `games.css`: pastel gradient canvas, glass surfaces (`rgba(255,255,255,.72)` + blur),
  pill nav/buttons, 22px cards, soft far shadows. Night mode flips to `#0b1020` glass.
- TV screen: light by default, same tokens inline in `resources/views/tv/index.blade.php`.
- `public/site/club.html` + `cafe.html`: appended `<style>` block marked
  "Soft Glass — design 05".
- `Movie::fallbackGradient()` returns a varied deep palette (not red-only) so placeholder
  posters differ per movie.

## TV lobby screen (`/tv`)

- Layout: top bar (logo + brand, "now showing" pill, booking QR chip, theme/lang tools,
  clock) → 3×2 programme grid → progress bar + page dots + range → "coming soon" marquee.
- Cards come from Blade (`$movies` = available movies that have showtimes for `?day=N`);
  JS keeps the rendered cards in an array and pages through them, `PER_PAGE = 6`,
  rotation from `Setting::TV_ROTATE_SECONDS`, page reload from `TV_REFRESH_SECONDS`.
- `TvController` also passes `$comingSoon` (status `coming_soon`, ordered by release date)
  for the marquee. Poster hue is nudged per card so identical seeded reds still differ.
- Dark is the default theme here (cinematic); the light variant reuses the Soft Glass
  pastel tokens. Theme/lang controls carry `data-theme-set` so `cp-shell.js` handles them.
