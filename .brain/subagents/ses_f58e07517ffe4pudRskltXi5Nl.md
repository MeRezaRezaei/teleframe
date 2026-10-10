# Subagent report `ses_f58e07517ffe4pudRskltXi5Nl`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f5a472f66ffexZcMla3G7cJmC8`
- title: Re-baseline Bus/Console/Handler tests (@general subagent)
- started: 2026-09-15T22:10:57Z
- messages: 70
- tokens in/out/reasoning: 204887/95214/0

---

Done. SA-6 re-baseline complete and committed.

## Summary

**Commit:** `50432a03` on `wt/sa6-bus-console` (base `4ec39538`, working tree clean) — 6 files, +114/−71. Report at `/tmp/opencode/briefs/sa6-bus-console-report.md`.

**Results:**
- 3 targets: `OK (19 tests, 63 assertions)` — was 1 error / 5 failures
- Regression `tests/Bus tests/Handler tests/Console`: 179 tests, 426 assertions, **0 errors / 0 failures** (was 1E / 5F)
- PHPStan level 5: **No errors**

**Re-bases (legacy → curated):**
- Facade test: storeable `message` → `TfMessage` from `tf_messages`, non-storeable `user` → `null`
- Bus end-to-end: default path now lands a curated `message` row instead of asserting a P2 `user` row
- Persistent-failure: "deep unknown ctor" (no longer throws) → missing-`_` payload (`InvalidArgumentException`); healthy `user` tail asserted `null`-acked
- Transient + on-stored: storeable payloads; hooks retyped `TlAnchorModel` → `Model`
- Backfill: `where('message_id', 30)` → `where('id', 30)`

**Minimal src fixes (genuine contract bugs the reds proved):**
- `Teleframe::ingest()/ingestResponse()` → `?Model` (was non-nullable `TlAnchorModel` — TypeError on null)
- `Teleclient::ingest()/ingestResponse()` → `?Model` (same bug; root cause of Bus default-path wedging)
- `IngestConsumer::onStored` now fires only for a stored root (`$root !== null`), matching the `UpdateStored` gate

**Depth issues:** `Teleclient`/`Teleframe` ingest-facing typedefs are no longer byte-stable — intentional, the old type is unfulfillable by the curated ingestor. An on-save Pint strips not-yet-referenced imports and normalizes style; re-applied after bodies referenced them. Full `composer verify` remains gated on SA-4/SA-5 states (untouched here).
