# CampusBloom – Campus Event Booking System

A PHP + MySQL campus event booking application for the INTE 21064 Web Application Development assignment.

## Requirements
- XAMPP (Apache + MySQL)
- VS Code
- Git (optional for local run; required for version control)
- Internet connection for Bootstrap, Bootstrap Icons, AngularJS and Google Fonts CDNs

## Local setup (before GitHub)
1. Copy the `CampusEventBooking` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`.
4. Choose **Import**, select `database/campus_event_booking.sql`, then click **Import**.
5. Check `config/config.php`. Default XAMPP settings are host `localhost`, database `campus_event_booking`, user `root`, blank password.
6. Open `http://localhost/CampusEventBooking/`.
7. Create the first administrator at `http://localhost/CampusEventBooking/setup_admin.php`.
8. After creating the admin, delete `setup_admin.php` from the project folder.
9. Register a student account at `http://localhost/CampusEventBooking/register.php`, then log in and test a booking.

## Demo features
- Public event list and event details
- AngularJS client-side event search and category filter
- Student registration and login (passwords are hashed)
- Admin dashboard, event create/edit/delete, all bookings
- Seat availability checked on the server in a database transaction
- Group discount: 3–4 seats = 10%; 5+ seats = 15%
- Sold-out handling

## Main routes
- `/` – Home
- `/events.php` – Event list
- `/register.php` – Student registration
- `/login.php` – Login
- `/my_bookings.php` – Student bookings
- `/admin/dashboard.php` – Admin dashboard

## Notes
- This is an educational local-development project. Before public deployment, add production-grade security, HTTPS, email verification, password reset, cancellation/refund rules, stricter admin controls and deployment configuration.
- Do not commit real passwords or private configuration.
