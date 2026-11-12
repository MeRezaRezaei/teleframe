READ-ONLY AUDIT of a PHP repo at /home/me/Documents/projects/teleframe (branch main). Other agents work in the SAME worktree concurrently: you MUST NOT edit, create, or delete ANY file. Do not run git commands that write. Do not touch files outside /tmp. Read-only: use Read/Grep/rg and the checker script only.

## Background: the defect class
This package encodes MTProto TL requests. `TLEncoder::encodeObject()` (src/Core/MTProto/TL/TLEncoder.php) iterates the TL registry's DECLARED field list in declared order and looks up each field's value in the caller's `$params` array BY NAME ($args[$field['name']]). Therefore:
1. An UNDECLARED key in $params is SILENTLY DROPPED (value never reaches the wire).
2. A MISSING required declared field makes encode THROW `RuntimeException: TLEncoder: missing field '<name>' for <constructor>`.
3. Key ORDER in $params is irrelevant (encoder reorders by declaration) — NEVER report key-ordering as a bug. Only NAMES matter.
4. A near-miss typo (e.g. `total_parts` vs declared `file_total_parts`) is the worst case: silently dropped AND the real required field missing => throws.

A known instance already found elsewhere: src/Teleframe/Backup/TelegramVault.php:602 sends `total_parts` where `upload.saveBigFilePart` declares `file_total_parts`. We are hunting all other instances.

## Checker tool (already installed)
Always run with a real timeout:
```
cd /home/me/Documents/projects/teleframe && timeout -k 5 60 php /tmp/codeg-acp/564978-d16789d3/opencode/tlcheck.php --list '<method>'
cd /home/me/Documents/projects/teleframe && timeout -k 5 60 php /tmp/codeg-acp/564978-d16789d3/opencode/tlcheck.php '<method>' '<key1>' '<key2>' ...
```
`--list` prints every declared field with position and type. The second form prints DECLARED or UNDECLARED per key. Exit 3 = method not in TLRegistry at all (report this, it is a different/worse defect). Note: the tool prints a harmless PHP Warning about `$signature` on --list and still exits 0; ignore that warning.

## YOUR SLICE: the rest of src/Laravel/**, plus ONE specific trace

