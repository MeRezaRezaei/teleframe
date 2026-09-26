# Subagent report `ses_f3b8b3a8affe4qllpHft4hi0w3`

- agent: `general`
- model: `{"id":"opencode/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Fix local marzban.service crash-loop (@general subagent)
- started: 2026-09-21T14:53:02Z
- messages: 13
- tokens in/out/reasoning: 52233/4063/0

---

**Root cause:** `/opt/Marzban/.venv/bin/python3` symlinked to `/usr/bin/python3` (= 3.14.4), but the venv was built for 3.12, so no 3.12 site-packages (incl. `click`) were visible → import failure → crash loop.

**Fix applied:** Repointed venv `python3` → `/usr/bin/python3.12` (venv already had all 3.12 deps; verified `click 8.1.7` imports).

**After fix:** `marzban.service` = `active (running)`, stable. `http://localhost:8000/` → **200**; service at 132M, cgroup python3 running. `/docs` → 404 because `DOCS` disabled in app config (expected, not a bug). MySQL already running.

**Remaining risk:** symlink can silently break again on another system `python3` bump; some files in the venv are root-owned. Report: `docs/control-plane-fix-report.md`.

COMPLETE: control-plane-fix - Mon Sep 21 16:54:02 CEST 2026
