# Subagent report `ses_f2e0af711ffe2C8W5RBBlIBB5A`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f306b654dffedgY8FrmCUTTyQP`
- title: M4-A2 security weakness audit (@general subagent)
- started: 2026-09-24T05:48:11Z
- messages: 18
- tokens in/out/reasoning: 21265/13179/0

---

## Security Audit — m4-a2 (read-only, no changes made)

### P0 — live-secret exposure
- **register_accounts.py:104-106** — new WARP credentials deliberately `chmod 0o644` (+ dir 0o755) after registration ("world-readable so git and non-root readers can access"). wgcf-account.toml (api_token) + wgcf-profile.conf (private WG key) become readable by every local process. Working-tree copy here is even `-rwxr-xr-x` (`ls -la reference/warp-accounts/warp263/`). Fix: group-only 0640/0650 + shared group, or run readers as root. Anchor: OPERATIONS.md §12:236 "Sensitive data lives ONLY on disk + backups".

### P1 — hardening gaps
- **History (purge deferred): 682 live credential files still in git** — `git log --all --name-only | grep -E 'reference/warp-accounts/.*/wgcf-'... sort -u` = 341 `wgcf-profile.conf` + 341 `wgcf-account.toml` (60 commits; only `archive/de-2026-09-23` clean, `git ls-tree -r` = 0). HEAD tree clean (`git ls-files | grep -c wgcf-` = 0); .gitignore:20-21 covers both.
- **omni.py:25-28** — `.omni-key` read with no mode check; provisioning path unknown/unpinned → a 0644 admin API key is silently accepted. Fix: require 0600 or set at read.
- **reprox.py:198-209,41** — full OmniRoute DB (provider_specific_data) mirrored to `~/.omniroute/db_backups` via `makedirs` default umask + `copy2` source-mode passthrough; backup dir may be 0755/listable.
- **Deps (supply)** — `requirements.txt`/`pyproject.toml` absent; xray/wgcf/nix unpinned (`supervisor.py:73` env default `/usr/local/bin/xray`, `register_account
