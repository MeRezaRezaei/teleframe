Autonomous slice in the PHP repo /home/me/Documents/projects/teleframe (branch `main`; other agents work in the SAME worktree concurrently). Read AGENTS.md first and obey it: zero `preg_*` in `src/`, never hand-edit GENERATED artifacts, modules stay plain-PHP constructible, one test class per file.

## GATE DISCIPLINE — the user's standing rule, do not break it
**The long test runs go to GitLab CI. NEVER run the full `vendor/bin/phpunit` or `composer verify` locally.** Push with `git push gitlab main`; a red pipeline is a later-cycle to-do, not a stop. Locally: `php -l`, phpstan on your paths, SHORT focused suites. Do NOT commit. Do NOT push.

## YOUR SLICE: a real wire bug — the backup uploader sends a key the schema does not declare
You own EXACTLY: `src/Teleframe/Backup/`, `src/Teleframe/Vault/` (only if the fix reaches it), and test files under `tests/Backup/`, `tests/Vault/`.
DO NOT touch `src/Teleframe/Store/` (an agent is live in `Schedules/Worker/` there), `src/Teleframe/Notify/`, `src/Laravel/`, `src/Schema/Generated/`, `docs/`, `CHANGELOG.md`, `docs/verbatim*`, `phpunit.xml.dist`, `bin/`.

## The bug, as reported by the agent that shipped the sibling uploader
`TelegramVault::uploadBytes()` sends **`total_parts`** on `upload.saveBigFilePart`, but `src/Core/MTProto/TL/TLRegistry.php:135` declares the constructor argument as **`file_total_parts`** for that method (`upload.saveBigFilePart#de7b673d`). The sibling uploader written in the same cycle (`src/Teleframe/Notify/MtProtoDocumentUploader.php`) sends the **declared** key, and its author explicitly flagged the vault as looking wrong.

**Verify this yourself first — do not take it on faith, and do not "fix" it if the declaration is what is wrong.** Determine, from `src/Schema/schema/sources/*.tl` (the vendored upstream spec) and `TLRegistry`, which name is correct:
- If the upstream `.tl` really says `file_total_parts`, the VAULT is wrong and the fix is in `TelegramVault`.
- If the upstream spec says `total_parts` and `TLRegistry` mis-parsed it, the fix is in the registry — but that file is not yours, so report it precisely instead.
- If both exist across schema versions, say which one applies to the layer the client actually speaks (Layer 227 on the wire) and fix for that.

**Why this matters more than a typo:** a wrong constructor key against Telegram's schema is a rejected request, not a degraded one. `uploadBytes()` is the backup path — the user's *"if a database backup did not come it means something is breaking"* case. A backup that silently fails to upload is one of the failures this package is supposed to make loud.

## While you are in there — audit the WHOLE upload surface for the same class
This is the more valuable half of the slice. A constructor key that the code sends but the schema does not declare is exactly the class of defect the previous cycle found repeatedly (config keys read by nothing, prose claiming what the code does not do). So:
1. Enumerate every TL constructor the package CALLS — grep the request/param names it sends across `src/`.
2. For each, check the name against `TLRegistry`'s declaration for that method.
3. Report every mismatch with file:line, and fix the ones in your slice. **Do not edit `src/Schema/` or `src/Core/MTProto/TL/` — report those with exact file:line and the evidence, and they are the next goal.**
4. Say plainly how many you checked, so the sweep's coverage is a number and not a claim. A partial sweep that says "3 checked" is more useful than one that says "audited".

## Definition of done (run these, report the output)
1. `php -l` clean on everything you touch.
2. SHORT focused suites green: `vendor/bin/phpunit tests/Backup/ tests/Vault/` (allowed — not the full suite).
3. `vendor/bin/phpstan analyse --level=5 src/Teleframe/Backup/` → `[OK] No errors`.
4. `grep -rn 'preg_' src/Teleframe/Backup/` → no NEW hits.
5. `php bin/standalone-smoke.php` exits 0.
6. **The fix must be PROVEN, not asserted.** Add a test that builds the real `TLRegistry` declaration for `upload.saveBigFilePart` and asserts the key the uploader actually SENDS is a declared name, and that its value is in the declared order. A test that hardcodes the expected string on both sides proves nothing about the registry — it must read the registry. Then **falsify it**: send the old key and confirm the test fails.
7. If you find the registry is what is wrong, do NOT edit it. Report it and say what the fix would be, so the next cycle inherits a precise finding instead of a vague one.

