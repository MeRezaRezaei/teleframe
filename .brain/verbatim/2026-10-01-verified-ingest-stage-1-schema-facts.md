Child level L2. Repo /home/me/Documents/projects/teleframe. Create ONE file: docs/schema/ingest-stage-1-record.md

You MAY nest further subagents (child level L3) to verify facts in parallel, up to depth 5. Every child gets its own timeout-bounded commands. If you nest, you still own this one file and still verify the final result yourself.

Purpose: stage 1 of the owner's method is a map any agent can follow. A map nobody re-verifies decays silently, so this file records the measured facts that produced the map, each with its exact re-runnable command, so a future agent can detect drift.

Other lanes own docs/schema/mtproto-data-shape-map.md, docs/schema/capability-method-matrix.md, docs/schema/model-relation-gap.md and tests/Laravel/Backfill/HistoryIngestContractTest.php. You may READ them; edit ONLY your one file.

Re-derive EACH numbered fact yourself with the stated command, then record the ACTUAL output you observed — not the output quoted to you.

1. Constructor count carrying at least one reference, from api_full.tl. Recipe: split on ';' (never on '=' — a field may contain one); fields via regex ([a-z_0-9]+):(flags\d*\.\d+\?)?([A-Za-z_][A-Za-z_0-9<>.]*); keep constructors referencing an entity type. Result so far: 201.
   Verify message#7600b9d3 exists at src/Schema/schema/sources/api_full.tl:121 with 49 fields and 7 references (from_id, peer_id, saved_peer_id, guestchat_via_from, fwd_from, reply_to, media).

2. Method catalog scale: `python3 -c "import json;d=json.load(open('src/Schema/schema/methods-mtproto.json'));print(len(d['methods']),d['layer'])"`. Result so far: 823 methods, layer 229, wire mirror 227.

3. Companion-table count in src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php. Result so far: 36 tables named tf_messages_* including _from_id (:126-131), _saved_peer_id (:148-153), _fwd_from ("flattened 1:1", :156-163), _reply_to, _guestchat_via_from, plus a mirrored _service* family.

4. tf_dialogs primary key: src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php:51-89 — keys on (account_id, peer_type, peer_id).

5. Chat participants tables exist: grep tf_channel_participants* in src/Laravel/Migrations/.

6. The allowlist is exactly six methods: read src/Teleframe/Warm/LiveEndpointPolicy.php, state them with line numbers.

7. chats.getChats is absent from the catalog: confirm against methods-mtproto.json.

The file must contain, for each fact: the claim, the exact re-runnable command, the ACTUAL output you observed, and the file:line it came from. Then a "how to re-verify the whole map" section listing all commands in order.

If a fact does NOT reproduce, say so plainly and record what you actually got. A drifted fact recorded honestly is worth more than a confident wrong one. Mark anything you could not reproduce as DRIFTED with the observed value.

Constraints:
- Every command bounded with timeout -k 5 <secs>.
- Do NOT contact Telegram. No live RPC, no warm lane, no prove-real-account.
- Do NOT connect to any database; do NOT read credentials or .env files.
- No full test suite, no composer verify, no phpstan over src.
- Edit ONLY your one document.
- Do not commit or push.

Verify before declaring done:
- File exists, every numbered fact has a command and real observed output.
- You personally re-ran every command. Do not copy an output quoted to you.
- git status --short shows exactly one new file, yours.
- Delete any sentence you did not observe.

Return: 1) path + size 2) which of the 7 facts reproduced exactly, which drifted and what you actually observed 3) the single most important fact a future agent must re-check first, and why.

Evidence before assertions.

I'll start by verifying the facts myself with bounded commands.

Fact 1's sub-claim reproduces exactly (49 fields / 7 refs), but the headline **201** does not. Testing variants before recording that:

Fact 3 (36) reproduces. Now dispatching facts 4–7 as parallel L3 verifiers while I finish 1 and 3 myself.

