# BRACU Bazaar

BRACU Bazaar is a web platform where BRAC University students buy, sell, swap, lend and give away items, and recover lost belongings, within a verified campus community. It has 20 features in four sprints of five.

Built with **CodeIgniter 3.1.13** (PHP MVC framework), MySQL/MariaDB and Bootstrap 5. It runs on a plain XAMPP install; no Composer is needed.

## How to run on XAMPP

1. Put this folder in `xampp\htdocs` and start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Open phpMyAdmin (`http://localhost/phpmyadmin`) → **Import** → `database.sql`. It creates the `bracu_bazaar` database and all 27 tables.
3. Import `seed_data.sql` once for sample accounts, listings and deals.
4. Open `http://localhost/<folder name>/`, for example `http://localhost/Bracu-Bazaar/`.

Sample accounts (password `password123` for all):

| Email | Who |
|---|---|
| `admin@bracu.ac.bd` | Admin |
| `student1@bracu.ac.bd` | Ayesha Rahman |
| `student2@bracu.ac.bd` | Nabil Hasan |
| `student3@bracu.ac.bd` | Rafi Ahmed |
| `faculty@bracu.ac.bd` | Dr. Samira Karim (uses a student account) |

Database settings are XAMPP's defaults (`127.0.0.1`, user `root`, no password) in `application/config/database.php`, and can be changed with the `DB_HOST`, `DB_NAME`, `DB_USER` and `DB_PASSWORD` environment variables. An older `bracu_bazaar` database is upgraded automatically on the first page load (`sprint4_upgrade.sql`), keeping its data.

Step-by-step test scenarios for every feature are in [TEST_DATA_GUIDE.md](TEST_DATA_GUIDE.md).

## Features

| # | Feature | URL | What it does |
|---|---|---|---|
| F1 | Item Listing Management | `/f1` | Post, edit, mark sold and delete listings |
| F2 | Course-Based Book Catalogue | `/f2` | Books and notes grouped by BRACU course code |
| F3 | Advanced Search & Filtering | `/f3` | Search the marketplace, filter and sort the results |
| F4 | Smart Price Suggestion | `/f4` | Suggests a price from similar items sold earlier |
| F5 | Wishlist & Price-Drop Alerts | `/f5` | Save items and get alerted when the price drops |
| F6 | Offer & Bargaining | `/f6` | Make, counter, accept, reject and withdraw offers |
| F7 | Buyer–Seller Messaging | `/f7` | In-app chat; phone numbers are masked |
| F8 | Campus Meetup Scheduler | `/f8` | Propose, confirm, reschedule, decline or cancel a handover on campus |
| F9 | Wanted Item Board | `/f9` | Request an item; sellers respond with a listing |
| F10 | Transactions & Digital Receipts | `/f10` | Record a completed deal (needs an accepted offer or confirmed meetup) and get a receipt |
| F11 | Lost & Found Board | `/f11` | Report lost or found items |
| F12 | Item Lending & Borrowing | `/f12` | Lend items with a due date |
| F13 | Book Swap Exchange | `/f13` | Offer a book in exchange for another |
| F14 | Free Giveaway Corner | `/f14` | Give items away for free |
| F15 | Semester-End Sale Events | `/f15` | Time-limited campus sale events |
| F16 | Ratings & Seller Reputation | `/f16` | Rate the other person after a deal; score out of 100 and a Trusted Seller badge from 80 |
| F17 | Report & Flag System | `/f17` | Report a listing or student; three different reporters hide a listing until an admin decides |
| F18 | Admin Moderation Panel | `/f18` | Decide reports, hide or remove listings, warn, suspend or ban students, manage categories and meetup spots, audit log |
| F19 | Recommendations & Trending | `/f19`, home page | Suggestions from the student's own views and wishlist (rule-based, no AI), trending items, recently viewed |
| F20 | Notification Center | `/f20` | One inbox for all features, with filters, preferences, unread count and overdue-lending reminders |

Accounts: `/register`, `/login`, `/profile`.

## How the code is organised

CodeIgniter follows **Model–View–Controller**: a URL is matched in `routes.php`, the **controller** handles the request, a **model** reads or writes the database, and a **view** produces the HTML.

```
application/
  config/       routes.php (every URL), database.php, config.php, autoload.php, email.php
  controllers/  one controller per feature, e.g. Listings.php (F1), Reviews.php (F16)
  core/         MY_Controller.php (sign-in checks, page layout), MY_Model.php (shared database code)
  models/       one model per table or feature, e.g. Listing_model.php, Review_model.php
  views/        HTML templates, one folder per feature; layouts/ holds the shared header and footer
assets/         style.css and the profile icon
system/         CodeIgniter itself (not edited)
index.php       entry point for every request
.htaccess       removes index.php from the URLs
database.sql    the database structure (27 tables)
seed_data.sql   sample data for testing
sprint4_upgrade.sql  upgrades an older database (run automatically)
```

Optional:

- **Daily reminders without anyone signing in:** schedule `php index.php remind` in the project folder once a day (Windows Task Scheduler).
- **E-mail notifications** stay off until the `MAIL_FROM` environment variable is set; see `application/config/email.php`. Never commit a password.
