You are an L3 read-only bug-hunt child in the Teleframe repo at /home/me/Documents/projects/teleframe (git branch `main`, the working tree is DIRTY and ~25 other agent lanes are actively editing it concurrently).

## ABSOLUTE RULES (violating any of these fails the task)
- NEVER edit, create, write, append, stage, commit, revert, stash, or checkout ANY file. Not even a scratch file, not even a registry row. Read-only means read-only.
- NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to any database.
- Every command MUST be bounded: `timeout -k 5 <secs> <cmd>` where <secs> is 10-40. Exit code 124 is a NAMED FAILURE you must report.
- You MAY run read-only PHP one-liners (`timeout -k 5 30 php -r '...'`) that only READ files and print.
- Do NOT run `bin/regenerate` or `bin/generate-*.php` in write mode — they overwrite generated trees other lanes own.

## YOUR SLICE (other children cover crc32/method-ids and codec/entities — do NOT duplicate those)
**Layer drift inside shipped code, and Bot API vs MTProto peer/dialog id-space confusion.**

### Established ground truths (verified by the parent — trust, but re-verify if cheap)
- WIRE encodes at MTProto **layer 227**: `src/Core/MTProto/Connection/EncryptedConnection.php:38` → `public const LAYER = 227;`
- Schema CATALOGUE is **layer 229** (`composer.json` extra.telegram-layer = 229; `src/Schema/schema/schema-manifest.json` = `{"layer": 229}`).
- The 227-vs-229 catalogue/wire gap is DOCUMENTED AND INTENTIONAL — NEVER report it as a defect.
- `src/Schema/schema/sources/api_full.tl` = WIRE MIRROR, `// LAYER 227` at line 3039. `src/Schema/schema/sources/api.tl` = catalogue, `// LAYER 229` at line 3117.
- There IS an enforcement helper: `src/Schema/WireSchemaCoverage.php` which explicitly distinguishes catalogue (api.tl) from wire mirror (api_full.tl) and reports methods "declared by the schema catalogue but absent from the wire mirror". READ IT — it tells you the project's own model, and any drift finding should be checked against whether it already covers that case.

### What to hunt
1. **Layer drift INSIDE shipped code.** Find any place a layer-229-ONLY constructor or method name is used on the 227 wire, or a 227-only one used where 229 is expected. Specifically:
   - Grep `src/Core/Methods/`, `src/Bot/Methods/`, `src/Core/Schema/`, `src/Schema/` for hardcoded Telegram method/constructor name strings.
   - For each name you find, CHECK IT ACTUALLY EXISTS in the 227 wire file (`src/Schema/schema/sources/api_full.tl`) — not in the 229 catalogue. A method that exists only in api.tl (229) but is called on the 227 wire is the finding.
   - Conversely check for methods the code expects at 227 that were RENAMED/removed in 227 but the code still uses under an old name.
   - Report with the .tl line and the PHP line, both file:line.
   - REFUTE ruthlessly: most names will be fine. Say so in RULES OUT.
2. **Bot API vs MTProto id space overlap.** Per https://core.telegram.org/api/bots/ids these two id spaces OVERLAP numerically but are NOT interchangeable. Bot API chat ids encode a different domain (e.g. `-100…` supergroup/channel prefix, user ids positive) versus MTProto `PeerUser`/`PeerChat`/`PeerChannel` which carry access_hash semantics and have their own integer ids. Find EVERY place in `src/` where:
   - a Bot API id and an MTProto peer id are COMPARED, JOINED, MATCHED, or used as a map key against each other without the documented transform;
   - a numeric dialog/chat id is converted between the two without an explicit, documented conversion function;
   - the code assumes the two spaces coincide because the numbers happen to look alike.
   - Pay attention to `src/Teleframe/Identity/`, `src/Teleframe/Handler/`, `src/Teleframe/Ingest/`, `src/Teleframe/Mirror/`, `src/Laravel/Services/`, and anything doing presence/account switching.
