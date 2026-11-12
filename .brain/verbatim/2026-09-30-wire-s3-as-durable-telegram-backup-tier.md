You are an L1 goal-agent. You own ONE goal end to end: make the S3 gateway the operator actually asked for — configurable, and reachable as the BACKUP storage tier, not only the tstore hot cache. Repo root: /home/me/Documents/projects/teleframe (PHP, Telegram MTProto + Laravel package). You cannot see any other conversation; everything you need is below.

CHILD LEVEL: L1. You own this goal and nothing else. Do NOT widen into adjacent findings, do NOT re-plan the goal. You MAY spawn AT MOST TWO narrow subagents (e.g. one on the config/endpoint half, one on the durable-tier half) — keep nesting shallow; a depth-4 chain got killed in a prior session of this project.

THE GOAL (docs/verbatim-goals.md, "Cycle 38 — Goal D"). This is V1.2 of the operator's first-release requirements and the s3 clause is its one failing row.
Verbatim slice, docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:38-47: "converts telegram into a permanent backup storage with ftp or rsync or s3 api THE S3 IS GOOD and it should treat telegram as a backup storage". Anchor: docs/verbatim/2026-09-27-notes.md:628 — "we must get ready for first version usage".

THE DEFECT (measured by an extraction agent):
1. `S3GatewayContract` is consumed by EXACTLY ONE class in the entire package: `MinioHotCache` — bound at `src/Laravel/Providers/TeleframeServiceProvider.php:667-668`, used at `src/Laravel/Store/MinioHotCache.php:32`. It is the tstore HOT CACHE. The backup / durable storage path never reaches it. So the operator's "treat telegram as a backup storage … the s3 is good" is not what ships.
2. The binding hardcodes the endpoint with NO env override, at `src/Laravel/Providers/TeleframeServiceProvider.php:676-684`: `'endpoint' => 'http://127.0.0.1:9010'`, `'bucket' => 'teleframe-tstore'`. Only `key` and `secret` are env-driven. A host that reads "the s3 is good", points at real S3, and calls the gateway gets a client that dials LOCALHOST MinIO and fails at first use. A custom S3 endpoint is unreachable by configuration.
3. The 4-GiB chunking half of the same requirement already PASSES — `src/Teleframe/Store/ChunkPlanner.php:53-55` gives FREE_CAP=2097152000 and PREMIUM_CAP=4194304000, correctly never 4 GiB. Do not touch it.

FILES YOU OWN: src/Laravel/Providers/TeleframeServiceProvider.php (ONLY the S3 binding region around lines 660-690), src/Laravel/Store/, src/Teleframe/Store/, src/Laravel/config/teleframe.php, and tests under tests/Store/ or tests/Laravel/Store/.

IMPORTANT — SHARED-FILE DISCIPLINE: another agent has recently been editing `src/Laravel/Providers/TeleframeServiceProvider.php` in the INGEST binding region (around lines 121, 159, 324-342), and `src/Teleframe/Ingest/UpdateIngestor.php` is also dirty in the tree from that work. Read the current state of the provider before you edit, confine your edits to the S3/tstore region, and DO NOT reformat, reorder or "tidy" anything outside it. Do not touch src/Teleframe/Ingest/ or tests/Ingest/ at all. Do not run git add -A.

THE FIX, in two halves of very different sizes — do BOTH, and be explicit in your report about which half you fully closed and which you only partly closed:
HALF 1 (config-only, cheap, fully closable now): read `endpoint`, `region` and `bucket` from `teleframe.tstore.s3.*` with today's hardcoded values as DEFAULTS, so no existing host changes behaviour, and add the keys to the package's config file following the existing `TELEFRAME_*` env convention used elsewhere in that config.
HALF 2 (the real work): make the S3 gateway reachable as a durable/remote BACKUP tier, not only as the hot cache. Investigate the existing tier abstraction (look for `RemoteTierContract` / the tier classes under src/Teleframe/Store/ and how the backup path in src/Teleframe/Backup/ picks a tier) and wire the gateway in as a durable tier. If Half 2 turns out to be genuinely larger than one goal, implement it as far as it can honestly go, leave the tree coherent and green, and write the exact remaining step into a docblock so the next cycle inherits it. A half-done Half 2 with an honest written limit is acceptable; a faked one is not.

