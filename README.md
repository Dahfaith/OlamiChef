# Olami Chef Collective

Website and booking platform for Olami Chef Collective, a private chef and culinary events company based in South Africa.

Clients can browse services and chefs, view the gallery, and send a booking request. Every request goes to the owner for approval before it is confirmed. The owner runs the business from a password-protected admin area: reviewing bookings, assigning chefs and editing site content.

Built by [VisioReach Concepts](https://www.visioreach.co).

## Features

**Public site**

- Home, About, Experiences, Chefs, Gallery and Contact pages
- Individual chef profile pages
- Booking request form with service, date, guest count, dietary needs and preferred chef
- Booking tracker: clients enter their reference number (e.g. `OCC-2026-4821A3`) to check its status
- Contact form with rate limiting and a honeypot field against spam
- Generated `sitemap.xml`

**Admin area** (`/admin`)

- Dashboard with booking overview
- Booking management: search, filter, update status, assign a chef, add internal notes, export to CSV
- Booking statuses: Pending, Under Review, Approved, Declined, Completed, Cancelled
- Manage chefs, services, gallery images and testimonials
- Edit homepage and contact page content without touching code
- Contact enquiry inbox
- Notification settings and admin user management

**Email**

- Acknowledgement to the client when a request is received
- Notification to the owner for every new booking
- Update to the client whenever their booking status changes

## Tech stack

- Laravel 11 (PHP 8.2+)
- Blade templates with Tailwind CSS
- SQLite for local development; MySQL or PostgreSQL in production
- Laravel Mail (any SMTP provider, Resend, Postmark, etc.)

## Getting started

Requirements: PHP 8.2+, Composer, and the `pdo_sqlite` extension (or a MySQL/PostgreSQL database).

```bash
git clone https://github.com/Dahfaith/OlamiChef.git
cd OlamiChef

composer install
cp .env.example .env
php artisan key:generate

touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link

php artisan serve
```

The site runs at http://localhost:8000. The admin login page is at http://localhost:8000/admin/login.

### Admin account

The seeder creates the owner account from `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env`. Set both before running `php artisan migrate --seed`, and always use a strong, unique password on a live server. You can change the password later under **Admin → Settings**.

## Configuration

The settings you will most likely need to change in `.env`:

| Variable | Purpose |
| --- | --- |
| `APP_URL` | Full public URL of the site, used in emails and the sitemap |
| `APP_ENV` / `APP_DEBUG` | Use `production` and `false` on a live server |
| `DB_CONNECTION` and `DB_*` | Database connection |
| `MAIL_MAILER` and `MAIL_*` | Outgoing email. Defaults to `log`, which writes emails to `storage/logs` instead of sending them |
| `MAIL_FROM_ADDRESS` | Sender address for all outgoing email |
| `OWNER_NOTIFICATION_EMAIL` | Receives new booking alerts (can also be set in the admin settings) |
| `ADMIN_EMAIL` / `ADMIN_PASSWORD` | Owner account created by the seeder |

## Deployment

Any host that runs PHP 8.2 works. A typical production deploy:

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Point the web server's document root at the `public/` directory. Uploaded images (chefs, gallery) are stored in `storage/app/public`, so that folder must be on persistent storage that survives redeploys.

## Project structure

```
app/
  Http/Controllers/        Public site and booking controllers
  Http/Controllers/Admin/  Admin dashboard, catalogue and auth
  Mail/                    Booking emails
  Models/                  Booking, Chef, Service, GalleryItem, Testimonial, ...
database/
  migrations/              Schema
  seeders/                 Owner account, services and default site content
resources/views/
  admin/                   Admin area
  emails/                  Email templates
  layouts/                 Shared site layout
routes/web.php             All routes
```

## License

Proprietary. All rights reserved by Olami Chef Collective.
