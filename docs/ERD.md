# StockGuard entity-relationship diagram

```mermaid
erDiagram
    CATEGORIES ||--o{ PRODUCTS : classifies
    SUPPLIERS ||--o{ PRODUCTS : supplies
    PRODUCTS ||--o{ STOCK_MOVEMENTS : has
    USERS ||--o{ STOCK_MOVEMENTS : records
    USERS {
        int id PK
        varchar name
        varchar email UK
        varchar password_hash
        enum role
    }
    CATEGORIES {
        int id PK
        varchar name UK
    }
    SUPPLIERS {
        int id PK
        varchar name
        varchar email
        varchar phone
    }
    PRODUCTS {
        int id PK
        varchar sku UK
        varchar name
        int category_id FK
        int supplier_id FK
        decimal unit_price
        int reorder_level
    }
    STOCK_MOVEMENTS {
        int id PK
        int product_id FK
        int user_id FK
        enum direction
        int quantity
        datetime created_at
    }
```

Stock on hand is incoming quantity minus outgoing quantity. Foreign keys use restrictive deletion so inventory history is not silently erased. Product prices are stored in EUR; currency estimates are display-only.
