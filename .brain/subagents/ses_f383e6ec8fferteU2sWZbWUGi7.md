# Subagent report `ses_f383e6ec8fferteU2sWZbWUGi7`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: Redis-2 seam regression proof (@general subagent)
- started: 2026-09-22T06:15:46Z
- messages: 34
- tokens in/out/reasoning: 83689/19370/0

---

Done. Structured summary:

**What I asserted** (tests/Ingest/MirrorIngesterFactoryRoutingCacheTest.php — the only file added; no `src/` touched):
1. **Cache wiring pin** — seeded a `tg_update_routing` rule (store_only), `UpdateRoutingCache->refresh()`, flipped the DB row to act_on *under* the built seam, then drove `MirrorIngesterFactory::build($dispatcher, null, $cache)` on a peer-channel message. The seam emitted **no** `UpdateStored` (only the cached store_only can answer — a DB read would have seen act_on). A `RecordingRedis` spy (delegates `ArrayRedis`, logs `hget` keys) proves the routing lookup hit `tg:routing:rules:42`; mirror row still stored. Then `refresh()` → same seam now emits act_on — the hot-reload loop reaches the ingest seam.
2. **Null-cache BC path** — `build($dispatcher, null, null)` routes act_on from the DB source of truth for a marked peer, store_only (no event) for unmarked; facts always mirrored.

Setup mirrors `UpdateRouterRedisCacheTest`/`UpdateRoutingCacheTest` (sqlite `:memory:`, `TeleframeServiceProvider`, migration via `UpdateIngestor::migrationPaths()`).

**Verification results:**
- `vendor/bin/phpunit tests/Ingest/MirrorIngesterFactoryRoutingCacheTest.php` → `OK (2 tests, 11 assertions)`
- `vendor/bin/phpunit tests/Ingest/` → `OK (128 tests, 453 assertions)`
- `./vendor/bin/phpstan analyse src tests --level=5 --no-progress` → **411 pre-existing baseline errors, line-level identical with and without my file** (repo-wide gate was already failing on other in-flight uncommitted files); my file analyzed alone → `[OK] No errors`.

Not committed.
