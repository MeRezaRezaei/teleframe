# Subagent report `ses_f74ce997bffeIunq9f5Z5q1OWm`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f781189adfferraTZNo2br7ubL`
- title: Full codebase domain analysis + schema design (@general subagent)
- started: 2026-09-10T12:01:05Z
- messages: 48
- tokens in/out/reasoning: 425150/47210/0

---

**Task D1 complete** — commit `42c5a68d` on `refactor/inner-laravel-clean`.

Deliverables:
- `docs/p3-domain-map.md` — route→controller map by domain, model→table verification (PK overrides), all 108 tables categorized into 8 groups, plan-vs-reality deviations, security notes.
- `docs/p3-design.md` — per-worktree schema/model/enum design, Jalali rules, dependency-safe migration order.
- `.superpowers/sdd/2026-09-10-p3-database-rebuild/task-D1-report.md` — findings + decisions requested.

Key findings (from the earlier compaction, all re-verified against the dump):
- **Plan's `nx_ai_*` count wrong**: 37 claimed → 32 actual.
- **Hamster domain has no prod tables** — all 6 models map to tables absent from the dump; no migration work.
- **Plan's "Legacy/Dead" list contains LIVE tables**: `cachelogs` (wallet), `ry_accs` (discounts), `robatings` (telegram log), `amars` (visits) — clean replacements designed (`wallet_transaction`, `discount_code`, `bot_message_log`, `visitor_metric`).
- **`bnpl_*` contradiction resolved** → stays in Payment.
- **Security**: hardcoded Saman merchant ID in `PaymentService`, SQLi in `UserVerificationController`, plaintext admin login — flagged for downstream work.

Decisions needed from you: (1) schedule the [FOLLOW-UP] tables (wallet/discounts/telegram/infra) not owned by any Phase 3 worktree — recommend a follow-up BACKLOG task; (2) `wc_*` DROP vs keep; (3) `youtube_access_tokens` destination. Ready to proceed to Phase 3 (5 parallel worktrees) when you say go.
