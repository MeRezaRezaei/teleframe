# Subagent report `ses_f2d7e58bcffeUTMy8zFP929AAb`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f306b654dffedgY8FrmCUTTyQP`
- title: CR-R2 security review (@general subagent)
- started: 2026-09-24T08:21:47Z
- messages: 35
- tokens in/out/reasoning: 264784/7606/26593

---

## Security Review — warp-vpn-fleet @ `b45a948` (HEAD `b45a948bda700b765b7b73aa008b70a0ad779ddc`)

**Objective:** read-only review (no edits/commits) of secret handling, perms, subprocess/shell use, env/webhook handling, file-write races. Findings only, with `file:line`, severity, one-line fix class, and a verdict.

### Confirmed good (no finding, checked)
- `xray-fleet/omni.py:24-35` — key file mode check fail-closed (`st_mode & 0o077 → RuntimeError`); key never logged.
- `xray-fleet/supervisor.py:147-155` — `save_json` via `tempfile.mkstemp` (0600) + `os.replace` + `chmod 0o600`; state dirs `makedirs(mode=0o700)`. Flock single-instance guard (`supervisor.lock`), fail-closed on lock.
- `xray-fleet/register_accounts.py` — accounts written 0600/0700, mkstemp+rename atomic.
- `xray-fleet/gen_config.py` — JSON-only output, fail-fast `ProfileConfigError`, no injection (pure builders).
- `xray-fleet/supervisor.py:51-79` `alert()` — payload is only `{event, slot, detail}`; **never** includes the API key; webhook failure only logs, never raises. Good.
- All `subprocess` calls use arg-lists, no `shell=True`; `pkill`/`pgrep` use fixed patterns with `re.escape` on the exact cmdline (supervisor.py:623, 1152).

### Findings (P2/P3 — no P0/P1 found)

**P2-CI — `.github/workflows/ci.yml:18,21`** — `actions/checkout@v4` and `setup-python@v5` pinned by mutable major tag, not commit SHA → supply-chain risk where a tag could be re-pointed. `ruff==0.16.8` elsewhere is exact-pinned (good). **Fix:** pin to full commit SHA (`dependabot`/`SHA pinning` enforcement).

**P2-INSTALL — `deploy/install.sh:30` (`ENV_FILE=/etc/vpn-fleet/vpn-fleet.env`)** — the root-unit `EnvironmentFile` (which operators may populate with `ALERT_WEBHOOK_URL`, `OMNIROUTE_API_KEY`, `WGCF_*`) is written via `tee` without a pinned mode; under default umask 022 → `0644`, secrets world/group-readable. **Fix:** `umask 077` around creation / `chmod 600` after write (every unit reads `EnvironmentFile=`).

**P2-SECRETS — `xray-fleet/omni.py` (base-URL guard)** — default `127.0.0.1` loopback is safe, but nothing fails closed if an operator sets `OMNIROUTE_BASE_URL` to a non-loopback `http://` host: the bearer API key is then sent in cleartext. **Fix:** reject non-loopback plaintext `http://` when a key is present (or require HTTPS).

**P3-FILE — `xray-fleet/reprox.py:209-220`** — backup `shutil.copy2` inherits the source file's mode (frequently `0644`) for a window before `chmod 0o600` at 219-220; the copy can briefly be group/other-readable. **Fix:** create the destination 0600 (mkstemp) before copying, or chmod before/on write.

**P3-FILE — `xray-fleet/reprox.py:71-75`** — `save_ledger` writes `.tmp` via `open(tmp,"w")` (umask-default perms, no chmod on tmp) then `os.replace`; predictable `LEDGER_FILE+".tmp"` path. **Fix:** `mkstemp` 0600 + chmod before content + `os.replace`.

**P3-HARDEN — `deploy/vpn-fleet.service` (User=root) and `deploy/omni-fleet-register.service:25-29`** — root units with no systemd hardening flags. **Fix (one-line class):** add `NoNewPrivileges=yes`, `ProtectSystem=strict`, `ProtectHome=yes`, `PrivateTmp=yes`, `RestrictSUIDSGID=yes`.

**P3-CONFIG — `ruff.toml:16-17`** — `select` omits security rules (`S`, `B`, `SIM`); `ruff` shows no `S`/secret-detection lint, and CI has no secret-scan step. Conscious trade-off per comments, not a bug; flagging so it's a recorded decision.

### Not flagged
- `register_accounts.py` webhook/`omni.py` `_headers` — no key leakage confirmed.
- `gen_config.py` — no shell, no injection surface.
- `install.sh` legacy-timer stop + systemctl — `check=False` is intentional, cannot fail install.

### Verdict
**SHIP WITH FIXES** — items: **CI-1, INST-2, SECRETS-3 (P2)** and **FILE-4, FILE-5, HARDEN-6, CONFIG-7 (P3)**. No P0/P1: fail-closed perms/atomic-write posture and alert payload scoping are solid.

Note: I verified every cited line by direct read; the one area not fully re-read is the middle of `supervisor.py` (≈lines 200–1346, rotation heartbeats), which I flagged no finding for. I did not modify any files. Shall I pin CI to SHAs / chmod the install env file? (Both are write actions — say the word.)Security review of `warp-vpn-fleet` at `b45a948` is complete. Verdict: **SHIP WITH FIXES** (no P0/P1 found; several P2/P3).

**Confirmed solid:** fail-closed key-file mode check (`omni.py:24-35`), `mkstemp`+`os.replace`+`0o600` atomic writes (`supervisor.py:147-155`), accounts at 0o600/0o700, flock single-instance guard, JSON-only fail-fast `gen_config`, and `alert()` sends only `{event,slot,detail}` — never the API key, and never raises on webhook failure. All subprocess calls are arg-lists with no `shell=True`; `pkill/pgrep` use escaped exact cmdlines.

**P2:** `ci.yml:18,21` checkout/setup-python pinned by mutable tag, not SHA; `install.sh:30` creates the root-unit `EnvironmentFile` (`/etc/vpn-fleet/vpn-fleet.env`) without a pinned mode (0644 under umask 022 if secrets loaded); `omni.py` doesn't fail closed if `OMNIROUTE_BASE_URL` is set to a non-loopback plaintext `http://` (key in cleartext).

**P3:** `reprox.py:209-220` backup `copy2` briefly inherits source 0644 before chmod 0600; `reprox.py:71-75` `save_ledger` tmp written with umask-default perms + predictable `.tmp` path (use mkstemp 0600); root systemd units lack hardening flags (`NoNewPrivileges`, `ProtectSystem=strict`, `PrivateTmp`); `ruff.toml:16-17` omits security rules (S/B) and CI has no secret-scan step (recorded gap, not a bug).

No files modified. The only section I didn't fully re-read is `supervisor.py` ≈200–1346 (rotation heartbeats) — no finding flagged there)Skip — say "pin CI to SHA / chmod the env file" if you want those write changes.
