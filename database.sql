-- ============================================================================
-- SMEIC production-capable database schema (no demo accounts or sample data).
-- Import once into an empty database. This script never drops an existing DB.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS smeic_canteen CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smeic_canteen;

-- ----------------------------------------------------------------------------
-- USERS (common auth table for admin, parent, canteen). Students authenticate
-- via students table by student_id.
-- ----------------------------------------------------------------------------
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role ENUM('admin','parent','canteen') NOT NULL,
    ref_id INT NOT NULL COMMENT 'FK to parents.id or canteen_staff.id',
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    force_password_change TINYINT(1) NOT NULL DEFAULT 1,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_users_ref ON users(ref_id);

-- ----------------------------------------------------------------------------
-- CANTEEN STAFF
-- ----------------------------------------------------------------------------
CREATE TABLE canteen_staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    phone VARCHAR(20) DEFAULT NULL,
    username VARCHAR(50) DEFAULT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    force_password_change TINYINT(1) NOT NULL DEFAULT 1,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    role ENUM('manager','staff') NOT NULL DEFAULT 'staff',
    can_verify_tokens TINYINT(1) NOT NULL DEFAULT 1,
    can_complete_orders TINYINT(1) NOT NULL DEFAULT 1,
    can_view_pending_orders TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- PARENTS
-- ----------------------------------------------------------------------------
CREATE TABLE parents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parent_id VARCHAR(20) NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    phone VARCHAR(20) DEFAULT NULL,
    address TEXT,
    wallet_balance DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    password VARCHAR(255) NOT NULL,
    force_password_change TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- STUDENTS
