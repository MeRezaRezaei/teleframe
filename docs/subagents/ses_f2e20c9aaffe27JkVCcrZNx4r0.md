# Subagent report `ses_f2e20c9aaffe27JkVCcrZNx4r0`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e21c16dffe1tNwf5tuFjXrTr`
- title: Extract runbook backup sections (@explore subagent)
- started: 2026-09-24T05:24:21Z
- messages: 4
- tokens in/out/reasoning: 73404/4752/0

---

All reads and scans complete. Here is the extraction.

---

## 1. "Backup / restore" section — VERBATIM (runbook.md lines 414-443)

```
## Backup / restore

| Layer | Backup | Restore |
|---|---|---|
| **SQLite (truth)** | `sqlite3 database/database.sqlite ".backup 'backup-$(date +%F).sqlite'"` (online-safe), or stop the app and `cp` the file | replace the file, `php artisan migrate --force` if schema moved |
| **Qdrant (projection)** | `curl -X POST http://127.0.0.1:6340/snapshots` then `docker cp law-qdrant:/qdrant/snapshots ./backup/qdrant` | recover via snapshot API (see Qdrant docs) — or simply **rebuild** from SQLite |
| **Meilisearch (projection)** | live: `curl -X POST -H "Authorization: Bearer ${MEILI_MASTER_KEY}" http://127.0.0.1:7700/dumps`, poll `/tasks`, ship the `.dump` file; cold: stop binary, copy `storage/meilisearch/data.ms` | `curl -X POST .../dumps -H ... -F 'dump=@...'` — or **rebuild** from SQLite |

**Committed vector snapshots** — `storage/backups/qdrant/` holds the Qdrant
snapshots of all three collections (prod `law_chunks` 1024-d 29,808 points;
FA/EN dev 384-d), stored split into ≤95 MB `.part` files with a `sha256sums.txt`
to survive GitHub's 100 MB-per-file limit. These are the launch-loss
mitigation: a wiped disk does not require re-deriving vectors.

```bash
# Restore (private backup): reassemble the split parts, then recover via API
cat law_chunks-*.snapshot.*.part > law_chunks-...snapshot
sha256sum law_chunks-...snapshot     # verify against sha256sums.txt
docker cp law_chunks-*.snapshot law-qdrant:/qdrant/snapshots/restore.snapshot
curl -X PUT "http://127.0.0.1:6340/collections/law_chunks?recovery=true" \
  -H "api-key: $QDRANT_KEY" -H 'Content-Type: application/json' \
  --data-binary @<(python3 -c "import json; print(json.dumps({'location':{'snapshot_path':'/qdrant/snapshots/restore.snapshot'}}))")
```

**Refresh discipline:** after any corpus rebuild / re-embed / model change,
re-create and commit the snapshot for the affected collection(s);

Backup policy: the **SQLite file** is the only must-snapshot artifact. If you
keep Qdrant snapshot + Meili dump too, recovery is faster (no re-embed), but
they are vestigial.
```

Note: the section spans lines 414-443; line 444 is blank; line 445 begins `## Privacy & standing rules`.

---

## 2. Other runbook lines mentioning backup/snapshot/verify/retention/sha256 (+ related paths)

| Line | Text |
|---|---|
| 7 | `starting/stopping, rebuilds, backups, monitoring and troubleshooting.` |
| 13 | App row: `SQLite `database/database.sqlite` (**truth**)` |
| 15 | Qdrant row: `named volume / `/qdrant/storage`` |
| 16 | Meilisearch row: `storage/meilisearch/data.ms` (gitignored) |
| 23-33 | Git + SQLite byte-drift trap blockquote (lines 24-34) |
| 28 | `> is a new ~691 MB object). Verify logic first, then restore the committed` |
| 30 | `> 1. Read-only parity: sqlite3 -readonly database/database.sqlite "SELECT 'rows',COUNT(*) FROM law_translations;" (+ per-status counts).` |
| 31 | `> 2. Confirm no uncheckpointed writes exist: ls database/*.sqlite-wal → must be empty.` |
| 32 | `> 3. git checkout -- database/database.sqlite → git status clean, sha256 matches the committed LFS oid (git lfs ls-files).` |
| 45 | `#    Debian/Ubuntu example — verify with `php -m` ...` |
| 56 | `touch database/database.sqlite` |
| 171-177 | Qdrant container run (`-v law-qdrant-data:/qdrant/storage`, `:6340` healthz) |
| 183-198 | Meilisearch run (`--db-path storage/meilisearch`, `data.ms`, TMPDIR gotcha, `MEILI_DB_PATH`) |
| 302 | `dump(app(\App\Domain\Law\Actions\IndexChunksAction::class)->handle(...))` — PHP var_dump, NOT a backup |
| 350 | `law:prune-tokens` … `Delete expired personal access tokens and stale quota_usage rows (over retention)` |
| 360 | `PATs and over-retention quota_usage rows leak past expiry` |
| 384 | `gateway verify → /payment/verify` (payment flow, not backup) |
| 407-410 | `**Snapshot refresh after a corpus rebuild** (GOAL 8 discipline): re-embed + re-index → re-snapshot the affected Qdrant collections (see Backup/Restore) and commit the new snapshot parts with `sha256sums.txt`. The vector layer is the expensive artifact — losing it costs a full re-derive.` |
| 448-449 | `backup snapshots outside the team. Qdrant snapshot parts and the truth DB are committed as private backup, not publishable artifacts.` |
| 454 | `jina-embeddings-v5 **CC-BY-NC-4.0** — verify terms before redistributing` |
| 494 | `config/lawsearch.php derives `qdrant.collection` from the latter` |
| 497 | `2. Restart the embedder; verify the model: curl :8081/health.` |
| 513 | `a successful re-run restores it to `Active`` (ingest status, not backup) |
| 515 | Meilisearch 500 TMPDIR troubleshooting |
| 518 | `law:stores` meilisearch `count: 0` troubleshooting |

