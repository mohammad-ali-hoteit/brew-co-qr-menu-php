CREATE DATABASE IF NOT EXISTS brew_co_menu
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE brew_co_menu;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    icon_key VARCHAR(30) NOT NULL DEFAULT 'coffee',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    description TEXT NULL,
    price DECIMAL(10, 2) NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_items_category_active (category_id, is_active),
    CONSTRAINT fk_items_category
        FOREIGN KEY (category_id) REFERENCES categories(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO categories (id, name, icon_key, is_active) VALUES
    (1, 'COFFEE', 'coffee', 1),
    (2, 'NON-COFFEE', 'cup-soda', 1),
    (3, 'PASTRIES', 'cookie', 1);

INSERT INTO items (category_id, name, description, price, image_path, is_active) VALUES
    (1, 'Latte', 'Smooth espresso with steamed milk.', 3.50, 'assets/images/latte.jpg', 1),
    (1, 'Iced Coffee', 'Chilled coffee over ice.', 2.90, 'assets/images/iced-coffee.jpg', 1),
    (1, 'Americano', 'Espresso with hot water.', 2.50, 'assets/images/americano.jpg', 1),
    (2, 'Matcha Latte', 'Smooth matcha with steamed milk.', 3.90, 'assets/images/matcha-latte.jpg', 1),
    (3, 'Chocolate Cookie', 'Classic cookie with chocolate chips.', 1.80, 'assets/images/chocolate-cookie.jpg', 1);

INSERT INTO users (name, email, password_hash) VALUES
    ('Brew Co. Admin', 'admin@brewco.com', '$2y$10$jGyJGRXd8gV3VEmgQrYzquOKjZOExEzzpUcf/dN1/9izkWOOCHzTO');