## Honest limits
No live Telegram run exists in this repo. A wire-key mismatch is provable offline against the vendored schema — that is real evidence — but a successful upload is not provable here. Say so, and do not let a green suite imply the backup has been proven to reach Telegram.

Report concisely: which name is correct and from what evidence, the fix, the sweep's coverage as a number, every mismatch found (fixed or reported), the falsification result, gate output, and the limits.

I'll start by reading AGENTS.md and verifying the bug against the vendored schema.

Upstream `.tl` says `file_total_parts` — registry is correct, vault is wrong. Let me confirm in the vault.

Confirmed: vault is wrong (`:602`), and `src/Teleframe/Store/TelegramStoreChannel.php:330` has the same bug (not my slice — reporting). Let me read the vault code.

Now let me understand the call path and whether param order matters, before dispatching the sweep.

Critical finding — let me confirm the encoder's key handling, which determines the real failure mode.

Let me build a registry-lookup helper the sweep can use mechanically, then dispatch the sweep in parallel.

Now dispatching the full-surface sweep as parallel read-only subagents.

Sweep is running. Now my own slice — the fix. Let me inspect the test harness.

Now the fix. Let me check `PART_SIZE` first, then edit.

Now the fix:

Now the proof test. Let me check whether a decoder exists so I can assert wire position directly.

A decoder exists — that gives a true round-trip proof. Let me check its return shape.

Now the proof test — it reads the real registry, round-trips through the real encoder/decoder, and includes the falsification.

I used `preg_replace` in a test — let me replace it with string functions to match the repo's ethos, and fix the spec-parsing logic.

Now let me run the gates.

6 green. Now the critical step — **falsification**: revert the fix and confirm the test actually fails.

Falsification confirmed — and it reveals the real production failure: `TLEncoder: missing field 'file_total_parts'`, thrown at the first part of every >10 MB backup. Restoring the fix:

Fix restored. Now the remaining gates, and collecting the sweep.

All gates green. Now waiting on the two sweep agents.

Second sweep is in — thorough, and it independently confirmed the Store sibling. Waiting on the first.

It nested 5 subagents and is now verifying its own findings. Continuing to wait.

Both sweeps in. Let me independently verify the two most consequential new claims before I report them.

Both verified. Let me empirically confirm C's *silent* failure mode (no throw) — that's the dangerous part.

Confirmed: `flags = 0`, no `reply_to` on the wire, **no exception, no log**. Final gate sweep:

Both agents collected, all findings verified, all gates green. Not committed, not pushed.

## Which name is correct — evidence

**`file_total_parts` is correct. The vault was wrong.**

| Source | Says |
|---|---|
| `src/Schema/schema/sources/api.tl:2758` (vendored upstream) | `file_id:long file_part:int file_total_parts:int bytes:bytes = Bool` |
| `src/Schema/schema/sources/api_full.tl:2699` | same |
| `src/Core/MTProto/TL/TLRegistry.php:135` | `file_id:long file_part:int file_total_parts:int bytes:string` |
| `src/Schema/schema/methods-mtproto.json:33140` | `file_total_parts` |

No version skew — all four agree. **The registry is not wrong, so per your instruction I did not touch it.**

## The real failure mode — sharper than "silently fails"

`TLEncoder::encodeObject()` (src/Core/MTProto/TL/TLEncoder.php:48-51) iterates the **registry's** fields and looks each up **by name**. So `total_parts` is dropped *and* `file_total_parts` is then missing → it **throws at the first part**. Falsification output, real encoder, real registry:

```
RuntimeException: TLEncoder: missing field 'file_total_parts' for upload.saveBigFilePart
```

So the truth is: **every backup over 10 MB throws**; backups under 10 MB are fine (that branch never sets the key). Loud, but every big backup is dead.

