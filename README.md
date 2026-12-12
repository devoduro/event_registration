# Event Registration

A Laravel 12 + MySQL app. People register in public; they get a confirmation email and SMS; admins manage everything from a dashboard. The structure, dashboard look, sign-in and Speso SMS service come from `drezwel_app`.

## Setup (XAMPP)

1. Start **MySQL** (and Apache) in the XAMPP control panel.
2. Create the database and tables, and the first admin:
   ```bash
   /Applications/XAMPP/xamppfiles/bin/mysql -uroot -e "CREATE DATABASE IF NOT EXISTS event_registration CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   php artisan migrate
   php artisan db:seed
   ```
   `db:seed` creates the admin from `ADMIN_EMAIL` / `ADMIN_PASSWORD` in `.env`. If `ADMIN_PASSWORD` is empty it prints a random password once.
3. Sign in at http://localhost/event_registration/public/login, then go to **Events → New event**. Each event gets its own registration link (`/e/<event-name>`). http://localhost/event_registration opens the event when only one is open, or a list to choose from.
   Or run `php artisan serve` and use http://127.0.0.1:8000 (set `APP_URL` to match).

## Configure

In the dashboard: **Events** (name, description, venue, start/end, capacity, closing date, open/closed, SMS text and email paragraph for each event) and **Settings** (organisation name, help phone, email on/off, from name, reply-to, SMS on/off, sender ID, default SMS text).

Server secrets stay in `.env`:

| What | Keys |
|---|---|
| Email | `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`. While `MAIL_MAILER=log`, emails are written to `storage/logs/laravel.log`. |
| SMS (Speso) | `SPESO_API_KEY`, `SPESO_SMS_SENDER_ID` |

Run `php artisan config:clear` after editing `.env`.

## Features

- **Events**: any number of events, each with its own link, capacity and closing date. Registration closes automatically when the event is full or past its closing date.
- **Public form**: full name, phone (Ghana mobile, cleaned to `0XXXXXXXXX`), email, region (all 16 regions), residential location. The same phone or email can't register twice for one event. Each registrant gets a code like `REG-7KQ2M9`.
- **Notifications**: email + SMS on registration. A failed send never loses the registration; it shows as "Not sent" and the admin can resend.
- **Admin dashboard**: open events at a glance, a filter by event and period, KPI tiles, 14-day trend, registrations by region, top locations, latest sign-ups, period filter.
- **Registrants**: search, filter by event/region/status/date, CSV export (opens in Excel), edit, check-in at the event, resend email/SMS, delete.
- **SMS & email**: connection status, test SMS, full SMS log.
- **Admins**: add admin accounts, disable/enable them.

## Tests

```bash
php artisan test
```
