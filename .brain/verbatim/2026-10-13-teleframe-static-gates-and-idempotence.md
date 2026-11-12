GATE lane, teleframe repo at /home/me/Documents/projects/teleframe (PHP 8.3, deps installed).

Goal: run the repo's static gates and report pass/fail. READ-ONLY — do not edit, do not commit.

Run these IN SEQUENCE with real timeouts, quoting each command's exit code and its final 5 lines:
1. timeout -k 5 300 php bin/scan-credentials.php   (exit 0 = clean)
2. timeout -k 5 300 php bin/standalone-smoke.php  (exit 0 = every module plain-PHP-constructible)
3. timeout -k 5 900 vendor/bin/phpstan analyse --level=5 --no-progress
4. Zero-regex check, which is a hard repo rule: src/Teleframe/** and src/Core/** must contain no preg_* calls. Run:
   timeout -k 5 60 grep -rn 'preg_' /home/me/Documents/projects/teleframe/src/Teleframe /home/me/Documents/projects/teleframe/src/Core --include='*.php' | head -40
   Report the hit count (0 = pass). Note: src/Laravel/*, src/Schema/*, src/Bot/* are allow-listed and must be EXCLUDED from the verdict.
5. Regeneration idempotence (the committed-tree form):
   timeout -k 5 300 php bin/regenerate --out=/tmp/regen-a && diff -r /tmp/regen-a/src/Schema/Generated /home/me/Documents/projects/teleframe/src/Schema/Generated | head -30
   Non-empty diff = drift = FAIL.

Do NOT run the full phpunit suite — another lane owns that. Do not ask questions.

Return: one block per command: command, exit code, last 5 lines. Then one final line: GATES GREEN or GATES RED (naming which failed). Nothing else.

I'll run these gates in sequence.

**1. `timeout -k 5 300 php bin/scan-credentials.php`** — EXIT `0` (PASS)
```
credential-guard: PASS with 3 receipted exposure(s) still reachable — purge them (SEC-3), then delete their line from .credential-guard-baseline
credential-guard: clean (5648 files scanned (git working tree (tracked + untracked)), min run 200, fragment on, history scanned (every commit reachable from all; 897 of 897 commits present, object set COMPLETE — not shallow, no object absent)
credential-guard: coverage: .gitignore paths not walked · binary scanned (5 file(s), 0 truncated at the prefix) · per-file cap 8388608 B · history depth all reachable from all
```
(2 ACCEPTED baseline lines above it.)

**2. `timeout -k 5 300 php bin/standalone-smoke.php`** — EXIT `0` (PASS)
```
  ✓ Facade send writes the elimination registry; echo consumed by dispatcher
  ✓ WebSocketFrameCodec decodes a built binary frame
  ✓ WebSocketRelayServer constructs without dialing (injected resolver)
  ✓ RelayTerminal dispatches outbound + produces the inbound reply (fake scope)
  ✓ RelayFrameDialBridge constructs + seats a pump without dialing
```

**3. `timeout -k 5 900 vendor/bin/phpstan analyse --level=5 --no-progress`** — EXIT `1` (**FAIL**)
```
         but returns array{rows: int<0, max>, inserted: int, clues: list<string>,
         fkClues: list<string>, unmappedClues: list<string>, valueClues: list<
         string>, emit_scheduled: bool}.
         🪪  return.type 💡  Array does not have offset 'emit'.

 [ERROR] Found 1 error
```
`src/Teleframe/Ingest/MirrorUpdateIngester.php:101` — declared return shape requires an `emit` key the returned array lacks.

**4. Zero-regex check** — `grep -rn 'preg_' src/Teleframe src/Core --include='*.php'` (allow-listed `src/Laravel`, `src/Schema`, `src/Bot` excluded) — **3 hits, 0 executable `preg_*` calls → PASS**
```
src/Teleframe/Ingest/MessageSearchIndexer.php:92: * needs either a preg_split (banned here) or a hand-rolled UTF-8 scanner; the
src/Teleframe/Store/Backup/PeerTarget.php:32: * regex (Store\Backup is phpstan-guarded; preg_* is banned here).
src/Teleframe/Warm/WarmLedger.php:171:        // Strictly zero-regex: phpstan bans preg_* outside src/Laravel. A git
```
All three are the string `preg_` inside comments/docblocks, not calls.

**5. Regeneration idempotence** — `php bin/regenerate --out=/tmp/regen-a && diff -r /tmp/regen-a/src/Schema/Generated src/Schema/Generated` — EXIT `0`, diff **empty** (PASS)
```
regenerated: 3 files, 664 types, 1685 constructors, 799 methods, 0 tables, 0 deferred FKs (manifest hash 58d760b1ef4c)
EXIT=0
```

GATES RED — phpstan (gate 3) failed: 1 error, `return.type` in `src/Teleframe/Ingest/MirrorUpdateIngester.php:101`.
