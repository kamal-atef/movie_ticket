# MovieTicket (Laravel)

A Laravel 13 cinema booking app with Blade pages, named routes, role-based admin and branch staff dashboards, Arabic/English localization, persistent dark/light mode, seat selection, cash or Paymob card payments, PDF/print invoices, staff schedules, reports, and a soft-delete trash.

## Local setup with XAMPP

1. Create a MySQL database named `movie_ticket` and copy `.env.example` to `.env`.
2. Set the database credentials and a private first-admin name, email, and password in `.env`. Use a password of at least 12 characters. Never commit `.env`.
3. Run `composer install`, `php artisan key:generate`, then `php artisan migrate:fresh --seed`.
4. Open `http://localhost/MovieTicket2/` when Apache serves this folder, or point Apache's document root at `public/`.

`migrate:fresh` drops all tables in the configured database. It is for a new local install; the seeder adds the 10 original movies and creates the first admin only when the three `CINEMA_ADMIN_*` values are configured.

## Payment setup

Cash payment works without external credentials. For Paymob card checkout, configure `PAYMOB_SECRET_KEY`, `PAYMOB_PUBLIC_KEY`, `PAYMOB_CARD_INTEGRATION_ID`, `PAYMOB_HMAC_SECRET`, and an externally reachable HTTPS `APP_PUBLIC_URL` in `.env`.

## Main areas

- Customer: registration/login, movie listings, seat reservations, cash or card checkout, booking history, invoice print/PDF.
- Admin: branches and hours, auditoriums and seats, movies, showtimes, staff, shifts and fixed monthly salaries, reports, and recoverable trash.
- Branch staff: cashier sales and collection, employee schedule access, and usher check-in.
