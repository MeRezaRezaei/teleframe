You are a next-goal extractor for the Teleframe repository at /home/codeh/Documents/projects/teleframe (PHP package, Laravel + raw MTProto).

READ-ONLY: do not modify, create, or delete any file inside the repo. You may write ONE report to /tmp/goal-extract-product.md.

CONTEXT (reality as of 2026-10-23 03:25 UTC):
- HEAD is dfd7d35e. The schema/mutation-gate mission just finished: schema-core 86.48%, schema-mirror 94.31%, schema-ingest 81.3% Covered MSI, skip 0.
- Push to GitLab currently returns HTTP 502 (upstream outage); work is committed locally only.
- Doctrine: AGENTS.md. Verbatim archive: .brain/verbatim.md (622 blocks, ~9.9 MB, last entry 2026-10-21/22). Goals index: .brain/verbatim-goals.md. Coverage ledger: .brain/verbatim-coverage.md.

YOUR JOB: read the FULL raw verbatim archive .brain/verbatim.md end to end (in chunks; do not rely on summaries) plus the goals index, then find UNIMPLEMENTED or PARTIALLY IMPLEMENTED PRODUCT/PROTOCOL goals in the operator's own words — MTProto wire behaviour, schema pipeline, handler substrate, ingest/bus/daemon/control, relay/presence, vault/backup, dashboard, mini-app, proxy support. Verify each against the actual code (src/, tests/, docs/) — what EXISTS vs what the verbatim ASSUMES. Latest verbatim blocks matter most, but older unimplemented details count too.

Return:
1. Up to 5 candidate next goals, ranked by blast radius x likelihood x cheapness.
2. For each: the exact verbatim quote (file + line range), project evidence (file:line or commit) that it is unsatisfied, and the concrete first step.
3. If genuinely exhausted, say exactly "no other goal" and list what you checked.
Write the full report to /tmp/goal-extract-product.md and also return the ranked list in your final message (max 60 lines).

1. S3 conditional put (TOCTOU) — data-loss: concurrent backup runs silently lose a generation; `S3GatewayContract` has no CAS primitive. First step: add conditional-put to contract + both impls, use in `S3DurableVault::putManifest()`.

2. S3 prefix-scoped listing — 55.6ms/call at 50k objects, widens race window; `list()` has no prefix param. First step: `list(?string $prefix=null)` + thread prefix at 4 call sites.

3. Media (photos/documents) not mirrored — `MirrorFactDecomposer:294` skips `tf_message_medias` (shared node); backfill has no media handling. First step: decide ownership, implement media download/persist, gate with `tf_message_medias` row test.

4. Store models wrong PK — `TfStore{Media,Bucket,Object}` use `account_id` as PK; survive only via raw `DB::table()`. First step: set real `$primaryKey`/`$incrementing`, add smoke test.

5. Proxy config inert — `teleframe.proxy.*` marked INERT; no consumer; `TELEFRAME_PROXY_TYPE` has no effect. First step: wire `TeleframeClient` factories to read config when no explicit proxy.

Owner-gated (not agent-actionable): SEC-3 revoke, /tg browser E2E, funded live account, V1.3 default dumper. Already implemented and excluded: proxy WEB, Passport docs, BotClient empty body, multipart attachments, FULLTEXT search, S3 sealing, EchoEliminator, ReplayDedup TTL, AppCallSpec, tf_messages_service, writeUpdate identity, assertEncodable, 38 catalog migrations, Passport claim gating.
