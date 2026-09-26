# Subagent report `ses_f365f67e9ffePsqSjHmnjE0ow0`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Verify Goal 29 criteria (@general subagent)
- started: 2026-09-22T14:59:00Z
- messages: 8
- tokens in/out/reasoning: 91674/8889/5604

---

## Independent Verification — Goal 29 (username rejection error-text fix)

**CHECK 1 — Message truthful + surgical: PASS**
- `app/models/user.py:16` regex: `USERNAME_REGEXP = re.compile(r"^(?=\w{3,32}\b)[a-zA-Z0-9-_@.]+(?:_[a-zA-Z0-9-_@.]+)*$")`
- `app/models/user.py:118` new message: `"Username only can be 3 to 32 characters and contain a-z, A-Z, 0-9, '-', '_', '@', and '.'."`
- Charset statement matches the char class `[a-zA-Z0-9-_@.]` exactly; no subset/superset. Grep for the fragment finds line 118 only in `models/user.py`. Git diff hunks start at line 61; the `USERNAME_REGEXP`/lookahead lines are absent from the diff → untouched.
- Docstring `app/routers/user.py:41`: `- **username**: 3 to 32 characters, can include a-z, A-Z, 0-9, '-', '_', '@', and '.'.` — matches.

**CHECK 2 — Test pins the truth: PASS** — `tests_model_validation.py:122` asserts the full corrected message verbatim:
```python
"Username only can be 3 to 32 characters and contain a-z, A-Z, 0-9, '-', '_', '@', and '.'.",
```
`tests_model_validation.py` → `51 passed, 4 warnings, 33 subtests passed`. (File is untracked in git, matching prior-goal delta structure.)

**CHECK 3 — Suite green + clean: PASS (with flake caveat)** — 6 full-suite runs: 2× `440 passed`; 4× `439 passed, 1 failed` where the sole failure is always `tests_notifications.py::TestNotificationModelDefaults::test_default_fields` — an unrelated, pre-existing timing flake (`assertAlmostEqual(..., delta=10)` vs a ~11 s gap: `1790089159.529 != 1790089170.534 within 10 delta (11.0)`). Warnings summary = exactly 4 site-packages only (apscheduler, passlib, lark×2); no app-code line. Not attributable to this goal.

**CHECK 4 — Scope tight: PASS** — `git diff` shows only one owned line per file: message, docstring, test assert. No regex/lookahead drift (probe against the imported pattern): `abc123`→T, `a_b-c@d.e`→T, `ABc-_.@1`→T, `ab`→F, `x`*33→F — short/long rejected, mixed charset accepted. (The literal one-liner in the task malformed the regex — "multiple repeat" — so I used the equivalent import-based probe.)

**Spot-flags (outside owned scope, no verdict impact):** `app/telegram/handlers/admin.py:934,1043,1126,1143` still show user-facing prompts with the old charset claim — e.g. `⚠️ Username only can be 3 to 32 characters and contain a-z, A-Z, 0-9, and underscores in between.` — unchanged in this goal's tree (not in `git status`). Pre-existing length phrase "3 to 32" also remains technically loose (e.g. `x`*3+`@`*30 = 33 chars matches), also pre-existing/untouched.

## Verdict: GO
The API/OpenAPI rejection message and docstring now state exactly the allowed character set and a regressing to the lying text would fail the pinned test assert; however the `"every"` in "every invalid-username rejection now tells the truth" is only true for the HTTP/model path — Telegram bot prompts still advertise the outdated charset and should be a flagged follow-up.
