-- BRACU Bazaar test fixtures for the schema in database.sql.
-- Run once against a fresh, disposable bracu_bazaar database.
-- This file does not delete or truncate existing data. It uses fixed IDs,
-- so do not run it against a database that already contains these IDs.
-- All fixture accounts use the bcrypt hash of: password123
USE bracu_bazaar;

START TRANSACTION;

-- F2: Course catalogue.
INSERT INTO courses (code, name) VALUES
('CSE110', 'Programming Language I'),
('CSE370', 'Database Systems'),
('MAT120', 'Calculus and Analytical Geometry');

-- F1-F20: Test accounts. The schema only permits student/admin roles.
-- faculty@bracu.ac.bd is a faculty fixture represented with role=student
-- because the current users.role ENUM has no faculty value.
INSERT INTO users
    (id, full_name, student_id, department, email, phone, address, password, role)
VALUES
(1, 'BRACU Bazaar Administrator', 'ADM0001', 'Information Technology', 'admin@bracu.ac.bd', '01710000001', 'BRAC University, Mohakhali, Dhaka', '$2y$10$aQdvbX3h4w3YsvZGeGTuHeDWh8PwCIoOXWXolf6xnRfNhAOwbZ4Va', 'admin'),
(2, 'Ayesha Rahman', '22101341', 'Computer Science and Engineering', 'student1@bracu.ac.bd', '01710000002', 'Mohakhali, Dhaka', '$2y$10$aQdvbX3h4w3YsvZGeGTuHeDWh8PwCIoOXWXolf6xnRfNhAOwbZ4Va', 'student'),
(3, 'Nabil Hasan', '22101342', 'Computer Science and Engineering', 'student2@bracu.ac.bd', '01710000003', 'Banani, Dhaka', '$2y$10$aQdvbX3h4w3YsvZGeGTuHeDWh8PwCIoOXWXolf6xnRfNhAOwbZ4Va', 'student'),
(4, 'Dr. Samira Karim', 'FAC0004', 'Faculty of Computer Science and Engineering', 'faculty@bracu.ac.bd', '01710000004', 'Gulshan, Dhaka', '$2y$10$aQdvbX3h4w3YsvZGeGTuHeDWh8PwCIoOXWXolf6xnRfNhAOwbZ4Va', 'student'),
(5, 'Rafi Ahmed', '22101345', 'Business Administration', 'student3@bracu.ac.bd', '01710000005', 'Badda, Dhaka', '$2y$10$aQdvbX3h4w3YsvZGeGTuHeDWh8PwCIoOXWXolf6xnRfNhAOwbZ4Va', 'student');

-- F1-F5: Ten base listings. The matching lost/found fixture records below use
-- the same user_id as the associated item's owner (items 1, 2 and 4).
INSERT INTO items
    (id, user_id, title, description, category, course_code, item_condition, listing_type, price, status, sold_price, sold_at)
