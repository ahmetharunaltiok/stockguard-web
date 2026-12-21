# StockGuard

**IT 2001 Web Programming · Milestone 1**
StockGuard helps small businesses track stock levels, identify products to reorder and review incoming and outgoing inventory.

## Run the static SPA

From the repository root, use Python 3 to serve only the frontend.

```sh
python -m http.server 8080 --bind 127.0.0.1 --directory frontend
```

Open [StockGuard](http://127.0.0.1:8080/). Alternatively serve the frontend folder with a local static server. Opening index.html directly may block template loading. No PHP, database import, configuration file or package installation is required for M1.

## Explore the preview

The dashboard opens as an example administrator. Search by name or SKU, filter low stock, inspect the sample movements, or open My profile to switch between light, dark and system themes. Use Sign out to reach Sign in and Create account. Select a preview role at sign-in. All account fields are illustrative. Never enter real credentials.

- **Admin** can manage users, categories, suppliers, products and stock movements.
- **Staff** can view the catalog and record stock movements. User management is hidden.
- Edits are simulated in browser memory. Reloading restores the examples. Only the theme preference persists. The role switch demonstrates the layout and provides no authentication.

## Database plan

The [draft ERD](docs/ERD.md) shows five entities. A category and a supplier can each have many products. Every stock movement references a product and the user who recorded it. Stock on hand is the sum of receipts minus issues.

## Project layout

- `frontend/index.html` and `frontend/views/` provide the shell and nine HTML views.
- `frontend/css/`, `frontend/js/` and `frontend/assets/` contain styles, routing, sample data and local artwork.
- `backend/` reserves routes, services, dao, middleware, config and logs directories. Only placeholders are tracked.

## Planned integration

The dashboard currency estimate shows a fixed EUR example. The planned FlightPHP service will retrieve Frankfurter rates for USD, GBP, CHF and TRY. Inventory will remain usable if rate retrieval fails. MySQL/PDO, SQL import instructions, configuration, Swagger, JWT, test accounts and a public deployment URL are deferred to later milestones.

[AI usage log](docs/AI_LOG.md) · [Project guidelines](AGENTS.md)

## Milestone 3 - REST API
- PHP 8.2+, MySQL, Composer and FlightPHP.
- Run composer install inside the backend directory.
- Import database/stockguard-m2-export.sql into an empty database.
- Copy backend/config/config.example.php to backend/config/config.php and configure database credentials.
- Swagger UI: backend/swagger.html
- External API: Frankfurter currency exchange rates.

## Milestone 4 - Authentication and Integration
- JWT authentication and password hashing.
- Admin and Staff role-based authorization.
- Request logging and centralized error handling.
- Connected frontend with REST API integration.
- Configure a private JWT secret of at least 32 bytes in backend/config/config.php.
- Application logs are stored in backend/logs/.