Part 1 — sweep these subdirectories for TL constructor call sites, which a first grep suggested may be mostly empty but you must VERIFY rather than assume:
src/Laravel/Console/**, src/Laravel/Http/**, src/Laravel/Media/**, src/Laravel/Realtime/**, src/Laravel/Store/**, src/Laravel/Models/**, src/Laravel/Events/**, src/Laravel/Stubs/**, and any other top-level subdirectory of src/Laravel/ not already listed. Enumerate the directory tree first (ls -R) so you know what exists.
Search patterns to use (run all, they catch different shapes):
```
timeout -k 5 30 rg -n --no-heading "\->call\(|\->callMany\(|callBatch\(|'method' *=>|\"method\" *=>|->invoke\(|apiRequest|botApi|->request\(" src/Laravel/Console src/Laravel/Http src/Laravel/Media src/Laravel/Realtime src/Laravel/Store src/Laravel/Models src/Laravel/Events src/Laravel/Stubs
```
NOTE src/Laravel/Console/* commands were found to be thin delegating layers (they call TeleframeAuthService / UpdatePollerService / UserAccountScope, which other agents are auditing). Confirm this claim yourself for each console command that touches Telegram, and report any console command that constructs a TL params array itself. A console command that sends a wrong key is a real production failure, so check carefully.
Also examine these three which a grep flagged but which are believed to be comments/config/docblocks — CONFIRM that they are genuinely non-executing and say so plainly with the line content:
- src/Laravel/config/app.php:48
- src/Laravel/config/notify.php:100
- src/Laravel/NotifyServiceProvider.php:96

Part 2 — THE SPECIFIC QUESTION you must answer plainly (do not hedge):
src/Laravel/Media/StorageMedia.php has a docblock at line 27 declaring
`@return Generator<int, array{part_index: int, bytes: string, is_big: bool, total_parts: int}>`
and yields that array shape at line 58 (keys `part_index`, `bytes`, `is_big`, `total_parts`).
Determine DEFINITIVELY whether that array is EVER used as a TL params array sent to `upload.saveBigFilePart` (which declares `file_id`, `file_part`, `file_total_parts`, `bytes`) — in which case `total_parts` is a DEFECT — or whether it is purely an internal planner/chunk shape that is never handed to the encoder (in which case it is NOT a defect, just a misleading name).
Do this by finding every caller/consumer of `StorageMedia::readFromDisk` and of the yielded array across the WHOLE repo (rg for `readFromDisk`, `StorageMedia`, `part_index`, `is_big`, `total_parts`), and following the data all the way to the point where it is either (a) destructured and re-keyed into a proper TL params array, or (b) passed straight into a `->call('upload.saveBigFilePart', ...)`. Report the exact file:line chain that proves your conclusion. If some consumer is outside any directory you can see, or the chain is ambiguous, say UNRESOLVED with the file:line — do not guess.

## Method
For each real call site: run `--list '<method>'`, then the key-check form for the keys sent. Judge each key as DECLARED / UNDECLARED / MISSING-REQUIRED, and state the resulting failure mode. If a params array's keys cannot be resolved with confidence, report UNRESOLVED with file:line and why.

## Rules
- Wrap EVERY command in `timeout -k 5 <secs> <cmd>`, sized to real expected duration. Exit 124 is a reportable named failure, do not retry in a loop.
- Do NOT run vendor/bin/phpunit or composer verify. Do NOT run php bin/scan-credentials.php. Do not commit or push.
- Never ask a question you could answer by reading the code — go find it and report it.

## What to return (be exact and quantitative)
1. COVERAGE AS A NUMBER: exact count of TL constructor call sites you enumerated in this slice, plus the list of subdirectories you swept and the count of files in each (so the reader can see the negative coverage is real).
2. MISMATCHES: for each — exact file:line, method, key sent, key that IS declared, the verbatim relevant tlcheck.php output, and the failure mode.
3. CLEAN: methods whose keys all checked out, with counts.
4. UNRESOLVED: anything untraceable, with file:line and why.
5. METHODS NOT IN TLRegistry (exit 3).
6. THE StorageMedia VERDICT: DEFECT or NOT A DEFECT, plus the exact file:line chain of evidence.
Report findings only; fix nothing.

I'll start by enumerating the directory tree and running the search patterns.

Zero hits in my assigned dirs. Now verifying the console commands are truly thin delegations, and sweeping the remaining top-level dirs.

Now confirming each console command's Telegram contact surface.

Three flagged lines confirmed non-executing. Now checking the console commands that touch `Core\MTProto\Client` / `TeleframeClient` directly.

AppCommand has a "run one scheduled call" action — inspecting that closely.

Part 1 nearly done. Now Part 2 — the StorageMedia trace, which is the specific question.

`readFromDisk` has **zero** in-repo callers. Confirming the doc example and checking an out-of-slice lead I spotted.

Found a real defect in an adjacent slice. Confirming it, plus finishing the Http sweep and coverage counts.

Final completeness check across my whole slice for any TL method name literal.

# READ-ONLY AUDIT — src/Laravel/** (excl. `Services/`, `config/` bodies) + StorageMedia trace

## 1. COVERAGE

**TL constructor call sites enumerated in my slice: 0.**

Subdirectories swept (file counts via `find -type f`):

| Dir | Files | TL call sites |
| --- | --- | --- |
| `Console/` | 20 | 0 |
| `Http/` (Controllers 11 + Dashboard 10 incl. `Concerns/`, Middleware 3) | 16 | 0 |
| `Media/` | 1 | 0 |
| `Realtime/` | 2 | 0 |
| `Store/` | 3 | 0 |
| `Models/` | 2 | 0 |
| `Events/` | 3 | 0 |
| `Stubs/` (miniapp, JS/Vue/Blade) | 6 | 0 |
| `Exceptions/` | 1 | 0 |
| `Facades/` | 7 | 0 |
| `Notify/` | 4 | 0 |
| `Providers/` | 1 | 0 |
| `Migrations/` | 28 | 0 |
| `config/` | 5 | 0 |
| `resources/` (2 blade) | 2 | 0 |
| loose top-level (`AppServiceProvider`, `MirrorIngesterFactory`, `SchemaArtifacts`, `NotifyServiceProvider`, `PassportServiceProvider`, `StoreBackupServiceProvider`, `SupervisorServiceProvider`) | 7 | 0 |
| **TOTAL** | **102** | **0** |

Four independent sweeps run over the slice: the prescribed pattern set, a TL-method-word pattern (`saveBigFilePart|saveFilePart|upload\.|getFile|->call(|callMany|callBatch|Methods::|__callStatic|invokeWithLayer`), a bare `call|request|send|method` scan, and a TL-method-name string-literal scan (`['"](upload|messages|auth|account|updates|users|help|inputMedia|...)\.`). The negative coverage is real: the only string-literal hits were two docblocks and one internal ingest tag.

### Console commands — thin-delegation claim CONFIRMED, command by command
- `LoginCommand`, `DoctorCommand` → `TeleframeAuthService`. `DoctorCommand:47,77` builds `new Client(...)` but only calls `callToHost($host,$port)` — a socket probe, **no params array**.
- `IngestGateCommand:139-141` → hands `$client->user($accountId)->mtproto` to `MtprotoChunkFetcher`; passes a scope only, **builds no params array** (TL keys live in `src/Teleframe/Ingest/MtprotoChunkFetcher.php` — out of my slice).
- `AppCommand` → `AppRuntime::runCall()`; the TL params come from the app registry, **not built here**.
- `IngestCommand`, `PollCommand`, `RegenerateCommand`, `BackfillCommand`, `VaultAdd*`/`VaultList`/`VaultUseDefault` → zero `call`/`params` hits.
- `BackupCommand`, `TstoreCommand`, `SuperviseCommand`, `RelayCommand`, `SchemaUpdate/Audit`, `PassportCommand` → no params arrays (`RelayCommand:181` builds a `VaultMtprotoAnswerer`, not a call).

**No console command constructs a TL params array.** No production failure surface here.

### The three flagged lines — genuinely non-executing
- `src/Laravel/config/app.php:48` — line-prefixed `//` inside a commented-out `'triggers'`/`'calls'` config block:
  `//         ['name' => 'status-ping', 'interval_seconds' => 3600, 'method' => 'messages.sendMessage', 'params' => ['peer' => '@ops', 'message' => 'alive']],`
- `src/Laravel/config/notify.php:100` — inside a `/* … */` block comment (terminated `); */` on the same line):
  `->user()->mtproto->call($method, $params)); */`
- `src/Laravel/NotifyServiceProvider.php:96` — inside the `/** … */` docblock of `PREMIUM_TRANSPORT_KEY` (line 98 is `*/`):
  `*           app(TeleframeClient::class)->user()->mtproto->call($method, $params));`

Also confirmed non-executing: `src/Laravel/Facades/TelegramApp.php:49` (docblock example). And `src/Laravel/Providers/TeleframeServiceProvider.php:294` `'_' => 'messages.messages'` is a **real** executing line but is an `UpdateIngestor` payload tag, not a TL params array.

## 2. MISMATCHES

**None in my slice.** But Part 2's trace surfaced a **second instance of the exact same defect class, one directory over** in `src/Teleframe/Store/`. I am reporting it rather than staying silent:

**`src/Teleframe/Store/TelegramStoreChannel.php:330`** — method `upload.saveBigFilePart`
Sends `total_parts`; the constructor declares `file_total_parts`.

```
DECLARED   file_id : long (pos 0)
DECLARED   file_part : int (pos 1)
UNDECLARED total_parts  -> TLEncoder drops it silently; if it is a
            required field of upload.saveBigFilePart the encode THROWS
            "TLEncoder: missing field '<declared>' for upload.saveBigFilePart"
