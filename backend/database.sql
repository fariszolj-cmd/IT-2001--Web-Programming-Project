-- FarisCommerce schema and sample data (Milestone 4).
-- WARNING: re-importing this file DROPS and recreates all tables, so every
-- existing row is replaced by the sample data below.
--
-- Sample accounts (change them before hosting publicly):
--   admin@fariscommerce.com / Admin123!   (role: admin)
--   user@fariscommerce.com  / User123!    (role: user)

CREATE DATABASE IF NOT EXISTS fariscommerce
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE fariscommerce;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS cart_items, order_items, payments, orders, carts, products, categories, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  user_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
  category_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  PRIMARY KEY (category_id),
  UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
  product_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id INT UNSIGNED NOT NULL,
  name VARCHAR(180) NOT NULL,
  description TEXT NULL,
  price DECIMAL(10, 2) NOT NULL,
  image_url VARCHAR(255) NULL,
  PRIMARY KEY (product_id),
  KEY idx_products_category_id (category_id),
  CONSTRAINT fk_products_category
    FOREIGN KEY (category_id) REFERENCES categories (category_id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE carts (
  cart_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (cart_id),
  UNIQUE KEY uq_carts_user_id (user_id),
  CONSTRAINT fk_carts_user
    FOREIGN KEY (user_id) REFERENCES users (user_id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cart_items (
  cart_item_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cart_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  PRIMARY KEY (cart_item_id),
  UNIQUE KEY uq_cart_items_cart_product (cart_id, product_id),
  KEY idx_cart_items_product_id (product_id),
  CONSTRAINT fk_cart_items_cart
    FOREIGN KEY (cart_id) REFERENCES carts (cart_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_cart_items_product
    FOREIGN KEY (product_id) REFERENCES products (product_id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE orders (
  order_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  order_date DATE NOT NULL,
  PRIMARY KEY (order_id),
  KEY idx_orders_user_id (user_id),
  CONSTRAINT fk_orders_user
    FOREIGN KEY (user_id) REFERENCES users (user_id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payments (
  payment_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id INT UNSIGNED NOT NULL,
  status VARCHAR(40) NOT NULL,
  PRIMARY KEY (payment_id),
  UNIQUE KEY uq_payments_order_id (order_id),
  CONSTRAINT fk_payments_order
    FOREIGN KEY (order_id) REFERENCES orders (order_id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_items (
  item_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  PRIMARY KEY (item_id),
  KEY idx_order_items_order_id (order_id),
  KEY idx_order_items_product_id (product_id),
  CONSTRAINT fk_order_items_order
    FOREIGN KEY (order_id) REFERENCES orders (order_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_order_items_product
    FOREIGN KEY (product_id) REFERENCES products (product_id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Passwords are bcrypt hashes of Admin123! and User123!
INSERT INTO users (user_id, name, email, password_hash, role) VALUES
  (1, 'Faris Admin', 'admin@fariscommerce.com', '$2y$12$tsCLH2zHAZ/b8nXcnhCy.ueQIktlfKw01Mc2mG6JO8yH7zN.1BjX6', 'admin'),
  (2, 'Amina Hadzic', 'user@fariscommerce.com', '$2y$12$PAIFqXtAdSF6zlXfYnJsGuR39MFWmOhUt8QfNJgydDAQM/4SzFvYC', 'user');

INSERT INTO categories (category_id, name) VALUES
  (1, 'T-Shirts & Polos'),
  (2, 'Jackets & Hoodies'),
  (3, 'Pants & Shorts'),
  (4, 'Shoes'),
  (5, 'Accessories');

INSERT INTO products (product_id, category_id, name, description, price, image_url) VALUES
  (1, 1, 'Teal Cotton Polo', 'Breathable pique cotton polo shirt in teal with a classic two-button collar.', 29.99, 'assets/images/items/1.jpg'),
  (2, 1, 'Classic White T-Shirt', 'Soft 100% organic cotton crew-neck t-shirt. A wardrobe essential.', 14.99, 'assets/images/items/tshirt-white.jpg'),
  (3, 2, 'Camel Hooded Parka', 'Warm winter parka with a faux-fur trimmed hood and four utility pockets.', 129.00, 'assets/images/items/2.jpg'),
  (4, 2, 'Grey Zip Hoodie', 'Brushed fleece zip-up hoodie with kangaroo pockets.', 44.50, 'assets/images/items/hoodie-grey.jpg'),
  (5, 3, 'Denim Shorts', 'Five-pocket mid-wash denim shorts with a relaxed fit.', 34.99, 'assets/images/items/3.jpg'),
  (6, 3, 'Slim Fit Chinos', 'Stretch cotton chinos with a tapered leg, in navy, stone and khaki.', 49.99, 'assets/images/items/chinos.jpg'),
  (7, 4, 'Navy Leather High-Top Sneakers', 'Hand-finished leather high-tops with a cushioned rubber sole.', 89.00, 'assets/images/items/12.jpg'),
  (8, 5, 'Blue Everyday Backpack', 'Water-resistant 16 L backpack with a padded laptop pocket.', 59.90, 'assets/images/items/4.jpg'),
  (9, 5, 'Leather Laptop Sleeve', 'Tan full-grain leather sleeve for 13-inch laptops.', 39.00, 'assets/images/items/5.jpg'),
  (10, 5, 'Wool Beanie', 'Chunky hand-knitted grey wool beanie, one size fits all.', 19.99, 'assets/images/items/beanie.jpg');

INSERT INTO carts (cart_id, user_id) VALUES (1, 2);
INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (1, 7, 1);

INSERT INTO orders (order_id, user_id, order_date) VALUES
  (1, 2, '2026-12-01'),
  (2, 2, '2026-12-10');

INSERT INTO payments (payment_id, order_id, status) VALUES
  (1, 1, 'paid'),
  (2, 2, 'pending');

INSERT INTO order_items (order_id, product_id, quantity) VALUES
  (1, 1, 2),
  (1, 5, 1),
  (2, 3, 1);
