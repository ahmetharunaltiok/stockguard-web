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