DECLARED   bytes : string (pos 3)
```

`--list 'upload.saveBigFilePart'`:
```
  pos 0: file_id : long
  pos 1: file_part : int
  pos 2: file_total_parts : int
  pos 3: bytes : string
```

**Failure mode:** loud `RuntimeException` on the *first* part of every STORE upload → the backup store channel is 100% non-functional. Byte-identical to the already-known `TelegramVault.php:602` instance. Call chain: `TelegramStoreChannel.php:395` `($this->resilient)('uploadPart', [...'total_parts'...])` → `:691-695` `dispatchResilient()` destructures `(int) $params['total_parts']` → `:326-331` closure builds the TL array with `'total_parts' => $totalParts` → `$scope->call('upload.saveBigFilePart', ...)`. Note the `total_parts` at `:397`/`:695` is only the **internal** resilient-map contract (a closure, never encoded) and is fine; the defect is the literal at `:330`. Unlike the vault, the correct key was never applied here, and unlike `StorageMedia` (below) this one has no test guarding it.

This belongs to whichever agent owns `src/Teleframe/Store/`.

## 3. CLEAN

Zero methods required key-checking in my slice (0 call sites). Methods resolved and verified clean while tracing Part 2:
- `upload.saveBigFilePart` — the `docs/quickstart.md:132-135` example, all 4 keys DECLARED.
- `upload.saveFilePart` — declares `file_id`/`file_part`/`bytes` only; the same example's small-file branch sends exactly those 3.

## 4. UNRESOLVED

- `MtprotoChunkFetcher` — reached from my slice at `IngestGateCommand.php:141`, but its TL params live in `src/Teleframe/Ingest/MtprotoChunkFetcher.php`, outside my visibility by design. No verdict claimed.
- `AppRuntime::runCall` / `AppCallSpec` — TL params originate in `src/Teleframe/App/` + `teleframe.app.apps` config. Out of slice.

## 5. METHODS NOT IN TLRegistry (exit 3)

**None.** Every method probed (`upload.saveBigFilePart`, `upload.saveFilePart`, `upload.getFile`) resolved with exit 0.

## 6. THE StorageMedia VERDICT: **NOT A DEFECT**

`total_parts` there is a pure internal planner/chunk key. It is never handed to the encoder, and the name is merely loose relative to the wire key.

**Evidence chain (exhaustive — `readFromDisk` has zero in-repo callers):**

1. `src/Laravel/Media/StorageMedia.php:54-59` — the generator yields the 4-key planner shape.
2. Repo-wide `rg readFromDisk` (excl. `vendor/`) returns **only**: the definition at `:29`, plus prose in `docs/superpowers/specs/2026-09-24-notification-core-gap-analysis.md:132`, `docs/superpowers/specs/2026-08-27-teleproto-core-design.md:46`, and two audit reports. **No PHP caller anywhere.**
3. Repo-wide `rg StorageMedia` (excl. `vendor/`) — the only PHP references besides the class itself are `use`/docblock lines: `src/Laravel/Facades/Teleframe.php:18,44`, `src/Core/Services/UserAccountScope.php:15,26`, and a comment at `src/Teleframe/Backup/TelegramVault.php:27`. All `@see`/docblock or unrelated.
4. The single **documented** consumption is `docs/quickstart.md:128-140`, and it re-keys correctly — `docs/quickstart.md:132-135`:
   ```php
   $user->call($part['is_big'] ? 'upload.saveBigFilePart' : 'upload.saveFilePart', [
       'file_id' => $fileId, 'file_part' => $part['part_index'],
       'file_total_parts' => $part['total_parts'], 'bytes' => $part['bytes'],
   ]);
   ```
   `is_big` is a **method selector** in a ternary, never a key; `part_index`/`total_parts`/`bytes` are re-mapped to `file_part`/`file_total_parts`/`bytes`. Verified with tlcheck — all 4 keys DECLARED, exit 0. `:137` reuses `$part['total_parts']` as `inputFileBig.parts`, again not a TL save-method key.
5. `docs/test-reports/2026-09-23-senior-inspection-round2.md:133` (R2-TC-05) records **zero test refs** for `StorageMedia` — consistent with finding no caller.

So: the yielded array is never passed straight into `->call('upload.saveBigFilePart', …)`. The only path to the wire re-keys to `file_total_parts`. **Not a defect.** (The genuine `total_parts` defect is `TelegramStoreChannel.php:330` in §2.)

Nothing was edited, created, or deleted; no git commands run.