Also established: **key order in `$params` is irrelevant** — the encoder re-serialises in declared order. Only names matter. (The sibling `MtProtoDocumentUploader` gets the name right; neither builds its array in declared order and neither needs to.)

## The fix

`src/Teleframe/Backup/TelegramVault.php:602-612` — `total_parts` → `file_total_parts`, with a comment recording the trap. The fix does **not** reach `src/Teleframe/Vault/` (that's the credential vault, unrelated to the part loop).

## Sweep coverage — as a number

**126 call-site touch points enumerated, 86 distinct MTProto constructors key-checked** against `TLRegistry` (two parallel read-only agents, one of which nested 5 subagents). The remaining ~40 hits are Bot-API names going over JSON/HTTPS that never reach the encoder — correctly absent from the registry.

## Mismatches found

**Fixed (mine):**
1. `src/Teleframe/Backup/TelegramVault.php:602` — `total_parts` → throws. **Fixed.**

**Reported, not fixed (not my slice):**
2. 🔴 `src/Teleframe/Store/TelegramStoreChannel.php:330` — `total_parts`, **identical defect**. Throws on *every* `putChunk`. `uploadPart` is the only `saveBigFilePart` route, so the store channel is fully non-functional. (`:398`/`:695` `total_parts` is a legitimate *internal* `ResilientCall` key — only `:330` leaks it onto the wire.)
3. 🔴 `src/Teleframe/Store/TelegramStoreChannel.php:451-455` — `inputMediaDocument` sends `document` + `force_file`, but declares require `id : InputDocument` (pos 2, non-flag). Both sent keys are undeclared → throws `missing field 'id'`. **Every "publish a file Telegram already holds" fails unconditionally.** Copy-paste of the uploaded-document shape. *New, worst severity.*
4. 🟠 `src/Teleframe/Notify/UserScopeTransport.php:240` — `reply_to_msg_id` on `messages.sendMessage`, which declares `reply_to : InputReplyTo` (flags.0). I proved this one **empirically**: encodes fine, `flags = 0`, `reply_to` absent from the wire, **no exception, no log**. Forum-topic notifications silently land in General. Three tests assert the wrong shape. *New, and the only truly silent one.*
5. 🟠 `src/Teleframe/Notify/PremiumProbe.php:88` — `users.getFullUser` `id` is declared `: InputUser` but a bare `int` is passed; no access_hash exists. Throws, but is caught at `:91` → degrades to `unknown()` forever, masked.
6. Adjacent type-level suspects, unproven: `src/Teleframe/Store/Backup/PeerMembership.php:105-108,156,180`.

Not defects, confirmed: `src/Laravel/Media/StorageMedia.php:27,58` `total_parts` is an internal planner key never handed to the encoder (though `readFromDisk()` has zero callers — dead API, a separate smell).

**Next-goal priority: 3 → 2 → 4 → 5.**

## Falsification

Reverted the fix, re-ran: **1 failure + 1 error** — `part 0: 'total_parts' is not a declared field` and the encoder's real throw. Restored, 6/6 green. The test reads `TLRegistry` at runtime and round-trips through real `TLEncoder`/`TLDecoder`; no literal-vs-literal assertion. It also pins the registry against the vendored `.tl` field names, so if the *registry* ever drifts, that test names the registry as the culprit.

## Gates

```
php -l                                  clean (both files)
phpunit tests/Backup/ tests/Vault/     OK — 160 tests, 1016 assertions, 1 skipped
phpstan --level=5 src/Teleframe/Backup/  [OK] No errors
grep -rn 'preg_' src/Teleframe/Backup/   no hits
php bin/standalone-smoke.php           exit 0
```

## Limits

No live Telegram run exists here. What is proven offline: the key is wrong against the vendored schema, and it throws in the real encoder. What is **not** proven: that a corrected backup reaches Telegram and lands. A green suite does not mean the backup path is proven end-to-end. Also unverified: findings 3-5 were verified by me at the schema level (I confirmed B and C directly, including C empirically), not by execution against a server.

One correction to the premise worth carrying: this defect class is **not** uniformly "a rejected request, not a degraded one." Item 4 is genuinely silent — encodes, sends, wrong destination, no signal. That is the more dangerous variant of the class.
