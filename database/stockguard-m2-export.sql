SET NAMES utf8mb4;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','staff') NOT NULL DEFAULT 'staff'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE suppliers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL,
    phone VARCHAR(40) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    supplier_id INT UNSIGNED NOT NULL,
    unit_price DECIMAL(10,2) UNSIGNED NOT NULL,
    reorder_level INT UNSIGNED NOT NULL DEFAULT 0,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE stock_movements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    direction ENUM('in','out') NOT NULL,
    quantity INT UNSIGNED NOT NULL CHECK (quantity > 0),
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX stock_product_order (product_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO categories (name) VALUES ('Office supplies'), ('Electronics');
INSERT INTO suppliers (name,email,phone) VALUES
    ('Demo Supplies','orders@example.test','+387 33 555 010'),
    ('Demo Electronics','sales@example.test','+387 33 555 011');
INSERT INTO products (sku,name,category_id,supplier_id,unit_price,reorder_level)
    SELECT 'SG-PEN-01','Ballpoint pen',c.id,s.id,1.25,5
      FROM categories c JOIN suppliers s ON s.name='Demo Supplies'
      WHERE c.name='Office supplies';
INSERT INTO products (sku,name,category_id,supplier_id,unit_price,reorder_level)
    SELECT 'SG-USB-01','USB-C adapter',c.id,s.id,12.90,2
      FROM categories c JOIN suppliers s ON s.name='Demo Electronics'
      WHERE c.name='Electronics';

START TRANSACTION;
INSERT INTO users (name, email, password_hash, role) VALUES
    ('M2 Stock Clerk', 'm2-clerk@example.test', '$2y$12$H.P.eNXrxSpwFOkx2KGSbOg7hd4aNFaKzXj541DL4I3OMLlOR9gdS', 'staff');
INSERT INTO stock_movements (product_id, user_id, direction, quantity)
    SELECT p.id, u.id, 'in', 20 FROM products p CROSS JOIN users u
    WHERE p.sku = 'SG-PEN-01' AND u.email = 'm2-clerk@example.test';
INSERT INTO stock_movements (product_id, user_id, direction, quantity)
    SELECT p.id, u.id, 'out', 3 FROM products p CROSS JOIN users u
    WHERE p.sku = 'SG-PEN-01' AND u.email = 'm2-clerk@example.test';
COMMIT;
