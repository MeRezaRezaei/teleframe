# Subagent report `ses_fb54354d4ffedVxvNnQn12Q30m`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: W1-1: wedge-cap consumer (@general subagent)
- started: 2026-08-28T23:37:53Z
- messages: 29
- tokens in/out/reasoning: 39843/28687/0

---

W1-1 done — commit `3a2e14a` (4 files only; sibling W1-3 Backup WIP left untouched).

- **Fix**: `IngestConsumer` now drains its own pending (`xreadgroup 0`) before `>` batches, and wraps ingest+onStored in catch-all — 3 consecutive per-entry throws (bounded in-memory counter, cleared on success) → DL `{reason:'ingest-failed', error, verbatim fields}` + ack; below cap it stays pending and retries next cycle (100ms idle backoff paces it). Decode-poison DLs stay byte-verbatim.
- **Tests**: +2, watched RED (uncaught throw at `IngestConsumer.php:84`) then GREEN; transient fault scripted via the injectable onStored hook since `TelegramClient`/`UpdateIngestor` are final (fake client impossible without API surgery) — persistent case uses a real unknown deep constructor.
- **Gates**: full suite 319 tests OK (5 live skips), phpstan [OK], zero `preg_`. An intermittent Backup-prune failure was the concurrent worker's in-flight churn (verified via stash baseline), green on final run.
- Report: `.superpowers/night/w1-1.md`.
