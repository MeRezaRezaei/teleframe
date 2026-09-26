# Subagent report `ses_f55a58846ffe1zbuWLRSBjzwki`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: conol package analysis (@general subagent)
- started: 2026-09-16T13:14:10Z
- messages: 42
- tokens in/out/reasoning: 133881/24466/0

---

---

## Summary

### Files created (5)

| File | Lines | Status |
|------|-------|--------|
| `capabilities/conol/CAPABILITIES.md` | 80 | findings + verified/to-verify split |
| `capabilities/conol/manifest.json` | 51 | **PASS** node validation |
| `capabilities/conol/profile.json` | 26 | **PASS** node validation |
| `capabilities/conol/session.lock.json` | 19 | **PASS** node validation |
| `capabilities/conol/recipes/conol_chat.json` | 16 | **PASS** node validation (gemini schema) |

### Domain resolution

**`https://conol.ai`** — confirmed alive (200, 184 KB HTML). Canonical domain verified via OmniRoute source `webSessionCredentials.ts` (`placeholder: "...from conol.ai"`). Other candidates (conol.cc, conol.app, conol.com, conol.io) either DNS-failed or returned trivial 114-byte parking pages.

### Findings (NOT a dead-end)

- **Product**: "Conol -- Your Knowledge Base, Powered by Agents That Work" -- Next.js Turbopack SPA, Vercel-hosted, AI knowledge base + background agents
- **Auth**: better-auth v1.6.16, **passkey-only** (WebAuthn) -- no email/password, no Google OAuth, no OTP
- **Cookie**: `__Secure-better-auth.session_token` (catalog-confirmed)
- **Live better-auth routes probed**:
  - `GET /api/auth/get-session` → 200 `null`
  - `POST /api/auth/sign-out` → 200 `{"success":true}`
  - `GET /api/auth/passkey/generate-register-options` → 401 `{"message":"Unauthorized","code":"UNAUTHORIZED"}`
  - `GET /api/auth/admin/list-users` → 401 (admin plugin present)

### Honest limitation: chat/agent wire unknown

The SPA app is fully client-rendered behind passkey auth. The 22 static bundles (~958 KB) contain only marketing + better-auth client + passkey plugin -- **zero chat/agent API endpoints, streaming transports, DOM selectors, or model names were extractable.** This is not a bot wall; it is an architectural reality (lazy-loaded RSC behind session). The package honestly scaffolds what IS known and flags everything else as "unverified/unknown pending first headed capture."

### Bot-wall outcome

No bot wall on static fetch. `/login` returned 429 after rapid requests (auth rate limiter, not anti-bot). No fingerprint SDK, no Cloudflare challenge, no Turnstile detected.