THE FALSIFIABLE GATE (this is what "done" means):
- A test that binds a host with `TELEFRAME_TSTORE_S3_ENDPOINT` (or whatever env key you adopt) set to a NON-DEFAULT value and asserts the resolved `S3GatewayContract` carries it. This is RED today because the value is a literal. Prove it red before and green after.
- For Half 2: an acceptance test that writes a backup chunk and reads it back out through the S3 gateway. It cannot pass while the only consumer is `MinioHotCache`. If you close Half 2, this must go green; if you do not, say so plainly rather than weakening the test.
Use the repo's existing test idioms (read tests/Store/ and the Laravel Store tests first). Never require real AWS credentials or a real MinIO process in the test — a fake/in-memory S3 double consistent with the existing test doubles in this repo is required.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` sized to the real duration (grep 30, php 60, one phpunit file 180, a directory suite 300). Exit 124 is a NAMED failure you report, never a silent retry loop.
- DO NOT run `composer verify`, the full phpunit suite, or any long gate — that belongs to GitLab CI. Bounded targeted runs only, plus tests/Store/ and tests/Laravel/Store/ as a regression check.
- Zero regex in src/ outside src/Laravel, src/Schema, src/Bot. src/Teleframe and src/Core are STRICTLY zero-regex.
- DO NOT commit, do not push, do not run git add -A, do not run git checkout/stash/clean. Stage nothing.
- Never touch .env or a real Telegram session string; never require real cloud credentials.
- Never ask a question. Find and print the answer. Scratch files only under /tmp.

DELIVERABLE, reported back in full: (a) which halves you closed and which you did not, with the remaining step written down, (b) the changed files with line references and a summary of each change, (c) the new test(s) and the actual red-then-green outputs, (d) the exact commands and exit codes, (e) every honest limit.

I'll start by reading the current state of the relevant files.

Output was large. Let me read the key files individually.

Now let me understand the backup path and how a tier is selected, so Half 2 wires into something real rather than inventing a parallel concept.

The S3 gateway lives in `src/Laravel` (engine can't depend on Laravel). Let me check for an existing engine-level object-storage seam before inventing one, and check `src/Teleframe/Backup/`.

Let me examine the backup vault seam and the BackupRunner to understand the tier abstraction the backup path uses.

This is the key insight. There are two backup paths. Let me confirm the vault seam — `VaultInterface` is explicitly transport-agnostic ("message ids are opaque strings"), making it the natural place to add an S3 durable tier. Let me read `TelegramVault`, `InMemoryVault`, and how the provider binds the vault.

This is the clean seam: `VaultInterface` is explicitly "transport-agnostic" (opaque string ids), with `TelegramVault` and `InMemoryVault` as impls. An S3 durable vault is the natural Half 2. Let me read `InMemoryVault`, and how the provider/console picks a vault.

There's already a driver-aware vault factory. Let me read that binding region — this is where Half 2 lands.

Now let me check the Pruner/Restorer duck-typing and `assertVaultPersists` before designing the S3 vault.

Clear plan. `MinioHotCache` (Laravel) already implements the engine's `HotCacheContract` — so `S3Vault` in `src/Laravel/Store` implementing the engine's `VaultInterface` is the exact same layering. Let me check the backup config section and existing tests.

There's a `ConfigKeyRegistry` test that may enforce dead-config detection. Let me check it and the backup driver test idiom.

There's a strict config-key registry with counts. Let me read the relevant portions to see how adding keys is governed.

I have everything I need. Let me verify the baseline is green, then write the failing test first (red), then implement.

Baseline green (72 tests). Now let me write the RED test — both the config-wiring assertion and the durable-tier round trip — before implementing.

Now writing the RED test. Two halves: config-driven endpoint (wiring), and the durable backup tier round trip through the gateway.

Now prove RED before implementing.

RED confirmed on all 8 — including `unknown backup driver "s3"` proving Half 2 is genuinely unreachable today. Now implementing. First the config keys:

Now the provider: the S3 binding reads config, and the vault factory gains the `s3` driver.
