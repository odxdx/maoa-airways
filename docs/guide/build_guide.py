# Builds CODE_GUIDE.html (and from it CODE_GUIDE.pdf) from the real source files.
# Code blocks are read from the files by line number, so rerun this after changing the code:
#   python docs/guide/build_guide.py
# then print the HTML to PDF (the script does it with Chrome/Edge if it finds one).
import html, pathlib, re, shutil, subprocess

ROOT = pathlib.Path(__file__).resolve().parents[2]

def S(file, a, b, title, text):
    return dict(file=file, a=a, b=b, title=title, text=text)

CHAPTERS = [
dict(file="database.sql", kind="SQL", role="Creates the database: three tables and some demo data.",
intro="Everything the site remembers lives in three tables. **users** are the people who log in, **flights** are the trips MAOA sells, and **bookings** connect the two: one row means one person has one seat on one flight.",
steps=[
S("database.sql", 1, 4, "Start from a clean database",
"`DROP DATABASE IF EXISTS` deletes the old database if there is one, then `CREATE DATABASE` makes a new, empty one. `utf8mb4` lets it store any character, including Arabic names and emoji.\n\n`USE maoa_airways` tells MySQL that the next commands are for this database."),
S("database.sql", 6, 13, "The users table",
"- `id INT AUTO_INCREMENT PRIMARY KEY`: every user gets a number (1, 2, 3...) that MySQL picks automatically.\n- `email ... UNIQUE`: two accounts can't use the same email.\n- `password VARCHAR(255)`: holds a *hash* of the password, never the password itself.\n- `role ENUM('user','admin')`: the column can only be one of these two words. That's how the site knows who may open the admin page."),
S("database.sql", 15, 25, "The flights table",
"One row per flight. `depart_at` and `arrive_at` are full date and time values. `price` uses `DECIMAL(10,2)`, the right type for money because it never rounds wrongly.\n\n`seat_rows` is how many rows the plane has. Each row has 6 seats (A to F), so a 20-row plane has 120 seats. `status` lets the admin cancel a flight without deleting it."),
S("database.sql", 27, 42, "The bookings table and the seat lock",
"`user_id` and `flight_id` are **foreign keys**: they must point to a real user and a real flight. `ON DELETE CASCADE` means that if a flight is deleted, its bookings go with it.\n\n`status` moves through `pending` (booked, not paid) → `paid`, or → `cancelled`.\n\nThe clever part is lines 38–39:\n- `seat_lock` is calculated by MySQL itself: it copies the seat (like `5A`), but becomes `NULL` when the booking is cancelled.\n- `UNIQUE KEY one_seat (flight_id, seat_lock)` forbids two rows with the same flight and the same seat.\n- `NULL` never counts as a duplicate, so cancelled bookings don't block the seat. Someone else can book it again."),
S("database.sql", 44, 47, "Demo accounts",
"Two users to test with. The long `$2y$10$...` text is the hash of `admin123` and `user123`, made with PHP's `password_hash()`. Nobody can turn a hash back into the password. The site checks a login by hashing what you type and comparing."),
S("database.sql", 49, 53, "Demo flights that never go out of date",
"Instead of fixed dates, each flight is placed relative to today: `DATE_ADD(CURDATE(), INTERVAL '2 08:30' DAY_MINUTE)` means \"two days from today at 08:30\". So whenever you run the installer, there are always upcoming flights to book, and the ones made with `DATE_SUB` are always in the past (for the Past trips tab)."),
S("database.sql", 62, 68, "Demo bookings",
"A few bookings so the dashboards aren't empty. For example, the first row says user 2 (Sara) has seat 7A on flight 9, paid 30 days ago. The last one is still `pending`, so the admin page shows an unpaid passenger."),
]),

dict(file="config.php", kind="PHP", role="Shared setup that every page loads first.",
intro="Every page begins with `require 'config.php';`. This file connects to the database, starts the session (how PHP remembers who is logged in), and defines small helper functions so the pages don't repeat the same code.",
steps=[
S("config.php", 1, 11, "Session and settings",
"`session_start()` gives each visitor a session: a small box of data on the server, linked to the browser by a cookie. The logged-in user is kept in it.\n\n`const` lines are fixed settings. Putting them here means you change them in one place: for example, change `BUSINESS_ROWS` to 5 and the whole site has 5 business rows."),
S("config.php", 13, 22, "Connecting to MySQL",
"`new PDO(...)` opens the connection and stores it in `$db`, which every page then uses.\n- `ERRMODE_EXCEPTION`: if a query fails, PHP stops with a clear error instead of silently continuing.\n- `FETCH_ASSOC`: rows come back as arrays with column names, so you write `$flight['price']`.\n\nIf the connection fails (MySQL off, or no database yet), the page shows a message pointing to `install.php`."),
S("config.php", 24, 35, "h(), user() and the login guards",
"- `h($s)` turns characters like `<` into `&lt;` before printing. If someone names themselves `<script>`, it shows as text and never runs. Every value from the database or the user is printed through `h()`.\n- `user()` returns the logged-in user from the session, or `null`.\n- `require_login()` sends guests to the login page and remembers where they were going (`?next=`).\n- `require_admin()` also checks the role, and sends normal users away from the admin page."),
S("config.php", 37, 42, "Flash messages",
"A \"flash\" is a message that shows once on the next page, like \"Paid. Seat 5A is yours\". Called with a message, it saves it in the session. Called with nothing (by the header), it returns the message and deletes it, so it won't show again on refresh."),
S("config.php", 44, 51, "CSRF protection",
"CSRF is when another website secretly submits a form to our site using your logged-in session (for example, a hidden \"cancel booking\" form).\n\nThe fix: `csrf_field()` puts a random secret token into every form we print. `check_csrf()` runs when a form is submitted and rejects it if the token is missing or wrong. Another website can't know the token, so its fake forms fail. `hash_equals` compares the two safely."),
S("config.php", 53, 64, "Price and formatting helpers",
"- `seat_price()`: `(int)'2C'` gives 2, the row number. Rows 1–3 cost the price × 1.8; the rest cost the normal price.\n- `money(1450)` → `1,450 EGP`.\n- `fdate()` formats a date, by default like `Mon 7 Dec, 08:30`.\n- `duration()` subtracts the two times in minutes and prints hours and minutes, like `1h 05m`."),
]),

dict(file="install.php", kind="PHP", role="Builds the database the first time.",
intro="You open this page once. It reads `database.sql` and runs it. Be careful: running it again wipes all bookings and starts from the demo data.",
steps=[
S("install.php", 1, 10, "Run database.sql",
"Line 3 only allows the page to run from your own computer (`127.0.0.1` is \"this machine\"), so nobody else can reset your database.\n\nIt connects to MySQL *without* choosing a database (none exists yet), reads the whole SQL file with `file_get_contents`, and runs it with `exec`. If anything goes wrong, the `catch` block prints the error and a hint instead of a blank page."),
]),

dict(file="partials/header.php", kind="PHP + HTML", role="The top of every page: <head>, logo, menu, messages.",
intro="Instead of copying the same menu into every page, each page sets a `$title` and includes this file. Change the menu here and it changes everywhere. `partials/footer.php` does the same for the bottom of the page.",
steps=[
S("partials/header.php", 1, 8, "Who is visiting, and which page",
"`$u` is the logged-in user (or `null`). `$page` is the current file name, like `flights.php`.\n\n`nav_link()` prints a menu link and adds `aria-current=\"page\"` when it points to the page you're on. The CSS underlines that link in gold, and screen readers announce it as the current page."),
S("partials/header.php", 10, 22, "The <head>",
"The page title comes from the `$title` each page sets. The logo SVG doubles as the browser tab icon. The stylesheet and JavaScript are linked here once. `defer` makes the script wait until the HTML has loaded, so it can find the elements it needs."),
S("partials/header.php", 33, 44, "A menu that changes with the user",
"Everyone sees **Flights**. Then an `if` decides the rest:\n- logged in: **My trips**, plus **Admin** only if the role is admin, a greeting with the first name, and **Log out**;\n- guest: **Log in** and **Create account**."),
S("partials/header.php", 47, 50, "Showing the flash message",
"`flash()` returns the waiting message, if there is one. Its type (`ok` or `bad`) becomes a CSS class, so success is green and errors are red. `role=\"status\"` makes screen readers read it out. Then `<main>` opens; the page's own content goes inside it."),
S("partials/footer.php", 1, 14, "The footer",
"Closes `<main>`, then draws the footer: the coloured stripe (`frieze`, inspired by Egyptian tomb wall borders), the logo, and the year, which `date('Y')` keeps current automatically. It ends the `<body>` and `<html>` that the header opened."),
]),

dict(file="index.php", kind="PHP + HTML + SVG", role="The landing page: animated hero, search, departures board.",
intro="The home page loads three things from the database, then draws them. The animated scene at the top is pure SVG, so no images or video are needed.",
steps=[
S("index.php", 4, 16, "Three queries",
"- `$next`: the next 6 departures. `LEFT JOIN` with bookings and `COUNT(b.id)` count how many seats are taken, so `seat_rows * 6 - COUNT` gives seats left.\n- `$cities`: every city that appears as an origin or a destination. `UNION` joins the two lists and removes duplicates.\n- `$places`: each destination with its cheapest upcoming price, for \"Where we fly\"."),
S("index.php", 29, 32, "Same stars every time",
"The stars are placed with random numbers. `mt_srand(7)` fixes the starting point of the random generator, so the \"random\" numbers are the same on every visit and the sky doesn't jump around when you refresh."),
S("index.php", 59, 64, "Drawing the sky",
"The `<rect>` is the sky, filled with a gradient from night blue to sunset orange (defined in `<defs>` above). The `for` loop prints 70 small circles as stars at random positions. Every fifth star gets the `twinkle` class, and a CSS animation fades it in and out."),
S("index.php", 83, 93, "The flying plane",
"`#route` is an invisible curved path across the sky.\n- The contrail is the same curve drawn as a dashed line. Animating `stroke-dashoffset` from 1 to 0 makes the line \"draw itself\".\n- The plane is a small shape. `<animateMotion>` moves it along `#route`, and `rotate=\"auto\"` turns its nose to follow the curve.\n- Both take 16 seconds and loop forever. This is SVG's own animation, so it needs no JavaScript."),
S("index.php", 100, 118, "The search form",
"`action=\"flights.php\" method=\"get\"` sends the search to the flights page in the URL, like `flights.php?from=Cairo&to=Luxor`.\n\n`list=\"cities\"` connects the inputs to the `<datalist>` at the bottom, so the browser suggests city names as you type. The date can't be before today because of `min`. The swap button is `type=\"button\"`, so it doesn't submit the form; JavaScript swaps the two fields."),
S("index.php", 132, 142, "The departures board",
"A `foreach` prints one row per flight. Each row is a link to that flight's seat map.\n\nThe seats cell picks a colour class: red when cancelled, orange when fewer than 20 seats are left, green otherwise. `data-flap` stores the real text; JavaScript uses it for the flipping-letters effect."),
S("index.php", 154, 162, "Where we fly",
"For each destination: a link to the flights page already filtered to that city. `urlencode` makes names with spaces safe in a URL (`Sharm El Sheikh` → `Sharm+El+Sheikh`). The short description comes from the `$blurbs` array; `?? ''` prints nothing if a city has no description."),
]),

dict(file="register.php", kind="PHP + HTML", role="Create a new account.",
intro="The top half handles the submitted form, the bottom half shows it. The same pattern is used on most pages: **check the input, save, redirect**.",
steps=[
S("register.php", 4, 16, "Check the input",
"Each rule adds a message to `$errors` if it fails: name too short, email not valid (`filter_var` with `FILTER_VALIDATE_EMAIL`), password under 6 characters.\n\nOnly if those pass does it ask the database whether the email is already taken. All errors are shown together, so the user fixes everything at once."),
S("register.php", 17, 25, "Create the account and log in",
"`password_hash()` turns the password into a hash before saving. The real password is never stored.\n\n`session_regenerate_id(true)` gives the browser a new session ID at login. It stops an attack where someone plants a known session ID before you log in. Then the user is stored in the session, a welcome flash is set, and the browser is redirected to the flights page."),
S("register.php", 36, 39, "Keeping what the user typed",
"If there were errors, the form is shown again with the name and email filled back in (`value=\"<?= h($_POST['name'] ?? '') ?>\"`), so they don't have to retype them. The password is never filled back in."),
]),

dict(file="login.php", kind="PHP + HTML", role="Log in, and logout.php to log out.",
intro="Login checks the email and password, saves the user in the session, and sends them where they were going.",
steps=[
S("login.php", 3, 6, "Where to go after login",
"`$next` is the page the user was trying to open, like `/seats.php?flight=3`. The regex only accepts paths that start with one `/`, a page on *this* site. Without that check, a link like `login.php?next=https://evil.com` could send users to a fake site after they log in."),
S("login.php", 8, 20, "Checking the password",
"Find the user by email, then `password_verify()` hashes the typed password and compares it with the stored hash.\n\nThe error message doesn't say whether the email or the password was wrong. That way nobody can use the login form to find out which emails have accounts.\n\nOn success, admins go to `admin.php`, passengers to `dashboard.php`, unless `$next` says otherwise."),
S("logout.php", 1, 4, "Logging out",
"`session_destroy()` deletes the session, so the server forgets who you were. Then it sends you to the home page. That's the whole file."),
]),

dict(file="flights.php", kind="PHP + HTML", role="Search results: upcoming flights matching From, To and Date.",
intro="The search form sends its values in the URL. This page builds a query from whichever fields were filled in and prints each flight as a ticket.",
steps=[
S("flights.php", 3, 10, "Read the search and start the query",
"`$_GET['from'] ?? ''` reads `from` from the URL, or an empty string if it's missing. `trim` removes spaces at the ends.\n\nThe base query lists every future flight with its seats left. It's the same counting trick as the home page: all seats minus active bookings."),
S("flights.php", 11, 18, "Add only the filters that were filled in",
"Each `if` adds one `AND` condition to the SQL and puts its value into `$args`.\n- The `?` is a **placeholder**. The values are sent to MySQL separately with `execute($args)`, so whatever someone types can never change the SQL itself. This is called a *prepared statement* and it prevents **SQL injection**.\n- `LIKE '%cai%'` matches anywhere in the name, so typing \"cai\" finds Cairo.\n- The date is only used if it looks like `2026-12-25`; anything else is ignored."),
S("flights.php", 37, 45, "Nothing found",
"If `$flights` is empty, the page shows a friendly message and a button to clear the search, instead of an empty list. Otherwise it says how many flights were found, adding an \"s\" for more than one."),
S("flights.php", 47, 63, "Each flight as a ticket",
"`foreach ($flights as $i => $f)` loops over the results; `$i` is the position (0, 1, 2...).\n\n`style=\"--i:...\"` hands that position to the CSS, which delays each ticket's slide-in a little more than the one before. Departure and arrival times are printed with `fdate()`, the flight length with `duration()`."),
S("flights.php", 64, 75, "The ticket stub",
"The right side of the ticket shows the flight number and price, then one of three things:\n- **Cancelled**, if the admin cancelled it;\n- **Full**, if no seats are left;\n- otherwise the number of seats left (orange when under 20) and a **Choose seat** button that opens `seats.php` for this flight."),
]),

dict(file="seats.php", kind="PHP + HTML", role="The seat map: pick a seat, enter the passenger, create the booking.",
intro="This one file does two jobs. When you open it (GET), it draws the plane. When you click \"Continue to payment\" (POST), it checks your choice and saves a booking.",
steps=[
S("seats.php", 3, 8, "Load the flight",
"`(int)` turns the id into a whole number; anything strange becomes 0, and no flight has id 0. If the flight isn't found, you're sent back with an error.\n\n`$open` is true only if the flight is scheduled *and* still in the future. Every booking check below uses it."),
S("seats.php", 11, 19, "Check the booking request",
"This only runs when the form was submitted (`POST`). In order:\n- you must be logged in, and the CSRF token must match;\n- the seat must look like `12C`: a row from 1 to the last row (`[1-9]` stops a leading zero like `05A`) and a letter A–F;\n- the passenger name must be at least 2 characters.\n\nThe first rule that fails sets `$error`, and the page is shown again with that message."),
S("seats.php", 20, 30, "Save the booking",
"The booking is inserted as `pending`. The price comes from `seat_price()` on the server, never from the browser, because a user could edit the browser's numbers.\n\nIf two people click the same seat at the same moment, the database's unique seat lock accepts only one. The other insert fails with error code `23000` (duplicate), which is caught here and turned into \"Seat 5A was just taken\".\n\nOn success, the browser goes to `pay.php` with the new booking's id."),
S("seats.php", 33, 36, "Which seats are taken?",
"This gets the list of booked seats, like `['2C', '12D']`. `array_flip` swaps it to `['2C' => 0, '12D' => 1]`, so checking a seat is a quick `isset($taken['2C'])` instead of searching the list every time."),
S("seats.php", 64, 75, "Drawing the cabin",
"Two loops: the outer `for` goes row by row, the inner `foreach` goes through the letters A–F.\n- Rows 1–3 get the `biz` class (blue, taller seats); before row 4 an \"Economy\" divider is printed.\n- After seat C (`$i === 3`) the row number goes in the aisle.\n- Each seat is a hidden **radio button** inside a label. Radio buttons mean only one seat can be chosen, and they work with the keyboard for free. CSS draws the visible square.\n- Taken seats are `disabled`, so they can't be picked.\n- `data-price` gives JavaScript the price to show in the summary."),
S("seats.php", 86, 98, "The booking summary",
"Seat, class and total start empty; JavaScript fills them in when you click a seat. The passenger name starts as your account name, which you can change (you might book for someone else).\n\nGuests see **Log in to book** instead of the button. It links to login with `?next=` set to this page, so they come straight back afterwards."),
]),

dict(file="pay.php", kind="PHP + HTML", role="Practice checkout: marks a pending booking as paid.",
intro="No real money moves here. The page checks that the card details *look* valid, never saves them, and changes the booking from `pending` to `paid`.",
steps=[
S("pay.php", 3, 10, "Load your booking, and only yours",
"The query joins the booking with its flight to get the route and time. The important part is `AND b.user_id = ?` with your own id. Without it, you could change `?id=12` to `?id=13` in the address bar and see or pay someone else's booking.\n\nBookings that aren't `pending` (already paid or cancelled) can't be paid again."),
S("pay.php", 13, 20, "Check the card fields",
"- Card number: spaces removed with `preg_replace`, then 13 to 19 digits.\n- Expiry: must match `MM/YY`. A card is valid until the end of its month, so `mktime` builds the first day of the *next* month and checks it's still in the future.\n- CVC: 3 or 4 digits.\n- The flight must still be scheduled and not departed.\n\nEvery problem is added to `$errors`, so all of them are shown together."),
S("pay.php", 21, 26, "Mark it paid, then redirect",
"`WHERE ... AND status = 'pending'` means that even if the form is sent twice, only the first one changes anything, so you can't pay twice.\n\nAfter saving, the page **redirects** to the dashboard instead of printing a page. This is called *Post/Redirect/Get*: if you press refresh on the dashboard, the browser doesn't submit the payment again."),
S("pay.php", 36, 51, "The boarding pass",
"A dark card at the top shows who is flying, the route, flight number, seat and departure, all from the booking you loaded. Every value goes through `h()` before printing."),
S("pay.php", 54, 61, "The form",
"Errors appear above the fields. `inputmode=\"numeric\"` shows a number keypad on phones. JavaScript adds a space every four card digits and the `/` in the expiry while you type. **Pay later** just goes to My trips, where the booking waits as \"Unpaid\"."),
]),

dict(file="dashboard.php", kind="PHP + HTML", role="My trips: upcoming, past and cancelled bookings, with pay and cancel.",
intro="A passenger's home. It loads all their bookings once, sorts them into three groups in PHP, and shows them in tabs.",
steps=[
S("dashboard.php", 6, 16, "Cancelling a booking",
"One `UPDATE` does all the checks at once: the booking must be **yours** (`user_id`), **not already cancelled**, and the flight **not departed** yet (`depart_at > NOW()`).\n\n`rowCount()` says how many rows changed. 1 means it worked; 0 means one of the checks failed, so a different message is shown. Then it redirects back (Post/Redirect/Get again). Because `seat_lock` becomes `NULL`, the seat is free for others straight away."),
S("dashboard.php", 18, 30, "Sort bookings into tabs",
"All your bookings come back sorted by date. The `foreach` puts each one into a group: cancelled, still to come, or already flown. Past trips are reversed so the most recent is first.\n\nThe totals use `array_map` and `array_sum`: \"paid so far\" adds paid amounts, and \"to pay\" adds pending amounts of upcoming trips."),
S("dashboard.php", 36, 64, "trip_card(): one card, used three times",
"A small function that prints one booking. All three tabs use it, so the card is written once. `$actions` decides whether to show buttons: only upcoming trips get **Pay now** (if unpaid) and **Cancel**.\n\n`data-confirm` holds a question. JavaScript shows it in a pop-up before the cancel form is sent, so you can't cancel by accident."),
S("dashboard.php", 81, 93, "Tabs",
"Three buttons with `role=\"tab\"`, each linked to a panel with `aria-controls`. Only the first panel is visible at the start; the others have `hidden`. JavaScript switches them on click or with the arrow keys. Each tab shows a count, and each empty panel shows a friendly message instead of nothing."),
]),

dict(file="admin.php", kind="PHP + HTML", role="Admin: all flights, passenger counts, revenue, add and cancel flights.",
intro="Only admins get in, because the page starts with `require_admin()`. It has two views: the list of all flights, and the passenger list of one flight (`admin.php?flight=3`).",
steps=[
S("admin.php", 5, 20, "Add a flight",
"The form values are checked in one long condition: flight number of 3–8 letters or digits, origin and destination filled in, arrival after departure, a price above 0, and 4 to 40 rows. If everything is fine, the flight is inserted with a prepared statement; otherwise an error flash explains what to check."),
S("admin.php", 21, 27, "Cancel or restore a flight",
"`IF(status = 'scheduled', 'cancelled', 'scheduled')` flips the status in one query: a scheduled flight becomes cancelled, and a cancelled one is restored. The flight isn't deleted, so passengers still see it, marked \"MAOA cancelled this flight\"."),
S("admin.php", 29, 39, "Flights with passenger counts and revenue",
"`$show` picks upcoming, past or all flights.\n\nIn MySQL, `b.status = 'paid'` is 1 when true and 0 when false, so `SUM(b.status = 'paid')` counts paid bookings. `SUM(CASE WHEN ... THEN b.amount END)` adds up only the paid amounts, and `COALESCE(..., 0)` turns \"nothing\" into 0 for flights with no bookings.\n\n`$where` is only ever one of three fixed strings, never user text, so putting it into the SQL directly is safe."),
S("admin.php", 41, 45, "The four numbers at the top",
"One query with four small sub-queries, each counting something different: upcoming flights, active passengers, money collected and customer accounts."),
S("admin.php", 47, 58, "One flight's passenger list",
"When the URL has `?flight=3`, it loads that flight and every booking on it, joined with `users` to show who booked. The order puts cancelled bookings last, then sorts by row number (`CAST(seat AS UNSIGNED)` turns `12D` into 12) so seat 2 comes before seat 10."),
S("admin.php", 122, 135, "A row in the flights table",
"`$n` is the number of passengers (paid plus unpaid), `$cap` the total seats. The small bar's width is `$n / $cap * 100` percent, so a half-full plane shows a half-filled bar.\n\nThe status badge shows Cancelled, Landed (departure is in the past) or Scheduled."),
S("admin.php", 152, 174, "The Add flight dialog",
"`<dialog>` is a pop-up window built into HTML. JavaScript opens it with `showModal()` when you click **Add flight**. The browser also checks the fields first (`required`, `min`, `max`, `pattern`), but the PHP check above is the one that really counts, because browser checks can be skipped."),
]),

dict(file="assets/app.js", kind="JavaScript", role="Small extras in the browser. Every page still works without it.",
intro="JavaScript only adds comfort: live totals, tabs, animations, nicer typing. If it doesn't load, every form still works, because PHP does all the real work.",
steps=[
S("assets/app.js", 1, 5, "Shortcuts",
"`$` finds one element, `$$` finds all matching elements as an array. `reduced` is true when the user has asked their device for less motion; animations are skipped for them. `egp(1450)` gives `1,450 EGP`."),
S("assets/app.js", 7, 22, "Mobile menu, calm plane, swap button",
"- The menu button flips `aria-expanded` and a class on `<body>`; CSS shows or hides the menu from that class.\n- For people who prefer less motion, the SVG animation is paused with the plane mid-sky.\n- The swap button swaps the From and To values in one line, using array destructuring."),
S("assets/app.js", 24, 43, "Flipping letters on the departures board",
"`flip()` runs every 45 ms: each letter shows a random character until its turn comes, then settles on the real one, left to right, like an old airport board.\n\n`IntersectionObserver` waits until the board scrolls into view before starting, and each cell starts 70 ms after the previous one."),
S("assets/app.js", 45, 56, "Live seat summary",
"Whenever anything in the seat form changes, `update()` finds the checked seat and writes its number, its class (Business if it's inside a `.biz` row) and its price from `data-price` into the summary panel."),
S("assets/app.js", 58, 75, "Tabs",
"`select()` marks one tab as selected, shows its panel and hides the others. The arrow keys move to the next or previous tab; `%` wraps around from the last tab to the first. This is the keyboard behaviour screen-reader users expect from tabs."),
S("assets/app.js", 77, 93, "Confirm, dialog and card formatting",
"- Any form with `data-confirm` asks first; clicking Cancel in the pop-up stops the submit (`preventDefault`).\n- `data-open` / `data-close` buttons open and close the admin dialog.\n- The card field removes non-digits and adds a space after every 4 digits; the expiry field adds the `/` after the month."),
]),

dict(file="assets/style.css", kind="CSS", role="The whole look: colours, fonts, layout, animations.",
intro="One stylesheet for the whole site. The colours are inspired by ancient Egypt: lapis blue, gold and papyrus cream.",
steps=[
S("assets/style.css", 8, 32, "Design tokens",
"Colours, shadows and fonts are saved once as **CSS variables** (`--gold`, `--night`...) and used everywhere as `var(--gold)`. Change one value here and the whole site follows. `--ease` is the motion curve: fast at first, then a soft stop."),
S("assets/style.css", 187, 189, "Tickets that slide in one by one",
"`.reveal` plays the `rise` animation (fade in and move up). Its delay is `var(--i) * 60ms`, and `--i` is the position number that `flights.php` printed on each ticket, so they appear one after another."),
S("assets/style.css", 250, 258, "Seats drawn from radio buttons",
"The real radio button is made invisible but still clickable (`opacity: 0` and stretched over the seat). The `+ span` selector styles the square *next to* it according to its state:\n- hover: lifts a little;\n- checked: turns gold with a small \"pop\";\n- disabled (taken): grey stripes."),
S("assets/style.css", 343, 345, "Phones",
"`@media (max-width: 760px)` holds the rules that only apply on narrow screens: the menu folds into a button, tickets stack, the seat map gets smaller seats, and two-column forms become one column."),
S("assets/style.css", 373, 375, "Respecting reduced motion",
"If the user's device is set to reduce motion, all animations and transitions are made almost instant. The site still works the same, just without movement."),
]),
]

