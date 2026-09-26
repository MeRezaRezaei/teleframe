# Subagent report `ses_f31fc0abcffep61jnDnUgaVTh4`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal card R49 (@general subagent)
- started: 2026-09-23T11:26:01Z
- messages: 21
- tokens in/out/reasoning: 163213/12056/29

---

---CARD---
TITLE: Bootstrap the missing JWT secret row in `get_jwt_secret_key` — kill the empty-table AttributeError that 500s the whole auth surface
REALITY: `crud.get_jwt_secret_key` does `db.query(JWT).first().secret_key` (app/db/crud.py:969) — on the canonical fresh-`create_all` DB the `jwt` table is empty (sole seed = alembic migration 9d5a518ae432:29; no startup seeding; verified crash `AttributeError: 'NoneType' object has no attribute 'secret_key'`). Every consumer sits on this via `jwt.get_secret_key` (app/utils/jwt.py:14-19): login token mint (:33), every admin-request decode through `Admin.get_current` (:39), and subscription sign/resolve (:66/:79) — so the whole control plane 500s on the empty-JWT shape. G42 (System) / G46 (TLS) fixed the identical singleton-deref class; this one is unexplored: zero tests drive `get_jwt_secret_key` (every suite pins `jwt.get_secret_key` instead) and it is in neither the ruled nor report-only pools.
CRITERIA:
1. Fix = insert-if-missing, persisted bootstrap in `get_jwt_secret_key` (new 64-hex `JWT` row committed before returning; mirrors the migration's `os.urandom(32).hex()` and G42's `record_node_usages` bootstrap); `py_compile` clean, python file I/O, no reformat, minimal diff. New `tests_jwt_*` file (no `get_secret_key` pinning) with RED-first proof on unmodified source (≥1 fail recorded) then GREEN: (a) fresh create_all in-memory session → returns a 64-char hex secret, a `jwt` row is persisted, a second call returns the SAME value; (b) full auth round-trip with `app.utils.jwt.GetDB` patched to that session + `get_secret_key.cache_clear()` → real `create_admin_token` mints and real `get_admin_payload` decodes back to the same username/is_sudo (proves login + every `Admin.get_current` decode path); (c) seeded JWT row → existing secret echoed unchanged. Existing 552 suite untouched; verify no test in the repo locks the old crash.
2. `.venv/bin/pytest -q tests_*.py test_e2e_samples.py` → (552+N) passed, 0 failed, 0 app-code warnings; no node/remote/git ops
---END---