-- ----------------------------------------------------------------------------
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(20) NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    class_name VARCHAR(50) DEFAULT NULL,
    roll_no VARCHAR(20) DEFAULT NULL,
    address TEXT,
    behavioral_score INT NOT NULL DEFAULT 100,
    parent_id INT DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    force_password_change TINYINT(1) NOT NULL DEFAULT 1,
    is_deleted TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_student_parent FOREIGN KEY (parent_id) REFERENCES parents(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE INDEX idx_student_class ON students(class_name);
CREATE INDEX idx_student_roll ON students(roll_no);

-- ----------------------------------------------------------------------------
-- STUDENT <-> PARENT LINKS (for future multi-child)
-- ----------------------------------------------------------------------------
CREATE TABLE student_parent_links (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    parent_id INT NOT NULL,
    relationship VARCHAR(50) DEFAULT 'parent',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_link (student_id, parent_id),
    CONSTRAINT fk_link_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_link_parent FOREIGN KEY (parent_id) REFERENCES parents(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- WALLETS (student-side balance)
-- ----------------------------------------------------------------------------
CREATE TABLE wallets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL UNIQUE,
    balance DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_wallet_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- MENU ITEMS
-- ----------------------------------------------------------------------------
CREATE TABLE menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    category ENUM('veg','nonveg','snacks','drinks','desserts') NOT NULL DEFAULT 'veg',
    image VARCHAR(255) DEFAULT NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE INDEX idx_menu_cat ON menu_items(category);
CREATE INDEX idx_menu_avail ON menu_items(is_available);

-- ----------------------------------------------------------------------------
-- DAILY SPECIALS
-- ----------------------------------------------------------------------------
CREATE TABLE daily_specials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    menu_item_id INT NOT NULL,
    special_date DATE NOT NULL,
    expires_at DATETIME NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_special_item FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE INDEX idx_special_active ON daily_specials(is_active, expires_at);

-- ----------------------------------------------------------------------------
-- CARTS
-- ----------------------------------------------------------------------------
CREATE TABLE carts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    menu_item_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    added_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_cart (student_id, menu_item_id),
    CONSTRAINT fk_cart_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_cart_item FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- ORDERS
-- ----------------------------------------------------------------------------
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    order_number VARCHAR(30) NOT NULL UNIQUE,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending','accepted','preparing','ready','picked_up','cancelled') NOT NULL DEFAULT 'pending',
    prepared_time_minutes INT DEFAULT NULL,
    ready_at DATETIME DEFAULT NULL,
    picked_up_at DATETIME DEFAULT NULL,
    cancelled_at DATETIME DEFAULT NULL,
    pickup_token VARCHAR(40) DEFAULT NULL,
    token_generated_at DATETIME DEFAULT NULL,
    pickup_reminder_count INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE INDEX idx_order_status ON orders(status);
CREATE INDEX idx_order_student ON orders(student_id);
CREATE INDEX idx_order_ready ON orders(ready_at);

-- ----------------------------------------------------------------------------
-- ORDER ITEMS
-- ----------------------------------------------------------------------------
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    menu_item_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_oi_item FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- TRANSACTIONS (parent and student wallets)
-- ----------------------------------------------------------------------------
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    user_type ENUM('parent','student','admin') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    type ENUM('credit','debit') NOT NULL,
    reference VARCHAR(255) DEFAULT NULL,
    balance_after DECIMAL(10,2) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE INDEX idx_tx_user ON transactions(user_id, user_type);
CREATE INDEX idx_tx_created ON transactions(created_at);

-- ----------------------------------------------------------------------------
-- NOTIFICATIONS
-- ----------------------------------------------------------------------------
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    user_type ENUM('student','parent','canteen','admin') NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE INDEX idx_notif_user ON notifications(user_id, user_type);
CREATE INDEX idx_notif_read ON notifications(is_read);

-- ----------------------------------------------------------------------------
-- FEEDBACK
-- ----------------------------------------------------------------------------
CREATE TABLE feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    order_id INT DEFAULT NULL,
    rating TINYINT NOT NULL,
    comment TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_fb_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_fb_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- PASSWORD RESETS
-- ----------------------------------------------------------------------------
CREATE TABLE password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL,
    token VARCHAR(100) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE INDEX idx_pw_email ON password_resets(email);
CREATE INDEX idx_pw_token ON password_resets(token);

-- ----------------------------------------------------------------------------
-- RATE LIMITS (login, password resets and pickup-token verification)
-- ----------------------------------------------------------------------------
CREATE TABLE login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    login_key VARCHAR(255) NOT NULL,
    attempts INT NOT NULL DEFAULT 0,
    first_attempt DATETIME NOT NULL,
    last_attempt DATETIME NOT NULL,
    UNIQUE KEY uniq_login_key (login_key),
    INDEX idx_login_last (last_attempt)
) ENGINE=InnoDB;

CREATE TABLE token_verification_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT DEFAULT NULL,
    token VARCHAR(20) NOT NULL,
    success TINYINT(1) NOT NULL DEFAULT 0,
    staff_id INT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tvlog_order (order_id),
    INDEX idx_tvlog_token (token),
    INDEX idx_tvlog_created (created_at)
) ENGINE=InnoDB;

CREATE TABLE staff_activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id INT NOT NULL,
    action VARCHAR(120) NOT NULL,
    details TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_staff_log_staff (staff_id),
    INDEX idx_staff_log_created (created_at)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- AUDIT LOGS
-- ----------------------------------------------------------------------------
CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- PARENT PREFERENCES (parent suggests items to children)
-- ----------------------------------------------------------------------------
CREATE TABLE parent_preferences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parent_id INT NOT NULL,
    menu_item_id INT NOT NULL,
    preference_date DATE NOT NULL,
    note TEXT,
    is_seen TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pref_parent FOREIGN KEY (parent_id) REFERENCES parents(id) ON DELETE CASCADE,
    CONSTRAINT fk_pref_item FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- BEHAVIORAL SCORES (audit trail of score changes)
-- ----------------------------------------------------------------------------
CREATE TABLE behavioral_scores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    score INT NOT NULL,
    reason VARCHAR(255) DEFAULT NULL,
    updated_by INT DEFAULT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bs_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Development sample accounts and data live in database/demo_seed.sql.
