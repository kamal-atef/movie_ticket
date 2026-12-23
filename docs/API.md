# CineStar REST API v1

The API shares the cinema database and role rules with the Laravel website. Base path: `/api/v1`. Send `Accept: application/json` and `Content-Type: application/json` for JSON requests. Public catalog reads need no token. Authenticated routes use:

```http
Authorization: Bearer YOUR_ACCESS_TOKEN
```

Login and registration return the token once. Only its SHA-256 hash is stored. Tokens expire after 90 days; clients can list and revoke their own tokens. Password changes revoke all account tokens. Browser origins can be restricted with comma-separated `API_ALLOWED_ORIGINS` in `.env` (default `*`; credentials are disabled).

## Authentication

| Method | Path | Access | Purpose |
| --- | --- | --- | --- |
| POST | `/auth/register` | Public | Create customer and issue token. Body: `full_name`, `email`, `password`, `password_confirmation`, optional `phone`, `device_name`. |
| POST | `/auth/login` | Public | Issue token. Body: `email`, `password`, optional `device_name`. |
| GET | `/me` | Any token | Current user and role. |
| PATCH | `/me` | Any token | Update `full_name` and/or `phone`. |
| PUT | `/me/password` | Any token | Body: `current_password`, `password`, `password_confirmation`; revokes every token. |
| GET | `/auth/tokens` | Any token | List current user’s active tokens without secrets. |
| DELETE | `/auth/tokens/{token}` | Any token | Revoke own token. |
| POST | `/auth/logout` | Any token | Revoke current token. |

