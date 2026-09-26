# Subagent report `ses_f2e20bdf6ffeosaFHqGCgT3UcH`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e21c16dffe1tNwf5tuFjXrTr`
- title: Inventory snapshot assets & paths (@explore subagent)
- started: 2026-09-24T05:24:24Z
- messages: 5
- tokens in/out/reasoning: 9482/2017/0

---

## Filesystem-Snapshot Inventory — `/home/me/Documents/projects/law`

**1. storage/ layout (top 30 dirs):** `storage/` → `backups/qdrant`, `framework/{views,testing,cache, cache/data, cache/phpstan,sessions}`, `app/{public,private}`, `logs`, `meilisearch/data.ms/{auth,indexes,update_files,tasks}`.

**2. Truth DB:** `database.default = sqlite`; path = `database/database.sqlite` (single file, 282,394,624 B, Sep 23 18:33). **No `-wal` or `-journal` sibling exists** — consistent, checkpointed.

**3. Qdrant parts dir** (`storage/backups/qdrant/`, 370 MB total): 2 split snapshots (`law_chunks` 1024-d, 29,808 pts; `law_chunks_384` 384-d) in ≤95 MB `.00/.01.part` pairs + 1 whole `law_chunks_en_384` snapshot (7,081 pts). `sha256sums.txt` lists 5 hashes (verify after `cat` rejoin). `README.md`: restore via `docker cp` → `law-qdrant` container, `snapshot recover`/recovery PUT on `:6340`; refresh via `POST /collections/{name}/snapshots`.

**4. Meilisearch:** live data at `storage/meilisearch/data.ms` (681 MB) + `storage/logs/meilisearch.log`. **No `.dump` files anywhere**; no dump config in `config/meilisearch.php` (file absent). README treats Meili as rebuildable from truth (payload-only lexical).

**5. Helper scripts:** `services/restart_meili.sh` (kill+restart Meili with env master key); `services/ingest_all.sh` (loop `law:ingest --index` over 8 statutes); `services/ingest_all_corpus.sh` (single `law:ingest:all --index` full run). **No snapshot/backup scripts exist** (`find` matched only `storage/backups` dir).

**6. Other state dirs:** `storage/meilisearch` only. No `livewire`, `qdrant`, or `vector` dirs under storage.

**Snapshot must cover:** `database/database.sqlite` + `storage/{backups/qdrant, meilisearch, app, logs, framework}`. ~1.1 GB.
