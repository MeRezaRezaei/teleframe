# Curated note (NOT VERBATIM) — 2026-09-21 harness app FACT

> This block is **not** user verbatim. It is an agent-authored continuity note that was
> misfiled inside `docs/verbatim/2026-09-20-verbatim-history-rebuild-and-control-layer.md`
> (committed 2026-09-20). The 2026-09-25 archive repair split it out so the day file
> stays pure DB-derived user text (per `docs/verbatim-coverage.md`), without losing it.
> Guards: path + role only, **zero secrets** in this file.


The "other Laravel app" is teleframe-app — the real consumer harness the control
layer connects INTO. Guards: path + role only, **zero secrets** in this file.

- ABSOLUTE PATH: `/home/me/Documents/projects/teleframe-app` (git Laravel install).
- It consumes teleframe via composer **path-repo** `"url":
  "/home/me/Documents/projects/teleframe"` — i.e. it is wired to THIS engine lane
  (the repo whose relay/control waves live in `src/Laravel/...` +
  `src/Teleframe/Control/`).
- Its `.env` carries the harness's OWN `TELEGRAM_API_ID` + `TELEGRAM_API_HASH`
  (both gitignored → never committed — verified `.env`, `.env.backup`,
  `.env.production` are all in .gitignore).
- Its config seam `config/teleframe.php` documents the **managed vault session**
  contract: daemon accounts resolve at runtime from `.env` session strings
  (base64-decoded raw MTProto session written by seed-recover). The seam names
  `telegram_accounts`, `telegram_apps`, `telegram_sessions` — the vault grammSeam.
- ROLE: this is the **client-in** for Wave-C shape #2 — the dialable consumer the
  patched client's WS/HTTP transport bridges into `EncryptedConnection` with a
  managed vault session. Multi-account = swap the scope resolver behind the ticket.
- Sub-apps seen mounted under it in the projects tree (do not confuse):
  `wt-sa*`, `wt-merge-audit`, `teleframe-nf5-main`, `teleframe-messages`,
  `teleframe-updates`, `teleframe-automation-7-run-48`, `teleframe-wt-sa12-*`,
  `teleframe-transport` etc. — sibling worktrees. The harness app itself is the
  canonical `teleframe-app` dir.

OPEN VERIFICATION (honest, not assumed): `.env` has the real ID/HASH set, but the
sqlite session store on the harness disk showed 0 session rows in the headings
check; the user states a real session was provisioned. If Wave-C shape #2 needs to
DIAL, TELEGRAM_API_ID/HASH must be present at build/run time — verify live before
claiming a dial, never fake it.