Fact 3 measured precisely: 36 `Schema::create('tf_messages…')` **includes the parent table** — only 35 are `_`-prefixed companions. Line ranges also differ from the claim.

Facts 1, 2, 3 verified by me. Collecting the L3 verifier for4–7.

Re-running facts 4, 6, 7 myself — I don't record an output I haven't observed.

All 7 personally re-run. Fact 1's "201" is unreproducible; final check on the closest variants before recording DRIFTED.

Writing the file now, recording `201` as DRIFTED with the real numbers.

Now verifying the claims I made inside the file that I hadn't yet observed directly — the `grep -n "^message#7600b9d3"` line, the `reply_to` block extent (223), and the `:200-204` comment.

Three line numbers in my table need correcting — measured precisely now:

`reply_to` closes at 225 (not 223) and `reply_to_msg_id` is at :213 (not :212). Correcting my file to the measured values.

Now running the file's own re-verification block end-to-end, exactly as written, to confirm it reproduces.

The `tf_messages_service` count line is 6 items — matching what I recorded. Final checks:

`git status --short` shows my one file plus two others owned by sibling lanes (`capability-method-matrix.md`, `tests/Laravel/Backfill/`) — those are theirs, untouched by me. Not committed, not pushed.

## 1. Path + size

`docs/schema/ingest-stage-1-record.md` — 25,917 bytes.

## 2. Facts: 4 exact, 2 exact-with-caveat, 2 drifted

**Reproduced exactly:**2 (823 methods / layer 229; wire 227 at `EncryptedConnection.php:38`), 5 (all 7 `tf_channel_participants*` in `2026_09_14_200031:72-135`), 6 (exactly 6, `LiveEndpointPolicy.php:75-95`), 7 (`chats.getChats` absent — and stronger than claimed: the whole `chats` namespace is empty, `[]`).

**Reproduced with a caveat:** 1a — `message#7600b9d3` is at `:121` with **49 fields / 7 refs** exactly as stated. 4 — key `(account_id, peer_type, peer_id)` is exact at `:51`/`:71`, but the quoted range `:51-89` overruns: `tf_dialogs` closes at `:72`, and 51-89 spills into the first child table.

**Drifted:**

- **Fact 1 headline: 201 does not reproduce.** Same parse of `api_full.tl` (1303 ctors) gives 553 (non-prim, `Vector` excluded), 655 (generics allowed), **209** (flag-conditional — closest), 191 (hand-listed entity set, arbitrary). The recipe never defines "an entity type," so the number was definition-dependent. Recorded as DRIFTED with the measured spread and the definition each came from.
- **Fact 3: 36 counts the parent.**36 `Schema::create('tf_messages…')` calls = 35 companions + `tf_messages` itself. The companion denominator the models stage needs is **35**, not 36 — using 36 over-counts by one and will look like a missing model. Also corrected: `_fwd_from` create is `:157` (comment `:156`), table runs to `:177`; `_reply_to` closes `:225`; `reply_to_msg_id` at `:213`.

I also found something the map doesn't mention: the `reply_to` companion is **deliberately incomplete** — migration comment `:201-204` defers nested `reply_from` / `reply_media` / `quote_entities` under the flat decomposer. That's flagged for the models stage.

## 3. Most important fact to re-check first

**Fact 1a — 49 fields / 7 references on `message#7600b9d3`.** Every one of the 35 companion tables exists *because* of those seven references, so this fact is the root the entire schema shape hangs from. If a schema refresh changes the `message` constructor, all 35 tables silently become wrong at once, and nothing else in the map would notice — Facts 2–7 are independent of it and would all still pass. That's why it's ranked above the allowlist (Fact 6), even though Fact 6 decides what's *provable*: a wrong Fact 6 skips a test, a wrong Fact 1a corrupts the schema itself.

One caveat worth flagging: the parser for Facts 1a/1b lives in scratch space (`/tmp/codeg-acp/.../tl-refs.py`), not committed. I noted its contract inline in the file so it can be rewritten, but until it is, those two facts are the only ones not independently re-runnable from the repo alone.