QUESTIONS = [
("How does the site stop SQL injection?", "Every query with user input uses `?` placeholders and `execute()`, so input is sent as data, never as part of the SQL."),
("How are passwords stored?", "As hashes made by `password_hash()`. Login uses `password_verify()`. The real password is never saved."),
("Can two people book the same seat?", "No. The unique key on `(flight_id, seat_lock)` in the database allows only one active booking per seat, even if two people click at the same moment."),
("How does a cancelled seat become free again?", "`seat_lock` is calculated as `NULL` for cancelled bookings, and `NULL` is ignored by the unique key."),
("Why redirect after a form is submitted?", "Post/Redirect/Get: refreshing the next page doesn't submit the form a second time."),
("Can a user pay or cancel someone else's booking?", "No. Every query on bookings includes `user_id = ?` with the logged-in user's id."),
("Why is the price calculated on the server?", "Anything in the browser can be edited by the user. `seat_price()` in PHP decides the real price."),
("What is CSRF and how is it handled?", "A fake form on another site using your session. Each of our forms carries a secret token that `check_csrf()` verifies."),
("Does the site need JavaScript?", "No. JavaScript only adds extras; every form is handled by PHP."),
]

# ---------- rendering ----------

TOKEN = re.compile(r"""(?P<com>//[^\n]*|--\s[^\n]*|<!--.*?-->)|(?P<str>'[^'\n]*'|"[^"\n]*")|(?P<var>\$[A-Za-z_]\w*)|(?P<kw>\b(?:function|if|elseif|else|foreach|for|return|require|try|catch|const|new|as|SELECT|FROM|WHERE|LEFT|JOIN|ON|AND|OR|INSERT|INTO|VALUES|UPDATE|SET|CREATE|TABLE|DROP|DATABASE|GROUP|BY|ORDER|LIMIT|UNION|PRIMARY|KEY|UNIQUE|FOREIGN|REFERENCES|NOT|NULL|DEFAULT|let|if|const|=>)\b)""", re.S)

