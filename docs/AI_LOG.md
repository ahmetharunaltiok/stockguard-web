# StockGuard AI usage log

## Course Milestone 1 | 2 December 2026

- Tool: ChatGPT/Hermes. Prompt: complete StockGuard against Project Requirements, Milestones and Deadlines.pdf.
- Found in the earlier AI scaffold: eight declared routes had no templates. The checkout file listing and route list disagreed; added the missing templates.
- Found in the earlier AI scaffold: an unknown hash stayed on the loading message. The earlier VM test caught it; normalize unknown routes and guard both response and error against stale requests.

### 14 December 2026 update

- Tools used: ChatGPT, Codex and image generation. Prompts summarized from Turkish: use DreamsPOS as a visual reference, design a StockGuard logo and warehouse artwork, improve My profile, add dark mode, back up the current version and prepare a static M1 branch.
- Codex adapted the interface, sample rows, theme controls, documentation and browser checks. The previous mobile navigation clipped the last visible item at 393 pixels. Screenshots exposed it and the navigation now wraps into a grid.
- In dark mode, the out-of-stock badge inherited the warning color. A mobile screenshot exposed the CSS specificity issue. The combined stock-low.stock-out selector restores the distinct red style.
- The sample roles and exchange rates illustrate planned features. They do not provide access control or live quotes.

## Milestone 2 - Database and DAO Layer
- Tool: ChatGPT / Codex
- Assistance: Database schema design, PDO DAO implementation, prepared statements and SQL sample data.
- Review: Identified missing SQL export and direct DAO queries. Prepared corrected files for submission.

## Milestone 3 - Business Logic and REST API
- Tool: ChatGPT / Codex
- Assistance: FlightPHP routing, service layer, CRUD endpoints, OpenAPI documentation and Frankfurter currency API integration.
- Review: Checked DAO compatibility and dependency configuration. Runtime verification remains pending.

## Milestone 4 - Authentication and Integration
- Tool: ChatGPT / Codex
- Assistance: JWT authentication, role middleware, request logging, error handling and frontend API integration.
- Review: Included password-change session invalidation and access control corrections. Runtime verification of the assembled submission remains pending.
