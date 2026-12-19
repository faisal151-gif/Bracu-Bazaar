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
│   ├── controllers/     # 22 controllers (Home, Auth, Listings, Offers, etc.)
│   ├── core/            # MY_Controller & MY_Model shared base classes
│   ├── models/          # 24 models (*_model.php) for database access
│   └── views/           # Bootstrap 5 templates using site_url() & base_url()
├── assets/
│   └── style.css        # Custom stylesheet
├── system/              # CodeIgniter 3.1.13 framework core
├── index.php            # CodeIgniter front controller
├── .htaccess            # Clean URL rewriting (hides index.php)
├── database.sql         # Database schema
└── seed_data.sql        # Sample test data
```

## How to Run on XAMPP

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Open phpMyAdmin (`http://localhost/phpmyadmin`) and create a database named `bracu_bazaar`.
3. Import `database.sql` (and optionally `seed_data.sql` for sample accounts and items).
4. Visit `http://localhost/bbzff1/` in your browser.

Database credentials default to XAMPP's standard values (`127.0.0.1`, user `root`, empty password) in [database.php](application/config/database.php). You can also override them with `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` environment variables.

## Quick Guide for Beginners

- **Add or change a URL?** Edit `application/config/routes.php`.
- **Add page logic?** Edit the controller in `application/controllers/` (extends `MY_Controller`, uses `$this->load->model(...)`, `$this->session`, `$this->redirectTo(...)`, and `$this->renderView(...)`).
- **Query the database?** Edit the model in `application/models/` (extends `MY_Model` or `Table_model`, supports both CodeIgniter's `$this->db` Query Builder and prepared PDO queries via `$this->query(...)`).
- **Edit HTML?** Edit the view in `application/views/` using `site_url('f1')` for links/forms and `base_url('assets/style.css')` for static assets.
