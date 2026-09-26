# Subagent report `ses_fb4ff6f72ffeKqyNV0Pmg2lVRh`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: W4b: docs drift audit (@general subagent)
- started: 2026-08-29T00:52:03Z
- messages: 10
- tokens in/out/reasoning: 12368/5615/0

---

**W4b docs-accuracy audit — 9 stale claims, ranked by reader impact**

1. teleproto `docs/scaling.md:9` — "blocking, single in-flight socket… no in-process multiplexing" | contradicts the batching section in the *same file* (scaling.md:104–183, `callMany()` N-in-1-RTT, shipped in 238dfcd). Internal contradiction; intro now false.
2. telegram-client `CHANGELOG.md:8–25` — Unreleased holds only "release blockers" (tag teleproto v1.1.0, flip `dev-main`→`^1.0`, create GitHub repo) | all three done tonight: tag exists, composer.json:36 already `^1.1`, remote configured. Meanwhile W1–W3 work (advisory lock, bus retry-cap, prune, PG track — 7 commits since v0.1.0) has **zero** Unreleased entries.
3. teleproto `llms.txt:77` — "One in-flight query per MTProto connection: `call()` blocks" | `callMany()` batches N RPCs per round-trip; llms.txt never mentions callMany/batching anywhere.
4. telegram-client `docs/ingest.md:114–115` — "PG-only behavior is exercised by the CI/live gate, not the unit suite" | PG test track added (tests/Pg/FullMirrorPgTest.php, DeferredFkTest.php + CI `pg-tests` job "PG 17 – full mirror", 1febb60).
5. telegram-client `llms.txt:64` — "poison → `tg:stream:dead-letter`; everything acked" | P3 (3a2e14a): ingest-failures now retry un-acked, 3-strike cap, then DL with `reason=ingest-failed`; docs/bus.md:53–66 is correct, llms.txt froze pre-fix. Also no `prune` in llms.txt (backup section predates P4).
6. teleproto `AGENTS.md:9` — EncryptedConnection described as "single in-flight blocking query" | `callBatch()` + receive demux shipped in that class; architecture table omits batching entirely.
7. telegram-client `docs/ingest.md` (whole file) — no mention of concurrency/duplicate-anchor serialization | `src/Ingest/IdentityLock.php` (P2 M3, 48598ef) adds per-account+identity advisory-lock serialization; undocumented outside the night plan.
8. teleproto `docs/scaling.md:87` — Octane note "matching the single in-flight socket" | echo of #1; per-worker claim still true per-*call* but ignores batched mode.
9. telegram-client `CHANGELOG.md:141` — 0.1.0 backup text says "orphaned chunks never GC'd" | prune (01c48e0) now GCs them; historical section so cosmetic, but the capability table readers skim says orphans leak forever.

**Cross-repo 'single in-flight'/'one at a time' sweep:** all 4 hits are teleproto-internal (scaling.md:9, scaling.md:87, llms.txt:77, AGENTS.md:9). telegram-client has no such phrasing; its only teleproto-capability claim (llms.txt:64, README) is affected indirectly via #3. Benchmarks (2.3–2.7×, README:178/189 vs scaling.md:128 vs CHANGELOG) are consistent — not stale.
