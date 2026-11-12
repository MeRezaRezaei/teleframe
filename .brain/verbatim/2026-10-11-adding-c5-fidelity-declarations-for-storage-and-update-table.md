You are an L2 implementer, child of L1 `G2BlindParents`. WORKING DIRECTORY: /home/me/Documents/projects/teleframe

**Your level is L2.** You owe ONE narrow deliverable: add entries to ONE json file. You must NOT re-plan, MUST NOT widen scope, MUST NOT touch any other file. Every command bounded with `timeout -k 5 <secs>`. Do NOT commit, push, stage, checkout, stash or reset. NO `git add -A`.

## YOU OWN EXACTLY ONE FILE
`docs/schema/fidelity-declarations.json`

DO NOT touch: `docs/schema/fidelity-audit.md` (generated), any `src/**`, `tests/**`, `bin/**`, `.brain/**`, `composer.json`. A concurrent swarm shares this worktree.

## THE FILE'S CONTRACT (read `bin/audit-fidelity.php` lines 955-1030 first — `loadDeclarations()` and `applyDeclarations()`)
Each entry under the top-level `declarations` array MUST have all six fields, all non-empty strings: `check`, `table`, `subject`, `verdict`, `fact`, `cites`. A missing field makes the tool `exit(EXIT_USAGE)`. `verdict` may ONLY be `DELIBERATE` or `STORAGE-TRANSLATION`; anything else also exits. `check` must equal the finding's check id (here `C5`). `table` is the finding's **CHILD** table, NOT the parent. `subject` is a **PREFIX** match against `fk:{child}->{parent}` — use the EXACT full subject, never a bare `fk:`.

There is currently exactly ONE entry (C3/tf_dialog_filters). Keep it byte-identical; append after it. Match its JSON formatting (2-space indent, same key order `check, table, subject, verdict, fact, cites`).

## WHAT TO ADD — seven entries. Each `fact` must be a real, specific, evidence-bearing argument (several sentences), and each `cites` must be a repo-relative path to a file that actually bears the divergence. NEVER write a fact you cannot defend from a file in this repo.

### 1+2. `tf_store_media` and `tf_store_objects` → parent `tf_store_buckets`  (verdict DELIBERATE)
- check `C5`, table `tf_store_media`, subject `fk:tf_store_media->tf_store_buckets`
- check `C5`, table `tf_store_objects`, subject `fk:tf_store_objects->tf_store_buckets`
- fact: these three tables are Teleframe's OWN local storage vault, not a Telegram mirror. `tf_store_buckets` columns are `bucket`, `kind` (`store|data|backup`), `channel_id`, `access_hash`, `created_at_unix`, `peer_type`. MEASURED negative: `grep -niE 'bucket|vault|backup'` returns ZERO hits across all seven TL sources (`schema/sources/TL_telegram_v227.tl`, `schema/sources/TL_mtproto_v1.tl`, `schema/sources/TL_secret.tl`, `src/Schema/schema/sources/api.tl`, `mtproto.tl`, `api_full.tl`, `mtproto_full.tl`); the only `storage` hits are the JPEG/GIF/PNG media-format enum `storage.FileType` (api_full.tl:77-86), a leaf value type with no fields and no owner; `inputFileLocation` (api_full.tl:62-71) carries `volume_id`/`local_id`/`secret` and no `channel_id`/`access_hash`; and no constructor in v227 declares a `kind:` field, so the `store|data|backup` enum has no wire counterpart. A bucket is a named Telegram channel this project created — `docs/store.md` — so there is no Telegram object for the audit to read. The bucket concept is out of scope for TL fidelity BY DESIGN, so no catalog entry is owed. This covers exactly these two edges and does not excuse any other store table.
- cites: `src/Teleframe/Store/Index/EloquentStoreIndex.php`

