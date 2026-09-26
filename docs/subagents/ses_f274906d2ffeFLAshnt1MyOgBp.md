# Subagent report `ses_f274906d2ffeFLAshnt1MyOgBp`

- agent: `Reality Checker`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27575395ffelsFhhNfLSZo2eP`
- title: Adjudicate two research candidates (@Reality Checker subagent)
- started: 2026-09-25T13:17:45Z
- messages: 14
- tokens in/out/reasoning: 156512/1985/11846

---

## 1) Winner: Candidate A

`config.py:7-9`, `app/db/base.py:3-7,17-22`, and `.env.example:64-66` form a direct data-flow mismatch:

- The documented/configured key is misspelled: `SQLIALCHEMY_MAX_OVERFLOW`.
- `app/db/base.py` passes only that value to non-SQLite `max_overflow`.
- Therefore `SQLALCHEMY_MAX_OVERFLOW` is silently ignored and the default `30` remains.

This is a concrete, operator-visible configuration defect, lab-local, with a narrow fix. Candidate B is a valid visual omission but is lower-impact cosmetic behavior.

## 2) Duplicate/report-pool check

### Candidate A

No duplicate card or report-pool conflict.

- G59’s scope is `app/xray/operations.py` session leakage: `.brain/verbatim-goals.md:1303-1317`.
- The misspelling appears only as pool context at `.brain/verbatim-goals.md:1309`.
- G59’s report entry is only the session-leak goal: `.brain/verbatim-report.md:64`.
- The final report pool at `.brain/verbatim-report.md:82-88` does not include the overflow setting.

Governance caveat: Round 85 previously called `db/base.py` engine parameters “fine” at `.brain/verbatim-goals.md:1650`. That is a prior empty-sweep ruling, not a card or report-pool exclusion; the cited source contradicts it.

### Candidate B

No duplicate card:

- G19 covers subscription endpoint contracts, including the HTML branch, but not status CSS: `.brain/verbatim-goals.md:415-429`.
- G41 is Telegram `/usage` on-hold handling: `.brain/verbatim-goals.md:1093-1109`.
- G65 is subscription-page timezone arithmetic: `.brain/verbatim-goals.md:1446-1461`.
- G66 is on-hold auto-activation timezone behavior: `.brain/verbatim-goals.md:1467-1483`.
- Report-pool “renderer-only strftime” at `.brain/verbatim-report.md:84` does not cover this status-class omission.

## 3) Minimal success criteria and RED scenarios for Candidate A

### Success criteria

1. Canonical precedence is: `SQLALCHEMY_MAX_OVERFLOW` → legacy `SQLIALCHEMY_MAX_OVERFLOW` → default `30`.
2. `config.py` exports the canonical value.
3. `app/db/base.py` imports and passes the canonical value to non-SQLite `max_overflow`.
4. `.env.example:64-66` documents the canonical spelling.
5. Existing installations using the legacy typo remain functional.
6. SQLite engine behavior remains unchanged.
7. No node, remote, production, or unrelated files change.

### Standalone RED artifact

Use a non-`test_*.py` file, plain `assert`, no `pytest` import, and a `main()` that exits nonzero on failure. Each scenario should launch a child process with a controlled environment, disable ambient `.env` discovery, import the real `app.db.base` using a non-SQLite URL, and inspect `engine.pool._max_overflow` without connecting to a database.

Scenarios:

- `scenario_a_canonical_only`: only `SQLALCHEMY_MAX_OVERFLOW=7`; assert pool overflow is `7`. **Current RED:** it resolves to `30`.
- `scenario_b_canonical_precedence`: canonical `7`, legacy `31`; assert `7`. **Current RED:** it resolves to `31`.
- `scenario_c_legacy_fallback`: only legacy `11`; assert `11`. Compatibility anchor.
- `scenario_d_default`: neither key set; assert `30`. Default anchor.
- `scenario_e_sqlite_anchor`: canonical overflow set while using SQLite; assert import succeeds and the SQLite engine is not given non-SQLite pool arguments.

The first two scenarios provide the required RED proof; the remaining scenarios guard compatibility and non-regression.

## 4) Reject Candidate B explicitly

Reject B for this extraction round. Its mismatch is real and reachable, but it is a **presentation-only contract gap**: `on_hold` still reaches the HTML response and displays its status text; only the dedicated visual class/selector is missing. It does not create a data, authorization, routing, or availability failure, so it is below the stricter mission bar after the ledger’s repeated rejection of cosmetic findings.

No files were modified and no prohibited commands were run.