## Catalog

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/health` | API health and version. |
| GET | `/movies` | Active movies; optional `q`, `genre`, `per_page` (1–50). |
| GET | `/movies/{movie}` | Movie details, upcoming showtimes, rating summary, comments, replies, likes and dislikes. |
| GET | `/branches` | Active branches with rating summaries. |
| GET | `/branches/{branch}` | Branch hours, upcoming showtimes, ratings, comments and replies. |
| GET | `/showtimes` | Upcoming shows; optional `movie_id`, `branch_id`, `date`, `per_page`. |
| GET | `/showtimes/{showtime}` | Showtime details, seat availability and EGP price per seat. |

## Customer bookings

Booking routes require the `customer` role. Booking body: `seat_ids` (1–12 distinct IDs), `payment_method` (`card` or `cash_at_cinema`), and `phone` for card payment. Card bookings return a `checkout_url`; cash bookings return a confirmed booking with cash due. Seats are locked in a database transaction and conflicts return HTTP 409.

| Method | Path | Purpose |
| --- | --- | --- |
| POST | `/showtimes/{showtime}/bookings` | Reserve seats and create booking. |
| GET | `/bookings` | Current customer’s bookings. |
| GET | `/bookings/{ref}` | Booking and invoice data for its owner. |
| POST | `/bookings/{ref}/cancellation-requests` | Customer requests cancellation before the showtime. Body: `reason`. Support approval is required. |
| GET | `/invoices/{ref}` | Invoice data for its owner. |
| GET | `/invoices/{ref}/pdf` | Download owner’s invoice PDF. |
| POST | `/payments/paymob/callback` | Paymob callback with HMAC verification. |

## Ratings and comments

Customers can submit or update one 1–5 star rating and comment per movie or branch. Movie reactions are `like` or `dislike`; repeating a comment-like request toggles the like. Admin, customer service, and branch managers can reply to or soft-delete comments. Managers are scoped to comments about their branch; movie comments remain available to managers as on the website.

| Method | Path | Purpose |
| --- | --- | --- |
| POST | `/movies/{movie}/reviews` | Create/update movie rating and comment. Body: `rating`, `comment`. |
| POST | `/branches/{branch}/reviews` | Create/update branch rating and comment. Body: `rating`, `comment`. |
| POST | `/movies/{movie}/reaction` | Set reaction. Body: `reaction=like` or `dislike`. |
| POST | `/reviews/{review}/like` | Toggle customer’s comment like. |
| POST | `/reviews/{review}/replies` | Staff reply. Body: `body`. |
| DELETE | `/reviews/{review}` | Soft-delete comment and replies. |

## Support

Customer service and administrators can review cancellation requests using `GET /support/cancellations`, then `POST /support/cancellations/{id}/approve` or `/reject`. Card approvals send a full refund request to Paymob; cash bookings are cancelled after approval. For an asynchronous Paymob refund, verify it in the merchant dashboard before calling `POST /support/cancellations/{id}/confirm-refund`. Reject body may include `support_note`.

Customers and staff can submit support tickets. Customers see their own tickets, managers see tickets for their branch, and admins/customer service see all tickets. Authorized participants can reply; agents can set status to `open`, `in_progress`, `waiting_customer`, `resolved`, or `closed`.

| Method | Path | Purpose |
| --- | --- | --- |
| POST | `/support/tickets` | Create ticket. Body: `subject`, `message`, optional `branch_id`. |
| GET | `/support/tickets` | List tickets visible to current role. |
| GET | `/support/tickets/{ticket}` | Ticket and replies, with the same scope. |
| POST | `/support/tickets/{ticket}/replies` | Add reply. Body: `body`, optional agent `status`. |

## Administration

All `/admin/*` routes require the `admin` role. Manager schedule routes are scoped to the assigned branch. Mutations validate cinema hours, seat and schedule rules and record audit entries where applicable.

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/admin/dashboard` | Dashboard counts. |
| GET, POST | `/admin/branches` | List/create branch. Create body: `name`, uppercase `code`, `address`, optional `phone`, `ticket_price`, `hours` keyed by weekday 0–6 (`closed`, `opens_at`, `closes_at`). |
| PUT | `/admin/branches/{branch}` | Update branch and weekly hours. |
| PATCH | `/admin/branches/{branch}/toggle` | Toggle active state. |
| GET, POST | `/admin/movies` | List/create movie. Body: `title`, `synopsis`, `genre`, `language`, `duration_minutes`; optional Arabic text, `rating`, `release_date`, `trailer_url`, `poster_url`, `active`. |
| PUT | `/admin/movies/{movie}` | Update movie. |
| PATCH | `/admin/movies/{movie}/toggle` | Toggle movie active state. |
| GET, POST | `/admin/auditoriums` | List/create hall. Body: `branch_id`, `name`, `screen_type`, `rows`, `seats_per_row`; seats are generated. |
| PATCH | `/admin/auditoriums/{auditorium}/toggle` | Toggle hall active state. |
| GET | `/admin/showtimes` | List shows; optional `status`, `branch_id`, `movie_id`. |
| POST | `/admin/showtimes` | Create show with `movie_id`, `auditorium_id`, future `starts_at`, `ticket_price`; validates branch hours and overlap. |
| PATCH | `/admin/showtimes/{showtime}/cancel` | Cancel when no confirmed or pending bookings exist. |
| GET, POST | `/admin/staff` | List/create employee. Create body: `full_name`, `email`, `role`, `monthly_salary`, `password`, optional `branch_id`, `phone`, `active`. Roles: `manager`, `cashier`, `usher`, `customer_service`. |
| PUT | `/admin/staff/{user}` | Update employee. |
| PATCH | `/admin/staff/{user}/toggle` | Enable/disable employee. |
| GET | `/admin/schedules` | Staff schedules; optional `branch_id`. |
| PUT | `/admin/staff/{user}/schedule` | Set `salary` and `days` keyed by weekday, with `enabled`, `starts_at`, `ends_at`. |
| GET | `/admin/bookings` | Paginated bookings. |
| GET | `/admin/reports` | Revenue/booking report; optional `from`, `to`, `branch_id`. |
| GET | `/admin/trash` | Trash counts; use `?type=reviews` (or returned category) for records. |
| DELETE | `/admin/trash/{type}/{id}` | Move record to trash. |
| POST | `/admin/trash/{type}/{id}/restore` | Restore record. |
| DELETE | `/admin/trash/{type}/{id}/force` | Permanently remove a trashed record. |

Managers can use `GET /manager/schedules` and `PUT /manager/staff/{user}/schedule`; both are branch-scoped.

## Employee operations

| Method | Path | Role | Purpose |
| --- | --- | --- | --- |
| GET | `/staff/schedule` | Manager, cashier, usher, customer service | Own salary and schedule. |
| GET | `/cashier` | Cashier | Open shift, branch bookings and upcoming shows. |
| POST | `/cashier/shift` | Cashier | Open/close shift with `action` and cash `amount`. |
| POST | `/cashier/bookings/{booking}/collect` | Cashier | Collect cash due at this branch; requires open shift. |
| POST | `/cashier/sales` | Cashier | Walk-in sale: `showtime_id`, `seat_ids`, `guest_name`, `guest_phone`. Requires open shift. |
| GET | `/usher/bookings` | Usher | Bookings eligible for branch check-in. |
| POST | `/usher/bookings/{booking}/checkin` | Usher | Check in paid booking during its showtime window. |

## Errors and pagination

Paginated collections use Laravel’s `data`, `links` and `meta` fields. Validation errors return HTTP 422 with an `errors` object. Common statuses: 401 missing/expired token, 403 role/scope denied, 404 not found/out of scope, 409 seat/showtime conflict, 503 Paymob unavailable. Use HTTPS outside localhost.

```bash
curl -X POST http://127.0.0.1:8000/api/v1/auth/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"customer@example.com","password":"your-password","device_name":"android"}'

curl http://127.0.0.1:8000/api/v1/movies \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN"
```
