# Smart Queue Management System

A digital queue for barber shops, salons, clinics and offices. Customers sign up, join the queue from their phone, leave the shop, and get an SMS and an email when it is almost their turn. Staff manage the line from a dashboard.

Built with: Laravel (PHP) + MySQL on XAMPP, Blade/HTML/CSS, vanilla JavaScript, JSON endpoints.

This folder holds only the files that belong to the app. Copy it into a Laravel project.

## Features

- Customer sign up and sign in (name, email, mobile number, password)
- One-tap join using the account details; a signed-in customer cannot join twice
- Live status page: your number, now serving, people ahead, estimated wait (refreshes every 5 seconds)
- SMS and email when you join, when you are NEXT in line (set `QUEUE_NOTIFY_WHEN_AHEAD=1` or `2` to warn earlier), and when you are called
- Admin dashboard (PIN login): call next, mark done / no-show, remove, add walk-ins
- Public JSON summary for a TV screen: `/api/queue/summary`

## Update an existing install (you already ran the first version)

1. Copy all folders from this zip into your project, choosing **Replace** for existing files.
2. Update `.env` using `env.additions.txt` (see Gmail steps below).
3. Run:
   ```
   php artisan migrate
   php artisan config:clear
   php artisan serve
   ```
4. Open http://localhost:8000 (not 0.0.0.0).

## First-time setup on XAMPP (Windows)

1. Start **Apache** and **MySQL** in the XAMPP Control Panel. In phpMyAdmin create an empty database named `smart_queue`.
2. `composer create-project laravel/laravel smart-queue` (for example in `C:\xampp\htdocs`).
3. Copy the folders from this zip into the project, replacing existing files (`routes/web.php` and `app/Models/User.php` are replaced).
4. Edit `.env` using `env.additions.txt`.
5. In the project folder run `php artisan migrate`, then `php artisan serve`.
6. Customers: http://localhost:8000 . Staff: http://localhost:8000/admin (default PIN `1234`).

Keep the `php artisan serve` terminal open and untouched while you use the app.

## Gmail notifications

Gmail does not accept your normal password for apps. You need an **App password**:

1. Open your Google Account, then Security. Turn on **2-Step Verification**.
2. Go to **2-Step Verification, then App passwords**. Create one named "Smart Queue".
3. Copy the 16-character password and put it in `.env` without spaces:
   ```
   MAIL_MAILER=smtp
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_USERNAME=yourshop@gmail.com
   MAIL_PASSWORD=abcdefghijklmnop
   MAIL_FROM_ADDRESS=yourshop@gmail.com
   ```
4. Run `php artisan config:clear`, then test:
   ```
   php artisan notify:test yourself@gmail.com
   ```
   It prints "Email accepted" or the exact error. Check Spam if you do not see it.

If the error mentions `certificate verify failed` on XAMPP, open `C:\xampp\php\php.ini`, set `openssl.cafile` to a CA bundle file (download `cacert.pem` from curl.se/docs/caextract.html), restart `php artisan serve`, and test again.

## SMS notifications

By default `SMS_DRIVER=log` writes messages to `storage/logs/laravel.log` and sends nothing, so you can test for free.

Free real SMS does not exist in practice, so real texting needs a provider account with credits. The code supports **Semaphore** (Philippines):

```
SMS_DRIVER=semaphore
SEMAPHORE_API_KEY=your-key
SEMAPHORE_SENDER=YourShop
```
Run `php artisan config:clear`, then test:
```
php artisan notify:test yourself@gmail.com 09171234567
```
Check Semaphore's current API docs and sender-name rules before going live. Other providers can be added in `app/Services/SmsNotifier.php`.

## Tuning

- `QUEUE_AVG_MINUTES`: average time per customer (drives the wait estimate)
- `QUEUE_SERVERS`: how many barbers/counters serve at once
- `QUEUE_NOTIFY_WHEN_AHEAD`: `0` = message when the customer is next in line (default); `1` or `2` = message earlier so they have time to return

## How the pieces fit

| Part | File |
|------|------|
| Tables | `database/migrations/*` |
| Sign up / sign in | `app/Http/Controllers/AuthController.php`, `resources/views/auth/*` |
| Queue rules (join, call next, notify) | `app/Services/QueueService.php` |
| Email + SMS sending | `app/Services/Notifier.php`, `app/Services/SmsNotifier.php` |
| Notification test | `app/Console/Commands/NotifyTest.php` |
| Customer pages + JSON | `app/Http/Controllers/QueueController.php` |
| Admin pages + JSON | `app/Http/Controllers/AdminController.php` |
| Settings | `config/queue_settings.php` |
| Styling and live refresh | `public/css/queue.css`, `public/js/*.js` |