3. **Signed 64-bit bot id through JSON.** Bot ids are signed 64-bit. Find every place a 64-bit id (bot id, user id, chat id, message id, access_hash, `long` TL field) is serialized to JSON and could be consumed by a JavaScript client. In JS, integers lose precision above **2^53 (9007199254740992)**. Check:
   - any `json_encode` without `JSON_BIGINT_AS_STRING` on a path carrying a 64-bit id;
   - any Centrifugo/realtime/push payload (`src/Teleframe/Realtime/`, `src/Laravel/Realtime/`, `CentrifugoBridge`, `PresenceFeed`) that ships ids to a browser;
   - any webhook / Bot API outbound payload.
   - For each: is the value an actual Telegram id (can exceed 2^53? e.g. chat ids are ~1e13 but can be larger; bot ids are typically small) or something else? Be honest about whether 2^53 is genuinely reachable — a small bot id is NOT a finding. Refute what you can.

### METHOD — mandatory
- For EVERY finding: quote BOTH the source line and the misuse site, with file:line.
- REFUTE each suspicion before reporting. A refuted suspicion goes in RULES OUT with the evidence that refuted it. Do NOT pad with speculation.
- Distinguish CONFIRMED (you ran/recomputed it) from SUSPECTED (static reasoning). Confidence must reflect that.
- Note honestly if the repo ALREADY handles a case correctly — that is a valuable RULES OUT entry.

### You MAY spawn your own L4 children (depth cap 5) for independent sub-pieces. If you do, each inherits ALL absolute rules above and you must collect every child before finishing.

## RETURN FORMAT (final message, exact structure)
1. `GROUND TRUTH` — verified layer statements with file:line, and what WireSchemaCoverage already enforces.
2. `FINDINGS` — numbered. Each: severity (CRITICAL/HIGH/MEDIUM/LOW), `file:line`, defect, concrete trigger, confidence, refutation check run.
3. `RULES OUT` — suspicions REFUTED, with the evidence.

Be rigorous and concise. Real refuted findings beat a long padded list.

I'll start with ground truth verification, then work my slice.

Ground truth verified. Let me gauge the three sub-slices before deciding on delegation.

Three independent sub-pieces. I'll delegate two to L4 children and take the layer-drift verification myself.

Both children running. Now my own slice: layer drift in shipped code.

The `Methods.php` docblock claims the mirror is layer 229 — that contradicts the mirror file. Let me read the rest.

The docblock at Methods.php:94 says "The vendored mirror and the schema catalogue are layer 229" — but the mirror is 227. Let me check what `TLRegistry::catalogueLayer()` actually returns.

This is a promising lead — TLRegistry makes claims about api_full.tl's layer. Let me read carefully.

Now let me verify the concrete conflict: what layer does `api_full.tl` content actually carry?

Key discovery forming. Let me verify it rigorously before reporting.

Confirmed a real contradiction. Let me nail down the exact facts.

Now let me check the 3 divergent lines and — critically — whether shipped code calls any method absent from the mirror.

Now the critical test: does any shipped (non-generated) code call one of those 23 names?

No shipped code calls any of the 23. Now let me pin down the provenance contradiction and check whether the stamped value is consumed.

Two important threads. Let me check the aicompose duplication and whether 229-only fields can reach the wire.

No duplicates — refuted. Let me scan shipped (non-generated) code for hardcoded TL constructor names.

These are exactly the names to verify. Let me check every real Telegram method name against both layers.

My parser returned everything absent — clearly broken. Let me debug it.

My parser is broken — let me debug it.

The function-scoped version returns 0 — a shell-quoting artifact. Let me inline it instead.

My "DIVERGENT" flag compared line numbers, not presence — bogus. Let me redo it correctly and check the ABSENT ones as types.

PHP heredoc quoting is unreliable in this shell. Switching to plain grep, which is definitive.

All 29 present in both. Now let me check constructor IDs for the three known-divergent ones, and verify the mirror actually carries 229-only field bits.

Good — the 229-only fields are read-only mirror columns, never encoder inputs. Now let me collect the children.

Still running. Meanwhile, let me finish my own slice by checking the `methods-mtproto.json` claim vs. reality.

Let me verify whether `layerOf` ever branches behavior, and check the test guard.

Now let me collect the children.

Child2 clean. Let me collect child 1.

While child1 runs, let me verify the 3 divergent lines precisely — the repo claims only one.

Two more divergences than the repo documents. Let me get exact field diffs.

Let me verify the exact claim TLRegistry makes vs. reality, and check the remaining docs.

Let me verify the divergence guard's actual output — the repo claims "exactly one".

The guard reports **zero** divergences despite 3 existing. Let me investigate why.

The guard returning zero despite 3 real divergences is the key thread. Let me find out why.

