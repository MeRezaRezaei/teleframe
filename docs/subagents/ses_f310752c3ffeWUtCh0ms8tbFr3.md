# Subagent report `ses_f310752c3ffeWUtCh0ms8tbFr3`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36c6a963ffeP9VpZtEY8QmcT3`
- title: G42 data migration design (@general subagent)
- started: 2026-09-23T15:53:18Z
- messages: 47
- tokens in/out/reasoning: 272333/54385/45

---

**G42 COMPLETE** — Data migration design doc pushed.

- **Commit:** `7a21ff52` on `origin/g42-dataport` (`docs(port): data migration design doc (G42 F6/P6)`), 1 file, 678 lines.
- **File written:** `docs/project_brain/DATA_MIGRATION_DESIGN.md` (in worktree `.worktrees/g42-dataport`). Status appended to `wave1.status`.

**Mapping count:** 48 rows in §1.2 (PORT/MERGE/Framework), 15 clean-only (§1.3, mostly seeded/generated), ~40 legacy DROP (dead, superseded, or worker-internal), plus ~30 `nx_*` AI/Telegram runtime tables classified non-portable. Reconciliation: legacy "~108" ↔ clean "60+4" fully accounted for, no dangling tables.

**Design highlights:**
- **Fold map** (evidence-tagged): `clashes→listings`, `buys→purchases`+child `purchase_events`, `cachelogs→wallet_transactions`, `sbpayments→sb_payments`, `ucs→uc_orders`, `courses_buys→course_purchases`, `regprices→listing_prices`, `comments→listing_comments`, `subgroups→bot_subgroup_memberships`, `telgroups→bot_group_chats`, `offer→bot_offers`, `cms→admin_users`, `wc_*→wc_*s`, `games/codes/login_tmps/user_codes→hamster clean`, users bot-state→`bot_users`.
- **High-fidelity transforms:** Jalali dates → timestamps (via the app's own `jdf.php`, never trusting `ucs.created_at`), mixed **Rial/Toman** normalized to Rial with `payload` JSON preserving every dropped legacy column (`sbpayments.payment`/`datetimefa`, `buys.pricepay` wallet suffix), G37 phone normalization (`Phone.php` + `^09` guards), no soft-deletes (only `gateway_transactions.deleted_at`, mapped to status sentinel + payload).
- **Verification gates:** pre-flight schema/collation guards, row-count parity (`skew=0` mandatory), **exact financial checksums** — table-specific SUM pairs mirroring the live `FinanceReport`/`FinanceController` SQL verbatim, including its `/10` Toman divisor and string-money quirk, integer math only, zero tolerance.
- **Idempotency & rollback:** `_port_runs/_port_batches/_port_idmaps` ledger, PK-chunked watermark resume, FK id-maps, `migrate:fresh`-based clean rebuild, full copy-based rollback.

**Open questions** (blocking flags, in §6): `cms_admins` existence, `ry_accs→discount_codes`, `moarefs` referral P vs D (in-repo sources disagree), `adminlogs` no clean home, pending `cachelogs`, `purchase_events` fidelity, `bot_users` predicate, currency, exact `SHOW TABLES` count.

**Red-line confirmation:** ZERO live execution — no connection opened, no migrate/seed/write to `admin_madeline`, live only read-only and only via `mysqldump --single-transaction` against a copy, only file touched in the repo was the design doc, push limited to `origin/g42-dataport`.
