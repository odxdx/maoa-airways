# MAOA Airways — Project Context

This document is the reusable project brief for people and AI agents creating presentations, diagrams, illustrations, screenshots, written explanations, or other materials about MAOA Airways. It records what the project actually contains and how to represent it accurately.

## 1. Project at a glance

- **Name:** MAOA Airways
- **Project type:** University web-programming course project
- **Product:** A small airline-booking website prototype
- **Primary purpose:** Demonstrate a complete web application flow: browse and filter flights, select a seat, create a booking, complete a simulated checkout, and manage trips. Administrators can manage flight listings and inspect bookings.
- **Implementation:** Server-rendered PHP pages, MySQL persistence, HTML, CSS, and small vanilla-JavaScript enhancements. No application framework or frontend build system is used.

### Short description

MAOA Airways is an educational airline-booking prototype for flights from Cairo to destinations in Egypt and abroad. It demonstrates flight search, cabin seat selection, account-based booking, simulated payment, trip management, and basic administrator operations.

### Intended audience

- Students and instructors discussing a web-programming project.
- Reviewers who need to understand the user experience, application architecture, data model, or implementation choices.
- Designers and AI agents creating project-specific diagrams, images, slides, or explanatory copy.

## 2. Important reality check

This is a **course prototype, not a real airline or commercial booking service**.

- No real tickets are sold.
- Checkout is simulated. The application validates card-field formats but does not contact a payment provider, charge a card, or store card details.
- Seeded accounts, passengers, bookings, flights, prices, and schedules are demonstration data. Do not present them as real customers, live inventory, actual airline operations, or market research.
- Cancellation changes the booking status and frees the seat. It does **not** make a real refund. Some interface copy mentions a refund, but the code has no payment processor or refund integration.
- Flight destinations and schedules are examples in the seed database, not a promise of service frequency or availability. In particular, homepage promotional copy should not be used as evidence that daily service is operated.
- The project name is **MAOA Airways**. Do not invent or expand what “MAOA” stands for.
- Do not describe the application as production-ready, deployed to a real airline operation, or integrated with a live payment system.

When a presentation uses sample screens or data, label the content as a **prototype**, **demo**, or **sample data** wherever a viewer might otherwise mistake it for a live service.

## 3. Product goals and scope

### Demonstrated capabilities

1. Discover upcoming flights by origin, destination, and date.
2. View flight time, route, price, and seat availability.
3. Select an available seat from a visual cabin map.
4. Create an account or sign in.
5. Create a pending booking and choose whether to pay now or later.
6. Validate a practice checkout and mark a booking paid.
7. View upcoming, past, and cancelled trips.
8. Cancel a future booking.
9. Give administrators flight-list, passenger-detail, and schedule-management screens.

### Out of scope / not implemented

- Real payment authorization, card storage, settlement, or refunds.
- Airline inventory feeds, real-time external schedules, or guaranteed route availability.
- Email verification, password reset, multi-factor authentication, or a full customer-profile system.
- Separate seat, payment, invoice, or ticket tables.
- External APIs or a public REST API.
- Mobile apps or a frontend framework.

Do not add these features to project descriptions, illustrations, or slide diagrams unless clearly marked as a **future idea** rather than current functionality.

## 4. Users and primary journeys

### Passenger

An unauthenticated visitor can browse and search. Authentication is required to submit a booking.

Typical journey:

1. Start on the homepage.
2. Search by origin, destination, and optional date, or open a flight from the departures board or destinations list.
3. Review matching flight details and open its seat map.
4. Choose an available seat and enter the passenger name.
5. Sign in or create an account if necessary.
6. Submit the booking. A successful booking starts with `pending` status.
7. Continue to the practice checkout to pay, or leave the booking pending and pay later from My trips.
8. View the booking under Upcoming, Past trips, or Cancelled.
9. Cancel a booking before its departure if it has not already been cancelled.

### Administrator

Administrators use a role-protected operations page to:

- Review upcoming, past, or all flights.
- Review flight-level passenger lists, seat occupancy, paid bookings, and collected demo revenue.
- Add flights with a flight number, origin, destination, departure and arrival times, price, and number of seat rows.
- Cancel or restore a future flight.

The admin screen is an application-management interface, not an airline operations-control system. Do not depict real aircraft tracking, dispatch, crew, airport, or payment-processor systems.

## 5. Pages and responsibilities

