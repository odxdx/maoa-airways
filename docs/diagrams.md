# MAOA Airways workflows and diagrams

These diagrams describe the current implementation in the PHP pages and `database.sql`; they are not a proposed redesign.

## 1. Local development startup

```mermaid
%%{init: {"theme":"base","themeVariables":{"background":"#FFFCF5","primaryColor":"#E3E8F5","primaryTextColor":"#0B1B3A","primaryBorderColor":"#1F3C88","lineColor":"#D4A84B","secondaryColor":"#F5EEDF","tertiaryColor":"#FFFCF5","clusterBkg":"#F5EEDF","clusterBorder":"#D4A84B","edgeLabelBackground":"#FFFCF5","actorBkg":"#1F3C88","actorTextColor":"#FFF4D6","actorBorder":"#0B1B3A","signalColor":"#1F3C88","signalTextColor":"#1C1A16","classText":"#0B1B3A","fontFamily":"Arial, sans-serif"}}}%%
flowchart TD
    A[Open Laragon] --> B[Click Start All]
    B --> C{Is MySQL running?}
    C -- No --> C1[Start or troubleshoot MySQL in Laragon]
    C1 --> C
    C -- Yes --> D[Open Laragon Terminal]
    D --> D1[Select Laragon PHP with pdo_mysql enabled]
    D1 --> E[Change directory to the project folder]
    E --> F[Run php -S 127.0.0.1:8000]
    F --> G{First database setup?}
    G -- Yes --> H[Open /install.php once]
    H --> I[Installer executes database.sql]
    I --> J[Database maoa_airways is created and seeded]
    G -- No --> K[Keep existing database]
    J --> L[Open http://127.0.0.1:8000/]
    K --> L
    L --> M[Edit files and refresh browser]
    M --> N[Stop PHP server with Ctrl+C]
```

**Important:** `/install.php` is a one-time initializer, not a regular startup step. It runs SQL that drops and recreates `maoa_airways`. Do not run it if you need to preserve the database.

## 2. Passenger booking workflow

```mermaid
%%{init: {"theme":"base","themeVariables":{"background":"#FFFCF5","primaryColor":"#E3E8F5","primaryTextColor":"#0B1B3A","primaryBorderColor":"#1F3C88","lineColor":"#D4A84B","secondaryColor":"#F5EEDF","tertiaryColor":"#FFFCF5","clusterBkg":"#F5EEDF","clusterBorder":"#D4A84B","edgeLabelBackground":"#FFFCF5","actorBkg":"#1F3C88","actorTextColor":"#FFF4D6","actorBorder":"#0B1B3A","signalColor":"#1F3C88","signalTextColor":"#1C1A16","classText":"#0B1B3A","fontFamily":"Arial, sans-serif"}}}%%
flowchart TD
    A[Browse home page] --> B[Search flights or choose a departure]
    B --> C[View matching flights]
    C --> D[Open a flight seat map]
    D --> E{Logged in?}
    E -- No --> F[Log in or create account]
    F --> D
    E -- Yes --> G[Choose an available seat and enter passenger name]
    G --> H[Submit booking form]
    H --> I{Flight open, seat valid, name valid, CSRF valid?}
    I -- No --> J[Show validation error]
    J --> G
    I -- Yes --> K[Insert booking with pending status]
    K --> L{Seat still available?}
    L -- No: unique key conflict --> M[Show seat-taken error and choose another]
    M --> G
    L -- Yes --> N{Pay now or later?}
    N -- Later --> O[Pending booking appears in My trips]
    O --> P[Pay later from My trips]
    P --> Q[Practice checkout validates card fields]
    N -- Now --> Q
    Q --> R{Card formats valid and flight eligible?}
    R -- No --> S[Show checkout errors]
    S --> Q
    R -- Yes --> T[Booking becomes paid; paid_at is recorded]
    T --> U[My trips shows paid booking]
    O --> V[Passenger can cancel before departure]
    U --> V
    V --> W[Booking status becomes cancelled and seat is released]
```

The checkout is a simulation: card values are checked for format only, never persisted, and no payment is sent to a payment provider. A passenger may also cancel a future booking from My trips; cancellation changes its booking status and releases its seat.

## 3. UML sequence diagram: book and pay

This sequence follows the implemented flow for a signed-in passenger. A guest is directed to log in before the booking POST is processed.

