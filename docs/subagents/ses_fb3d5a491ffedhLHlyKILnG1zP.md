# Subagent report `ses_fb3d5a491ffedhLHlyKILnG1zP`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Deep review tc 0.1→HEAD (@general subagent)
- started: 2026-08-29T06:17:19Z
- messages: 10
- tokens in/out/reasoning: 332533/5577/0

---

**Strengths**: FK bucketing exact (512+512+511 = 1535 ALTERs = manifest `fks:1535`, monolith correctly deleted); DeferredFkTest is honest (pg_constraint catalog + commit-time 23503 + IMMEDIATE control, PDOException unwrap handled); consumer pending-drain (`'0'` own-PEL first, then `>`) verified by tests incl. PEL-empty assertions; IdentityLock correctly sits inside `DB::transaction` (xact lock auto-releases at commit), `try/finally` guards depth map; `mergeRowsById` history-overwrites-search so stale index can't mask newer rows; `quote()` doubling complete, `removeTree` symlink-safe (isLink checked before isDir).

**Issues**
- **Important** — `src/Backup/TelegramVault.php:34,282`: `findEntries` hard-caps every walk at `SEARCH_LIMIT=100` (search+history), but `Pruner::prune` rides `findMessagesByName('')` for a *full inventory* (VaultInterface:46 even documents "lists everything"). Any set with >~100 messages (chunk = 512 KB ⇒ ~50 MB backup) silently never sees older entries: orphans beyond the newest ~100 survive forever — the exact leak prune ships to fix, recurring at scale. Fix: paginate (max_id walk) or a dedicated uncapped list-all for the `''` prefix.
- **Minor** — `src/Bus/IngestConsumer.php:33-36`: restart resets the strike map (documented); consequence is only duplicate DL entries across crash-restarts, never a wedge — acceptable, but DL consumers should tolerate re-posts.
- **Minor** — `src/Ingest/UpdateIngestor.php:496`: content-aggregation anchors take no lock, so concurrent identical non-identity payloads can mint duplicate anchors; docblock covers only the identity path. Document or accept.
- **Minor** — `src/Bus/IngestConsumer.php:142-152`: a throwing `onStored` dead-letters with `ingest-failed` though the row committed; retry is a content no-op + hook refire (tested), but the DL reason conflates store vs hook failure.
- **Minor** — Pruner 64-hex filter can delete a *user*-named file that happens to be exactly 64 lowercase hex chars; dedicated private vault channel makes this near-zero risk; `TBMANIFEST1:` prefix immune (length/charset). Fine as documented.

**Tests/PG**: pg CI job is single PHP 8.4 vs sqlite's 8.2–8.4 matrix — acceptable for a DB-specific track; `RunsPostgresMigrations` runs the full 637-file set with batched schema drop respecting the same lock budget.

**Verdict: FIX-FIRST** — one fix (uncapped/paginated prune walk in `TelegramVault`), then signable; everything else reviewed clean.
