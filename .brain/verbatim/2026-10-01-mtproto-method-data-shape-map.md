You are CHILD LEVEL L1. Repo: /home/me/Documents/projects/teleframe (PHP Telegram MTProto engine). You OWN ONE GOAL: produce the definitive METHOD→DATA-SHAPE reference doc. Nothing else.

=== WHY (the operator's words) ===
"you must get the mtproto end points which it is availble in codes as truth and gradually make all the full shape of data by invetigating what is related to what and sotre it as a doc and refrance to the method of mtproto doc or json in the app to any agent folllowing it can determine the shape of data as a final thing"
His stated reason: "since updates may come but lacking a dependant data might lead to query fail so you must make the full shape".

This is stage 1 of 3. You produce the MAP. A later stage builds models+relations from your map, then ingest. If your map is wrong, everything after is wrong. You do NOT fix code, do NOT write models or migrations.

=== YOUR ONE FILE ===
docs/schema/mtproto-data-shape-map.md
Create it. Touch NOTHING else — no src/**, no tests/**, no .gitlab-ci.yml. Real bug → REPORT with file:line, do not fix.

=== SOURCES, in authority order ===
1. src/Schema/schema/sources/api_full.tl — THE TRUTH for type shapes. Standard TL: `name#id field:type = Type;`. Blocks are `;`-separated. To parse a constructor, find the block containing `name#id`. Beware: fields can contain `=` inside nested types, so do NOT split the whole file on `=`; split on `;`.
2. src/Schema/schema/methods-mtproto.json — 823 methods. Structure: `d['methods'][name] = {id, params, return, docs, errors, wire:{callable, reason, envelope}}`. `d['layer']`=229, `d['wire']` describes a 227 mirror.
3. src/Core/Methods/Generated/ — what is actually constructible.
4. src/Laravel/Migrations/ + src/Teleframe/Mirror/Models/ — what is ALREADY modelled.
5. src/Teleframe/Ingest/ — what the walker already extracts.

=== MEASURED FACTS — do not re-derive, build on these ===
- `message#7600b9d3` (api_full.tl:121) has **49 fields**. `tf_messages` has **22 columns**. **30 absent**, including all 7 reference-bearing fields: `from_id:Peer`, `peer_id:Peer`, `saved_peer_id:Peer`, `guestchat_via_from:Peer`, `fwd_from:MessageFwdHeader`, `reply_to:MessageReplyHeader`, `media:MessageMedia`.
- Already-parsed references (verified): messageFwdHeader(13 fields, 3 refs: from_id/saved_from_peer/saved_from_id → Peer); messageReplyHeader(14 fields, 3 refs: reply_to_peer_id:Peer, reply_from:MessageFwdHeader, reply_media:MessageMedia); dialog(16 fields, 1 ref: peer:Peer); chatFull(20 fields, 3 refs: participants:ChatParticipants, chat_photo:Photo, groupcall_default_join_as:Peer); channelFull(67 fields, 3 refs: chat_photo:Photo, groupcall_default_join_as:Peer, default_send_as:Peer); updateNewMessage/updateNewChannelMessage/updateEditMessage each carry exactly one ref → Message; updateChannel/updateUser carry their entity inline (1 field, 0 refs).
- `chats.getChats` is NOT in the catalog at all — a naive "fetch the chat" step has no method.
- Return types: messages.getHistory/getMessages/search → messages.Messages; getDialogs → messages.Dialogs; users.getUsers → Vector<User>; users.getFullUser → users.UserFull; contacts.resolveUsername → contacts.ResolvedPeer; contacts.getStatuses → Vector<ContactStatus>; updates.getState → updates.State; updates.getDifference → updates.Difference; updates.getChannelDifference → updates.ChannelDifference. All wire-callable.

=== DELIVERABLE SPEC — the doc must contain ===
1. **"How to use this document" at the TOP**, mechanical and obvious. The operator requires that ANY agent following it can determine the shape of data as a final thing. Include the exact parsing recipe (split on `;`, regex `([a-z_0-9]+):(flags\d*\.\d+\?)?([A-Za-z_][A-Za-z_0-9<>.]*)`).
2. **Per-method table** for the mirror-critical methods (the list above, plus every `update*` constructor in api_full.tl): exact return type, contained entity types, and which are references needing a fetch.
3. **The "needs alongside" column** — for every reference field: the method that fetches that id's full entity, marked ALREADY-FETCHED / FETCHABLE / UNREACHABLE. Give the numeric id of the method or the method's constructor id from the catalog, so a reader can dial it.
4. **FAILURE MODES section** — the most important part. Enumerate exactly where a query fails because a dependent row is absent. Name type + field + why. Include the `tf_messages` 30-field gap you were given.
5. **Coverage vs the 6 V1 capabilities** (V1.1 notify, V1.2 backup storage, V1.3 DB auto-dump, V1.4 mtproto-all, V1.5 Passport, V1.6 app framework): which methods each NEEDS, and which are NOT in the 6-method LiveEndpointPolicy allowlist (read src/Teleframe/Warm/LiveEndpointPolicy.php to get the exact list). The operator wants ingest to be able to REQUEST missing data, so this must name what to ask for.
6. **A gap list vs the existing `tf_*` schema**: for each key type (message, user, chat, channel, dialog, update*), which columns/tables exist and which fields are missing.

=== HARD CONSTRAINTS ===
- Every command bounded `timeout -k 5 <secs>`. Parsing 3039-line .tl is fast; a full-file scan may need 60s.
- NO Telegram contact. No live RPC, no warm lane, no prove-real-account.
- No full test suite / composer verify / phpstan over src.
- Do NOT push or commit.
- Ground EVERY claim in a real line you read; cite file:line. Mark anything unverified as UNVERIFIED. A confident invention is worse than an honest gap.

=== VERIFY BEFORE CLAIMING DONE ===
- Doc exists and is substantial (a reference, not a summary).
- Re-verify at least 8 of your own claims and list which.
- `git status --short` shows exactly one new file.
- Delete any sentence you did not verify.

=== RETURN FORMAT ===
1. Path + size.
2. How many methods mapped; which V1 capabilities they serve.
3. The failure modes (specific).
4. What you could NOT determine and why.
5. Any real bug (file:line), not fixed.

Evidence before assertions.

I'll start by exploring the actual sources.

I have the truth source. Let me build a parser (in /tmp, not the repo) to extract all constructors.

My ctor regex rejected `flags:#` (the `#` char). Fixing:

The colon in field specs broke my char class. Rewriting the parser properly:

Two gaps: namespaced methods (`auth.sentCode#…`) and dotted result types. Fixing:

Only bare-`Vector<T>` results remain (39). Adding those, then verifying my measured facts:
