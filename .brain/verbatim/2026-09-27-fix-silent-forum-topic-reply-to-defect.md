Autonomous slice in the PHP repo /home/me/Documents/projects/teleframe (branch `main`; other agents work in the SAME worktree concurrently). Read AGENTS.md first and obey it: zero `preg_*` in `src/`, never hand-edit GENERATED artifacts, modules stay plain-PHP constructible, one test class per file.

## GATE DISCIPLINE — the user's standing rule, do not break it
**The long test runs go to GitLab CI. NEVER run the full `vendor/bin/phpunit` or `composer verify` locally.** Push with `git push gitlab main`; a red pipeline is a later-cycle to-do, not a stop. Locally: `php -l`, phpstan on your paths, SHORT focused suites. Do NOT commit. Do NOT push.

## YOUR SLICE: a SILENT wire defect — forum-topic notifications land in General
You own EXACTLY: `src/Teleframe/Notify/UserScopeTransport.php`, `src/Teleframe/Notify/NotifyCommand.php` (only if the topic mapping needs it), and test files under `tests/Notify/`.
DO NOT touch `src/Teleframe/Store/`, `src/Teleframe/Backup/`, `src/Laravel/NotifyServiceProvider.php` (another agent may be near it), `src/Schema/`, `src/Core/MTProto/TL/`, `docs/`, `CHANGELOG.md`, `docs/verbatim*`, `phpunit.xml.dist`, `bin/`.

## The defect — verified empirically by the sweep that found it, and it is the worst KIND
`src/Teleframe/Notify/UserScopeTransport.php:240` sends **`reply_to_msg_id`** on `messages.sendMessage`. The declared constructor wants **`reply_to : InputReplyTo`** at flags.0.

**The reason this one is worse than the others the same sweep found: it is SILENT.** The sweep proved it by execution, not by reading:
- it **encodes fine** — no exception;
- `flags = 0` — the flag bit is never set, because the encoder only sets a flag for a field it finds;
- `reply_to` is simply **absent from the wire**;
- **no exception, no log, no warning.**

So a notification aimed at forum topic 3 arrives in **General**, and every layer above reports success. This is the user's named feature: *"it can use different topics as different predefined log levels"*, and the notify module exists so that a failure reaches a human — a notification that quietly arrives in the wrong topic defeats the point of the topic registry the config builds.

**And three tests currently assert the wrong shape**, so they are green while the code is wrong. That is the part to be most careful about: fixing the code alone will turn them red, and the correct response is to fix what they assert to the REAL declared shape — not to relax them.

## The goal
1. Read the declared constructor in `src/Schema/schema/sources/api.tl` (and `api_full.tl`) for `messages.sendMessage` and build the correct reply shape. `InputReplyTo` has variants — determine which one the code's intent needs, from the schema, and say why. Do not copy a shape from a neighbouring call site; the whole defect class in this cycle came from doing exactly that.
2. Fix the transport, and fix the three tests to assert the REAL shape, read from `TLRegistry` at runtime where that is what proves it.
3. **Prove the topic actually lands.** The test that matters is one that shows `flags` carries the bit and `reply_to` is present on the wire — because the bug was precisely that a green test proved nothing. A test that only asserts the params array the code built would have passed with the bug in place. **That is the falsification you must run: build the old wrong shape, and confirm the new test fails.**
4. **Sweep the rest of `UserScopeTransport` and `NotifyCommand`** for the same class — a field the code sends that the schema does not declare, or a flag never set. Report the count checked and every mismatch. The sweep that found this checked 86 constructors repo-wide; it reported adjacent unproven suspects at `src/Teleframe/Notify/PremiumProbe.php:88` and `src/Teleframe/Store/Backup/PeerMembership.php:105-108,156,180` — check the Notify one since it is adjacent to your slice, and REPORT the Store ones (not yours).
5. Do not weaken the topic registry, the level mapping, or any existing check to make something pass.

## Definition of done (run these, report the output)
1. `php -l` clean on everything you touch.
2. SHORT focused suites green: `vendor/bin/phpunit tests/Notify/` (allowed — not the full suite).
3. `vendor/bin/phpstan analyse --level=5 src/Teleframe/Notify/` → `[OK] No errors`.
4. `grep -rn 'preg_' src/Teleframe/Notify/` → no NEW hits.
5. `php bin/standalone-smoke.php` exits 0.
6. Falsify, and report the counts: rebuild the old `reply_to_msg_id` shape and confirm the new test fails; and remove the flag bit and confirm it fails.
7. `pint --test` clean on your files.

## Honest limits
No live Telegram run exists in this repo. What you can prove offline is the encoded bytes: that the flag is set and `reply_to` is present, read from the real registry through the real encoder. You cannot prove Telegram files the message into the topic — say so, and do not let a green suite imply the topic delivery has been demonstrated.

Report concisely: the declared shape and the spec line you verified it against, which `InputReplyTo` variant you chose and why, how the three tests changed, the falsification counts, the sweep coverage as a number, every mismatch (fixed or reported with file:line), gate output, and the limits.

I'll start by reading AGENTS.md and the slice files.

Both paths drop the topic. Now the fix:

Now fix the three tests to assert the real shape — read from `TLRegistry` at runtime and through the real encoder.

Four mechanical issues in my new test — the id is little-endian on the wire, and this encoder *derives* the flag bit rather than reading a forced word. Fixing the tests to be honest about both:

Now replace the two broken falsification tests with honest, executable ones:

Green. Now the real falsification — revert the fix and confirm the tests go red.

Now the sweep with hard numbers:

Done. Not committed, not pushed, per your rule.