def highlight(code):
    out, pos = [], 0
    for m in TOKEN.finditer(code):
        out.append(html.escape(code[pos:m.start()]))
        out.append(f'<span class="t-{m.lastgroup}">{html.escape(m.group())}</span>')
        pos = m.end()
    out.append(html.escape(code[pos:]))
    return "".join(out)

def inline(t):
    t = html.escape(t, quote=False)
    t = re.sub(r"`([^`]+)`", r"<code>\1</code>", t)
    t = re.sub(r"\*\*([^*]+)\*\*", r"<strong>\1</strong>", t)
    return re.sub(r"\*([^*]+)\*", r"<em>\1</em>", t)

def prose(text):
    parts = []
    for block in text.split("\n\n"):
        para, items = [], []
        for l in block.split("\n"):
            if l.startswith("- "):
                items.append(f"<li>{inline(l[2:])}</li>")
            else:
                para.append(l)
        if para: parts.append(f"<p>{inline(' '.join(para))}</p>")
        if items: parts.append("<ul>" + "".join(items) + "</ul>")
    return "".join(parts)

def code_block(s):
    lines = (ROOT / s["file"]).read_text(encoding="utf-8").splitlines()[s["a"] - 1:s["b"]]
    body = highlight("\n".join(lines)).split("\n")
    rows = "".join(f'<span class="ln">{s["a"] + i}</span>{l or " "}\n' for i, l in enumerate(body))
    return (f'<figure class="code"><figcaption><span class="fname">{s["file"]}</span>'
            f'<span>lines {s["a"]}–{s["b"]}</span></figcaption><pre>{rows}</pre></figure>')

