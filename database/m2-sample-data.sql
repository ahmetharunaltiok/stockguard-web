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
