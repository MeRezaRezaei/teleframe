# Subagent report `ses_f2df5f842ffehSqSnCUP70xIOQ`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f306b654dffedgY8FrmCUTTyQP`
- title: M4-F3 omni/reprox fixes (@general subagent)
- started: 2026-09-24T06:11:07Z
- messages: 44
- tokens in/out/reasoning: 40088/36778/0

---

All verification done. My three files: **23/23 green**; full suite: **142 tests, 1 failure** — the single red is `test_fresh_start.LedgerRebuildTests`, a sibling-owned, sibling-in-flight file.

---

**F3 summary (m4-f3-omni-reprox)**

**Fixes landed (all test-first, 3 files only):**
1. **P1 key mode** — `omni.py api_key()` now stat-checks the key file: any group/other bit → `RuntimeError ("chmod 600")` (env var still wins, no file read). 0644→raise / 0o600→works tested.
2. **P1 backup lockdown** — `reprox.backup_db()` creates dir 0o700 (chmod pins past umask) and chmods every copied DB file 0o600; test proves dir 0o700 + file 0o600 even from a deliberately-0o644 source.
3. **P0 e2e `--apply`** — new `ReproxMainApplyIntegrationTests`: real `main(["fix","--apply"])` against seeded failing ledger + DB, asserts on-disk DB/WAL changed, dead→live pin replaced via history (id-l1), live pin kept, ledger ports match, backup==pre-write snapshot, buf dir 0o700, **no DELETE/write to registry** ({GET} only). Also fixed a latent `main()` parse bug (`--db` after cmd dropped the command; now `args[:i]+args[i+2:]`), *DB seam already exists: `OMNIROUTE_DB` env + `--db` flag (documented in reprox docstring)*.
4. **P2 200-non-success** — implemented via read-back post-condition: `shift_global` now gates on `current_global()==exact id`, not the PUT body (a shift that landed never reports False; a `success:true` body can't hide a non-landed shift). Pinned with 2 fixtures. **Ruling request**: I dropped body weighting entirely — trust read-back when body and read-back conflict; is that the agreed semantics for 151bd42's "exact ids"?
5. **P2 atomic rename** — save asserted as `os.replace` inode-swap, no `.tmp` leftover; single-writer + 0o700/0o600 + DB seam documented in reprox docstring.

**Verification:** (a) py_compile OK; (b) `Ran 23 tests OK`; (c) discover 142 tests → **1 FAIL fixable only in a sibling file** — `LedgerRebuildTests` reads the *real* world-writable `/opt/vpn/.omni-key` (0o777, live leak) unpatched; my gate fires, sibling's new fail-closed override empties the ledger. Root fix theirs: `mock.patch.object(omni,"KEY_FILE",...)+env=""` in that setUp, or operator `chmod 600 /opt/vpn/.omni-key`. (2 register_accounts 899≠900 fails seen mid-run were sibling in-flight; resolved themselves.) (d) 0o700/0o600 present in reprox.py (lines 209-211,220) + docstring; (e) git status: only my 3 files touched (siblings have 7+ files edited; untouched by me). Not committed.