### 3+4+5. `tf_update_routing_ack`, `tf_update_routing_date`, `tf_update_routing_seq_start` → parent `tf_update_routing`  (verdict DELIBERATE)
- check `C5`, table `tf_update_routing_ack`, subject `fk:tf_update_routing_ack->tf_update_routing`
- check `C5`, table `tf_update_routing_date`, subject `fk:tf_update_routing_date->tf_update_routing`
- check `C5`, table `tf_update_routing_seq_start`, subject `fk:tf_update_routing_seq_start->tf_update_routing`
- fact: `tf_update_routing` is the local delivery-receipt registry for the `Updates` CONTAINER, and the catalog deliberately mirrors the inner `Update` constructor (`tf_updates`, tl `Update`) rather than the `Updates` result, so the container's receipt table has no TL type by design. Per column, MEASURED against `api_full.tl:482-488`: `date` is a genuine container field (`updates#74ae4240 … date:int seq:int = Updates;` :487, `updatesCombined#725b04c3 … date:int seq_start:int seq:int = Updates;` :486); `seq_start` is genuine and `updatesCombined`-only (:486 declares `seq_start:int`, :487 `updates` does not). But `msg_id` is NOT a field on any of the seven container constructors — it is the transport envelope id this engine assigns (the migration docblock says so verbatim: "'msg_id' is the transport envelope message id (0 for non-pushed receipts)"), and `acked`/`acked_at` are the wire layer's quick-ack disposition, absent from every TL source (the only `acked` matches in the schema are the unrelated substring inside `gzip_packed`). So this family is deliberately a mixed engine-receipt store, not a claim to mirror `Updates`, and the child tables are its per-field legs. This covers exactly these three edges.
- cites: `src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`

### 6. `tf_channel_participants` → `tf_channels`  (verdict DELIBERATE)
- check `C5`, table `tf_channel_participants`, subject `fk:tf_channel_participants->tf_channels`
- fact: this edge is NOT a nesting and is not claimed to be one. MEASURED: no `channelParticipant*` constructor declares `channel_id` — `schema/sources/TL_telegram_v227.tl:766-771` are `channelParticipant#1bd54456 flags:# user_id:long date:int subscription_until_date:flags.0?int rank:flags.2?string`, `channelParticipantSelf#a9478a1a …`, `channelParticipantCreator#2fe601d3 …`, `channelParticipantAdmin#34c3bb53 …`, `channelParticipantBanned#d5f0ad91 …`, `channelParticipantLeft#1b03f006 peer:Peer = ChannelParticipant;` — and the channel arrives from the enclosing update, `updateChannelParticipant#985d3abb flags:# via_chatlist:flags.3?true channel_id:long date:int … :403`. The catalog already models exactly that: `tf_channel_participants.sources` declares `{"ctor":"updateChannelParticipant","field":"new_participant","context":["channel_id"]}` (and the same for `prev_participant`), and `MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog::assertDerivable()` admits a param supplied by a declared `sources` context overlay. `channel_id` is therefore a canonical peer reference the update supplies, and the constraint enforces that the referenced channel row exists — the migration states the intent verbatim ("the participant's channel is a canonical peer ref; RESTRICT (not cascade) keeps a participant channel from being vanished out from under its rows"). The audit reports an empty field name here because `childFieldName()` is a pure string-prefix test and `tf_channel_participants` is not name-shaped under `tf_channels_`; the empty name is the tool's blindness to a peer-ref edge, not a statement that the constraint is unfounded.
- cites: `src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php`

### 7. `tf_updates_peer` → `tf_updates`  (verdict DELIBERATE)
- check `C5`, table `tf_updates_peer`, subject `fk:tf_updates_peer->tf_updates`
- fact: `tf_updates_peer` stores `peer_type TINYINT` + `peer_id BIGINT`, this repo's established storage translation for a `Peer` union, and every `Update` constructor that declares `peer` declares a NESTED UNION — never a scalar. MEASURED across all 160 `Update` constructors of `schema/sources/TL_telegram_v227.tl`: 36 declare `peer` — 30 as `peer:Peer` (`updateReadHistoryInbox` :334, `updateReadHistoryOutbox` :335, `updateBotCallbackQuery` :352, `updateDraftMessage` :356, `updateChatDefaultBannedRights` :377, `updatePeerSettings` :379, `updateMessagePollVote` :386, `updatePinnedMessages` :396, and 22 more), 3 as `peer:DialogPeer` (`updateDialogPinned` :362, `updateDialogUnreadMark` :375, `updateSavedDialogPinned` :433 — and `dialogPeer#e56dbf05 peer:Peer = DialogPeer;` :1149 is itself nested), 1 as `peer:NotifyPeer` (`updateNotifySettings` :330 — and `notifyPeer#9fd40bd8 peer:Peer = NotifyPeer;` :542 is itself nested), and 2 as conditional `peer:flags.N?Peer` (`updateMessagePoll` :376, `updateGroupCall` :400). Zero declare it as a scalar, so a child table there is faithful storage translation, not over-decomposition. The audit reads silent because `bin/audit-fidelity.php`'s `paramAcrossCtors()` searches only the 11 constructors the CATALOG curates for `tf_updates`, and none of those 11 declares `peer` — a curated-subset limit, not a statement about Telegram. The table is the same shape as `tf_updates_from`, which `2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php` deliberately kept for this exact reason.
- cites: `src/Schema/schema/mirror-catalog.json`

