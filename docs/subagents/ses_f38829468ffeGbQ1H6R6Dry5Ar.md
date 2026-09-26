# Subagent report `ses_f38829468ffeGbQ1H6R6Dry5Ar`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: Audit frontend layer (@general subagent)
- started: 2026-09-22T05:01:20Z
- messages: 21
- tokens in/out/reasoning: 46995/19175/0

---

Audit complete — report written to `docs/research/11d_frontend_audit.md`.

The LSP diagnostics confirmed the ruling: both "CSS parse error" flags fire exactly at the Blade-directive positions inside inline `style` attributes (`24:3`'s `{{ $dir }}`, `14`'s `{{ $isRtl ? ... }}`) — CSS-parser false positives, rendered HTML is valid.

Summary:
- **2 critical**: admin Book CRUD 500s — controllers return `admin.books.books.*` view names that don't exist (real blades orphaned one level up); resource sections/pages blades also missing. Live "Manage Books" button hits it. Tests assert the 500 as a "documented gap."
- **4 major**: unescaped `{!! !!}` + raw formula/image/inline-`<script>` sinks in `RendersContent`/`display-section` (pinned by a test); search `innerHTML` DOM-XSS; `route('app.dashboard')` dead name (latent 500); Inertia flash messages swallowed.
- **10 minor / 8 nit**: `incorrect_attempts_count` vs `incorrect_count`, dead blades/layouts/Livewire/Vue trees, Session.vue listener leak, calendar month math, admin branding on non-admin pages, etc.
- **Ruled-fine**: both LSP candidates, `/token` JWT seam (secret seeded, jwt-auth sane, ChatPolicy gates API), CommonMark + markdown-it safe defaults, all Vue prop↔controller contracts, CSRF everywhere, admin gates. Pint covers 0 files in resources (blades aren't PHP).
- Verdicts: latent-var 500 class is dead but Book CRUD is broken *today*; unescaped-HTML discipline is the real XSS seam; delete the ~30-file dead code graveyard.
