# Subagent report `ses_f264bff13ffefP0Chn2Yv2qbdg`

- agent: `general`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_f26f49914ffeAb4jjeu4mNcmCb`
- title: Extract goal: core runtime (@general subagent)
- started: 2026-09-25T17:54:07Z
- messages: 70
- tokens in/out/reasoning: 55466/6681/13457

---

STATUS: goal

TITLE: `get_tls()` is a zero-arg `@lru_cache` that is never invalidated, so a rotated certificate is served stale to every node forever

FILES: `app/xray/operations.py:129-135` (`@lru_cache(maxsize=None)` + `def get_tls()`), consumed at `app/xray/operations.py:265` inside `add_node()`

DEFECT: `get_tls()` reads the single `tls` row exactly once per process and there is no `cache_clear()`, TTL, or version check anywhere in the tree. `add_node()` feeds `tls["key"]`/`tls["certificate"]` into `XRayNode(ssl_key=…, ssl_cert=…)` (`app/xray/node.py:56-57`, `:269-270`), which bakes them into on-disk temp files at construction. So once the `tls` row is rotated, every node the panel (re)connects keeps getting the **retired** key/cert — with no log line and no invalidation path. User-visible: nodes silently fail client-TLS handshake after a cert renewal; the panel reports the old cert is still current.

PROOF: ran a hermetic probe (temp SQLite, `Base.metadata.create_all`): inserted `TLS(key="KEY1")`, called `get_tls()` → `{'key':'KEY1'}`; then `db.query(TLS).first().key = "KEY2"; commit()`; `get_tls()` → **still `{'key':'KEY1','certificate':'CERT1'}`, `cache_info()=CacheInfo(hits=1, misses=2, currsize=1)`**. Also verified the brief's "caches a None" claim is **false** — the empty-table call raises `AttributeError` and is *not* cached (`currsize=0`), so that half is correctly out of scope.

FIX-SHAPE: `app/xray/operations.py` only — drop the `@lru_cache(maxsize=None)` decorator at `:129` (and the now-unused `lru_cache` import at `:110`). `get_tls()` has exactly **one** call site (`:265`, on the rare `add_node` path) and hits a 1-row table, so the cache buys nothing and is pure staleness.

TEST: `tests_node_tls_cache_rotation.py` — seed TLS row A, call `get_tls()`, rotate the row to B in the DB, call `get_tls()` again. Asserts `result == {"key": "KEY-B", "certificate": "CERT-B"}` (fails pre-fix: returns KEY-A; passes post-fix). Plus regression: first-call-empty still raises `AttributeError` (Goal 84's ruling preserved).

NON-GOALS: not the `get_tls()` None-guard (Goal 84 ruled it out with recorded reasoning); not `app/routers/node.py` (Goal 46); not `crud.get_tls_certificate` or a TLS-seeding migration; not `XRayNode`'s temp-file refresh for already-constructed nodes (separate, node-infra); not `xray_config.json`; no node/network ops, no git push.
