# MovieTicket (Laravel)

A Laravel 13 cinema booking app with Blade pages, named routes, role-based admin and branch staff dashboards, Arabic/English localization, persistent dark/light mode, seat selection, cash or Paymob card payments, PDF/print invoices, staff schedules, reports, and a soft-delete trash.

## Local setup with XAMPP

1. Create a MySQL database named `movie_ticket` and copy `.env.example` to `.env`.
2. Set the database credentials and a private first-admin name, email, and password in `.env`. Use a password of at least 12 characters. Never commit `.env`.
3. Run `composer install`, `php artisan key:generate`, then `php artisan migrate:fresh --seed`.
4. Open `http://localhost/MovieTicket2/` when Apache serves this folder, or point Apache's document root at `public/`.

`migrate:fresh` drops all tables in the configured database. It is for a new local install; the seeders restore the 10 original movies and create the first admin only when the three `CINEMA_ADMIN_*` values are configured.

## Demo branch and schedule data

Set `CINEMA_DEMO_DATA=true` and a private `DEMO_CINEMA_PASSWORD` of at least 12 characters, then run `php artisan db:seed --class=DemoCinemaSeeder`. This creates one clearly labeled demo branch, four auditoriums with seats, a manager, day/evening cashiers and ushers, a central customer service agent, weekly employee schedules, daily branch hours, and every active movie scheduled once per day for the next seven days. Demo staff use the configured `DEMO_CINEMA_PASSWORD`; do not commit it. The seeder can be run again without duplicating those records.

## Payment setup

Cash payment works without external credentials. For Paymob card checkout, configure `PAYMOB_SECRET_KEY`, `PAYMOB_PUBLIC_KEY`, `PAYMOB_CARD_INTEGRATION_ID`, `PAYMOB_HMAC_SECRET`, and an externally reachable HTTPS `APP_PUBLIC_URL` in `.env`.

## Main areas

- Customer: registration/login, movie listings, seat reservations, cash or card checkout, booking history, invoice print/PDF, ratings and comments for films and branches, and support requests.
- Support roles: branch managers and admins see their support inbox; customer service agents can reply to all branches. Public visitors can read reviews.
- Admin: branches and hours, auditoriums and seats, movies, showtimes, staff, shifts and fixed monthly salaries, reports, and recoverable trash.
- Branch staff: cashier sales and collection, employee schedule access, and usher check-in.
- REST API: versioned `/api/v1` endpoints for authentication, catalog, bookings, reviews, support, administration, reports, trash, and staff operations. See [docs/API.md](docs/API.md) for authentication and endpoint details.