| Page / file | Responsibility |
| --- | --- |
| `index.php` | Homepage, hero/search form, upcoming departures board, destination list, booking steps, and flight-search CTA. |
| `flights.php` | Future flight results and filters for origin, destination, and date. |
| `seats.php` | Flight detail and seat map; validates and creates a pending booking. |
| `pay.php` | Authenticated practice checkout for the current passenger’s pending booking; offers pay-later navigation. |
| `dashboard.php` | Passenger trip summaries, upcoming/past/cancelled tabs, pay-later action, and cancellation. |
| `login.php` | Sign-in, session creation, role-based destination, and local `next` redirect handling. |
| `register.php` | Account creation and automatic sign-in. |
| `logout.php` | Destroys the session and redirects home. |
| `admin.php` | Role-protected flight administration, booking totals, passenger details, add-flight form, and cancel/restore controls. |
| `install.php` | Local one-time database initializer. It executes `database.sql`, which drops and recreates the database. |
| `config.php` | Shared database connection, session helpers, authorization, CSRF, escaping, dates, currency, and seat pricing. |
| `partials/header.php` | Shared document head, navigation, flash messages, and opening main element. |
| `partials/footer.php` | Shared decorative frieze and footer. |
| `assets/style.css` | Visual system, page layouts, responsive styles, and motion preferences. |
| `assets/app.js` | Progressive enhancements for navigation, search, seat selection, tabs, confirmations, dialogs, and checkout-field formatting. |
| `assets/logo.svg` | MAOA Airways winged-sun logo. |
| `database.sql` | MySQL schema, generated seat-lock constraint, demo users, flights, and bookings. |
| `docs/diagrams.md` | Editable Mermaid source and explanatory notes for the five project diagrams. |
| `docs/diagrams/*.svg` | Standalone rendered copies of the five diagrams, also embedded in the README. |

Most pages include `config.php` before using the database and include the shared header and footer for the site shell.

## 6. Main application flows

### Flight search

- The homepage search submits `from`, `to`, and `date` as GET parameters to `flights.php`.
- Origin and destination are partial, case-insensitive SQL `LIKE` matches.
- A date filter is applied only when it has the `YYYY-MM-DD` form.
- Search results are future flights. Cancelled flights can still appear in results, but are labeled and cannot be booked.
- An empty result has a message and a “Show all flights” link.
- Destination links on the homepage prefill the destination filter.

### Seat selection and booking

- A flight with `R` rows has `R × 6` seats, labelled A–F in each row.
- Rows 1–3 are business class; the remaining rows are economy.
- The seat map marks occupied seats as disabled and uses a legend for free, business, taken, and selected states.
- The server checks flight availability, seat syntax/range, passenger name, login, and CSRF token before inserting a booking.
- If another request books the seat at the same time, the unique database constraint rejects the duplicate; the page reports that the seat was taken.
- A newly created booking is pending and redirects to the practice checkout.
- The interface allows an authenticated passenger to select a seat before submission; guests are directed to sign in to book.

### Practice checkout

- The passenger must own the booking, and it must still be pending.
- The server checks a 13–19 digit card number, an `MM/YY` expiration format/date, a 3–4 digit CVC, and flight eligibility.
- Card fields are not written to the database and no request is sent to a payment provider.
- On a valid demo submission the booking becomes `paid` and `paid_at` is set.
- Pay later leaves the booking pending and returns the passenger to My trips.

### Trips and cancellations

- My trips requires sign-in and shows summary values for upcoming bookings, flown bookings, amounts due, and amounts paid.
- Trip groups are Upcoming, Past trips, and Cancelled. Cancelled bookings are grouped separately.
- A pending upcoming booking can be paid from the trip list.
- A passenger can cancel their own not-yet-departed booking if it has not already been cancelled.
- Cancellation changes status to `cancelled`; the generated seat lock becomes `NULL`, allowing that seat to be booked again.
- There is no actual refund operation.

### Admin operations

- `require_admin()` requires a signed-in user with the `admin` role.
- Flight list views can show upcoming, past, and all flights.
- Flight details show bookings/passengers and capacity/payment totals.
- Adding a flight validates an alphanumeric flight number of 3–8 characters, nonempty endpoints, arrival after departure, positive price, and 4–40 seat rows.
- Future flights can be toggled between scheduled and cancelled. This does not erase their bookings.

## 7. Data model and business rules

The application has three database tables:

### `users`

- `id`: auto-increment primary key.
- `name`, `email`, and `password` hash.
- `email` is unique.
- `role` is `user` or `admin`, defaulting to `user`.
- `created_at` defaults to the current timestamp.