The catalogue has ids. Let me check why searchGlobal isn't detected.

The pieces all work individually but the guard returns empty. Let me trace it directly.

My earlier "zero divergences" was my own parsing bug — I indexed a list as a report. Let me redo it correctly.

Excellent — the guard works for IDs. Now let me test its *stated* claim: that IDs would catch field-level layer drift.

Confirmed. Let me collect child 1 and do a final check on the `messages.searchGlobal` runtime consequence.

Both children collected. Let me spot-verify the HIGH finding from child 1 before reporting it.

Child 1's finding 1 is verified. Final check on the `messages.searchGlobal` reachability.

All threads verified. Final report.

---

# 1. GROUND TRUTH

**Verified layer statements**

| Fact | Evidence |
|---|---|
| Wire encodes at **layer 227** | `src/Core/MTProto/Connection/EncryptedConnection.php:38` → `public const LAYER = 227;` — CONFIRMED |
| Catalogue is **layer 229** | `composer.json:141` `"telegram-layer": 229`; `src/Schema/schema/schema-manifest.json:2` `{"layer": 229}` — CONFIRMED |
| `api_full.tl` = wire mirror, self-declares `// LAYER 227` | `src/Schema/schema/sources/api_full.tl:3039` — CONFIRMED |
| `api.tl` = catalogue, self-declares `// LAYER 229` | `src/Schema/schema/sources/api.tl:3117` — CONFIRMED |
| Live read-back | `WireSchemaCoverage::layerOf('api_full.tl')`=227, `layerOf('api.tl')`=229, `TLRegistry::catalogueLayer()`=229, `EncryptedConnection::LAYER`=227 — CONFIRMED |

**What `WireSchemaCoverage` already enforces** (`src/Schema/WireSchemaCoverage.php`, 494 lines): it separates the catalogue (`api.tl`+`mtproto.tl`) from the encoder's closure (`api_full.tl`+`mtproto_full.tl`) and classifies each of the **823** catalogued functions into `CALLABLE` / `ENVELOPE` (11, `{X:Type}`) / `SERVICE` (2) / `NOT_IN_WIRE_MIRROR` (23). I recomputed the 23 independently. `MethodRegistry::isCallable()` (`src/Core/Schema/MethodRegistry.php:103`) gates on it. So the *catalogue-vs-wire method gap is already modelled and enforced* — my finding #2 below is **not** that gap.

The 227-vs-229 catalogue/wire gap is documented and intentional — not reported as a defect, per instructions.

---

# 2. FINDINGS

### Finding 1 — MEDIUM — `api_full.tl`'s `// LAYER 227` marker is false: the file carries 229-only content, and `mirrorIdDivergences()` provably cannot catch it

**Confidence: CONFIRMED (I recomputed all three numbers and executed the guard.)**

**The contradiction, three sources agreeing:**
- `src/Schema/schema/sources/api_full.tl:3039` declares `// LAYER 227`.
- `src/Core/MTProto/TL/TLRegistry.php:202-213` says the opposite in its own words: *"LAYER TRUTH, stated plainly because it used to be mislabelled here: **this mirror is LAYER-229 content**… `api_full.tl` declares `messages.sendMessage#fef48f62` with `suggested_post:flags.22?` and `rich_message:flags.23?`, and that id is the layer-229 id the schema catalogue carries."*
- `src/Core/Methods/Methods.php:94` repeats it: *"The vendored mirror and the schema catalogue are layer 229."*

**I verified the content claim independently:** of790 function lines in `api_full.tl`, **787 are byte-identical** to `api.tl`'s 229 lines. `messages.sendMessage#fef48f62` is byte-identical across both files *including* `suggested_post:flags.22?` and `rich_message:flags.23?` — which by the repo's own argument are the 229 markers. The namespace `aicompose.*` (9 lines, `api_full.tl:2194-2195,3031-3037`) is present byte-identically. Only `ephemeral.*` (10) and `communities.*` (11) are absent.

**Why the guard misses it.** `TLRegistry.php:371-377` claims the divergence check *"is the check that would have caught `api_full.tl` being called a 'v227 mirror' when it carries layer-229 fields (`suggested_post`, `rich_message`): the ids are the evidence."* It cannot: both files declare `#fef48f62`, so id-comparison returns "agree". I executed `mirrorIdDivergenceReport()` — it returns exactly 1 entry (`messages.searchGlobal`), 0 unexpected, 0 stale. The stated detection mechanism is structurally incapable of detecting the exact case it names.

