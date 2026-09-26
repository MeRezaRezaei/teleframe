# Subagent report `ses_f38a5ef54ffe2bpJrOg8wV9S5D`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal round 4 (@general subagent)
- started: 2026-09-22T04:22:43Z
- messages: 9
- tokens in/out/reasoning: 62024/5887/0

---

# Goal 6 — XHTTP docs-vs-code drift audit & correction

**Verbatim slice:** "then we are going to make more things in this project … let's start", bounded by the lab-only rule ("you must do it all in this server and it is a lab for you").

**Reality it faces:**
- `docs/host_profiles_and_xhttp_algorithm.md` + ROADMAP Phase 3/4 claim `security_profile` profiles (`default`/`cdn`/`reality`/`pinned_tls`), fields `security_profile`/`xhttp_path`/`xhttp_extra`/`include_certificate_chain`, and Alembic migrations — none exist in code.
- Actual code: `ProxyHost.security` enum is `inbound_default/none/tls/reality` + `allow_certificate` + `xhttp_settings` (app/models/proxy.py:98-213); `pcs` is real but lives in v2ray.py:28 (uppercase hex SHA-256 chain); Dashboard dropdown matches code (`inbound_default`/`tls`@cdnOrTls/`reality`, HostsDialog.tsx:1058-1060); **no `alembic/` directory at all**, yet ROADMAP says migrations committed.
- Doc claims about `default`/`pinned_tls` and "auto-inheritance engine" naming diverge from the `security`/`allow_certificate` mechanism 38 tests actually exercise.

**Success criteria:**
1. Produce `docs/xhttp-doc-drift-audit.md`: every doc claim mapped to `file:line` reality (found/code-uses) — profile names, field set, dead `alembic/` claim, pcs mechanism. Lab reads only.
2. Fix `xhttp_knowledge_base.md` + `host_profiles_and_xhttp_algorithm.md` repo-local so every claim matches code reality (rename profiles/fields, annotate migration claim as never-landed); zero behavior changes, zero test files touched.
3. Re-grep shows no remaining stale `security_profile`/`pinned_tls`/`xhttp_path` doc claims; `.venv/bin/pytest tests_*.py test_e2e_samples.py` still 38/38 passed, 0 app-code warnings.
4. Mark Goal 6 `[x]` in `docs/verbatim-goals.md` with evidence.

**Justification:** Docs+ROADMAP are the user-visible knowledge base "more things" will build on, and they assert features (`pinned_tls`, `cdn`, migrations) that don't exist — silent drift guaranteed to mislead the next cycle. It is 100% lab-local, objectively testable (grep + 38/38 gate), not covered by Goals 1-5, and it outranks (i): tests already cover the real `pcs`/inheritance code, so testing a documented-but-nonexistent profile set first requires this correction.