### `flights`

- `id`: auto-increment primary key.
- `flight_no`, `origin`, `destination`.
- `depart_at`, `arrive_at`.
- `price` in EGP and `seat_rows`.
- `status`: `scheduled` or `cancelled`, defaulting to `scheduled`.
- A default flight has 20 rows; administrator-created flights accept 4–40 rows.

### `bookings`

- `id`: auto-increment primary key.
- `user_id` and `flight_id` foreign keys.
- `seat`, `passenger_name`, and `amount`.
- `status`: `pending`, `paid`, or `cancelled`, defaulting to `pending`.
- `created_at` and nullable `paid_at`.
- `seat_lock` is a stored generated column: it equals `seat` unless the booking is cancelled, when it is `NULL`.
- Unique key `(flight_id, seat_lock)` prevents two active bookings for the same seat on a flight while retaining cancelled booking history.
- Deleting a user or flight cascades to its bookings in the database.

### Pricing and capacity

- Six seats per row, arranged 3 seats, aisle, 3 seats.
- Rows 1 through 3 are business class.
- Business seat price is base flight price × `1.8` (80% more); economy uses the base price.
- Prices are displayed as whole-number formatted EGP values.
- Occupancy counts exclude cancelled bookings.

### Database and installation safety

- `database.sql` begins with `DROP DATABASE IF EXISTS maoa_airways`; re-importing it destroys and recreates the database and demo data.
- `install.php` is intended for a local, one-time setup and permits requests only from loopback addresses.
- The documented Laragon setup expects MySQL on localhost and a common local `root`/blank-password configuration. These are local development defaults, not safe production credentials.
- Before running the installer, confirm the database can be reset. Never recommend the installer as a routine server-start or troubleshooting step when data must be retained.

## 8. Architecture and implementation

- PHP renders page HTML on the server; there is no SPA/router framework.
- MySQL access uses PDO with exception mode and associative fetches.
- User-provided values in SQL are generally bound through prepared statements.
- HTML output is escaped by the shared `h()` helper, which uses `htmlspecialchars` with quotes and UTF-8.
- Passwords use PHP `password_hash()` and `password_verify()`.
- State-changing forms use a session-backed CSRF token (`csrf_field()` / `check_csrf()`).
- Successful login and registration regenerate the session ID.
- Admin actions are guarded by a shared role check.
- Flash messages are stored in the session and rendered once by the shared header.
- A small amount of vanilla JavaScript enhances otherwise server-rendered forms and interactions. Core pages remain usable without those enhancements where possible.
- The project has no Composer dependencies, npm package manifest, frontend build step, or required framework.

### Shared helpers in `config.php`

- `h($value)`: HTML-escape text.
- `user()`: return the signed-in user record from the session or `null`.
- `require_login()`: redirect guests to the sign-in page with a return path.
- `require_admin()`: require login and the admin role.
- `flash($message, $type)`: store or consume a one-time message.
- `csrf_field()` / `check_csrf()`: create and validate state-changing form tokens.
- `seat_price($flight, $seat)`: apply the business-class multiplier.
- `money($amount)`: format a value with `EGP`.
- `fdate($datetime, $format)`: format a date/time.
- `duration($from, $to)`: show elapsed time in hours and minutes.

## 9. Interface behavior and accessibility

`assets/app.js` implements:

- Mobile navigation toggle with `aria-expanded`.
- Origin/destination swap on the homepage.
- A departures-board letter shuffle when the board enters view.
- Live seat, class, and price summary updates.
- Keyboard-arrow navigation across My trips tabs.
- Confirmation before cancelling a booking or flight.
- Admin add-flight dialog open/close controls.
- Card-number grouping and automatic expiry slash formatting.
- Reduced-motion handling for the animated homepage scene.

The stylesheet includes responsive layouts at 900px and 760px breakpoints and a global `prefers-reduced-motion` rule. The shared shell includes a skip link, visible keyboard focus treatment, navigation labels, and semantic form labels/roles.

For generated materials, preserve the distinction between **business/economy**, **pending/paid/cancelled**, and **scheduled/cancelled flight** states. Do not use colour as the only explanation of a status; keep the label or legend.

## 10. Visual identity and tone

### Core aesthetic

The existing interface describes its palette as **“lapis, gold and papyrus.”** It combines airline/travel cues with restrained Egyptian/Nile-inspired references. Keep the result polished, warm, and editorial rather than turning it into a generic corporate airline template or an overloaded tourist poster.

### Brand colours

