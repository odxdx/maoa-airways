# MAOA Airways

A small airline booking site for a university web course. It uses plain PHP, HTML, CSS, JavaScript, and MySQL. There is no framework, dependency install, or frontend build step.

<img width="1917" height="1033" alt="image" src="https://github.com/user-attachments/assets/9b0ba888-a4a7-4928-8cc9-524543c469e9" />


## Run locally with Laragon

The steps below run this project from its current folder, `D:\Study\web-project\maoa-airways`, so you can edit the files here without copying them.

1. Open Laragon and click **Start All**. Confirm that MySQL is running. The app will use Laragon's MySQL; the PHP development server below serves the site.
2. In Laragon, choose **Menu > PHP > Version > 8.3.26**, then open **Laragon > Terminal**. This PHP version has the `pdo_mysql` driver enabled in this setup. Run `php -m` and confirm `pdo_mysql` appears in the list before continuing.
3. In a Command Prompt-style terminal, run:

   ```bat
   cd /d "D:\Study\web-project\maoa-airways"
   php -S 127.0.0.1:8000
   ```

   If your Laragon terminal is PowerShell, use `Set-Location 'D:\Study\web-project\maoa-airways'` instead of the `cd` line. Leave the terminal open while developing. If `php` is not recognized or `pdo_mysql` is missing, select a Laragon PHP version with the `pdo_mysql` extension enabled before starting the server.

4. **First run only:** open <http://127.0.0.1:8000/install.php>. Wait for the "Database ready" message.
5. Open <http://127.0.0.1:8000/> to use the app.
6. To stop the PHP server, focus its terminal and press **Ctrl+C**. Start it again with the same commands next time.

The current database settings in `config.php` and `install.php` expect MySQL at `localhost` with user `root` and a blank password, which is Laragon's common default. If your MySQL credentials differ, update both files before running the installer.

> **Warning:** `install.php` executes `database.sql`, which drops and recreates the entire `maoa_airways` database and its demo data. Run it only when setting up a fresh database. Do not revisit it to start the site or to troubleshoot if you need to keep existing data.

### Demo accounts

| Role | Email | Password |
| --- | --- | --- |
| Passenger | sara@example.com | user123 |
| Admin | admin@maoa.com | admin123 |

### Development loop

- Keep Laragon's MySQL running and the PHP server terminal open.
- Edit the PHP, CSS, or JavaScript files in this folder, then refresh the page.
- If PHP reports a syntax error, check the named PHP file in Laragon Terminal with `php -l filename.php`.
- The checkout is a practice flow: it validates made-up card fields and records a booking as paid; it does not charge a card or save card details.

## Project map

| File/folder | Purpose |
| --- | --- |
| `Project-context.md` | Detailed project facts and guidance for future presentations, visuals, and AI agents |
| `config.php` | Database connection, session, and shared helper functions |
| `database.sql` | Database schema and demo data; destructive when re-run |
| `install.php` | Local one-time database initializer |
| `index.php` | Home page and flight search entry point |
| `flights.php` | Flight search results |
| `seats.php` | Seat map and pending booking creation |
| `pay.php` | Practice checkout |
| `dashboard.php` | Passenger trip list, payment-later, and cancellation |
| `admin.php` | Admin flight operations and passenger lists |
| `login.php`, `register.php`, `logout.php` | Account and session flows |
| `partials/` | Shared page header and footer |
| `assets/` | CSS, JavaScript, logo, and fonts |

## Diagrams

The following color-themed diagrams are embedded here for quick reference. Each is also available as a standalone SVG in [`docs/diagrams/`](docs/diagrams/) and can be opened or downloaded on its own. The editable Mermaid source and implementation notes are in [docs/diagrams.md](docs/diagrams.md).

### 1. Local development startup

![Local development startup workflow](docs/diagrams/local-development-startup.svg)

### 2. Passenger booking workflow

![Passenger booking workflow](docs/diagrams/passenger-booking-workflow.svg)

### 3. Book and pay sequence

![Sequence diagram for booking and paying](docs/diagrams/book-and-pay-sequence.svg)

### 4. Domain model

![UML-style user, flight, and booking domain model](docs/diagrams/domain-model.svg)

### 5. Entity-relationship diagram

![Database entity-relationship diagram](docs/diagrams/entity-relationship.svg)

## Important implementation details

- Passwords use PHP's `password_hash()` / `password_verify()`, and database reads/writes use prepared statements.
- State-changing forms use CSRF tokens.
- A booking belongs to exactly one user and one flight. The database unique key on `(flight_id, seat_lock)` prevents two non-cancelled bookings from taking the same seat; cancelling a booking makes its generated `seat_lock` `NULL`, freeing that seat.
- Payment is not a separate entity or payment-provider integration. It updates the booking from `pending` to `paid` and sets `paid_at`.
