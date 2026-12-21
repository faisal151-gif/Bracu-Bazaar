CREATE DATABASE IF NOT EXISTS bracu_bazaar
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE bracu_bazaar;

-- F1-F20: Shared user accounts, authentication and ownership.
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    student_id VARCHAR(20) NOT NULL UNIQUE,
    department VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(15) NOT NULL,
    address VARCHAR(255) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('student', 'admin') NOT NULL DEFAULT 'student',
    account_status ENUM('active', 'suspended', 'banned') NOT NULL DEFAULT 'active',
    suspended_until DATETIME DEFAULT NULL,
    warning_count INT UNSIGNED NOT NULL DEFAULT 0,
    email_notifications TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- F2: Course-linked books and learning materials.
CREATE TABLE courses (
    code VARCHAR(10) PRIMARY KEY,
    name VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

-- F1-F5: Marketplace listing records; listing_type also supports F12-F14.
CREATE TABLE items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    category VARCHAR(30) NOT NULL,
    course_code VARCHAR(10) DEFAULT NULL,
    item_condition VARCHAR(20) NOT NULL,
    listing_type ENUM('sell', 'swap', 'lend', 'giveaway') NOT NULL DEFAULT 'sell',
    price DECIMAL(10,2) NOT NULL DEFAULT 0,
    status ENUM('available', 'reserved', 'sold') NOT NULL DEFAULT 'available',
    sold_price DECIMAL(10,2) DEFAULT NULL,
    sold_at DATETIME DEFAULT NULL,
    image VARCHAR(255) DEFAULT NULL,
    moderation ENUM('visible', 'hidden', 'removed') NOT NULL DEFAULT 'visible',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_items_search (status, category, course_code),
    INDEX idx_items_owner (user_id, status),
    CONSTRAINT fk_items_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_items_course FOREIGN KEY (course_code) REFERENCES courses(code) ON DELETE SET NULL
) ENGINE=InnoDB;

