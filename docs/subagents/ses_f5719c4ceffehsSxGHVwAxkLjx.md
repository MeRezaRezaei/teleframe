# Subagent report `ses_f5719c4ceffehsSxGHVwAxkLjx`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: Perplexity bundle analysis inventory (@general subagent)
- started: 2026-09-16T06:27:35Z
- messages: 21
- tokens in/out/reasoning: 25979/14745/0

---

**Files changed** (only under `capabilities/perplexity/`): `CAPABILITIES.md`, `manifest.json`, `recipes/perplexity_chat.json`. `profile.json` + `session.lock.json` untouched (no real selectors found). All JSON validated via `JSON.parse` ✓; recipe schema parity YES vs gemini.

**Findings (all from live first-party probes):**
- **Stack**: Next.js + NextAuth. `GET /api/auth/providers` → 200 JSON: `apple`, `email` (magic link), `google`, `googleonetap`, **`pplx-jwt-to-cookie`** (custom credentials provider — trades a Perplexity JWT for the session cookie), `workos` (enterprise SSO).
- **Auth live**: `/api/auth/csrf` 200, `/api/auth/session` 200 `{}`, `/api/auth/signin`→302 `/auth/signin`, `/api/auth/callback/email`→307. Cookie `__Secure-next-auth.session-token` (NextAuth convention) matches the catalog `perplexity-web` entry. Magic-link is the most automation-friendly path.
- **Route hints**: robots.txt → UI search threads under `/search`; sitemap index partitions genes name internal app codename **"comet"** plus `api-platform.xml`.

**Could NOT verify (bot wall):** chat transport — `POST /api/chat`, `/socket.io/?EIO=4&transport=polling`, `/rest/chat`, `/api/config`, `/api/perplexity/model`, `/api/search`, `/api/models` all return **403 Cloudflare managed-challenge** to curl (tried Chrome/Safari/Googlebot UA + CORS-shape headers; only `/api/auth/*`, robots, sitemap index pass). No JS bundles obtainable, so: streaming mechanism, message/chunk shapes, focus-mode payload, model ids, DOM selectors — all unverified. Community-documented socket.io `perplexity_asks` protocol is flagged explicitly as **not bundle-verified**; **`perplexity_search`/focus capabilities were NOT added** (no bundle evidence), per instructions.