## HARD CONSTRAINTS
- Bound EVERY command with `timeout -k 5 <secs>`.
- Never read `.env`; never print a secret; never contact Telegram.
- Verify every quoted line number yourself with grep/sed before you put it in a `fact`. A wrong line number is a fabricated citation — if you cannot confirm one, quote the constructor text WITHOUT a line number and say the search covered the whole file. Do NOT invent a line number.
- Keep the file valid JSON with a trailing newline.

## VERIFY BEFORE REPORTING (report output verbatim)
1. `timeout -k 5 30 python3 -c "import json;d=json.load(open('docs/schema/fidelity-declarations.json'));print('entries',len(d['declarations']));print([ (x['check'],x['table'],x['subject'],x['verdict']) for x in d['declarations'] ])"`
2. Confirm every entry has all six fields non-empty and that `len(d['declarations']) == 8`.
3. `timeout -k 5 30 php -r '$d=json_decode(file_get_contents("docs/schema/fidelity-declarations.json"),true); exit(is_array($d)?0:1);' && echo JSON_OK`

## RETURN
- The full final JSON you wrote.
- Both verification outputs verbatim.
- Any line number you could NOT confirm and therefore omitted.
- Anything that contradicts the plan above.

I'll start by reading the contract in the audit tool and the existing declarations file.

Now let me verify every line number I plan to cite.

TL source paths differ from the plan. Locating them.

The three `TL_*.tl` files live at `schema/sources/`, not `src/Schema/schema/sources/`. Re-running the negative grep with correct paths.

Found deviations. Now verifying the remaining C5-peer claims and the catalog sources.

All citations verified. Three deviations found from the plan. Let me verify the round-trip preserves the existing entry byte-identically.

All citations verified. Three plan deviations found — correcting them in the facts. Writing the file:

Round-trip is byte-identical except the file lacks a trailing newline (the task requires one). Rewriting with the simple approach.

Now verifying: existing entry byte-identical, all 8 entries valid, and the tool's loader accepts it.

All checks pass. Let me confirm git shows only my one file touched, and that the C3 entry is truly unchanged versus HEAD.

The other dirty files are the concurrent swarm's — I touched only my one file. The `-1` is just the final line gaining its required trailing newline.

Done. Seven entries appended; the C3 entry is byte-identical; only `docs/schema/fidelity-declarations.json` was touched; nothing staged or committed.

## Final JSON

Written above in full (`docs/schema/fidelity-declarations.json`, 19396 bytes) — 8 entries, existing `_comment` and C3 entry preserved verbatim, seven new C5 entries appended in the required key order `check, table, subject, verdict, fact, cites`, 4-space indent, trailing newline. Two facts (store, routing) are intentionally duplicated verbatim across their two/three sibling edges so each declaration stands alone when the tool matches by `check`+`table`.

## Verification outputs, verbatim