-- F5: Saved listings and price-change tracking.
CREATE TABLE wishlist (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    item_id INT UNSIGNED NOT NULL,
    price_when_saved DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_wishlist_user_item (user_id, item_id),
    CONSTRAINT fk_wishlist_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_wishlist_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- F20: Notification center and F5 price-drop notifications.
CREATE TABLE notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    item_id INT UNSIGNED DEFAULT NULL,
    type VARCHAR(20) NOT NULL DEFAULT 'general',
    message VARCHAR(255) NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_notifications_user_read (user_id, is_read, created_at),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_notifications_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- F6: Offer negotiation threads.
CREATE TABLE offers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_id INT UNSIGNED NOT NULL,
    buyer_id INT UNSIGNED NOT NULL,
    seller_id INT UNSIGNED NOT NULL,
    current_price DECIMAL(10,2) NOT NULL,
    last_offer_by ENUM('buyer', 'seller') NOT NULL DEFAULT 'buyer',
    status ENUM('open', 'accepted', 'rejected', 'withdrawn', 'completed') NOT NULL DEFAULT 'open',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_offers_buyer_status (buyer_id, status),
    INDEX idx_offers_seller_status (seller_id, status),
    CONSTRAINT fk_offers_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    CONSTRAINT fk_offers_buyer FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_offers_seller FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- F6: Immutable history of offers and counter-offers.
CREATE TABLE offer_rounds (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    offer_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    action VARCHAR(15) NOT NULL,
    price DECIMAL(10,2) DEFAULT NULL,
    note VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_offer_rounds_offer FOREIGN KEY (offer_id) REFERENCES offers(id) ON DELETE CASCADE,
    CONSTRAINT fk_offer_rounds_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- F7: Private buyer/seller conversations.
CREATE TABLE conversations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_id INT UNSIGNED NOT NULL,
    buyer_id INT UNSIGNED NOT NULL,
    seller_id INT UNSIGNED NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_conversation_item_buyer (item_id, buyer_id),
    CONSTRAINT fk_conversations_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    CONSTRAINT fk_conversations_buyer FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_conversations_seller FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- F7: Conversation messages.
CREATE TABLE messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT UNSIGNED NOT NULL,
    sender_id INT UNSIGNED NOT NULL,
    body TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_messages_conversation (conversation_id, id),
    CONSTRAINT fk_messages_conversation FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
    CONSTRAINT fk_messages_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- F8: Campus handover proposals and confirmations.
CREATE TABLE meetups (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_id INT UNSIGNED NOT NULL,
    buyer_id INT UNSIGNED NOT NULL,
    seller_id INT UNSIGNED NOT NULL,
    proposed_by INT UNSIGNED NOT NULL,
    location VARCHAR(120) NOT NULL,
    meetup_date DATE NOT NULL,
    meetup_time TIME NOT NULL,
    note VARCHAR(255) DEFAULT NULL,
    status ENUM('proposed', 'confirmed', 'declined', 'cancelled', 'completed') NOT NULL DEFAULT 'proposed',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_meetups_buyer_status (buyer_id, status),
    INDEX idx_meetups_seller_status (seller_id, status),
    CONSTRAINT fk_meetups_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    CONSTRAINT fk_meetups_buyer FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_meetups_seller FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_meetups_proposer FOREIGN KEY (proposed_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- F9: Requests for currently unlisted items.
CREATE TABLE wanted_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    category VARCHAR(30) NOT NULL,
    course_code VARCHAR(10) DEFAULT NULL,
    max_budget DECIMAL(10,2) NOT NULL DEFAULT 0,
    needed_by DATE DEFAULT NULL,
    status ENUM('open', 'fulfilled', 'closed') NOT NULL DEFAULT 'open',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_wanted_status_created (status, created_at),
    CONSTRAINT fk_wanted_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_wanted_course FOREIGN KEY (course_code) REFERENCES courses(code) ON DELETE SET NULL
) ENGINE=InnoDB;

-- F9: Responses linking a wanted request to an available listing.
CREATE TABLE wanted_responses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    wanted_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    item_id INT UNSIGNED NOT NULL,
    message VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_wanted_response_item (wanted_id, item_id),
    CONSTRAINT fk_wanted_responses_wanted FOREIGN KEY (wanted_id) REFERENCES wanted_items(id) ON DELETE CASCADE,
    CONSTRAINT fk_wanted_responses_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_wanted_responses_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- F10: Completed-deal snapshot receipts.
CREATE TABLE transactions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    receipt_no VARCHAR(40) NOT NULL UNIQUE,
    item_id INT UNSIGNED DEFAULT NULL,
    item_title VARCHAR(150) NOT NULL,
    item_category VARCHAR(30) NOT NULL,
    course_code VARCHAR(10) DEFAULT NULL,
    item_condition VARCHAR(20) NOT NULL,
    listing_type VARCHAR(10) NOT NULL DEFAULT 'sell',
    seller_id INT UNSIGNED NOT NULL,
    buyer_id INT UNSIGNED NOT NULL,
    offer_id INT UNSIGNED DEFAULT NULL,
    meetup_id INT UNSIGNED DEFAULT NULL,
    asking_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    final_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    payment_method VARCHAR(50) NOT NULL DEFAULT 'Cash on Delivery (Campus Meetup)',
    meetup_location VARCHAR(120) DEFAULT 'BRACU Campus Safe Spot',
    note VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_transactions_buyer_date (buyer_id, created_at),
    INDEX idx_transactions_seller_date (seller_id, created_at),
    CONSTRAINT fk_transactions_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE SET NULL,
    CONSTRAINT fk_transactions_seller FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_transactions_buyer FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_transactions_offer FOREIGN KEY (offer_id) REFERENCES offers(id) ON DELETE SET NULL,
    CONSTRAINT fk_transactions_meetup FOREIGN KEY (meetup_id) REFERENCES meetups(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- F11: Lost and found reports on campus.
CREATE TABLE lost_found_reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    report_type ENUM('lost', 'found') NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    location VARCHAR(150) NOT NULL,
    event_date DATE DEFAULT NULL,
    image VARCHAR(255) DEFAULT NULL,
    status ENUM('open', 'matched', 'resolved', 'closed') NOT NULL DEFAULT 'open',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_lost_found_status (status, report_type),
    CONSTRAINT fk_lost_found_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- F11: A lost-report owner proposes a match; the other report owner confirms it.
CREATE TABLE lost_found_matches (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    lost_report_id INT UNSIGNED NOT NULL,
    found_report_id INT UNSIGNED NOT NULL,
    proposed_by INT UNSIGNED NOT NULL,
    status ENUM('pending', 'accepted', 'declined', 'cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    responded_at DATETIME DEFAULT NULL,
    INDEX idx_lost_found_matches_lost (lost_report_id, status),
    INDEX idx_lost_found_matches_found (found_report_id, status),
    CONSTRAINT fk_lost_found_match_lost FOREIGN KEY (lost_report_id) REFERENCES lost_found_reports(id) ON DELETE CASCADE,
    CONSTRAINT fk_lost_found_match_found FOREIGN KEY (found_report_id) REFERENCES lost_found_reports(id) ON DELETE CASCADE,
    CONSTRAINT fk_lost_found_match_user FOREIGN KEY (proposed_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- F12: Lending and borrowing offers.
CREATE TABLE lending_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_id INT UNSIGNED NOT NULL,
    owner_id INT UNSIGNED NOT NULL,
    borrower_id INT UNSIGNED DEFAULT NULL,
    available_from DATE DEFAULT NULL,
    available_until DATE DEFAULT NULL,
    lending_terms VARCHAR(255) DEFAULT NULL,
    status ENUM('available', 'requested', 'borrowed', 'returned', 'closed') NOT NULL DEFAULT 'available',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_lending_status_dates (status, available_from, available_until),
    CONSTRAINT fk_lending_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    CONSTRAINT fk_lending_owner FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_lending_borrower FOREIGN KEY (borrower_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- F13: Direct book swap offers.
CREATE TABLE book_swaps (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    offered_item_id INT UNSIGNED NOT NULL,
    requested_item_id INT UNSIGNED DEFAULT NULL,
    proposer_id INT UNSIGNED NOT NULL,
    receiver_id INT UNSIGNED DEFAULT NULL,
    note VARCHAR(255) DEFAULT NULL,
    status ENUM('open', 'accepted', 'rejected', 'completed', 'cancelled') NOT NULL DEFAULT 'open',
    proposer_confirmed_at DATETIME DEFAULT NULL,
    receiver_confirmed_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_book_swaps_status (status, created_at),
    CONSTRAINT fk_book_swaps_offered FOREIGN KEY (offered_item_id) REFERENCES items(id) ON DELETE CASCADE,
    CONSTRAINT fk_book_swaps_requested FOREIGN KEY (requested_item_id) REFERENCES items(id) ON DELETE SET NULL,
    CONSTRAINT fk_book_swaps_proposer FOREIGN KEY (proposer_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_book_swaps_receiver FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- F13: Responses to swaps whose proposer is open to offers.
CREATE TABLE book_swap_responses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    swap_id INT UNSIGNED NOT NULL,
    responder_id INT UNSIGNED NOT NULL,
    offered_item_id INT UNSIGNED NOT NULL,
    status ENUM('pending', 'accepted', 'rejected', 'withdrawn') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_book_swap_response_item (swap_id, offered_item_id),
    INDEX idx_book_swap_responses_status (swap_id, status),
    CONSTRAINT fk_book_swap_response_swap FOREIGN KEY (swap_id) REFERENCES book_swaps(id) ON DELETE CASCADE,
    CONSTRAINT fk_book_swap_response_user FOREIGN KEY (responder_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_book_swap_response_item FOREIGN KEY (offered_item_id) REFERENCES items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- F14: Free giveaway listings.
CREATE TABLE giveaways (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    claimed_by INT UNSIGNED DEFAULT NULL,
    pickup_location VARCHAR(150) DEFAULT NULL,
    status ENUM('available', 'claimed', 'completed', 'withdrawn') NOT NULL DEFAULT 'available',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_giveaways_status_created (status, created_at),
    CONSTRAINT fk_giveaways_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    CONSTRAINT fk_giveaways_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_giveaways_claimed_by FOREIGN KEY (claimed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- F15: Time-limited campus sale events.
CREATE TABLE sale_events (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    location VARCHAR(150) NOT NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    status ENUM('scheduled', 'active', 'ended', 'cancelled') NOT NULL DEFAULT 'scheduled',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sale_events_dates (status, starts_at, ends_at),
    CONSTRAINT fk_sale_events_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- F15: Listings included in each sale event.
CREATE TABLE sale_event_items (
    event_id INT UNSIGNED NOT NULL,
    item_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (event_id, item_id),
    CONSTRAINT fk_sale_event_items_event FOREIGN KEY (event_id) REFERENCES sale_events(id) ON DELETE CASCADE,
    CONSTRAINT fk_sale_event_items_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- F16: Peer ratings and seller reputation.
CREATE TABLE reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT UNSIGNED NOT NULL,
    reviewer_id INT UNSIGNED NOT NULL,
    reviewee_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_review_transaction_reviewer (transaction_id, reviewer_id),
    INDEX idx_reviews_reviewee (reviewee_id, created_at),
    CONSTRAINT fk_reviews_transaction FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_reviewer FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_reviewee FOREIGN KEY (reviewee_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;

-- F17: Reports against suspicious listings or users.
CREATE TABLE reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reporter_id INT UNSIGNED NOT NULL,
    item_id INT UNSIGNED DEFAULT NULL,
    reported_user_id INT UNSIGNED DEFAULT NULL,
    reason VARCHAR(100) NOT NULL,
    details TEXT,
    status ENUM('open', 'reviewing', 'resolved', 'dismissed') NOT NULL DEFAULT 'open',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_reports_status_created (status, created_at),
    CONSTRAINT fk_reports_reporter FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_reports_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE SET NULL,
    CONSTRAINT fk_reports_reported_user FOREIGN KEY (reported_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- F18: Administrative moderation audit trail.
CREATE TABLE admin_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id INT UNSIGNED NOT NULL,
    report_id INT UNSIGNED DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_logs_created (created_at),
    CONSTRAINT fk_admin_logs_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_admin_logs_report FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- F19: Personalized item recommendations and trending scores.
CREATE TABLE recommendations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED DEFAULT NULL,
    item_id INT UNSIGNED NOT NULL,
    score DECIMAL(8,5) NOT NULL DEFAULT 0,
    source ENUM('personalized', 'trending') NOT NULL DEFAULT 'personalized',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_recommendations_user_score (user_id, score),
    INDEX idx_recommendations_source_score (source, score),
    CONSTRAINT fk_recommendations_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_recommendations_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- F20: notification types a user switched on or off. No row means "on".
CREATE TABLE notification_preferences (
    user_id INT UNSIGNED NOT NULL,
    type VARCHAR(20) NOT NULL,
    is_enabled TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (user_id, type),
    CONSTRAINT fk_notification_preferences_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- F19: opened listings. A signed-in user counts once per item and day.
CREATE TABLE item_views (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED DEFAULT NULL,
    item_id INT UNSIGNED NOT NULL,
    view_day DATE NOT NULL,
    viewed_at DATETIME NOT NULL,
    UNIQUE KEY uq_item_views_user_item_day (user_id, item_id, view_day),
    INDEX idx_item_views_item_time (item_id, viewed_at),
    CONSTRAINT fk_item_views_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_item_views_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- F18: item categories managed by administrators.
CREATE TABLE categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(30) NOT NULL UNIQUE,
    is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;
INSERT INTO categories (name) VALUES
('Book'), ('Notes'), ('Lab Materials'), ('Electronics'), ('Furniture'), ('Clothing'), ('Stationery'), ('Other');

-- F18: campus meetup spots managed by administrators (used by F8).
CREATE TABLE meetup_spots (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL UNIQUE,
    is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;
INSERT INTO meetup_spots (name) VALUES
('UB2 Ground Floor Plaza'), ('Merul Badda Campus Main Gate Security Desk'), ('Prangon (Open Courtyard)'),
('Central Library Entrance (Level 3)'), ('Cafeteria Common Area (Level 6)'), ('Student Lounge / Indoor Games Room'),
('UB1 / UB2 Admission Office Lobby'), ('BRACU Cafeteria'), ('BRACU Library');