## The declared shape

`src/Schema/schema/sources/api.tl:2495` (identical at `api_full.tl:2439`):

```
messages.sendMessage#fef48f62 flags:# … peer:InputPeer
  reply_to:flags.0?InputReplyTo message:string random_id:long …
```

There is **no** `reply_to_msg_id` field on this constructor. `reply_to_msg_id` is a field of `inputReplyToMessage#3bd4b7c2` (`api.tl:1734`), one level down.

**Variant chosen: `inputReplyToMessage`.** It is the only `InputReplyTo` variant whose *required* field is a bare message id, which is what a Bot-API `message_thread_id` is. The other three cannot be populated by a thread id at all: `inputReplyToMonoForum#69d66c45` needs `monoforum_peer_id:InputPeer`, `inputReplyToStory#5881323a` needs `peer`+`story_id` (a thread id is not a story id), `inputReplyToEphemeralMessage#4119b95e` is an ephemeral service id. For a forum supergroup the topic id **is** the id of the topic's root service message, so replying to that id is the topic. `top_msg_id` left unset — it names a comment *inside* a topic; the contract is "post in the topic".

## Fix
`UserScopeTransport::replyTo()` (src/Teleframe/Notify/UserScopeTransport.php:329) returns `['_'=>'inputReplyToMessage','reply_to_msg_id'=>$id]`; used by `sendMessage` (:244) **and** `sendDocument` (:331).

## Three tests, changed to the real shape
- `UserScopeSenderTest.php:91` — now `assertArrayNotHasKey('reply_to_msg_id')` + asserts `reply_to['_']==='inputReplyToMessage'`, `reply_to['reply_to_msg_id']===5`.
- `UserScopeSenderTest.php:281-282` — same, thread 4.
- `UserScopeTransportReachabilityTest.php:160-162` — same, thread 3.

Not relaxed — the declared shape is now asserted *more* strictly than before (absence is now itself an assertion).

## New file: `tests/Notify/UserScopeTopicWireTest.php` (9 tests)
Every assertion reads the **live registry** (`TLRegistry::signatureOf`) and the **real bytes** (`TLEncoder::encodeObject` → `TLDecoder::decodeObject`): `flags & 1 === 1`, `reply_to` present after decode, `inputReplyToMessage`'s little-endian constructor id literally in the buffer. Plus a generalised guard — *no field the transport sends may be undeclared by its constructor* — so the next undeclared key cannot land quietly.

## Falsification counts
| Break | Tests that go red |
|---|---|
| **A** — old `reply_to_msg_id` shape restored | **6** |
| **B** — reply object built but never put on the wire (flags.0 stays clear) | **6** |

Honest note on B: `TLEncoder::encodeObject` *derives* the bit from field presence (it seeds `$args['flags']` then ORs in every conditional field it finds), so a "field present, bit clear" encoding is **not reachable from the args array** — the only way the bit clears is the field being absent. My first draft asserted the encoder throws there; it does not, and asserting a false claim is the defect class I was sent to kill. The test now falsifies it the way it actually happens and says so.

## Sweep coverage
**12 shapes checked, 0 mismatched, 0 unset flags** (6 static branch shapes + 6 dynamic param combinations driven through the real transport: thread null/0/3 × entities on/off, plus both `sendDocument` shapes).

Mismatches found:
- **FIXED** `src/Teleframe/Notify/UserScopeTransport.php:240` — undeclared `reply_to_msg_id`; verified by execution: `flags=0x0`, `reply_to` absent, no exception, no log.
- **FIXED** `src/Teleframe/Notify/UserScopeTransport.php:280-285` — a **third kind** the sweep's definition would miss: `messages.sendMedia` declares the same `reply_to:flags.0?InputReplyTo`, and `message_thread_id` was set on the attachment path too (`NotificationSender.php:197-198`) and silently dropped. So the long half — the report — also landed in General. Found by reading, reported.
- **REPORTED, not mine, not fixed** `src/Teleframe/Notify/PremiumProbe.php:88` — sends `users.getFullUser ['id' => int]`; the constructor declares `id:InputUser`. Materially *different* class: **LOUD**, verified — `TLEncoder: cannot encode InputUser from scalar` (`RuntimeException`). It cannot silently misfile. Left alone: `PremiumProbe.php` is outside my owned files.
- **REPORTED, not mine** `src/Teleframe/Store/Backup/PeerMembership.php:105-108,156,180` — outside my slice, not inspected.

`NotifyCommand.php`: **0 wire call sites.** It holds no TL construction and no `->call()`; the topic reaches it only as `thread_id` through the facade → queue → sender. Nothing to fix there.

## Gate output
1. `php -l` clean on all 4 files.
2. `vendor/bin/phpunit tests/Notify/` → **OK (232 tests, 901 assertions)**.
3. `phpstan --level=5 src/Teleframe/Notify/` → **[OK] No errors**.
4. `grep -rn 'preg_' src/Teleframe/Notify/` → **0 hits** (no new ones).
5. `php bin/standalone-smoke.php` → **exit 0**.
6. Falsification: 6 + 6, table above.
7. `pint --test` on my 4 files → `{"tool":"pint","result":"passed"}`.

## Limits
No live Telegram run exists in this repo. What is proven offline is the **encoded bytes**: `flags.0` set and `reply_to` present in the declared shape, read from the real registry through the real encoder and read back through the real decoder. **Not proven: that Telegram files the message into the topic.** A green suite here does not demonstrate topic delivery — it demonstrates the request that asks for it is now well-formed. The variant choice rests on the schema plus the forum-root-message semantics, not on an observed delivery.
