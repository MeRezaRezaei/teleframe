# Subagent report `ses_f2d66f666ffeKQRgqN6pGlcd4u`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f306b654dffedgY8FrmCUTTyQP`
- title: CR-FixB security/CI/deploy fixes (@general subagent)
- started: 2026-09-24T08:47:19Z
- messages: 57
- tokens in/out/reasoning: 110085/23754/3081

---

All fixes done and verified. Not committed.

**Per-fix:**
- P2-CI1: `ci.yml` checkouts pinned to full SHAs (`11d5960a…` # v4, `a26af69b…` # v5; resolved via `gh api`).
- P2-INST2: `install.sh` env-file write wrapped in `umask 077` subshell + `chmod 600`, re-chmod on already-existing file (never clobbers).
- P2-SECRETS3: `omni.py` `_fail_closed_base_url()` runs at import — non-loopback `http://` + key → RuntimeError (loopback/http + all https unchanged). 6 hermetic tests added.
- P3-FILE4: `backup_db` creates each dst 0600 via `os.open(O_CREAT|O_EXCL, 0600)` before `copy2`.
- P3-FILE5: `save_ledger` uses `mkstemp(dir=dirname(LEDGER_FILE))` 0600 + `os.replace`, cleanup-on-error; existing atomic-rename test still green.
- P3-HARDEN6: both services + `NoNewPrivileges/ProtectSystem=full/ProtectHome/PrivateTmp/RestrictSUIDSGID`; register also `RestrictAddressFamilies=AF_UNIX AF_INET AF_INET6`; vpn-fleet adds `ReadOnlyPaths=-/opt/vpn/reference/warp-accounts` (strict would freeze /opt); lock-name drift `.fleet.lock→supervisor.lock` + drain-fiction comment → real "immediate pkill stop" wording.
- ruff.toml untouched.

**Verify:**
- (a) `systemd-analyze verify deploy/*.service deploy/*.timer` exit **0**
- (b) `bash -n deploy/install.sh` exit **0**
- (c) `tests.test_omni_reprox`: **Ran 29 tests … OK**
- (d) full suite: **Ran 178 tests (172+6), exit 0, OK**
- (e) Note: `git status` also lists docs/README/ARCHITECTURE — those mtime **before** my edits (10:51–10:53 vs mine 10:54), owned by a concurrent CR agent; left untouched. My files: ci.yml, install.sh, both services, omni.py, reprox.py, test_omni_reprox.py. No commit made.
