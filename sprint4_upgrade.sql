-- Sprint 4 (F16-F20): adds the new columns and tables to a database that was
-- created from an older database.sql. A fresh database.sql already contains them.
--
-- You normally do not have to import this yourself: Schema_model runs this file
-- once, automatically, when it sees that items.moderation is missing.
-- It only adds things and can safely be run again.

-- F18: warnings, suspensions and bans. F20: e-mail opt-in.
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS account_status ENUM('active', 'suspended', 'banned') NOT NULL DEFAULT 'active',
    ADD COLUMN IF NOT EXISTS suspended_until DATETIME DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS warning_count INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS email_notifications TINYINT(1) NOT NULL DEFAULT 0;

-- F20: what a notification is about.
ALTER TABLE notifications
    ADD COLUMN IF NOT EXISTS type VARCHAR(20) NOT NULL DEFAULT 'general';

-- F20: notification types a user switched on or off. No row means "on".
CREATE TABLE IF NOT EXISTS notification_preferences (
    user_id INT UNSIGNED NOT NULL,
    type VARCHAR(20) NOT NULL,
    is_enabled TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (user_id, type),
    CONSTRAINT fk_notification_preferences_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- F19: opened listings. A signed-in user counts once per item and day.
CREATE TABLE IF NOT EXISTS item_views (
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
CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(30) NOT NULL UNIQUE,
    is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;
INSERT IGNORE INTO categories (name) VALUES
('Book'), ('Notes'), ('Lab Materials'), ('Electronics'), ('Furniture'), ('Clothing'), ('Stationery'), ('Other');

-- F18: campus meetup spots managed by administrators (used by F8).
CREATE TABLE IF NOT EXISTS meetup_spots (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL UNIQUE,
    is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;
INSERT IGNORE INTO meetup_spots (name) VALUES
('UB2 Ground Floor Plaza'), ('Merul Badda Campus Main Gate Security Desk'), ('Prangon (Open Courtyard)'),
('Central Library Entrance (Level 3)'), ('Cafeteria Common Area (Level 6)'), ('Student Lounge / Indoor Games Room'),
('UB1 / UB2 Admission Office Lobby'), ('BRACU Cafeteria'), ('BRACU Library');

-- F17/F18: moderation state of a listing. Keep this last: Schema_model uses this
-- column to decide whether the upgrade has finished.
ALTER TABLE items
    ADD COLUMN IF NOT EXISTS moderation ENUM('visible', 'hidden', 'removed') NOT NULL DEFAULT 'visible';
