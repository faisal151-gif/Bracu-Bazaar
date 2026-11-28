# BRACU Bazaar Test Data and Manual QA Guide

## Before you start

1. Use a **disposable test database**, not a database containing data you need.
2. Import the project schema from `database.sql`.
3. Run `seed_data.sql` once against the empty `bracu_bazaar` schema. The script uses fixed IDs, does not delete existing data, and is not intended to be run twice.
4. Start Apache and MySQL in XAMPP, then open `http://localhost/`.

The seed inserts fixture rows only; it does not migrate or change the schema. Every fixture account uses the bcrypt hash for `password123`. The fixture IDs below are deterministic only when inserted into empty tables.

### Import on Windows

From Command Prompt:

```bat
C:\xampp\mysql\bin\mysql.exe -u root bracu_bazaar < "D:\cse470\Final_project\seed_data.sql"
```

Alternatively, open phpMyAdmin, select `bracu_bazaar`, choose **Import**, and select `seed_data.sql`.

Use your local MySQL password if root is password-protected.

## Login credentials

| Account | Email | Password | Fixture user ID |
|---|---|---|---:|
| Admin | `admin@bracu.ac.bd` | `password123` | 1 |
| Student 1 — Ayesha Rahman | `student1@bracu.ac.bd` | `password123` | 2 |
| Student 2 — Nabil Hasan | `student2@bracu.ac.bd` | `password123` | 3 |
| Faculty fixture — Dr. Samira Karim | `faculty@bracu.ac.bd` | `password123` | 4 |
| Additional student — Rafi Ahmed | `student3@bracu.ac.bd` | `password123` | 5 |

**Schema limitation:** `users.role` is `ENUM('student','admin')`; it cannot store a `faculty` role. The faculty fixture is therefore assigned `student` in the database, while its name and department identify the test persona. The requested account categories total four, so Student 3 is included as the fifth user.

## Seed inventory

| Table | Seed IDs / keys | Fixture summary |
|---|---|---|
| `users` | 1–5 | 1 admin, 3 student-role students, 1 faculty persona |
| `courses` | `CSE110`, `CSE370`, `MAT120` | BRACU course catalogue |
| `items` | 1–10 | Course books, calculator, laptop stand, projector, chair, charger |
| `wishlist` | 1–2 | Two saved items |
| `notifications` | 1–3 | Three account notifications |
| `offers` | 1–2 | One completed negotiation and one open counter-offer |
| `offer_rounds` | 1–5 | Offer/counter-offer history |
| `conversations` / `messages` | conversation 1; messages 1–3 | One buyer/seller conversation and exactly three messages |
| `meetups` | 1 | BRACU Cafeteria handover |
| `wanted_items` / `wanted_responses` | 1 / 1 | CSE370 book request and matching listing |
| `transactions` | 1–2 | Two receipts with matching seller, buyer, offer/meetup references |
| `lost_found_reports` | 1–3 | Three reports at the Library, Cafeteria, and Room 602 |
| `lending_items` | 1–2 | Laptop stand and projector lending records |
| `book_swaps` | 1–2 | Two book exchange offers |
| `giveaways` | 1–2 | Study chair and USB-C charger |
| `sale_events` / `sale_event_items` | event 1 / two links | Scheduled semester-end event with two listings |
| `reviews` | 1–2 | One review for each transaction |
| `reports` | 1 | Listing concern reported by Student 1 |
| `admin_logs` | 1 | Admin audit entry linked to report 1 |
| `recommendations` | 1–2 | Personalized and trending recommendations |

The `lost_found_reports` table has no `item_id` field. Its three descriptive reports use the same `user_id` as their corresponding item-owner fixture (item IDs 1, 2, and 4).

## Feature testing scenarios

Use the fixture IDs as shown only after seeding an empty schema. For F1–F10 and F16–F17, the current project displays an **integration scaffold notice** rather than a complete interactive workflow. The scenarios below verify that routes load and the backing data exists; they do not imply those UI workflows are implemented.