VALUES
(1, 2, 'CSE110 Programming Fundamentals textbook', 'Well-kept copy with notes from the first-year programming course.', 'Book', 'CSE110', 'Good', 'sell', 550.00, 'sold', 500.00, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(2, 3, 'CSE370 Database Systems textbook', 'Clean copy; useful for the database systems course.', 'Book', 'CSE370', 'Very Good', 'sell', 650.00, 'available', NULL, NULL),
(3, 4, 'MAT120 Calculus textbook', 'Calculus and Analytical Geometry, lightly used.', 'Book', 'MAT120', 'Good', 'sell', 400.00, 'available', NULL, NULL),
(4, 3, 'Casio fx-991EX scientific calculator', 'Fully working scientific calculator with protective case.', 'Electronics', NULL, 'Good', 'sell', 6500.00, 'sold', 6200.00, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(5, 2, 'Adjustable laptop stand', 'Foldable stand suitable for study desks and library use.', 'Electronics', NULL, 'Very Good', 'lend', 0.00, 'available', NULL, NULL),
(6, 4, 'Portable mini projector', 'Compact projector for study group presentations.', 'Electronics', NULL, 'Good', 'lend', 0.00, 'available', NULL, NULL),
(7, 5, 'CSE370 Database Systems lecture notes', 'Printed lecture notes with a clean binding.', 'Book', 'CSE370', 'Good', 'swap', 0.00, 'available', NULL, NULL),
(8, 2, 'CSE110 Programming Language I course book', 'Second copy of the CSE110 course book, available for exchange.', 'Book', 'CSE110', 'Good', 'swap', 0.00, 'available', NULL, NULL),
(9, 3, 'Compact study chair', 'Sturdy chair suitable for a hostel or study corner.', 'Furniture', NULL, 'Good', 'giveaway', 0.00, 'available', NULL, NULL),
(10, 2, 'USB-C phone charger', 'Working charger with cable; free campus pickup.', 'Electronics', NULL, 'Good', 'giveaway', 0.00, 'available', NULL, NULL);

-- F5: Saved listings.
INSERT INTO wishlist (id, user_id, item_id, price_when_saved) VALUES
(1, 2, 2, 700.00),
(2, 5, 3, 450.00);

-- F20: Notification center.
INSERT INTO notifications (id, user_id, item_id, message, is_read) VALUES
(1, 2, 2, 'A CSE370 textbook you saved is available.', 0),
(2, 3, 1, 'Your CSE110 textbook transaction is complete.', 1),
(3, 5, 10, 'A USB-C charger giveaway is available for pickup.', 0);

-- F6: Two buyer/seller negotiations.
INSERT INTO offers (id, item_id, buyer_id, seller_id, current_price, last_offer_by, status) VALUES
(1, 1, 3, 2, 500.00, 'buyer', 'completed'),
(2, 4, 5, 3, 6000.00, 'buyer', 'open');

-- F6: Offer and counter-offer history.
INSERT INTO offer_rounds (id, offer_id, user_id, action, price, note) VALUES
(1, 1, 3, 'offer', 450.00, 'Would you accept this student offer?'),
(2, 1, 2, 'counter', 500.00, 'Counter-offer for the book.'),
(3, 1, 3, 'accept', 500.00, 'Agreed.'),
(4, 2, 5, 'offer', 5800.00, 'Can meet at the cafeteria.'),
(5, 2, 3, 'counter', 6000.00, 'Includes the protective case.');

-- F7: Private conversation and exactly three messages.
INSERT INTO conversations (id, item_id, buyer_id, seller_id) VALUES
(1, 2, 2, 3);
INSERT INTO messages (id, conversation_id, sender_id, body, is_read) VALUES
(1, 1, 2, 'Is the CSE370 book still available?', 1),
(2, 1, 3, 'Yes. I can meet near the Library.', 1),
(3, 1, 2, 'That works. I will message you after class.', 0);

-- F8: One campus handover at a BRACU location.
INSERT INTO meetups
    (id, item_id, buyer_id, seller_id, proposed_by, location, meetup_date, meetup_time, note, status)
VALUES
(1, 4, 5, 3, 5, 'BRACU Cafeteria', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '12:30:00', 'Meet beside the main cafeteria entrance.', 'completed');

-- F9: Wanted-board request and a matching response.
INSERT INTO wanted_items
    (id, user_id, title, description, category, course_code, max_budget, needed_by, status)
VALUES
(1, 2, 'CSE370 Database Systems textbook', 'Looking for a readable copy for the current term.', 'Book', 'CSE370', 700.00, DATE_ADD(CURDATE(), INTERVAL 14 DAY), 'open');
INSERT INTO wanted_responses (id, wanted_id, user_id, item_id, message) VALUES
(1, 1, 3, 2, 'I have a good-condition copy available.');

-- F10: Two receipts; seller/buyer, item, offer and meetup references agree.
INSERT INTO transactions
    (id, receipt_no, item_id, item_title, item_category, course_code, item_condition, listing_type,
     seller_id, buyer_id, offer_id, meetup_id, asking_price, final_price, payment_method, meetup_location, note)
VALUES
(1, 'SEED-2026-0001', 1, 'CSE110 Programming Fundamentals textbook', 'Book', 'CSE110', 'Good', 'sell',
 2, 3, 1, NULL, 550.00, 500.00, 'Cash on Delivery (Campus Meetup)', 'BRACU Library', 'Seed transaction for testing.'),
(2, 'SEED-2026-0002', 4, 'Casio fx-991EX scientific calculator', 'Electronics', NULL, 'Good', 'sell',
 3, 5, NULL, 1, 6500.00, 6200.00, 'Cash on Delivery (Campus Meetup)', 'BRACU Cafeteria', 'Seed transaction for testing.');

-- F11: Three reports. Reporter IDs match the owners of the corresponding
-- descriptive item fixtures because lost_found_reports has no item_id column.
INSERT INTO lost_found_reports
    (id, user_id, report_type, title, description, location, event_date, status)
VALUES
(1, 2, 'lost', 'CSE110 Programming Fundamentals textbook', 'Blue cover with Ayesha written inside.', 'Library', DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'open'),
(2, 3, 'found', 'Casio fx-991EX scientific calculator', 'Found in a black protective case.', 'Cafeteria', CURDATE(), 'matched'),
(3, 3, 'lost', 'CSE370 Database Systems textbook', 'Hardcover book with handwritten lecture notes.', 'Room 602', DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'open');

-- F12: Two lending offers; each owner matches the related items row.
INSERT INTO lending_items
    (id, item_id, owner_id, borrower_id, available_from, available_until, lending_terms, status)
VALUES
(1, 5, 2, 3, DATE_ADD(CURDATE(), INTERVAL 1 DAY), DATE_ADD(CURDATE(), INTERVAL 15 DAY), 'Return in the same condition; campus handover.', 'borrowed'),
(2, 6, 4, 5, DATE_ADD(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 10 DAY), 'For class presentations; please handle carefully.', 'requested');

-- F13: Two book swaps; offered items are books owned by their proposers.
INSERT INTO book_swaps
    (id, offered_item_id, requested_item_id, proposer_id, receiver_id, note, status)
VALUES
(1, 8, 2, 2, 3, 'Open to exchanging for another CSE course book.', 'open'),
(2, 7, 3, 5, 4, 'Interested in a MAT120 book in similar condition.', 'accepted');

-- F14: Two free campus giveaways.
INSERT INTO giveaways (id, item_id, user_id, pickup_location, status) VALUES
(1, 9, 3, 'Library entrance', 'available'),
(2, 10, 2, 'Cafeteria', 'available');

-- F15: One future semester-end sale event and two linked listings.
INSERT INTO sale_events
    (id, user_id, title, description, location, starts_at, ends_at, status)
VALUES
(1, 4, 'BRACU Semester-End Book and Study Sale',
 'A student community sale for books and study essentials.',
 'Room 602, BRAC University',
 DATE_ADD(NOW(), INTERVAL 7 DAY),
 DATE_ADD(NOW(), INTERVAL 8 DAY),
 'scheduled');
INSERT INTO sale_event_items (event_id, item_id) VALUES
(1, 2),
(1, 3);

-- F16: Two reviews, one for each completed transaction.
INSERT INTO reviews (id, transaction_id, reviewer_id, reviewee_id, rating, comment) VALUES
(1, 1, 3, 2, 5, 'Friendly seller and the book was as described.'),
(2, 2, 5, 3, 4, 'Smooth campus handover; calculator works well.');

-- F17: One user report against a listing.
INSERT INTO reports (id, reporter_id, item_id, reported_user_id, reason, details, status) VALUES
(1, 2, 4, 3, 'Listing information concern', 'Please verify the condition details for this listing.', 'open');

-- F18: Admin moderation audit entry.
INSERT INTO admin_logs (id, admin_id, report_id, action, details) VALUES
(1, 1, 1, 'Review opened', 'Admin fixture log for the seeded report.');

-- F19: Personalized and trending recommendations.
INSERT INTO recommendations (id, user_id, item_id, score, source) VALUES
(1, 2, 2, 0.95000, 'personalized'),
(2, NULL, 3, 0.72000, 'trending');

-- Sprint 4 fixtures (F16-F20).
UPDATE notifications SET type = 'alert' WHERE id = 1;
UPDATE notifications SET type = 'transaction' WHERE id = 2;

-- F16: three more completed sales so Ayesha (user 2) earns the Trusted Seller badge.
INSERT INTO transactions
    (id, receipt_no, item_id, item_title, item_category, course_code, item_condition, listing_type,
     seller_id, buyer_id, asking_price, final_price, meetup_location, note)
VALUES
(3, 'SEED-2026-0003', NULL, 'MAT120 solved problem sheets', 'Notes', 'MAT120', 'Good', 'sell', 2, 5, 200.00, 180.00, 'BRACU Library', 'Seed transaction for testing.'),
(4, 'SEED-2026-0004', NULL, 'CSE370 lab manual', 'Lab Materials', 'CSE370', 'Very Good', 'sell', 2, 4, 300.00, 300.00, 'BRACU Cafeteria', 'Seed transaction for testing.'),
(5, 'SEED-2026-0005', NULL, 'Desk lamp', 'Furniture', NULL, 'Good', 'sell', 2, 3, 450.00, 400.00, 'UB2 Ground Floor Plaza', 'Seed transaction for testing.');
INSERT INTO reviews (id, transaction_id, reviewer_id, reviewee_id, rating, comment) VALUES
(3, 3, 5, 2, 5, 'Very neat notes, saved my midterm.'),
(4, 4, 4, 2, 5, 'On time and exactly as described.'),
(5, 5, 3, 2, 5, 'Second purchase from this seller. Recommended.');

-- F17: two reports on item 6. One more student reporting it triggers the automatic hide.
INSERT INTO reports (id, reporter_id, item_id, reported_user_id, reason, details, status) VALUES
(2, 2, 6, 4, 'Fake listing', 'The photo and description do not match a real projector.', 'open'),
(3, 5, 6, 4, 'Scam or fraud', 'Asked for an advance payment outside campus.', 'open');

-- F19: browsing history behind the recommendations and the trending section.
INSERT INTO item_views (user_id, item_id, view_day, viewed_at) VALUES
(2, 7, CURDATE(), NOW()),
(2, 3, CURDATE(), DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(3, 3, CURDATE(), NOW()),
(5, 2, CURDATE(), NOW()),
(5, 3, DATE_SUB(CURDATE(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
(4, 2, CURDATE(), NOW());

-- F20: an overdue loan, so the borrower and the owner both get a reminder.
INSERT INTO items (id, user_id, title, description, category, course_code, item_condition, listing_type, price, status) VALUES
(11, 4, 'Engineering drafting tool set', 'T-square, set squares and compass.', 'Other', NULL, 'Good', 'lend', 0.00, 'available');
INSERT INTO lending_items (id, item_id, owner_id, borrower_id, available_from, available_until, lending_terms, status) VALUES
(3, 11, 4, 5, DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Return before the drawing exam.', 'borrowed');

COMMIT;
