# Code guide: flights.php, seats.php, pay.php

These three pages are the booking flow. A passenger finds a flight, picks a seat, then pays.

```
flights.php  ──"Choose seat"──▶  seats.php?flight=3  ──POST──▶  pay.php?id=12  ──POST──▶  dashboard.php
 (search)                         (seat map, creates            (marks the booking
                                   a pending booking)             as paid)
```

Every page starts with `require 'config.php';`. That file opens the database connection (`$db`), starts the session and defines the helper functions the pages use:

| Helper | What it does |
| --- | --- |
| `h($text)` | Escapes text before it goes into HTML, so a name like `<script>` shows up as plain text and doesn't run |
| `user()` | The logged-in user (`id`, `name`, `email`, `role`), or `null` |
| `require_login()` | Sends visitors who aren't logged in to `login.php`, then back to this page after they log in |
| `flash($msg, $type)` | Stores a one-time message that the next page shows at the top |
| `csrf_field()` / `check_csrf()` | Puts a secret token in each form and checks it on submit (see "Security" below) |
| `seat_price($flight, $seat)` | Rows 1–3 cost the flight price × 1.8 (business). Other rows cost the normal price |
| `money()`, `fdate()`, `duration()` | Formatting: `1,450 EGP`, `Mon 7 Dec, 08:30`, `1h 05m` |

All three pages follow the same layout:

1. **PHP logic at the top.** Read the input, query the database, handle a form submit.
2. **`require 'partials/header.php'`** prints `<head>`, the navigation bar and any flash message.
3. **HTML with small `<?= ?>` tags** to print values.
4. **`require 'partials/footer.php'`** closes the page.

---

## 1. flights.php: search results

**Job:** list upcoming flights, filtered by the From, To and Date the user typed.

### How the query is built (lines 3–18)

```php
$from = trim($_GET['from'] ?? '');
```
The search form uses `method="get"`, so the values arrive in the URL, for example `flights.php?from=Cairo&to=Luxor`. `?? ''` means "use an empty string if the field is missing".

```sql
SELECT f.*, f.seat_rows * 6 - COUNT(b.id) AS seats_left
FROM flights f
LEFT JOIN bookings b ON b.flight_id = f.id AND b.status <> 'cancelled'
WHERE f.depart_at > NOW()
```
- `LEFT JOIN` keeps flights that have no bookings yet. A plain `JOIN` would drop them.
- `COUNT(b.id)` counts the active bookings on each flight. Every row has 6 seats, so `seat_rows * 6 - COUNT(...)` is the number of free seats.
- `depart_at > NOW()` hides flights that have already left.

Lines 12–14 then add a condition only for the fields the user actually filled in:

```php
if ($from !== '') { $sql .= ' AND f.origin LIKE ?'; $args[] = "%$from%"; }
```
The `?` is a placeholder, and the real value goes into the `$args` array. `$stmt->execute($args)` sends the SQL and the values to MySQL separately, so typing `' OR 1=1 --` in the search box can't change the query. This is called a **prepared statement**, and it's how every query in the project is written.

`LIKE '%cai%'` matches anywhere in the name, so typing "cai" finds Cairo.

The date is checked with a regex (`^\d{4}-\d{2}-\d{2}$`) before it's used. A broken date is simply ignored.

Line 20 builds the list of all cities for the `<datalist>`. That's the dropdown that suggests city names as you type.

### The HTML (lines 24–80)

- The search inputs are filled back in with the user's values (`value="<?= h($from) ?>"`), so they can adjust the search.
- **No results:** an empty state with a "Show all flights" link.
- **Results:** each flight is a `<li class="ticket">` styled like a boarding pass. On the right, the stub shows one of three states:
  - `Cancelled`, if the admin cancelled the flight
  - `Full`, if `$left` is 0
  - otherwise the seats left (orange when fewer than 20) and a **Choose seat** link to `seats.php?flight=ID`
- `style="--i:<?= $i ?>"` gives each card its position number. The CSS uses it to delay each card's entrance a little, so they slide in one after another.

---

## 2. seats.php: the seat map

**Job:** draw the plane, let the user pick a free seat and type the passenger name, then save the booking.

The same file handles two kinds of request:
- **GET** (opening the page): show the map.
- **POST** (clicking "Continue to payment"): try to save the booking.

### Loading the flight (lines 3–8)

```php
$id = (int)($_GET['flight'] ?? $_POST['flight'] ?? 0);
```
`(int)` turns anything strange (like `abc`) into `0`, and no flight has id 0. If the flight isn't found, the user is redirected back with an error message.

```php
$open = $flight['status'] === 'scheduled' && strtotime($flight['depart_at']) > time();
```
`$open` is true only for flights that aren't cancelled and haven't departed. When it's false, the whole map is disabled.

### Saving a booking (lines 11–31)

The checks run in order:

1. `require_login()`: you must be logged in to book.
2. `check_csrf()`: the form really came from our page.
3. The seat must look like `12C`, with a row from 1 to the plane's last row and a letter from A to F:
   ```php
   preg_match('/^([1-9]\d?)([A-F])$/', $seat, $m) && $m[1] <= $flight['seat_rows']
   ```
   `[1-9]` means the row can't start with 0. Without that, `05A` would pass, and the database would treat it as a different seat from `5A`.