**Concrete trigger:** re-snapshot `api_full.tl` to genuine 227 content (dropping `rich_message`/`suggested_post`) **without** changing constructor ids. `mirrorIdDivergences()` stays green — because ids are stable across these layers, as `TLRegistry.php:214-215` itself concedes. The layer-229 bytes keep encoding onto a 227 wire.

**Severity note:** no current runtime misbehaviour — the mirror currently carries the *newer* content, and the 3 divergent constructors are the documented `searchGlobal` skew. This is a **detection-coverage hole plus three mutually contradictory layer labels**, not a live wire bug. The fix belongs in `mirrorIdDivergences()` (compare field sets, not just ids) — I am not proposing edits.

**Refutation check run:** grepped for the `"v227 mirror"` label (`src/Laravel/config/teleframe.php:16`, `src/Schema/Generator/TeleframeSchemeLoader.php:17` — both still call it "the owner's full **v227** mirror"); confirmed 0 duplicate constructor names in `api_full.tl`; confirmed `tests/Schema/CatalogueBoundaryIsEnforcedTest.php:272` pins `227` as the mirror layer, so the test suite actively *enforces* the false label.

### Finding 2 — LOW (doc accuracy) — `TLRegistry.php:336` claims "exactly one constructor" diverges; there are three

**Confidence: CONFIRMED.** `TLRegistry.php:336-338`: *"api_full.tl is an older snapshot … for **exactly one** constructor."* Field-level diff, wire vs catalogue:

| Constructor | id | extra field in catalogue only |
|---|---|---|
| `messages.searchGlobal` | `#4bc6589a` → `#6126a43c` (**id differs**) | `community:flags.4?InputChannel` |
| `messages.forwardMessages` | `#13704a7c` (same) | `from_ephemeral:flags.25?true` |
| `channels.getAdminedPublicChannels` | `#f8b036af` (same) | `for_community_peer:flags.3?true` |

Only the first is in `KNOWN_MIRROR_DIVERGENCES` (`:350`), and only the first has a differing id — so `mirrorIdDivergences()` structurally cannot see the other two. Both are 229-only flags. **Refutation check:** field-by-field `diff` of the two lines for each constructor, not name-presence (my first two parser attempts returned all-ABSENT and were themselves bugs — I discarded them and switched to grep).

### Finding 3 — HIGH — `DialogPeerResolver` cannot resolve any Bot-API group/channel id; no transform exists

*(child lane, independently re-verified by me at `DialogPeerResolver.php:125,178,194` and `BackfillCommand.php:441-455,539`)*

`src/Teleframe/Notify/DialogPeerResolver.php:125` looks up `$index['ids'][$id]`, keyed at `:178`/`:194` by the **raw positive MTProto id** from the `users`/`chats` rows. The `chat_id` it receives is a **Bot-API** id — the class says so itself at `:18-20`. `:36-38` explicitly *declines* the `-100` transform ("hardcoding it would be a second guess at a fact the reply already states"), inverting the problem: the *inbound* Bot-API id is what needs converting, not the reply.

**Concrete trigger:** `Topic::define('backup', Level::Error, '', chat: -1001232026269)` → `NotifyService.php:229` → `UserScopeTransport.php:259` → `peer()` (`:367-395`, raw int passed through) → **throws** `NotifyException`. Same for every basic group (`-424242`). Child executed it: `-1001232026269` and `-424242` both throw; `1232026269` resolves correctly.

Mitigating: it fails **loud** — no misdelivery. And Bot-API **user** ids genuinely equal MTProto user ids, so that path is correct, not coincidental.

**Refutation check:** the only `-100` strip in the tree is `BackfillCommand.php:441-455`, applied at `:539`. No shared `ChatId`/`toChatId`/`peerToChat` helper exists (grepped across all of `src/`).

### Finding 4 — MEDIUM — the documented workaround for Finding 3 is unrepresentable through the API

*(child lane; I verified the types)* `src/Teleframe/Notify/UserScopeTransport.php:373` instructs: *"Inject a peer resolver, **or put a ready InputPeer array on the topic row**."* But `Topic::__construct` types the target `int|string|null` (`Topic.php:29,34`), `PendingNotify::to(int|string $chat, …)` (`:47`), `NotifyContext::__construct(int|string|null $chat = null, …)` (`:21`). An array `chat` is reachable only from a direct caller (`NotificationSender.php:151-153`). An operator following that sentence hits a type error.

