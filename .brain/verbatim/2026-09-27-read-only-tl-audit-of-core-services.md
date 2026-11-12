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

## YOUR SLICE: src/Core/Services/** (the whole directory)
The hot file is src/Core/Services/UserAccountScope.php with ~29 call sites. Line numbers from an initial grep (verify them yourself, the file may have shifted):
85 messages.sendMessage (array_merge), 106 messages.sendMedia (array_merge), 129 messages.sendReaction (array_merge), 147 messages.updatePinnedMessage, 163 messages.unpinAllMessages, 180 messages.getHistory, 203 messages.search (array_merge), 227 messages.readHistory, 242 messages.getDialogs, 263 messages.getDialogs, 279 updates.getState, 296 users.getFullUser, 313 channels.getFullChannel, 328 channels.joinChannel, 343 channels.leaveChannel, 357 channels.createChannel, 383 channels.inviteToChannel, 402 channels.getParticipants, 419 contacts.getContacts, 432 contacts.importContacts, 449 contacts.deleteContacts, 461 contacts.search, 485 account.updateProfile ($params variable), 496 account.updateUsername, 506 account.checkUsername, 517 account.updateStatus, 527 account.getAuthorizations, 540 messages.forwardMessages, 557 messages.deleteMessages.
Also line 64: `$res = $this->mtproto->call($method, $params);` — the generic forwarder; note its $params comes from callers, so a public wrapper that builds params and forwards also counts.

Also audit any OTHER files in src/Core/Services/** for TL calls (list the directory first; do not assume UserAccountScope is the only one).

## Method
1. Read each call site in full context (not just the grep line) — the array literal may span many lines, and may be built via `array_merge([...], $extra)` or a `$params = [...]` variable or spread/`...$x`. For array_merge/spread you MUST trace the origin of EVERY key to a literal or a documented caller contract. If you cannot resolve a key's origin with confidence, report it as UNRESOLVED with file:line and your reason — do NOT guess.
2. For each call site: run `--list '<method>'` to see the full declared field set, then run the key-check form for the keys you send.
3. Judge each key as DECLARED / UNDECLARED / MISSING-REQUIRED, and state the resulting failure mode.
4. Note whether declared-but-optional fields the code omits matter (report only if a REQUIRED declared field is missing or an UNDECLARED key is sent).

## Rules
- Wrap EVERY command in `timeout -k 5 <secs> <cmd>`, sized to real expected duration. Exit 124 is a reportable named failure, do not retry in a loop.
- Do NOT run vendor/bin/phpunit or composer verify. Do NOT run php bin/scan-credentials.php. Do not commit or push.
- Never ask a question you could answer by reading the code — go find it and report it.

## What to return (be exact and quantitative)
1. COVERAGE AS A NUMBER: exact count of TL constructor call sites you enumerated in this slice, and how many distinct methods.
2. MISMATCHES: for each — exact file:line, method, key sent, key that IS declared, the verbatim relevant tlcheck.php output, and the failure mode (silently dropped / throws with exact message / harmless).
3. CLEAN: methods whose keys all checked out, with counts, so the sweep is not only negatives.
4. UNRESOLVED: anything untraceable, with file:line and why.
5. METHODS NOT IN TLRegistry (exit 3).
Report findings only; fix nothing.

I'll start by listing the directory and reading the hot file in full.

Only one file in the slice. Reading it in full.

29 call sites enumerated. Now running the checker across all methods.

All 28 methods resolve in the registry (no exit 3). Now key-by-key checks.

Zero mismatches on the literals. Now tracing the `array_merge(..., $options)` and the generic forwarder at line 64.

Tracing the `$options` origins from the 4 array_merge sites (callers are outside my slice but determine those keys).

One cross-slice finding surfaced. Verifying it.

## 1. COVERAGE

**Slice is a single file.** `src/Core/Services/**` contains exactly one file, no subdirectories:

- `src/Core/Services/UserAccountScope.php` (573 lines) — the **only** file in the slice. No other file in `src/Core/Services/` exists.

**29 TL constructor call sites, 28 distinct methods.** (Plus 1 generic forwarder at `UserAccountScope.php:64` which is not itself a constructor site.) All 29 go through the single private-ish forwarder `$this->call()` → `$this->mtproto->call($method, $params)`. `messages.getDialogs` is the only method used twice (lines 242 and 263).

**79 literal keys** checked, all DECLARED. 4 `array_merge(..., $options)` passthroughs tracked separately as UNRESOLVED.

## 2. MISMATCHES

**ZERO in-slice.** No UNDECLARED key, no MISSING-REQUIRED field, no exit-3 method, anywhere in `src/Core/Services/**`.

This slice is clean — it is *not* where the `total_parts` class of defect lives.

## 3. CLEAN (all 29 sites, verbatim-checked)

| Line | Method | Keys sent | Verdict |
|---|---|---|---|
| 85 | `messages.sendMessage` | `peer`,`message`,`random_id` | all DECLARED; all 3 required present |
| 106 | `messages.sendMedia` | `peer`,`media`,`message`,`random_id` | all DECLARED; all 4 required present |
| 129 | `messages.sendReaction` | `peer`,`msg_id`,`reaction` | all DECLARED; `reaction` is flags.0-conditional, always supplied |
| 147 | `messages.updatePinnedMessage` | `peer`,`id`,`silent`,`pm_oneside` | all DECLARED; required `peer`+`id` present |
| 163 | `messages.unpinAllMessages` | `peer` | DECLARED, required present |
| 180 | `messages.getHistory` | all 8 (`peer`…`hash`) | all DECLARED, all 8 required present |
| 203 | `messages.search` | 11 (`peer`,`q`,`filter`,`min_date`,`max_date`,`offset_id`,`add_offset`,`limit`,`max_id`,`min_id`,`hash`) | all DECLARED, all 11 required present |
| 227 | `messages.readHistory` | `peer`,`max_id` | DECLARED, both required |
| 242 | `messages.getDialogs` | `offset_date`,`offset_id`,`offset_peer`,`limit`,`hash` | all DECLAR