4. The passenger name must be at least 2 characters.

When every check passes, the code inserts a booking with status `pending`. It looks up the price on the server with `seat_price()`. The price shown in the browser is never trusted, because a user could edit it. Then it redirects to `pay.php`.

**Two people clicking the same seat at the same time.** The `bookings` table has a unique key on `(flight_id, seat_lock)` (see `database.sql`). `seat_lock` equals the seat, but it becomes `NULL` when a booking is cancelled, so cancelled seats free up again. If two inserts race for the same seat, MySQL accepts only one. The other fails with error code `23000` (duplicate). Lines 26–28 catch that and show "Seat 5A was just taken by someone else".

### Drawing the map (lines 33–77)

```php
$taken = array_flip($stmt->fetchAll(PDO::FETCH_COLUMN));
```
This gets every booked seat, for example `['2C', '12D']`. `array_flip` turns that list into keys (`['2C' => 0, '12D' => 1]`), so `isset($taken['2C'])` is a quick lookup.

Two loops then build the cabin:

```php
for ($r = 1; $r <= $flight['seat_rows']; $r++)        // each row
    foreach (SEAT_LETTERS as $i => $l)                // A B C | D E F
```
- Every seat is a hidden **radio button** inside a `<label>`. Radio buttons mean only one seat can be selected, keyboards work automatically, and the browser does the work for free. The visible square is the `<span>` next to it, styled in CSS.
- Taken seats get `disabled`, so they can't be clicked.
- Rows 1–3 get the `biz` class (blue, taller), and an "Economy" divider goes in before row 4.
- The row number is printed in the aisle, after seat C (`$i === 3`).
- `data-price` on each seat lets JavaScript update the total live.

### The summary panel (lines 80–100)

When you click a seat, `assets/app.js` reads the checked radio button and fills in Seat, Class and Total. The page still works without JavaScript; you just don't see the live total.

If you aren't logged in, the button becomes **Log in to book**. It links to `login.php?next=...`, which brings you back to this flight after you log in.

---

## 3. pay.php: payment

**Job:** show a boarding-pass summary of the pending booking and mark it as paid.

> This is a **practice checkout**. No real payment happens. Card details are checked for format only and are never saved.

### Loading the booking (lines 3–10)

```sql
SELECT b.*, f.flight_no, ... FROM bookings b JOIN flights f ON f.id = b.flight_id
WHERE b.id = ? AND b.user_id = ?
```
`AND b.user_id = ?` is the important part. Without it, a user could change `?id=12` to `?id=13` in the address bar and pay for, or look at, someone else's booking. With it, you only ever find your own bookings.

Bookings that are already paid or cancelled can't be paid again (line 10).

### Checking the card (lines 13–26)

| Field | Rule |
| --- | --- |
| Card number | Spaces are removed first, then it must be 13–19 digits |
| Expiry | `MM/YY` format. The card is valid until the end of that month, so the code compares against the 1st of the next month with `mktime(...)` |
| CVC | 3 or 4 digits |
| Flight | Still scheduled and not departed |

All errors are collected in `$errors` and shown together, so the user can fix everything at once.

On success:
```sql
UPDATE bookings SET status = 'paid', paid_at = NOW() WHERE id = ? AND status = 'pending'
```
The extra `AND status = 'pending'` means submitting the form twice can't pay twice.

After saving, the page **redirects** to `dashboard.php` instead of showing a page directly. This is the *Post/Redirect/Get* pattern: refreshing the dashboard won't resubmit the payment form.

### The HTML (lines 32–63)

- A dark boarding pass shows the passenger, route, flight, seat and departure time.
- `autocomplete="off"` on the form stops the browser from offering to save the made-up card.
- `assets/app.js` adds spaces to the card number every 4 digits and inserts the `/` in the expiry as you type.
- **Pay later** goes back to My trips, where the booking stays as "Unpaid" until you pay it there.

---

## Security, in one place

| Risk | How these pages handle it |
| --- | --- |
| SQL injection | Every query uses `?` placeholders (prepared statements) |
| XSS (injected HTML/JS) | Everything printed from the database or the user goes through `h()` |
| CSRF (another site submitting our forms) | Every form has a hidden random token; `check_csrf()` rejects posts without it |
| Paying for or seeing someone else's booking | `pay.php` only loads bookings where `user_id` = the logged-in user |
| Tampered prices | The price is calculated on the server with `seat_price()`, never read from the form |
| Double booking a seat | A unique key in the database, plus catching error `23000` |
| Double payment | `UPDATE ... WHERE status = 'pending'` and a redirect after saving |

## Questions your lecturer might ask

- **Why `LEFT JOIN` in flights.php?** So flights with zero bookings still appear.
- **Why radio buttons for seats?** Only one can be checked, they work with the keyboard, and they submit with the form without any JavaScript.
- **Why not check the seat in PHP before inserting?** Two users could both pass that check at the same moment. The database's unique key is the only check that can't be raced.
- **Why redirect after a POST?** So refreshing the page doesn't submit the form again.
