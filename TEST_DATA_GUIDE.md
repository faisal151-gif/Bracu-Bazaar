# BRACU Bazaar Test Data and Manual QA Guide

## Before you start

1. Use a **disposable test database**, not a database containing data you need.
2. Import the project schema from `database.sql`.
3. Run `seed_data.sql` once against the empty `bracu_bazaar` schema. The script uses fixed IDs, does not delete existing data, and is not intended to be run twice.
4. Start Apache and MySQL in XAMPP, then open `http://localhost/Bracu-Bazaar/` (or the name of your own folder in `htdocs`). Paths such as `/f16` below are relative to that address.

The seed inserts fixture rows only; the schema is in `database.sql`. Every fixture account uses the bcrypt hash for `password123`. The fixture IDs below are deterministic only when inserted into empty tables.

### Import on Windows

From Command Prompt:

```bat
C:\xampp\mysql\bin\mysql.exe -u root bracu_bazaar < "D:\cse470\gitHub_foysal\Bracu-Bazaar\seed_data.sql"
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
| `items` | 1–11 | Course books, calculator, laptop stand, projector, chair, charger, drafting tools |
| `wishlist` | 1–2 | Two saved items |
| `notifications` | 1–3 | Three account notifications |
| `offers` | 1–2 | One completed negotiation and one open counter-offer |
| `offer_rounds` | 1–5 | Offer/counter-offer history |
| `conversations` / `messages` | conversation 1; messages 1–3 | One buyer/seller conversation and exactly three messages |
| `meetups` | 1 | BRACU Cafeteria handover |
| `wanted_items` / `wanted_responses` | 1 / 1 | CSE370 book request and matching listing |
| `transactions` | 1–5 | Five receipts; #1–#2 have matching offer/meetup references |
| `lost_found_reports` | 1–3 | Three reports at the Library, Cafeteria, and Room 602 |
| `lending_items` | 1–3 | Laptop stand, projector, and an **overdue** loan of the drafting tools |
| `book_swaps` | 1–2 | Two book exchange offers |
| `giveaways` | 1–2 | Study chair and USB-C charger |
| `sale_events` / `sale_event_items` | event 1 / two links | Scheduled semester-end event with two listings |
| `reviews` | 1–5 | One review for each transaction; Ayesha reaches 82/100 |
| `reports` | 1–3 | One about item 4, two about item 6 (a third one hides it) |
| `admin_logs` | 1 | Admin audit entry linked to report 1 |
| `recommendations` | 1–2 | Not used by the app; F19 calculates its lists live |
| `item_views` | 6 rows | Opened listings behind F19 |
| `categories` / `meetup_spots` | 8 / 9 | Created by `database.sql`, managed in F18 |

The `lost_found_reports` table has no `item_id` field. Its three descriptive reports use the same `user_id` as their corresponding item-owner fixture (item IDs 1, 2, and 4).

## Feature testing scenarios

Use the fixture IDs as shown only after seeding an empty schema. All 20 features are implemented. Two browsers (or one normal and one private window) make the two-person scenarios easier.

| Feature | Actor | Action | Expected result | Data reference |
|---|---|---|---|---|
| **F1 — Listings** | Student 1 | `/f1` → **Post an item**, fill in the form, publish; then change the price on its page. | The listing opens on its own page and is listed under **My listings**. | `items` |
| **F2 — Course Books** | Student 1 | `/f2`, choose CSE370; add a course such as `PHY111`. | Only CSE370 items are shown; the new course can be chosen. | `courses`, `items` #2, #7 |
| **F3 — Search** | Guest | `/f3`, search for `CSE370`, sort by price. | Matching available listings. | `items` |
| **F4 — Price Suggestion** | Guest | `/f4`, category Book, course CSE110. | Suggests Tk 500 from the sold textbook. | `items` #1 |
| **F5 — Wishlist** | Student 1, then Student 2 | Student 1 has item #2 saved. Student 2 lowers the price of item #2. | Student 1 sees a price-drop alert on `/f5` and in `/f20`. | `wishlist` #1 |
| **F6 — Offers** | Student 3, then Student 2 | Student 3 offers Tk 600 on item #2; Student 2 accepts on `/f6`. | The item becomes **reserved** and Student 3 is notified. | `offers` |
| **F7 — Chat** | Student 1 | `/f7`, send `Call 01712345678`. | The phone number is masked. | `conversations` #1 |
| **F8 — Meetups** | Student 3, then Student 2 | Propose a meetup for item #2; the other person confirms. | Status **confirmed**. | `meetups` |
| **F9 — Wanted Board** | Student 3, then Student 1 | Post a request; the other student responds with a listing. | The requester is notified. | `wanted_items` |
| **F10 — Transactions** | Student 2 | After F6 or F8, `/f10` → **Record Completed Handover**. | A receipt for both; the item is sold. Without an accepted offer or confirmed meetup no deal can be recorded, and the buyer cannot change the price. | `transactions` |
| **F11 — Lost & Found** | Student 1, then Student 2 | Student 1 creates an open “lost” report at `/f11`. Student 2 creates a matching “found” report. Student 1 proposes the match from their report; Student 2 confirms it. | Both reports become `resolved` only after the other reporter confirms. A reporter cannot confirm their own proposal. | `lost_found_reports`; `lost_found_matches` |
| **F12 — Lending & Borrowing** | Student 1, then Student 2 | Student 1 first creates an F1 listing with type **Lend**, then creates a lending offer at `/f12`. Student 2 requests it; Student 1 accepts. Student 1 marks it returned after handover. | Only one borrower request can be pending/active. Acceptance reserves the item; return makes it available again. | `lending_items`; source `items` listing type `lend` |
| **F13 — Book Swap** | Student 1, then Student 2 | Student 1 creates an F1 **Book** listing with type **Swap**, then posts an offer at `/f13`. For a direct request, Student 2 owns the requested book and accepts. Both students separately confirm the exchange. | Books are reserved on acceptance and transferred to the opposite owner only after both confirmations. For an open offer, another student submits a book response and the proposer chooses one response. | `book_swaps`, `book_swap_responses`; source `items` listings type `swap` |
| **F14 — Giveaway** | Student 1, then Student 2 | Student 1 creates an F1 listing with type **Giveaway**, posts it at `/f14`, and sets a pickup location. Student 2 claims it. Student 1 confirms the handover after giving them the item. | The first claim reserves the item; other students cannot claim it. Handover transfers the item to the claimant and completes the giveaway. | `giveaways.claimed_by`; source `items` listing type `giveaway` |
| **F15 — Semester-End Sale** | Student 1 | Create an F1 listing with type **Sell**, then create a scheduled event at `/f15`. From event details, add that listing and optionally remove it again. | Only the organizer's own available, visible sale listings can be linked. Linking/removing does not remove or sell the marketplace listing. | `sale_events`, `sale_event_items`; source `items` listing type `sell` |
| **F16 — Reviews** | Student 1 | `/f16`: see 82/100 and the **Trusted Seller** badge, then rate one of the waiting deals. | The deal leaves the waiting list and the other student is notified. A second rating is impossible. | `reviews` #1–#5 |
| **F17 — Reports** | Student 2 | Open the projector (`/f1/6`) → **Report this listing**. | It is the third reporter, so `/f1/6` is now a 404 for other students and a warning for its owner. | `reports` #2–#3 |
| **F18 — Moderation** | Admin | See the admin scenarios below. | | `admin_logs` |
| **F19 — Recommendations** | Student 1 | Open the home page and `/f19`. | Items with the reason "Because you looked at CSE370 items", trending items and recently viewed items. | `item_views` |
| **F20 — Notifications** | Student 3 | `/f20`. | An overdue reminder for the drafting tools; filters, mark as read and preferences work. | `lending_items` #3 |
### F11–F15 test notes

- Creating records and using workflow actions requires signing in and submitting the form's CSRF token; use the browser forms rather than direct SQL inserts.
- The seed includes several pre-existing active records, so create fresh F1 listings for the F12/F13/F14/F15 scenarios instead of trying to reuse seeded items.
- F11–F15 include ownership checks, state transitions, and completion rules. Avoid deleting fixture records if you want to repeat the baseline demo.

## Admin testing scenarios

1. Sign in with `admin@bracu.ac.bd` / `password123` and open **Moderation** (`/f18`).
2. **Reports:** dismiss one report about the projector: with fewer than three active reports the listing becomes visible again. Choose *Remove the listing* on the other: every report about it is resolved.
3. **Users:** suspend Student 3 for 7 days. In the other browser Student 3 is signed out on the next click and cannot sign in. Choose *Reinstate* to undo it.
4. **Categories & spots:** add a category; it can be chosen at once in **Post an item**.
5. **Audit log** lists everything you did. **Raw data** shows all tables; passwords must display as `[hidden]`.
6. Sign in as Student 1 and open `/f18`: the answer is HTTP 403.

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
