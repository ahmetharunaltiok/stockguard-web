# StockGuard - AI Development Guidelines

## 1. Project Overview

StockGuard is a web-based inventory management system designed for small businesses.

The application allows users to manage products, categories, suppliers, and stock movements through a responsive single-page application (SPA).

## 2. Technology Stack

- Frontend: HTML5, CSS3, JavaScript
- Backend: PHP with FlightPHP
- Database: MySQL
- Database Access: PHP PDO
- API Architecture: REST API
- Authentication: JWT
- API Documentation: OpenAPI / Swagger
- Version Control: Git and GitHub

## 3. Project Structure

```text
stockguard-web/
├── frontend/
│   ├── css/
│   ├── js/
│   ├── views/
│   └── assets/
├── backend/
│   ├── routes/
│   ├── services/
│   ├── dao/
│   ├── middleware/
│   ├── config/
│   └── logs/
├── docs/
├── AGENTS.md
├── README.md
└── .gitignore
```

## 4. Architecture Rules

1. Frontend and backend code must remain separate.
2. The frontend must use HTML, CSS and JavaScript.
3. The backend must use PHP and FlightPHP.
4. Database access must use PHP PDO and prepared statements.
5. Routes must communicate with services.
6. Services must contain business logic and be the only layer that calls DAO classes.
7. DAO classes must handle database operations.
8. The frontend must communicate with the backend through AJAX requests.
9. The application must behave as a single-page application.
10. API responses must use JSON and appropriate HTTP status codes.

## 5. Database Entities

The planned entities are:

- Users
- Products
- Categories
- Suppliers
- StockMovements

Each entity must support CRUD operations.

Relationships must be defined using primary and foreign keys.

## 6. User Roles

The application will support two roles:

**Admin**
- Manage users and inventory records.
- Create, read, update and delete records.

**Staff**
- View inventory information.
- Perform authorized stock operations.
- Access only permitted features.

Role-based authorization must be enforced by the backend.

## 7. Security Requirements

- Use JWT authentication.
- Hash user passwords securely.
- Validate user input.
- Use prepared SQL statements.
- Never expose passwords, database credentials or API keys.
- Keep sensitive configuration files out of GitHub.
- Implement authentication and authorization middleware.
- Record relevant requests and errors.
- Do not expose stack traces or sensitive database details to users.

## 8. External API

The planned integration is a currency exchange API.

Exchange rates will be used to display product prices in different currencies.

API failures must be handled gracefully. The application must continue working when the external service is unavailable.

## 9. Naming Conventions

- PHP classes: PascalCase
- PHP methods and variables: camelCase
- JavaScript functions and variables: camelCase
- Database tables and columns: snake_case
- REST API resources: lowercase plural names

Use descriptive names and keep code consistent.

## 10. AI Assistant Rules

When assisting with this project, AI tools must:

1. Follow the required technology stack.
2. Respect the defined project architecture.
3. Avoid unnecessary dependencies.
4. Explain generated code clearly.
5. Never invent completed features or test results.
6. Never hardcode credentials or API keys.
7. Suggest secure and maintainable implementations.
8. Keep code understandable for a student-level project.
9. Avoid changing unrelated files without justification.
10. Help identify and correct mistakes.

## 11. Development Process

The project is divided into five milestones:

- M1: Project structure, static frontend and ERD.
- M2: Database implementation and DAO layer.
- M3: Services, REST routes, OpenAPI and external API.
- M4: Authentication, authorization, middleware, logging and connected frontend.
- M5: Frontend MVC, validation and deployment.

Each milestone must be developed in its corresponding Git branch and submitted through a pull request.

The repository must maintain an updated README.md and docs/AI_LOG.md.

## Course checkpoint M1

Use HTML, CSS and vanilla JS. Keep all sample data in frontend/js/preview.js. Load only local templates, preserve hash navigation and both themes. No database, server code, real accounts or external requests in this checkpoint. Treat the backend technology and security requirements above as plans for later branches. Update docs/ERD.md if the planned entities change.

## Milestone 2 - Database and DAO Layer
Use MySQL, PDO prepared statements and reusable DAO classes. Keep database credentials outside version control. Maintain foreign key integrity.

## Milestone 3 - Business Logic and REST API
Use FlightPHP for routing. Routes delegate to services for validation and business logic. Services communicate with DAOs. Maintain OpenAPI documentation and restrict M3 access to localhost.

## Milestone 4 - Authentication and Integration
Use JWT authentication, role-based authorization, request logging and centralized error handling. Protect restricted routes with middleware. Never expose credentials or password hashes. Connect frontend views to backend services.