def build_html():
    fonts = (ROOT / "assets/fonts").as_uri()
    logo = (ROOT / "assets/logo.svg").read_text(encoding="utf-8")
    toc = "".join(f'<li><span class="toc-n">{i:02d}</span><span class="toc-f">{c["file"]}</span><span class="toc-r">{html.escape(c["role"])}</span></li>'
                  for i, c in enumerate(CHAPTERS, 1))
    chapters = []
    n = 0
    for i, c in enumerate(CHAPTERS, 1):
        steps = []
        for j, s in enumerate(c["steps"], 1):
            n += 1
            steps.append(f'''<section class="step">
  <header class="step-head"><span class="step-n">{i}.{j}</span><h3>{inline(s["title"])}</h3></header>
  {code_block(s)}
  <div class="explain"><span class="explain-label">What it does</span>{prose(s["text"])}</div>
</section>''')
        chapters.append(f'''<article class="chapter" id="ch-{i}">
  <header class="ch-head">
    <span class="ch-num">File {i:02d}</span>
    <h2>{c["file"]}</h2>
    <span class="ch-kind">{c["kind"]}</span>
    <p class="ch-role">{html.escape(c["role"])}</p>
  </header>
  <p class="ch-intro">{inline(c["intro"])}</p>
  {"".join(steps)}
</article>''')
    qa = "".join(f"<div class='qa'><h4>{inline(q)}</h4><p>{inline(a)}</p></div>" for q, a in QUESTIONS)
    return f'''<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>MAOA Airways · Code guide</title><style>
@font-face {{ font-family: Marcellus; src: url("{fonts}/marcellus-400-latin.woff2"); }}
@font-face {{ font-family: "DM Sans"; font-weight: 100 1000; src: url("{fonts}/dm-sans-latin.woff2"); }}
@page {{ size: A4; margin: 16mm 15mm 16mm; }}
@page :first {{ margin: 0; }}
* {{ box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }}
:root {{ --night:#0B1B3A; --lapis:#1F3C88; --gold:#D4A84B; --gold-2:#F3D88F; --gold-text:#8A5F12; --sand:#F5EEDF; --paper:#FFFCF5; --line:#E4D6BA; --ink:#1C1A16; --ink-2:#5A5244; --carn:#A93D27; --turq:#17766D; }}
body {{ margin:0; font: 10.2pt/1.6 "DM Sans", sans-serif; color: var(--ink); }}
h1,h2,h3 {{ font-family: Marcellus, serif; font-weight: 400; margin: 0; }}
code {{ font: 8.6pt Consolas, "Cascadia Mono", monospace; background: #F3EAD6; color: #4A3A14; padding: .5px 4px; border-radius: 4px; }}
.frieze {{ height: 8px; background: repeating-linear-gradient(90deg,var(--lapis) 0 18px,var(--gold) 18px 22px,var(--turq) 22px 40px,var(--gold) 40px 44px,var(--carn) 44px 62px,var(--gold) 62px 66px); }}

/* cover */
.cover {{ height: 297mm; background: radial-gradient(120mm 90mm at 75% 82%, #C46A43 0, #5E3355 45%, transparent 75%), linear-gradient(#081430, #16285C 60%, #2A1A3A); color: #FFF4D6; position: relative; overflow: hidden; break-after: page; padding: 34mm 22mm; }}
.cover svg.logo {{ width: 70mm; height: auto; }}
.cover .kicker {{ margin-top: 16mm; letter-spacing: .35em; font-size: 9pt; color: var(--gold-2); }}
.cover h1 {{ font-size: 46pt; line-height: 1.02; margin: 4mm 0 8mm; }}
.cover p {{ font-size: 12.5pt; max-width: 120mm; color: #EADFC8; }}
.cover .pyr {{ position: absolute; left: 0; right: 0; bottom: 0; height: 90mm; }}
.cover .foot {{ position: absolute; left: 22mm; bottom: 14mm; font-size: 9pt; color: #C9C1AE; z-index: 2; }}

/* how-to + toc */
.intro {{ break-after: page; }}
.intro h2 {{ font-size: 26pt; color: var(--night); margin-bottom: 4mm; }}
.howto {{ display: grid; grid-template-columns: repeat(3, 1fr); gap: 4mm; margin: 5mm 0 8mm; }}
.howto div {{ background: var(--sand); border-radius: 10px; padding: 4mm; }}
.howto b {{ display: block; font: 13pt Marcellus, serif; color: var(--night); margin-bottom: 1mm; }}
.flow {{ display: flex; align-items: center; gap: 2mm; flex-wrap: wrap; margin: 3mm 0 8mm; font-size: 9pt; }}
.flow span {{ background: var(--night); color: #FFF4D6; padding: 2mm 3mm; border-radius: 99px; }}
.flow i {{ color: var(--gold); font-style: normal; }}
.toc {{ list-style: none; margin: 0; padding: 0; border-top: 1px solid var(--line); }}
.toc li {{ display: grid; grid-template-columns: 12mm 46mm 1fr; gap: 3mm; padding: 2.4mm 0; border-bottom: 1px solid var(--line); align-items: baseline; }}
.toc-n {{ font: 700 11pt "DM Sans"; color: var(--gold-text); }}
.toc-f {{ font: 600 9.5pt Consolas, monospace; color: var(--lapis); }}
.toc-r {{ color: var(--ink-2); }}

/* chapters */
.chapter {{ break-before: page; }}
.ch-head {{ background: var(--night); color: #FFF4D6; border-radius: 14px; padding: 7mm 8mm 6mm; position: relative; overflow: hidden; margin-bottom: 5mm; }}
.ch-head::after {{ content: ""; position: absolute; left: 0; right: 0; bottom: 0; height: 5px; background: repeating-linear-gradient(90deg,#2C4FA8 0 18px,var(--gold) 18px 22px,var(--turq) 22px 40px,var(--gold) 40px 44px,var(--carn) 44px 62px,var(--gold) 62px 66px); }}
.ch-num {{ font-size: 8pt; letter-spacing: .3em; text-transform: uppercase; color: var(--gold-2); }}
.ch-head h2 {{ font-size: 26pt; margin: 1mm 0 2mm; }}
.ch-kind {{ position: absolute; top: 7mm; right: 8mm; font-size: 8pt; border: 1px solid rgba(243,216,143,.5); color: var(--gold-2); padding: 1mm 2.5mm; border-radius: 99px; }}
.ch-role {{ margin: 0; color: #CFD6EA; }}
.ch-intro {{ font-size: 11pt; margin: 0 0 6mm; padding-left: 4mm; border-left: 3px solid var(--gold); }}

.step {{ margin-bottom: 7mm; }}
.step-head {{ display: flex; align-items: center; gap: 3mm; margin-bottom: 2.5mm; break-after: avoid; }}
.step-n {{ flex: none; min-width: 11mm; height: 8mm; padding: 0 2mm; border-radius: 99px; background: var(--gold); color: var(--night); font: 700 9pt "DM Sans"; display: grid; place-items: center; }}
.step-head h3 {{ font-size: 14.5pt; color: var(--night); }}
.code {{ margin: 0; border: 1px solid var(--line); border-radius: 10px; overflow: hidden; break-inside: avoid; }}
.code figcaption {{ display: flex; justify-content: space-between; background: #F3EAD6; padding: 1.6mm 3.5mm; font-size: 8pt; color: var(--ink-2); border-bottom: 1px solid var(--line); }}
.fname {{ font: 600 8.4pt Consolas, monospace; color: var(--lapis); }}
.code pre {{ margin: 0; padding: 2.5mm 3.5mm 2.5mm 0; background: var(--paper); font: 8.3pt/1.55 Consolas, "Cascadia Mono", monospace; white-space: pre-wrap; word-break: break-all; color: #2A2620; }}
.ln {{ display: inline-block; width: 10mm; padding-right: 3mm; text-align: right; color: #B9A983; user-select: none; }}
.t-com {{ color: #8C8271; font-style: italic; }}
.t-str {{ color: #A93D27; }}
.t-var {{ color: #1F3C88; font-weight: 600; }}
.t-kw {{ color: #6E4706; font-weight: 700; }}
.explain {{ background: #F7F1E3; border-radius: 0 0 10px 10px; margin: -1px 4mm 0; padding: 3.5mm 4.5mm 2mm; border: 1px solid var(--line); border-top: 0; }}
.explain-label {{ display: block; font-size: 7.5pt; font-weight: 700; letter-spacing: .18em; text-transform: uppercase; color: var(--gold-text); margin-bottom: 1.2mm; }}
.explain p {{ margin: 0 0 2mm; }}
.explain ul {{ margin: 0 0 2mm; padding-left: 4.5mm; }}
.explain li {{ margin-bottom: 1mm; }}
.explain li::marker {{ content: "◆  "; color: var(--gold); font-size: 7pt; }}

.questions {{ break-before: page; }}
.questions h2 {{ font-size: 26pt; color: var(--night); margin-bottom: 5mm; }}
.qa {{ break-inside: avoid; padding: 3.5mm 0; border-bottom: 1px solid var(--line); }}
.qa h4 {{ margin: 0 0 1mm; font-size: 11pt; color: var(--lapis); }}
.qa p {{ margin: 0; }}
</style></head><body>

<section class="cover">
  {logo.replace("<svg ", '<svg class="logo" ', 1)}
  <div class="kicker">MAOA AIRWAYS · CODE GUIDE</div>
  <h1>How the site works,<br>file by file.</h1>
  <p>Every file in the project, one step at a time: a block of real code, then what it does in plain words.</p>
  <svg class="pyr" viewBox="0 0 210 90" preserveAspectRatio="xMidYMax slice"><path d="M40 90 L70 52 L100 90Z" fill="#2A1A2E"/><path d="M70 52 L100 90 L84 90Z" fill="#3D2738"/><path d="M95 90 L140 24 L185 90Z" fill="#26172A"/><path d="M140 24 L185 90 L156 90Z" fill="#3A2435"/><path d="M0 84 C60 80 140 88 210 82 V90 H0Z" fill="#140D1A"/></svg>
  <div class="foot">Plain PHP · HTML · CSS · JavaScript · MySQL</div>
</section>

<section class="intro">
  <h2>How to read this guide</h2>
  <div class="howto">
    <div><b>1. A file</b>Each chapter is one file, in the order a visitor meets them.</div>
    <div><b>2. A step</b>Each step shows real lines from that file, with their line numbers.</div>
    <div><b>3. What it does</b>Under every block, the same code explained in plain words.</div>
  </div>
  <p><strong>A booking, start to finish:</strong></p>
  <div class="flow"><span>index.php</span><i>→</i><span>flights.php</span><i>→</i><span>seats.php</span><i>→</i><span>pay.php</span><i>→</i><span>dashboard.php</span></div>
  <p><strong>Colours in the code:</strong> <span class="t-var">$variables</span> are blue, <span class="t-str">'text'</span> is red, <span class="t-kw">keywords</span> are brown, <span class="t-com">comments</span> are grey.</p>
  <h2 style="font-size:18pt;margin-top:6mm">Files in this guide</h2>
  <ol class="toc">{toc}</ol>
</section>

{"".join(chapters)}

<section class="questions">
  <h2>Questions you might be asked</h2>
  {qa}
</section>
</body></html>'''

if __name__ == "__main__":
    out = ROOT / "docs/guide/CODE_GUIDE.html"
    out.write_text(build_html(), encoding="utf-8")
    browser = next((p for p in [r"C:\Program Files\Google\Chrome\Application\chrome.exe",
                                r"C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe",
                                shutil.which("chrome"), shutil.which("msedge")] if p and pathlib.Path(p).exists()), None)
    if browser:
        subprocess.run([browser, "--headless=new", "--disable-gpu", "--no-pdf-header-footer", "--allow-file-access-from-files",
                        f"--print-to-pdf={ROOT / 'CODE_GUIDE.pdf'}", out.as_uri()], check=True, capture_output=True)
        print("Wrote CODE_GUIDE.pdf")
    else:
        print(f"Wrote {out}; open it in a browser and print to PDF.")
