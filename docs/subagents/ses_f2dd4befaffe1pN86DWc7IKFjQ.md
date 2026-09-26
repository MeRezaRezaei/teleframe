# Subagent report `ses_f2dd4befaffe1pN86DWc7IKFjQ`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2dd50807ffe41T4q4K5lwR3Lq`
- title: Child B: chunk config + store path recon (@explore subagent)
- started: 2026-09-24T06:47:25Z
- messages: 10
- tokens in/out/reasoning: 73429/4885/0

---

## Recon findings

**(a) Chunking config** — `/home/me/Documents/projects/law/config/lawsearch.php:156-174`
- Current value: `'strategy' => env('CHUNK_STRATEGY', 'plain'), // plain | statute-aware` (line 162)
- Statute-aware key/name: `strategy` with value `statute-aware` (plus tuning keys `short_phrase_chars`, `lead_in`)
- Flip: `env('CHUNK_STRATEGY', 'plain')` → `env('CHUNK_STRATEGY', 'statute-aware')` (config/lawsearch.php:162)
- Splitter reads it: `/home/me/Documents/projects/law/app/Domain/Law/Support/PersianPhraseSplitter.php:16-20`

**(b) Store-write path / commands** — truth is SQLite `chunks` (IngestLawAction.php:81 firstOrCreate on `content_hash`), vectors written by EmbedChunksAction (batch 64), fan-out to Qdrant `law_chunks` (1024-d) + Meili via StoreManager/IndexChunksAction. Commands:
- `/home/me/Documents/projects/law/app/Console/Commands/LawIngestCommand.php:21`: `law:ingest {law} {--index} {--flush} {--refresh} {--limit=} {--retry=}`
- `LawIngestAllCommand.php:29`: `law:ingest:all {--index} {--flush} {--skip-existing} {--limit=} {--retry=}`
- `LawEmbedCommand.php:21`: `law:embed {--refresh} {--limit=}` — no `--force`/`--only`; `--refresh` = re-embed every chunk
- `LawRebuildProjectionCommand.php:25`: `law:rebuild-projection {--law=*} {--flush}` (store-only, never writes chunks)

**(c) Runbook snapshot-refresh** — `/home/me/Documents/projects/law/docs/ops/runbook.md:407-410`: "Snapshot refresh after a corpus rebuild (GOAL 8 discipline): re-embed + re-index → re-snapshot the affected Qdrant collections (see Backup/Restore) and commit the new snapshot parts with `sha256sums.txt`." Corpus re-embed go-to (runbook.md:567-571): `php artisan law:embed --refresh` then `php artisan law:ingest:all --index`.

**(d) GOAL 18 config-gate** — no health-check/validation command exists (LawHealthCommand has no chunking check). The gate is the config key itself, wired in `/home/me/Documents/projects/law/app/Providers/AppServiceProvider.php:41-48` (strategy: `$app['config']['lawsearch.chunking.strategy']`), with default `plain` = byte-identical, guarded by `/home/me/Documents/projects/law/tests/Feature/LawRankModeTest.php:119` (`assertSame('plain', ... config('lawsearch.chunking.strategy'))`).

Nothing modified.