```
=== VERIFY 1 ===
entries 8
[('C3', 'tf_dialog_filters', 'column:id', 'DELIBERATE'), ('C5', 'tf_store_media', 'fk:tf_store_media->tf_store_buckets', 'DELIBERATE'), ('C5', 'tf_store_objects', 'fk:tf_store_objects->tf_store_buckets', 'DELIBERATE'), ('C5', 'tf_update_routing_ack', 'fk:tf_update_routing_ack->tf_update_routing', 'DELIBERATE'), ('C5', 'tf_update_routing_date', 'fk:tf_update_routing_date->tf_update_routing', 'DELIBERATE'), ('C5', 'tf_update_routing_seq_start', 'fk:tf_update_routing_seq_start->tf_update_routing', 'DELIBERATE'), ('C5', 'tf_channel_participants', 'fk:tf_channel_participants->tf_channels', 'DELIBERATE'), ('C5', 'tf_updates_peer', 'fk:tf_updates_peer->tf_updates', 'DELIBERATE')]

=== VERIFY 2: six non-empty string fields on all 8 ===
ALL_OK: 8 entries, all six fields non-empty strings, key order check, table => subject parent check

=== VERIFY 3 ===
JSON_OK

=== VERIFY 5: every cited path exists ===
OK  tf_dialog_filters -> tests/Schema/Mirror/TfDialogFiltersIdWidenTest.php
OK  tf_store_media -> src/Teleframe/Store/Index/EloquentStoreIndex.php
OK  tf_store_objects -> src/Teleframe/Store/Index/EloquentStoreIndex.php
OK  tf_update_routing_ack -> src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php
OK  tf_update_routing_date -> src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php
OK  tf_update_routing_seq_start -> src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php
OK  tf_channel_participants -> src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php
OK  tf_updates_peer -> src/Schema/schema/mirror-catalog.json

=== VERIFY 6 ===
trailing newline: True no CRLF: True
LOADER_CONTRACT_OK 8
```

## Line numbers I could NOT confirm → corrected or omitted

Three plan facts were wrong against the tree; I fixed each rather than write a fabricated citation:

1. **TL source paths were wrong.** The plan listed all seven under `src/Schema/schema/sources/`. Only four are there; the three `TL_*.tl` files live at repo-root `schema/sources/`. The plan's own `TL_telegram_v227.tl:766-771` / `:403` line numbers were correct for the real file — it just gave the wrong directory. I used the verified repo-relative paths in both facts. (Verified the negative `grep -niE 'bucket|vault|backup'` and `grep -nE '\bkind:'` return exit 1 = zero hits across the corrected seven.)

2. **`tf_store_buckets` has NO `peer_type` column.** The plan's fact asserted columns "…`created_at_unix`, `peer_type`". Measured at `2026_09_20_000100_create_tf_store_tables.php:23-31` — the columns are `account_id, bucket, kind, channel_id, access_hash, created_at_unix`, and `peer_type` count is 0. I dropped it and added `account_id` (real, and part of the PK).

3. **Update-constructor count is 160, not the 152 a stricter grep returns.** `grep -cE '= Update;$'` = 160 (used, matches the plan); a strict `^[a-z]*#hash... = Update;$` gives 152 because 8 constructors wrap their params across lines. Also **the one scalar `peer:` in the whole file exists** — `inputAppEvent#1d1b1245 … peer:long` at `:1234`. The plan said "Zero declare it as a scalar", true of `Update` ctors but false of the file. I scoped it: none of the 36 peer-declaring `Update` ctors is scalar, and the only scalar is `inputAppEvent`, an `inputAppEvent`.

Also confirmed and worth noting: the plan's `acked` claim ("only matches are the unrelated substring inside `gzip_packed`") is true **in the seven TL sources** — but `acked` IS a real column of `tf_update_routing_ack` in `mirror-shape.json`, which is precisely the leg being declared. I scoped the sentence to "across all seven sources".

Minor: `inputFileLocation#dfdaabe1` is at `api_full.tl:62` (plan's `:62-71` is the whole `InputFileLocation` block; I cite `:62`). `assertDerivable()` is at `MirrorCatalog.php:157`. The `RESTRICT` docblock is at `…299999_create_tf_foreign_keys.php:41-44`, constraint at `:118`.

## Nothing else contradicts the plan

All seven check ids, child tables, parent names, subjects, and `cites` targets were as specified. `tf_store_media`/`tf_store_objects` both carry the same `fact`, and the three `tf_update_routing_*` legs share theirs — that matches the "one family" framing, and each still matches its own finding independently. I did not regenerate `docs/schema/fidelity-audit.md` (generated artifact, out of my write-set), so the audit will not show these as EXPLAINED until its owner reruns it.
