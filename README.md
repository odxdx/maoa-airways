# MAOA Airways

A small airline booking site for a university web course. Plain HTML, CSS, JavaScript and PHP with MySQL. No frameworks, no build step.

## What it does

- **Landing page** with an animated night scene over Giza, a flight search and a live departures board
- **Flights**: search by city and date
- **Seat map**: see the whole cabin, pick a seat (rows 1–3 are business class)
- **Payment**: a practice checkout (nothing is charged or stored)
- **My trips**: upcoming flights, pay later, cancel, past trips and cancelled bookings
- **Admin**: every flight with times, passenger count and revenue, the passenger list per flight, add or cancel flights

## Run it with XAMPP

1. Start **Apache** and **MySQL** in the XAMPP control panel.
2. Put this folder in `C:\xampp\htdocs\maoa` (or link it there).
3. Open <http://localhost/maoa/install.php> once to create the database.
   You can also import `database.sql` in phpMyAdmin instead.
4. Open <http://localhost/maoa/>.

Demo accounts:

| Role | Email | Password |
| --- | --- | --- |
| Passenger | sara@example.com | user123 |
| Admin | admin@maoa.com | admin123 |

## Files

| File | What it is |
| --- | --- |
| `config.php` | Database connection, session and helper functions |
| `database.sql` | Tables and demo data |
| `index.php` | Landing page |
| `flights.php` | Flight search results |
| `seats.php` | Seat map and booking |
| `pay.php` | Payment |
| `dashboard.php` | Passenger dashboard |
| `admin.php` | Admin dashboard |
| `login.php`, `register.php`, `logout.php` | Accounts |
| `partials/` | Shared header and footer |
| `assets/` | CSS, JavaScript, logo and fonts |

## How a few things work

- Passwords are stored with `password_hash()`, and every query uses prepared statements.
- Each form carries a CSRF token.
- A seat can't be double-booked: the `bookings` table has a unique key on flight + seat that ignores cancelled bookings.
