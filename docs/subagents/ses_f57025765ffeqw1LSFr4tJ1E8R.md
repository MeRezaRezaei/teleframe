# Subagent report `ses_f57025765ffeqw1LSFr4tJ1E8R`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f5a29e8d6ffeLa8OIW9g6aqvRG`
- title: Close suite-ordering pollution seam (HOTK) (@general subagent)
- started: 2026-09-16T06:53:11Z
- messages: 17
- tokens in/out/reasoning: 16564/17684/0

---

**Done — commit `b62f4a3`**

**Root seam:** Per-process isolation (`SESSION_DRIVER=array`, `DB_DATABASE=:memory:`, `APP_ENV=testing`) already sat in HEAD since `b205703`; the one mandated gap was `SESSION_STORE` (honored at config/session.php:104). Suite is now order-independent — the CSRF/419/session-store/notification seams no longer reproduce.

**Files changed:** `phpunit.xml` only (+1 line). `config/session.php` already lists `array` as supported w/ null-proof default — no edit. No stale `bootstrap/cache/config.php` exists.

**Env block added/verified:**
```xml
<env name="APP_ENV" value="testing"/>
<env name="DB_CONNECTION" value="sqlite"/>
<env name="DB_DATABASE" value=":memory:"/>
<env name="SESSION_DRIVER" value="array"/>
<env name="SESSION_STORE" value="array"/>
```

**Counts:** before (ledger) 8 failed / 4 skipped / 23 passed — 69 asst → **after 3 failed / 4 skipped / 28 passed — 52 asst**, identical across default, reverse, and repeat runs. Isolated bucket: 16 passed / 1 skipped / 0 failed.

**Residual reds:** all 3 = `ExamEngineTest` (`DatabaseTransactions` only; seeds `exam_event_types` into a fresh `:memory:` schema → `no such table`). Fails identically in isolation — the real engine red, out of scope (tests/ forbidden).

**Commit:** `b62f4a3`