---

## 3. backend-audit.md (96/97 lines) — all backup/snapshot/restore/qdrant/sqlite/database-path mentions

Only two lines match; there are **no** backup/snapshot/restore mentions in this file at all:

| Line | Verbatim |
|---|---|
| 20 | `| Migrations | users(+password_reset_tokens+sessions), cache, jobs, laws, articles, chunks, law_translations — **no** `personal_access_tokens`, **no** plans/subscriptions/quota tables | database/migrations/* |` |
| 48 | `**P4 — Hardening**: CORS config for sanctioned origins; `MCP_AUTH=bearer` default-in-prod with env-guard; per-endpoint throttle registration for list/show; enforcement tests (hermetic, no qdrant/meili — unit controllers with store fakes / SQLite).` |

Context worth noting: line 3 states `Read-only audit. No files modified.` and line 23 references `docs/ops/runbook.md:215` as the API-docs evidence. Lines 91-96 are titled "Verification commands" but are test-command runs, not backup verification.

---

## 4. Exact paths and stated discipline

**Paths**
- SQLite truth DB: `database/database.sqlite` (WAL: `database/*.sqlite-wal`; committed via git-lfs, ~691 MB object)
- Qdrant snapshots (committed): `storage/backups/qdrant/`, split into ≤95 MB `.part` files + `sha256sums.txt`
- Qdrant container paths: volume `law-qdrant-data` → `/qdrant/storage`; snapshots dir `/qdrant/snapshots` (restore target `/qdrant/snapshots/restore.snapshot`)
- Meili: `storage/meilisearch/data.ms` (gitignored), `--db-path storage/meilisearch`; live dumps via `/dumps` API

**Retention/verify discipline**
- Refresh (GOAL 8): after any corpus rebuild / re-embed / model change → re-snapshot affected Qdrant collections and commit parts with `sha256sums.txt`
- Verify: `sha256sum law_chunks-...snapshot` against `sha256sums.txt` after reassembly
- Backup policy: SQLite is the **only must-snapshot** artifact; Qdrant snapshot + Meili dump are "vestigial" (faster recovery, no re-embed)
- Byte-drift check: read-only parity → WAL empty → `git checkout --` DB → sha256 matches LFS oid

---

## Synthesis (≤200 words)

The runbook's Backup/restore discipline (lines 414-443) is a three-layer model built on one rule: `database/database.sqlite` is the only truth; Qdrant and Meilisearch are rebuildable projections. SQLite backs up online via `sqlite3 .backup`; Qdrant via snapshot API + `docker cp`; Meili via live dumps or cold copy of `data.ms` — each with "or just rebuild" fallback. The committed vector snapshots at `storage/backups/qdrant/` (all three collections: prod 1024-d `law_chunks` 29,808 points, FA/EN dev 384-d) are split ≤95 MB to survive GitHub's 100 MB limit, checksummed by `sha256sums.txt`, and are the launch-loss mitigation. Restore reassembles parts, verifies sha256, `docker cp`s into `/qdrant/snapshots/restore.snapshot`, and recovers via the `?recovery=true` API. Refresh discipline (GOAL 8, lines 407-410) mandates re-snapshotting affected collections after any corpus rebuild/re-embed/model change. Policy: SQLite is the only must-snapshot artifact; Qdrant+Meili artifacts are vestigial conveniences. A separate git-LFS byte-drift trap (lines 23-34) defines verify-then-restore for committed DB bytes. backend-audit.md contains zero backup content — only test-hermeticity mentions of qdrant/meili/SQLite and the migrations path.

**Preserve the section verbatim as printed in item 1 above when editing.**