| Feature | Actor | Action | Expected result | Data reference |
|---|---|---|---|---|
| **F1 — Listings** | Student 1 | Open **Listings** (`/f1`). | The route loads and currently shows the integration-scaffold notice. The seed contains listings, but this page does not yet render them. | `items` #1–#10 |
| **F2 — Course Books** | Student 1 | Open **Course Books** (`/f2`). | The scaffold notice appears. Course-linked fixture data is available for the eventual catalog workflow. | `courses` CSE110/CSE370/MAT120; `items` #1–#3 |
| **F3 — Search** | Student 2 | Open **Search** (`/f3`). | The route loads the scaffold; search/filter behavior is not implemented in this page. | Searchable examples: `items` #1–#4 |
| **F4 — Price Suggestion** | Student 1 | Open **Price Suggestion** (`/f4`). | The route loads the scaffold; no price-estimation result is currently generated. | Asking/sold prices in `items` #1 and #4 |
| **F5 — Wishlist** | Student 1 | Open **Wishlist** (`/f5`). | The route loads the scaffold; saved-item rows are seeded but not rendered by this page. | `wishlist` #1 (user 2, item 2); #2 (user 5, item 3) |
| **F6 — Offers/Bargains** | Student 2 | Open **Offers** (`/f6`). | The route loads the scaffold; the negotiation workflow is not implemented in this page. | `offers` #1–#2; `offer_rounds` #1–#5 |
| **F7 — Chat** | Student 1 | Open **Chat** (`/f7`). | The route loads the scaffold; the seeded conversation is not currently displayed there. | `conversations` #1; `messages` #1–#3 |
| **F8 — Meetups** | Student 2 | Open **Meetups** (`/f8`). | The route loads the scaffold; meetup scheduling is not implemented in this page. | `meetups` #1, BRACU Cafeteria |
| **F9 — Wanted Board** | Student 1 | Open **Wanted Board** (`/f9`). | The route loads the scaffold; wanted-item posts and responses are not currently rendered. | `wanted_items` #1; `wanted_responses` #1 |
| **F10 — Transactions** | Student 1 | Open **Transactions** (`/f10`). | The route loads the scaffold; receipt history is not currently rendered. | `transactions` #1–#2 |
| **F11 — Lost & Found** | Student 1 | Open `/f11`; click **Create report**; choose “I lost an item,” enter item name `Blue calculator`, location `Library`, and today's date; publish. | Seeded reports appear. The new report is added with status `open` and Student 1 as reporter. | Existing `lost_found_reports` #1–#3; new report should be #4 on a fresh fixture DB |
| **F12 — Lending & Borrowing** | Student 1 | Open `/f12` and inspect the two seeded records. Click **Offer an item**; choose **Adjustable laptop stand** (item #5), enter availability dates/terms, and publish. | Existing lending records appear; the new listing opens at its detail page and is owned by Student 1. | `lending_items` #1–#2; source `items` #5. New lending row is #3 on a fresh fixture DB |
| **F13 — Book Swap** | Student 1 | Open `/f13`; inspect the two offers. Click **Offer a book**, offer **CSE110 Programming Language I course book** (item #8), request **CSE370 Database Systems textbook** (item #2), and publish. | Existing swaps appear; the new swap detail page shows the chosen books and an open status. | `book_swaps` #1–#2; source items #8 and #2. New swap row is #3 |
| **F14 — Giveaway** | Student 1 | Open `/f14`; inspect the seeded chair and charger. Click **Offer a giveaway**, select **USB-C phone charger** (item #10), enter `Cafeteria` as pickup, and publish. | Seeded giveaways appear; the new giveaway detail page is shown with the selected pickup location. | `giveaways` #1–#2; source `items` #10. New giveaway row is #3 |
| **F15 — Semester-End Sale** | Student 1 | Open `/f15`; inspect the scheduled event. Click **Create event**; enter an event title, `Room 602`, and valid start/end datetimes (end after start); schedule it. | The seeded event appears with its organizer and linked items. The new event opens at its detail page. | `sale_events` #1; `sale_event_items` links to `items` #2–#3. New event row is #2 |
| **F16 — Reviews** | Student 2 | Open **Reviews** (`/f16`). | The route loads the scaffold; review display/creation is not implemented in this page. | `reviews` #1–#2, linked to `transactions` #1–#2 |
| **F17 — Reports** | Student 1 | Open **Reports** (`/f17`). | The route loads the scaffold; report submission/moderation UI is not implemented in this page. | `reports` #1 |
| **F18 — Admin Moderation/Data Dashboard** | Admin | Sign in as `admin@bracu.ac.bd`, then open `/f18`. Expand table sections and inspect row/column output. | The admin-only dashboard lists every database table and its rows. Password hashes are masked. A non-admin account must receive HTTP 403. | `admin_logs` #1; `reports` #1; all 23 schema tables |
| **F19 — Recommendations** | Student 1 | Open **Recommendations** (`/f19`). | The route loads the scaffold; personalized/trending recommendation UI is not implemented in this page. | `recommendations` #1–#2 |
| **F20 — Notifications** | Student 2 | Open **Notifications** (`/f20`). | The route loads the scaffold; notification-center UI is not implemented in this page. | `notifications` #1–#3 |

### F11–F15 test notes

- Creating records requires signing in and submitting the form's CSRF token; use the browser form rather than a direct SQL insert.
- The seed fixtures are not disposable from the UI; avoid deleting them during a demo if you need to repeat the scenarios.
- The current F11–F15 pages support their implemented create/detail and owner-scoped update/delete flows, but this guide only prescribes non-destructive create/read checks.

## Admin testing scenarios

1. Sign in with `admin@bracu.ac.bd` / `password123`.
2. Visit `http://localhost/f18` (the existing F18 route invokes `AdminController::index()`).
3. Expand a table section such as `users`, `items`, `lost_found_reports`, or `transactions`.
4. Confirm column headers and rows are shown. Password values must display as `[hidden]`.
5. Sign out, then sign in as Student 1 and visit `/f18`. The response should be HTTP 403 with an access-denied message.

`AdminController::viewAllData()` is a read-only fetcher: it runs `SHOW TABLES`, then `SELECT *` for each returned table. The dashboard does not update or delete records.

## Useful verification queries

Run these in phpMyAdmin or the MySQL client after seeding:

```sql
SELECT id, email, role FROM users ORDER BY id;
SELECT id, title, user_id, status FROM items ORDER BY id;
SELECT id, user_id, title, location, status FROM lost_found_reports ORDER BY id;
SELECT id, item_id, owner_id, status FROM lending_items ORDER BY id;
SELECT id, offered_item_id, requested_item_id, proposer_id, status FROM book_swaps ORDER BY id;
SELECT id, item_id, user_id, status FROM giveaways ORDER BY id;
SELECT id, title, user_id, status FROM sale_events ORDER BY id;
```

The seed does not alter `database.sql` or modify/delete existing records. Always use a backup or a fresh local test database before importing fixtures.
