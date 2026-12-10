CREATE DATABASE IF NOT EXISTS school_canteen_app
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE school_canteen_app;

CREATE TABLE IF NOT EXISTS users (
    user_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(40) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student', 'staff', 'admin') NOT NULL DEFAULT 'student',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS menu_items (
    item_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    price DECIMAL(10,2) UNSIGNED NOT NULL,
    available TINYINT(1) NOT NULL DEFAULT 1,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (item_id),
    KEY idx_menu_available_name (available, name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
    order_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id INT UNSIGNED NOT NULL,
    order_time TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'paid', 'cancelled', 'rejected') NOT NULL DEFAULT 'pending',
    total DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 0.00,
    PRIMARY KEY (order_id),
    KEY idx_orders_student_time (student_id, order_time),
    KEY idx_orders_status_time (status, order_time),
    CONSTRAINT fk_orders_student
        FOREIGN KEY (student_id) REFERENCES users (user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
    item_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id INT UNSIGNED NOT NULL,
    menu_item_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    unit_price DECIMAL(10,2) UNSIGNED NOT NULL,
    PRIMARY KEY (item_id),
    KEY idx_order_items_menu_item (menu_item_id),
    CONSTRAINT fk_order_items_order
        FOREIGN KEY (order_id) REFERENCES orders (order_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_order_items_menu_item
        FOREIGN KEY (menu_item_id) REFERENCES menu_items (item_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;