```mermaid
%%{init: {"theme":"base","themeVariables":{"background":"#FFFCF5","primaryColor":"#E3E8F5","primaryTextColor":"#0B1B3A","primaryBorderColor":"#1F3C88","lineColor":"#D4A84B","secondaryColor":"#F5EEDF","tertiaryColor":"#FFFCF5","clusterBkg":"#F5EEDF","clusterBorder":"#D4A84B","edgeLabelBackground":"#FFFCF5","actorBkg":"#1F3C88","actorTextColor":"#FFF4D6","actorBorder":"#0B1B3A","signalColor":"#1F3C88","signalTextColor":"#1C1A16","classText":"#0B1B3A","fontFamily":"Arial, sans-serif"}}}%%
sequenceDiagram
    actor Passenger
    participant Browser
    participant Seats as seats.php
    participant Pay as pay.php
    participant DB as MySQL

    Passenger->>Browser: Open a flight seat map
    Browser->>Seats: GET seats.php?flight=id
    Seats->>DB: Read flight and non-cancelled bookings
    DB-->>Seats: Flight details and occupied seats
    Seats-->>Browser: Render seat map and booking form
    Passenger->>Browser: Select seat and enter passenger name
    Browser->>Seats: POST flight, seat, passenger, CSRF token
    Seats->>Seats: Check session, CSRF, flight, seat, and name
    alt Invalid form or unavailable flight
        Seats-->>Browser: Re-render form with an error
    else Valid booking request
        Seats->>DB: INSERT booking with pending status
        alt Seat was taken concurrently
            DB-->>Seats: Unique-key violation
            Seats-->>Browser: Show seat-taken error
        else Booking inserted
            DB-->>Seats: New booking id
            Seats-->>Browser: Redirect to pay.php?id=booking
            Browser->>Pay: GET pending booking
            Pay->>DB: Read booking owned by passenger and flight status
            DB-->>Pay: Booking and flight details
            Pay-->>Browser: Show demo checkout or pay-later option
            alt Passenger pays now
                Passenger->>Browser: Submit made-up card values and CSRF token
                Browser->>Pay: POST checkout form
                Pay->>Pay: Validate formats and flight eligibility
                alt Checkout validation fails
                    Pay-->>Browser: Show validation errors
                else Checkout validation passes
                    Pay->>DB: UPDATE pending booking to paid and set paid_at
                    DB-->>Pay: Update complete
                    Pay-->>Browser: Redirect to My trips
                end
            else Passenger pays later
                Passenger->>Browser: Choose pay later
                Browser-->>Passenger: Booking remains pending
            end
        end
    end
```

## 4. UML-style domain/class diagram

This is a UML-style model of the persisted concepts, not PHP class declarations. In this application, PHP pages and shared functions operate on these database records.

```mermaid
%%{init: {"theme":"base","themeVariables":{"background":"#FFFCF5","primaryColor":"#E3E8F5","primaryTextColor":"#0B1B3A","primaryBorderColor":"#1F3C88","lineColor":"#D4A84B","secondaryColor":"#F5EEDF","tertiaryColor":"#FFFCF5","clusterBkg":"#F5EEDF","clusterBorder":"#D4A84B","edgeLabelBackground":"#FFFCF5","actorBkg":"#1F3C88","actorTextColor":"#FFF4D6","actorBorder":"#0B1B3A","signalColor":"#1F3C88","signalTextColor":"#1C1A16","classText":"#0B1B3A","fontFamily":"Arial, sans-serif"}}}%%
classDiagram
    class User {
        +int id
        +string name
        +string email
        +string password
        +enum role
        +datetime created_at
    }

    class Flight {
        +int id
        +string flight_no
        +string origin
        +string destination
        +datetime depart_at
        +datetime arrive_at
        +decimal price
        +int seat_rows
        +enum status
    }

    class Booking {
        +int id
        +int user_id
        +int flight_id
        +string seat
        +string passenger_name
        +decimal amount
        +enum status
        +datetime created_at
        +datetime paid_at
        +string seat_lock [generated]
    }

    User "1" --> "0..*" Booking : makes
    Flight "1" --> "0..*" Booking : has seats booked
```

## 5. Entity-relationship diagram

```mermaid
%%{init: {"theme":"base","themeVariables":{"background":"#FFFCF5","primaryColor":"#E3E8F5","primaryTextColor":"#0B1B3A","primaryBorderColor":"#1F3C88","lineColor":"#D4A84B","secondaryColor":"#F5EEDF","tertiaryColor":"#FFFCF5","clusterBkg":"#F5EEDF","clusterBorder":"#D4A84B","edgeLabelBackground":"#FFFCF5","actorBkg":"#1F3C88","actorTextColor":"#FFF4D6","actorBorder":"#0B1B3A","signalColor":"#1F3C88","signalTextColor":"#1C1A16","classText":"#0B1B3A","fontFamily":"Arial, sans-serif"}}}%%
erDiagram
    USERS {
        int id PK
        varchar name
        varchar email UK
        varchar password
        enum role
        datetime created_at
    }

    FLIGHTS {
        int id PK
        varchar flight_no
        varchar origin
        varchar destination
        datetime depart_at
        datetime arrive_at
        decimal price
        int seat_rows
        enum status
    }

    BOOKINGS {
        int id PK
        int user_id FK
        int flight_id FK
        varchar seat
        varchar passenger_name
        decimal amount
        enum status
        datetime created_at
        datetime paid_at
        varchar seat_lock "generated from status and seat"
    }

    USERS ||--o{ BOOKINGS : "owns"
    FLIGHTS ||--o{ BOOKINGS : "has"
```

### Relationship and constraint notes

- Each booking references exactly one user and one flight. A user or flight may have zero or many bookings.
- `bookings.user_id` references `users.id`; deleting a user cascades to their bookings. `bookings.flight_id` references `flights.id`; deleting a flight cascades to its bookings.
- A seat is represented by `bookings.seat` (for example `12A`); there is no separate seat table.
- `seat_lock` is a stored generated column: it is the seat for pending/paid bookings and `NULL` for cancelled bookings. The unique key `(flight_id, seat_lock)` therefore allows at most one active booking per flight and seat while preserving cancelled booking history.
- Payment has no separate table: payment status and timestamp are stored on `bookings`.
