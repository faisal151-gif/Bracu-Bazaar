# Bracu-Bazaar

BRACU Bazaar is a web platform where BRAC University students buy, sell, swap, lend and give away items, and recover lost belongings, within a verified campus community. It has 20 features in total (5 features per team member).

## Backend Framework

This project uses **CodeIgniter 3 (3.1.13)** — a lightweight, beginner-friendly PHP MVC framework that works out of the box on XAMPP (no Composer or extra PHP extensions like `intl` required).

## Folder Structure

```
bbzff1/
├── application/
│   ├── config/          # App settings, autoload, database, and routes
│   │   ├── autoload.php # Loads database, session, url/form/html helpers
│   │   ├── config.php   # Auto-detected base_url, session, CSRF protection
│   │   ├── database.php # MySQL (PDO) connection settings
│   │   └── routes.php   # All URL routes (/, /login, /register, /f1 - /f20)
│   ├── controllers/     # 23 controllers (Home, Auth, Listings, Offers, etc.)
│   ├── core/            # MY_Controller & MY_Model shared base classes
│   ├── models/          # 28 models (*_model.php) for database access
│   └── views/           # Bootstrap 5 templates using site_url() & base_url()
├── assets/
│   └── style.css        # Custom stylesheet
├── system/              # CodeIgniter 3.1.13 framework core
├── index.php            # CodeIgniter front controller
├── .htaccess            # Clean URL rewriting (hides index.php)
├── database.sql         # Database schema (27 tables)
├── sprint4_upgrade.sql  # Adds the F16-F20 parts to an older database (runs by itself)
└── seed_data.sql        # Sample test data
```

## How to Run on XAMPP

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Open phpMyAdmin (`http://localhost/phpmyadmin`) and create a database named `bracu_bazaar`.
3. Import `database.sql` (and optionally `seed_data.sql` for sample accounts and items).
4. Visit `http://localhost/bbzff1/` in your browser.

Database credentials default to XAMPP's standard values (`127.0.0.1`, user `root`, empty password) in [database.php](application/config/database.php). You can also override them with `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` environment variables.

**Already have an older `bracu_bazaar` database?** Just open the site: `Schema_model` adds the new columns and tables by itself and keeps your data. To also get the new sample data, drop the database and import `database.sql` and `seed_data.sql` again.

Tested with PHP 8.2; the code also avoids anything newer than PHP 8.0.

## Features F16-F20 (Sprint 4)

| Feature | URL | What it does |
|---|---|---|
| F16 Ratings & Seller Reputation | `/f16`, `/f16/user/{id}` | Buyer and seller rate each other once per completed deal; score out of 100; Trusted Seller badge from 80 |
| F17 Report & Flag System | `/f17` | Report a listing or a student; a listing with 3 different active reporters is hidden until an admin decides |
| F18 Admin Moderation Panel | `/f18` | Decide reports, moderate listings and accounts (warn, suspend, ban), manage categories and meetup spots, audit log |
| F19 Recommendations & Trending | `/f19` and home page | Ranked by the student's own views and wishlist (simple points, no AI); trending of the last 7 days; recently viewed |
| F20 Notification Center | `/f20` | Inbox for all features with filters, preferences, unread badge and daily overdue-lending reminders |

Optional:

- **Daily reminders without anybody signing in:** let Task Scheduler run `php index.php remind` in the project folder once a day.
- **E-mail notifications** are off until the environment variable `MAIL_FROM` is set. The others are `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASSWORD` and `SMTP_CRYPTO`; see `application/config/email.php`. Never commit a password.

## Quick Guide for Beginners

- **Add or change a URL?** Edit `application/config/routes.php`. A page without a route is a 404, and the last line of that file must stay last.
- **Add page logic?** Edit the controller in `application/controllers/` (extends `MY_Controller`, uses `$this->load->model(...)`, `$this->session`, `$this->redirectTo(...)`, and `$this->renderView(...)`).
- **Query the database?** Edit the model in `application/models/` (extends `MY_Model` or `Table_model`, supports both CodeIgniter's `$this->db` Query Builder and prepared PDO queries via `$this->query(...)`).
- **Edit HTML?** Edit the view in `application/views/` using `site_url('f1')` for links/forms and `base_url('assets/style.css')` for static assets.