Use the CSS custom properties in `assets/style.css` as the source of truth:

| Token | Hex | Use |
| --- | --- | --- |
| `--night` | `#0B1B3A` | Deep navy backgrounds, header/footer, major dark panels. |
| `--lapis` | `#1F3C88` | Blue accents, links, focus/diagram outlines. |
| `--lapis-2` | `#2C4FA8` | Hover/secondary lapis. |
| `--lapis-tint` | `#E3E8F5` | Pale blue panels and business-seat backgrounds. |
| `--gold` | `#D4A84B` | Primary accent, actions, rules, arrows. |
| `--gold-2` | `#F3D88F` | Highlights on navy and secondary gold. |
| `--gold-text` | `#8A5F12` | Gold text on pale backgrounds. |
| `--sand` | `#F5EEDF` | Main warm page background. |
| `--sand-2` | `#EADFC8` | Secondary warm section backgrounds. |
| `--paper` | `#FFFCF5` | Cards and form surfaces. |
| `--line` | `#DCCDAF` | Borders and separators. |
| `--ink` | `#1C1A16` | Main body text. |
| `--ink-2` | `#5A5244` | Muted body text. |
| `--cream` | `#FFF4D6` | Text on navy. |
| `--carnelian` | `#A93D27` | Red/burnt-orange accent and error family. |
| `--turquoise` | `#17766D` | Nile-inspired green/teal accent. |
| `--warn` | `#94600A` | Warning text. |

Use colours with sufficient contrast. For status diagrams, pair colours with explicit state text.

### Type and graphic language

- **Marcellus** is the display/heading face.
- **DM Sans** is the primary interface/body face.
- A system monospace stack is used for the departures board and selected numerical data.
- Font files are local under `assets/fonts/`; do not assume a web font CDN.
- The logo is the supplied `assets/logo.svg`: a symmetrical gold winged sun. Use it without distortion, recolouring, or inventing a different mark.
- The homepage hero is an original inline SVG scene: sunset sky, pyramids at Giza, palms, a Nile line, stars, a plane, and animated contrail.
- A repeating multicolour frieze uses lapis, gold, turquoise, and carnelian at the footer and boarding pass.
- The UI uses rounded cards and controls, thin warm borders, generous spacing, ticket/boarding-pass motifs, and subtle motion.
- Existing writing is concise, friendly, and travel-oriented; city descriptions use evocative Egyptian travel references.

## 11. Demonstration data

`database.sql` inserts relative dates so that each fresh install has both upcoming and past examples. The sample network includes Cairo, Luxor, Aswan, Sharm El Sheikh, Hurghada, Alexandria, Dubai, Istanbul, and London. Seeded bookings show paid and pending states, different seats, and sample passenger names.

Treat all of this as fictional demonstration content. Relative dates shift when the database is freshly installed. Do not turn the seed set into a claim about a real flight timetable, passenger count, operational capacity, revenue, or customer base.

## 12. Local development reference

The README documents a Laragon workflow:

1. Start MySQL in Laragon.
2. Select a Laragon PHP installation with `pdo_mysql` enabled.
3. Run PHP's built-in development server from the project directory at `127.0.0.1:8000`.
4. Run `install.php` once only when intentionally creating a fresh database.
5. Open the local site and stop the development server with Ctrl+C when finished.

The README currently names a specific Laragon PHP version and local Windows project path. Those are machine-specific instructions; verify them against the environment before reproducing them in general documentation. The language-server PHP version may differ from the PHP version used by the local web server.

## 13. Source-of-truth order

When researching or creating a factual project artifact, use this precedence:

1. **Current implementation** (`*.php`, `config.php`, `assets/app.js`, `assets/style.css`) for actual behavior and visible interface.
2. **`database.sql`** for persisted fields, constraints, status enums, and seed data.
3. **`README.md`** for currently documented local setup and repository overview.
4. **`docs/diagrams.md`** for editable workflow/domain diagrams and their explanations.
5. **This file** as the creative brief and agent guidance; update it if the implementation changes.

If these sources disagree, inspect the code/schema and either correct this brief or label the difference. Never silently present a planned/future feature as implemented.

## 14. Guidance for AI agents creating slides, images, and documents

### Research and accuracy