### Finding 5 — MEDIUM — two notify test fixtures encode the conflated premise and are the only negative-`chats` fixtures in the tree

*(child lane)* `tests/Notify/PeerResolverSeamTest.php:38` and `tests/Notify/UserScopeTransportReachabilityTest.php:119` both use `['_'=>'chat','id'=>-1001,'access_hash'=>55555]`. Real MTProto never sends a negative chat id; the repo's own correct fixtures use positive ids (`tests/Backfill/DialogDiscoveryTest.php:27,36`). `PeerResolverSeamTest.php:71-74` resolves `-1001` and asserts `channel_id === -1001`. Child counted all 37 `'chats'` fixtures — these are the only two negatives. **These are the only assertions covering a "supergroup", and they pass only because the fixture contradicts Telegram.**

### Finding 6 — LOW (test-only, no production impact) — `HistoryIngestContractTest` pins a Bot-API-spelled id as "the shape DialogDiscovery produces"

*(child lane)* `tests/Laravel/Backfill/HistoryIngestContractTest.php:76-79` declares `channel_id => -1001234567890` under the comment *"The peer shape DialogDiscovery produces (DialogDiscovery.php:170-171)"* — but `DialogDiscovery.php:171` builds it from `$chats[(int)$chat['id']]`, a **positive** MTProto id, and production `BackfillCommand.php:539` rewrites it to positive before every read. `:221` asserts `assertSame(-1001234567890, …)` against a stub that echoes the id back. No production defect — the guard is wired to a stub that bypasses the transform.

### Signed-64-bit-through-JSON slice: **no findings**

*(child lane, 38 `json_encode` sites traced)* See RULES OUT 1-4. Reported as "none" per instruction rather than inventing one.

---

# 3. RULES OUT

**Layer / method-name slice (mine):**

1. **"A layer-229-only method name is called on the 227 wire."** REFUTED. I extracted every Telegram method-name string literal from non-generated `src/` (the dotted-name sweep) and checked each against **both** files with grep. **All 29** (`auth.importBotAuthorization`, `messages.sendMessage`, `messages.getHistory`, `payments.getSavedStarGifts`, `auth.sendCode`, `updates.getState`, `upload.saveBigFileFilePart`, `users.getFullUser`, `messages.getDialogs`, `channels.inviteToChannel`, `messages.searchGlobal`, …) are present in `api_full.tl` **and** `api.tl` — `wire=1 cat=1` for every one.
2. **"Shipped code calls one of the 23 `NOT_IN_WIRE_MIRROR` methods."** REFUTED. I listed all 23 by executing `WireSchemaCoverage::classify()`, then grepped each for use in non-generated `src/`. Zero call sites. `ephemeral.*`/`communities.*`/`messages.translateRichMessage` etc. appear nowhere outside `WireSchemaCoverage` itself.
3. **"A 229-only field leaks into an encoder call site."** REFUTED. `rich_message`/`suggested_post`/`noforwards` in shipped code appear only in **migration column definitions** and comments — read-only mirror storage, never an encoder input.
4. **`api_full.tl` has duplicate/ambiguous constructors.** REFUTED — 0 duplicate constructor names across 3039 lines.
5. **`mirrorIdDivergences()` is broken / returns nothing.** REFUTED — and this refuted *my own* first claim. I initially reported "0 divergences despite 3 existing"; that was **my parsing bug** (I indexed a flat list as if it were the `{expected,unexpected,stale}` report). Executed correctly: `expected=1` (`messages.searchGlobal`), `unexpected=0`, `stale=0`. The guard works correctly for id divergence. Its gap is field-level only — Finding 1.
6. **`messages.searchGlobal` encodes the wrong id at runtime.** PARTIALLY REFUTED — the divergence is **already documented and pinned**: `TLRegistry.php:335-344` states the consequence explicitly (*"the registry serves #4bc6589a … the fix is a mirror re-snapshot, not a comment"*), it's in `KNOWN_MIRROR_DIVERGENCES:350`, and I confirmed `Methods::describe('messages.searchGlobal')` reports `crc32=0x4bc6589a`, `wire_layer=227`, `schema_layer=229`. The repo knows. **Not a finding** — it is the repo's one honestly-recorded divergence.
7. **Duplicate constructor names / id padding issues.** REFUTED — `idsAgree()` normalises `0x`/leading-zero/case; verified `idsAgree('4bc6589a','6126a43c')===false` as expected.

