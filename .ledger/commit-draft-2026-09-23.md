# Commit draft — 2026-09-23 fix-wave completion

Worktree: `main` @ `5bc1ab3e` (base). READ-ONLY inventory — nothing staged or
committed by this task.

## Proposed subject

```
Add coverage for remaining inspection findings
```

## Proposed body

```
Tests added per finding (W-19..W-35, the six NOT-DONE entries):
- tests/Laravel/Console/ConsoleCommandsCoverageTest.php
- tests/Schema/Mirror/MirrorCoreCoverageTest.php
- tests/Ingest/IngestQueryCoverageTest.php
- tests/Teleframe/StoreVaultDaemonCoverageTest.php
- tests/Core/MTProto/TL/ParsedSignatureUserScopeTest.php
- tests/Core/Schema/TelegramMethodTest.php
Fix MirrorCatalog invariant (first base column must be identity scalar/peer,
never a 1:N child; wired into fromEntries)
Add W-05 tgweb test skip gate (build artifact not portable)
Update verbatim/docs index (gov + verbatim + fixwave smoke evidence)
```

## Status inventory (source of truth)

```
 M docs/verbatim-goals.md
 M docs/verbatim.md
 M src/Schema/Mirror/MirrorCatalog.php
 M tests/Laravel/Http/TelegramWebControllerTest.php
?? docs/evidence/2026-09-23-fixwave-smoke.md
?? tests/Core/MTProto/TL/ParsedSignatureUserScopeTest.php
?? tests/Core/Schema/TelegramMethodTest.php
?? tests/Ingest/IngestQueryCoverageTest.php
?? tests/Laravel/Console/ConsoleCommandsCoverageTest.php
?? tests/Schema/Mirror/MirrorCoreCoverageTest.php
?? tests/Teleframe/StoreVaultDaemonCoverageTest.php
```

### New (untracked) — 7 files

| File | Lines | Covers |
| --- | --- | --- |
| `tests/Core/MTProto/TL/ParsedSignatureUserScopeTest.php` | 100 | W-35 (UserScopeSchema parse) |
| `tests/Core/Schema/TelegramMethodTest.php` | 111 | W-19 |
| `tests/Ingest/IngestQueryCoverageTest.php` | 237 | W-21 |
| `tests/Laravel/Console/ConsoleCommandsCoverageTest.php` | 172 | W-19 |
| `tests/Schema/Mirror/MirrorCoreCoverageTest.php` | 205 | W-20 |
| `tests/Teleframe/StoreVaultDaemonCoverageTest.php` | 294 | W-22 |
| `docs/evidence/2026-09-23-fixwave-smoke.md` | 7 | standalone-smoke PASS 50/50 |

### Modified — 4 files

- `src/Schema/Mirror/MirrorCatalog.php` (+39/-15, the one expected src edit)
- `tests/Laravel/Http/TelegramWebControllerTest.php` (+9) — W-05 skip gate
- `docs/verbatim-goals.md` (+36) — Cycle 7 goal
- `docs/verbatim.md` (+18) — user request #3 posture

## MirrorCatalog change summary

`MirrorCatalog::assertInvariants()` was dead code — it was never called (only
defined), and its "first base column must be 'id' or 'peer'" rule was
violated by the shipped catalog itself (10 curated natural-key tables keyed
on `title`, `emoticon`, etc.). The fix rewrites the predicate to the real
invariant (first base column must be an identity scalar/peer column, never a
`1:N child` collection), wires it into `fromEntries()`, and moves the static
`load()` helper above `fromEntries()`; adds a docblock (Ruling B). Net: the
invariant now actually enforces the intended shape instead of linting names.

## Unexpected / flags

- All six expected test files present and on-finding (W-19..W-35; W-03 also
  referenced in comments; W-05 in the Http test skip gate). Nothing stray.
- `docs/evidence/2026-09-23-fixwave-smoke.md` is a 7th new file, not on the
  expected list — benign evidence ledger (smoke PASS 50/50) belonging to the
  wave; include with the docs update.
- Secrets scan: negative. No `.env`, API keys, or session-like strings in any
  diff. Matches flagged are test data (`auth.checkPassword`,
  `PASSWORD_HASH_INVALID`, comment "tokenize... session") and controlled
  `getenv`/`putenv('TELEFRAME_DEFAULT_ACCOUNT_ID=...')` bounds with restore
  in `finally` — no credential material.
- `git diff --stat` excludes untracked files (shows only the 4 modified;
  do not read it as the full wave).