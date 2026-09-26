# Subagent report `ses_f3b3ab90fffePr0Zq3eSOGQctu`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: GOAL 4 concurrent serving proof (@general subagent)
- started: 2026-09-21T16:20:58Z
- messages: 71
- tokens in/out/reasoning: 108086/40282/0

---

GOAL 4 complete. Summary:

**Surface findings**
- Search path is SQLite-free for chunk data: `LawSearchController` → `SearchLawAction` → `QdrantStore`/`MeilisearchStore` → embedder HTTP (`:8081`). No Eloquent model reads in the hot path (`LawSearchRequest` has no DB rules). Routes: `/api/law/search` + `/api/v1/search`, both `throttle:law-search`.

**Load proof (N=100 concurrent, ~60s)**
- Multi-worker php-fpm (real serving model): 100/100 completed, 0 client timeouts; **top-1 identical (`ir-150002`) on every successful search, both surfaces, all queries**. p50 17.1s / p95 18.1s.
- Parity after load (existing path `php artisan law:stores`): qdrant 236 = meili 236 = truth `ir-150002` 236 — **exact**. Prod 1024-d `law_chunks` 30,364 untouched.

**Defects found (reported, not fixed)**
- **D-1**: `CACHE_STORE=database` makes the throttle write its counter to SQLite `cache` mid-request; under concurrency → 50/50 search 500s `database is locked` (health, unthrottled, never failed). SQLite is thus a hot-path *writer*. Suggested fix (not applied): move cache store off SQLite.
- **D-2 (env)**: root disk `/dev/md2` 100% full — ENOSPC breaks file-appends; load runs needed `LOG_CHANNEL=stderr`.
- Note: served 384-dim stores hold only the last wave (236); full truth = 29,808/262 laws (workflow flush artifact, exact per-law).

**Files**: `docs/ops/serving-rule.md` (only addition; harness in `/tmp`).

**Checks**: `php artisan test` 134/134 pass (993 assertions); pint `passed`; phpstan 0 errors. Embedder left running on :8081 (HANDOFF requires).
