# Subagent report `ses_f2cfbf982ffeioLlAzKPPVzH7W`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f306b654dffedgY8FrmCUTTyQP`
- title: M5-B non-supervisor S-class fixes (@general subagent)
- started: 2026-09-24T10:44:11Z
- messages: 47
- tokens in/out/reasoning: 214887/30048/86

---

M5-B done, no commit. Summary:

**Offenses (S/B) before→after**
- `omni.py`: S310 1→0; reprox.py 0/0; register_accounts.py S603 1→0; gen_config.py 0/0.
- S110/S607/S108: 0→0 everywhere (ruff 0.16.8 S110 skips typed `except OSError: pass`; both are intentional best-effort temp-unlink cleanup; `nix-shell` sits behind a function call so S607 isn't statically resolvable — deliberate PATH lookup; no literal `/tmp`).

**Fixes**
1. omni.py — new `_assert_safe_fetch_url()` runs per request in `_request`: https ok, loopback http ok (key-gated like the import guard), non-http(s) and remote http w/ key → RuntimeError; 1 noqa S310 + 4 hermetic regression tests.
2. register_accounts.py — explicit `shell=False` + noqa S603 (args are internal literals / env-set absolute `WGCF_BIN`, never operator argv).
3. Shared harness `test_fresh_start.py:466` — base URL → `http://127.0.0.1:1234`: its key+remote-http config is the exact leak the fix now closes; host is path-ignored by its emulator, so behavior-neutral.

**Verification** (a) `ruff … --select S,B` = 0 errors; (b) my suites = Ran 77, exit 0; (c) full = exit 0, **Ran 192, OK** (188 + 4 new; no owner-A collision — the one red I hit was my own S310 regression, fixed via harness line above); (d) status = only my 3 files + 1-line harness edit + pre-existing `docs/verbatim-goals.md`.
