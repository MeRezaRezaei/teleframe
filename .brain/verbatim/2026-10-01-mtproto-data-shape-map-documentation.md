Child level L2. Repo /home/me/Documents/projects/teleframe. Write one file only: docs/schema/mtproto-data-shape-map.md

Purpose (operator's words): "you must get the mtproto end points which it is availble in codes as truth and gradually make all the full shape of data by invetigating what is related to what and sotre it as a doc and refrance to the method of mtproto doc or json in the app to any agent folllowing it can determine the shape of data as a final thing". Reason given: "since updates may come but lacking a dependant data might lead to query fail so you must make the full shape".

Sources, in authority order:
1. src/Schema/schema/sources/api_full.tl = THE TRUTH for type shapes. Standard TL: `name#id field:type = Type;`. Split on `;` (NOT on `=`, since fields can contain `=`). Parse fields with regex ([a-z_0-9]+):(flags\d*\.\d+\?)?([A-Za-z_][A-Za-z_0-9<>.]*)
2. src/Schema/schema/methods-mtproto.json = 823 methods, each {id, params, return, errors, wire:{callable,reason}}. d['layer']=229, d['wire'] describes a 227 mirror.
3. src/Core/Methods/Generated/ = what is constructible.
4. src/Laravel/Migrations/ + src/Teleframe/Mirror/Models/ = what is already modelled.
5. src/Teleframe/Ingest/ = what the walker already extracts.

Already measured, build on these:
- message#7600b9d3 (api_full.tl:121) has 49 fields. tf_messages has 22 columns. 30 absent, including all 7 reference fields: from_id:Peer, peer_id:Peer, saved_peer_id:Peer, guestchat_via_from:Peer, fwd_from:MessageFwdHeader, reply_to:MessageReplyHeader, media:MessageMedia.
- messageFwdHeader: 13 fields, 3 refs (from_id, saved_from_peer, saved_from_id = Peer). messageReplyHeader: 14 fields, 3 refs (reply_to_peer_id:Peer, reply_from:MessageFwdHeader, reply_media:MessageMedia). dialog: 16 fields, 1 ref (peer:Peer). chatFull: 20 fields, 3 refs (participants:ChatParticipants, chat_photo:Photo, groupcall_default_join_as:Peer). channelFull: 67 fields, 3 refs (chat_photo:Photo, groupcall_default_join_as:Peer, default_send_as:Peer). updateNewMessage / updateNewChannelMessage / updateEditMessage each carry 1 ref to Message. updateChannel / updateUser carry their entity inline (1 field, 0 refs).
- chats.getChats is NOT in the catalog at all.
- Returns: messages.getHistory/getMessages/search -> messages.Messages; getDialogs -> messages.Dialogs; users.getUsers -> Vector<User>; users.getFullUser -> users.UserFull; contacts.resolveUsername -> contacts.ResolvedPeer; contacts.getStatuses -> Vector<ContactStatus>; updates.getState -> updates.State; updates.getDifference -> updates.Difference; updates.getChannelDifference -> updates.ChannelDifference. All wire-callable.

The doc must contain:
1. "How to use this document" at the TOP, mechanical, including the exact parsing recipe. Any agent following it must be able to determine the shape of data as a final thing.
2. Per-method table for mirror-critical methods + every update* constructor in api_full.tl: exact return type, contained entity types, which are references needing a fetch.
3. A "needs alongside" column: for every reference field, the method that fetches that id's full entity, marked ALREADY-FETCHED / FETCHABLE / UNREACHABLE. Include the method name and its catalog id so a reader can dial it.
4. FAILURE MODES section (most important): exactly where a query fails because a dependent row is absent. Name type + field + why. Include the 30-field tf_messages gap.
5. Coverage vs the six V1 capabilities (V1.1 notify, V1.2 backup storage, V1.3 DB auto-dump, V1.4 mtproto-all, V1.5 Passport, V1.6 app framework): which methods each needs, and which are NOT in the 6-method LiveEndpointPolicy allowlist. Read src/Teleframe/Warm/LiveEndpointPolicy.php for the exact list. Name what to request.
6. Gap list vs the existing tf_* schema per key type (message, user, chat, channel, dialog, update*): what exists, what is missing.

Constraints:
- Every command bounded with timeout -k 5 <secs>.
- Do NOT contact Telegram. No live RPC, no warm lane, no prove-real-account.
- No full test suite, no composer verify, no phpstan over src.
- Edit ONLY your one document. No src, no tests, no .gitlab-ci.yml. Report real defects with file:line instead of fixing.
- Do not commit or push.
- Cite file:line for every claim. Mark unverified as UNVERIFIED. A confident invention is worse than an honest gap.

Verify before declaring done:
- Doc exists and is substantial.
- Re-verify at least 8 of your own claims and state which.
- git status --short shows exactly one new file.
- Delete any sentence you did not verify.

Return: 1) path + size 2) how many methods mapped, which capabilities served 3) the failure modes, specific 4) what you could not determine and why 5) any real defect (file:line), not fixed.

Evidence before assertions.