1. Read this file first, then inspect the relevant PHP page, shared helper, stylesheet, or schema before making project-specific claims.
2. Treat the current repository as authoritative. Do not fill gaps with assumptions about real airlines or generic booking systems.
3. Keep facts, visual metaphors, and future proposals distinct. Label proposals “future work” or “possible extension.”
4. Do not imply that payment is real, a refund is issued, flight inventory is live, or sample schedules are guaranteed.
5. Avoid unsupported performance, security-certification, accessibility-compliance, usage, revenue, or business-success claims.
6. Never show passwords, card numbers, CVCs, database credentials, session tokens, or real personal information. Do not reproduce the README's demo login values in public-facing slides; use a neutral placeholder or a deliberately fictional mock screen.
7. Do not use the project as evidence of actual flights, airline facilities, aviation safety procedures, or actual passenger operations.

### Visual production

- Preserve the MAOA Airways name, existing logo, core palette, and typography. Do not invent a logo, acronym expansion, airline partner, aircraft livery, or secondary brand.
- For a slide deck, use a clear 16:9 layout unless the requester specifies another format. Keep titles readable, body copy concise, and detailed technical facts in speaker notes or appendix slides rather than shrinking text.
- Use a consistent grid, generous whitespace, clear hierarchy, and accessible contrast. Navy/cream is suitable for title or transition slides; papyrus/paper backgrounds suit diagrams and explanatory content; gold is an accent, not a substitute for readable text.
- Use original or properly licensed visual assets. If an AI-generated image is made, depict an illustrative prototype/travel context, not a fabricated screenshot of a real airline operation.
- Prefer the supplied SVG logo and vector diagrams. Keep diagrams editable where practical; do not rasterize small labels into unreadable images.
- Use explicit labels for all database states, roles, and flow branches. Use arrows to show direction and do not imply systems that are not in the repository.
- Add alt text or an equivalent description to meaningful images. Do not encode essential information by colour alone.
- For screenshots, use the local app with clearly fictional/sample data, crop browser chrome where appropriate, and check that no credentials or private data are visible.
- A slide should be understandable from a short spoken explanation. Avoid copying entire PHP/SQL files into presentation slides.

### Suggested course-presentation narrative

This is a suggested order, not a requirement:

1. **Title and scope:** MAOA Airways, a university booking prototype; state that no real tickets are sold.
2. **User problem / objective:** demonstrate a coherent booking journey across multiple pages and persistent state.
3. **Passenger experience:** homepage search → results → seat map → pending booking → simulated checkout → My trips.
4. **Interactive seat map:** six-seat rows, 3+aisle+3 arrangement, business rows 1–3, live price summary, unavailable seats.
5. **Architecture:** browser form requests → PHP page logic → PDO/MySQL; shared includes and vanilla-JS enhancements.
6. **Data model:** users, flights, bookings; explain foreign keys and generated unique seat lock.
7. **Reliability and validation:** prepared queries, escaped output, CSRF checks, role checks, validation, and handling of concurrent seat conflicts.
8. **Admin experience:** add flights, cancel/restore future flights, inspect passenger and booking summaries.
9. **Limits and responsible claims:** practice payment only, seeded schedule data, no actual refunds.
10. **Demo / conclusion:** demonstrate one booking flow with safe sample data and summarize the web-programming concepts shown.

Keep the presentation focused on the course-project learning goals: server-side rendering, forms and HTTP methods, sessions and roles, validation, relational data, constraints, and progressive enhancement.

### Recommended visual assets

- A coherent hero/title illustration inspired by the current sunset/Nile/pyramids scene.
- A passenger-flow diagram derived from `docs/diagrams.md`.
- A simplified three-table schema diagram emphasizing the booking foreign keys and seat-lock uniqueness.
- A seat-map illustration showing business/economy, aisle, and taken/free states.
- A layered architecture diagram showing browser, PHP pages/shared helpers, PDO, and MySQL.
- Optional screenshots of homepage, flight result, seat map, checkout, trip dashboard, and admin view, with sample content clearly identified.

The repository already has five color-themed Mermaid SVG diagrams in `docs/diagrams/`; reuse them when appropriate rather than redrawing facts inconsistently.

## 15. Final accuracy checklist

Before delivering any project-related artifact, verify:

- Does it clearly identify MAOA Airways as a university project/prototype?
- Does it distinguish simulated checkout from real payment?
- Does it avoid promising a real refund or live/daily flight service?
- Are roles, statuses, seat layout, pricing rule, and data relationships correct?
- Are any example passengers, figures, or flights clearly labeled as sample data?
- Does it preserve the existing Egyptian/Nile-inspired brand and logo?
- Are credentials, private data, and unsupported claims absent?
- Are future ideas visibly separated from features already in the code?