**Id-space slice (child, verified):**

8. **`BackfillCommand::mirrorPeerLookup` strips `-100` incorrectly.** REFUTED — `:441-455` is the transform, `:539` applies it as the closure's **first** statement, ahead of every `tf_dialogs`/`tf_chats`/`tf_users_access_hash` read and ahead of peer construction at `:570`/`:588`/`:612`. No ordering hole.
9. **`RoutingModeCommand` lets a Bot-API id into `tg_update_routing.peer_id`.** REFUTED — `:186-190` rejects any `--peer-id <= 0` outright.
10. **Bot-API webhook payloads poison the MTProto mirror.** REFUTED — `TelegramWebhookController.php:63-69` gates on `update_id`; every `TelegramUpdateReceived` consumer in `src/` is the event class plus `EventDispatcherSink.php:33` (a producer). No listener writes a webhook payload into a `tf_*` peer column.
11. **`TfAccount` autoincrement vs Telegram id.** REFUTED — `src/Laravel/Models/TfAccount.php:44` declares `$incrementing = false`; ids come from Telegram.
12. **`Identity/TlUserBinding::tl_user_id` conflates spaces.** REFUTED — a Bot-API user `chat_id` *is* the MTProto user id by Telegram's design, so `Bindings.php:152-153` is correct, not coincidental. Its `user_id` is a Laravel PK (`TlUserBinding.php:30`).
13. **`DialogPeerResolver::peerOf` picks the peer type from the id's sign.** REFUTED — `:211-219` picks from **the collection the row came from**, which is the correct discriminator, and `:240-251` drops a user row with no usable hash rather than sending `access_hash "0"`.

**JSON64-bit slice (child, all 38 sites traced):**

14. **Centrifugo ships a 64-bit id to a browser.** REFUTED. Payload is `$model->getKey()` (`UpdateStoredCentrifugoListener.php:38-43`) — a per-dialog message counter (`TfMessage` inherits `primaryKey='id'`; its docblock `:35-53` states ids are dense per-dialog sequences from 1). `TfUpdate` uses `account_id`. The `chat_id` at `:70-84` is used **only** to build the channel *name*, never as a JSON key — and `ChannelNames.php:29` uses `sprintf('…%d…')`, which yields a **string**; child verified empirically that `sprintf('%d', 12345678901234567)` preserves all 64 bits.
15. **`access_hash` (full 64-bit, the strongest candidate) reaches any `json_encode`.** REFUTED — exhaustive grep: every `access_hash` occurrence is a migration column, a DB row write, an in-memory int compare, or an MTProto wire array. **Not one reaches `json_encode`,** let alone a browser.
16. **`StreamSchema::encode()` — the raw `access_hash` carrier.** REFUTED as a JS concern: its only consumers are `src/Teleframe/Bus/IngestConsumer.php:435,556` (PHP). No JS/websocket/pubsub subscriber exists — `tg.blade.php:3` declares *"zero-build: no npm, no vite, no dist/"*.
17. **Browser controllers return oversized ids.** REFUTED — `AccountsController.php:52-64`, `RelaySwitchController`, `RelayPresenceController`, `OpsController` all return Telegram user/account ids (order 1e10) or small ints; `OpsReadModel.php:202` explicitly casts the dead-letter id `(string)`.
18. **`JSON_BIGINT_AS_STRING` missing is a defect.** REFUTED — `grep -rn JSON_BIGINT src/` is empty, but every JS-reachable value is bounded well under 2^53 (order 1e8–1e10), so the flag is not needed. Child flagged two sites as **latent, not present**: `UpdateStoredCentrifugoListener.php:46/50` and `StreamSchema::encode()` would each become real findings only if a `peer_id`/`access_hash` were added to their payloads. Neither is a defect under current data.

---

**Slice summary:** layer drift — 3 findings (the substantive one is that `mirrorIdDivergences()` cannot detect field-level layer drift, which is the exact case its own docblock claims it catches); id-space — 4 findings (one HIGH: Bot-API group/channel ids are unresolvable in the notify path, loudly); 64-bit JSON — **clean, no findings**.
