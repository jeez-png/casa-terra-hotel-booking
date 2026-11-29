# Casa Terra Hotel Booking

A hotel booking website and admin panel built with PHP and MySQL. Guests can browse rooms and make bookings; staff can manage rooms, services, bookings, guests, invoices, payments, and discount coupons.

## Requirements

- PHP with PDO MySQL enabled
- MySQL or MariaDB
- XAMPP or WAMP for a local setup

## Install locally

1. Copy this folder into your web root, for example `C:\\xampp\\htdocs\\casa-terra`.
2. Start Apache and MySQL.
3. In phpMyAdmin, create a database named `hotel_booking1` and import `database/hotel_booking1.sql`.
4. If your MySQL credentials differ from the XAMPP defaults, update the values in `config/db.php`.
5. Open `http://localhost/casa-terra/`.
6. Open `http://localhost/casa-terra/admin/login.php` and use the setup page to create the first admin account.

The app includes small automatic database migrations for existing installations. Back up an existing database before applying application updates.

## Features

- Room browsing and date-based availability checks
- Guest booking and account flows
- Admin tools for bookings, rooms, guests, services, invoices, and activity logs
- Payment records, coupon discounts, and printable paid invoices
- Demo booking records for trying the interface locally

Payments and password-reset codes in this project are demo flows. They do not connect to a payment processor or send email.

## Demo data

The SQL setup contains six fictional demo bookings with generic guest names and placeholder contact and identity details. It contains no seeded admin or guest login accounts; create your own local admin account after importing the database.

`database/reset_and_seed_demo_bookings.sql` replaces booking-related data in an existing database. Use it only for a disposable demo database. Back up any database you intend to keep before running it.

## License

Released under the MIT License. See [LICENSE](LICENSE).
