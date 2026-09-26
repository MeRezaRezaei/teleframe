# Subagent report `ses_f60fa9c86ffefqxOrB9H3vxOiv`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6114b979ffeCCjJ6TC8PVZi2f`
- title: Fetch API endpoints prime-shiraz (@general subagent)
- started: 2026-09-14T08:25:25Z
- messages: 52
- tokens in/out/reasoning: 80063/17356/0

---

All done. Here's the complete discovery of `https://prime-shiraz.com/api/v1`:

## Working endpoints (JSON saved in `prime-shiraz-site/api/`)

**Public (200):**
| Endpoint | Method | File | Data |
|---|---|---|---|
| `/products/` | GET | `products.json` | 10 products |
| `/products/?skip=&limit=` | GET | `products_query_skip_limit.json` | pagination supported |
| `/products/featured` | GET | `products_featured.json` | 3 featured |
| `/sections/` | GET | `sections.json` | 7 sections |
| `/sections/{id}` | GET | `sections_detail_id20.json` | int ID required (422 on non-int) |
| `/team/` | GET | `team.json` | 12 members |
| `/team/{id}` | GET | `team_detail_id15.json` | |
| `/events/` | GET | `events.json` | 4 events |
| `/events/{id}` | GET | `events_detail_id17.json` | |
| `/blog/all` | GET | `blog_all.json` | `[]` (empty) |
| `/menus/all` | GET | `menus_all.json` | `[]` (empty) |

**Auth required (401 without token — endpoints exist):** `GET /user/`, `GET /contact/messages/?skip=&limit=`, `DELETE /contact/messages/{id}`, plus admin writes: `POST /products/`, `PATCH /products/{id}`, `DELETE /products/{id}`, `PATCH /sections/{id}`, `POST/PATCH/DELETE /team/…`, `POST/PATCH/DELETE /events/…`, `POST/PATCH/DELETE /blog/…` (note: delete is the backend bug `/blog{id}` — no slash), `POST/PATCH/DELETE /menus/…`, `POST/DELETE /user/…`.

**Public POST:** `POST /user/login` (returns 401 on bad creds → route exists), `POST /contact/messages/` (contact form).

## Not found (404) — confirmed not to exist
`/`, `/docs`, `/openapi.json`, `/redoc` (no FastAPI docs/OpenAPI exposed), `/products/{id}`, `/menus/`, `/messages/`, `/blog/` (GET), `/users/`, `/user/{id}` (GET), `/about/`, `/contact/`, `/settings/`, `/pages/`, `/faq/`, `/categories/`.

## Key findings
- **No OpenAPI schema is exposed** — I reverse-engineered all endpoints from the SPA's JS bundles (kept in `api/js/` for reference). The `/openapi.json` on the origin is just the SPA `index.html`.
- **`about`/`contact` are not endpoints** — the site's "About" and "Contact" pages read `section_type: "about"` / `"contact"` from `/sections/` (full list: `about, why-us, hero, timeline, footer, contact, services`).
- **`/products/{id}` does not exist** — the product detail page derives its data by filtering the `/products/` list client-side.
- There are no `messages`, `users`, `pages`, `settings`, `faq`, or `categories` collections; messages live under `/contact/messages/`, and Auth/Users use `/user/`.
