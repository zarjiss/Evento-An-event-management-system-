# Evento — UIU Event Management System (Full-Stack PHP + MySQL + HTML + CSS + JS)

## Quick Setup (XAMPP / WAMP / Laragon)
1. Extract the `evento/` folder into your server root (e.g., `C:\xampp\htdocs\evento`).
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`), click **Import**, and import `database/evento.sql`.
   - This automatically creates the `Evento` database, all 13 tables, 12 UIU clubs, 16 realistic campus events, and demo accounts.
4. Visit `http://localhost/evento/` in your browser.
5. (Optional) If your MySQL has a non-empty root password, update `config/db.php`.

## Demo Credentials (Password for all: `password123`)
| Role | Portal URL | Login ID / Email | Password |
| :--- | :--- | :--- | :--- |
| **Student** | `/login.php` | `0112310082` (or `zarjis@bscse.uiu.ac.bd`) | `password123` |
| **Organizer** | `/organizer/login.php` | `computerclub@uiu.ac.bd` | `password123` |
| **Admin** | `/admin/login.php` | `admin@uiu.ac.bd` | `password123` |

## Key Features Included
- **Dynamic Home Page (`index.php`)**: Auto-playing featured event hero carousel, quick search bar, live campus stats, Featured & Upcoming events, and all 12 official UIU Clubs.
- **Live Event Discovery (`events.php`)**: Multi-filter search by keyword, category checkboxes, access type, price (Free/Paid), date range, and sorting.
- **Event Details & Booking (`event_details.php`, `book_event.php`)**: Live seat availability bar, Free RSVP & Paid Checkout (bKash, Nagad, Rocket, Card) with instant transaction verification.
- **Student Profile & Printable E-Ticket (`user_profile.php`, `invoice.php`)**: Inline profile editing, instant AJAX profile photo upload, registration cancellation, and printable A4 invoice + QR ticket pass.
- **Password Recovery (`forgot_password.php`, `verify_otp.php`)**: 6-digit time-limited OTP verification flow.
- **Organizer Portal (`organizer/`)**: KPI dashboard, Create/Edit/Delete events with live banner preview, and Student Roster viewer with CSV export.
- **Admin Panel (`admin/`)**: Event approval/rejection/featured toggle, Organizer verification/suspension, and Payment Report with CSV export & print mode.
- **Security Hardening**: Prepared statements (`mysqli_prepare`), CSRF tokens on all POST forms, `password_hash()`/`password_verify()` auto-upgrade, and `htmlspecialchars()` XSS protection.
