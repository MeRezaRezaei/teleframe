READ-ONLY audit in the PHP repo /home/me/Documents/projects/teleframe (branch main). ABSOLUTELY NO WRITES: do not modify/create/delete any file, do not run any git write command, do not run the test suite or `composer verify`. Read-only tools only: read/grep/glob/`git show`/`git log`. EVERY shell command must be wrapped in `timeout -k 5 <seconds> <cmd>`; exit 124 is a reportable failure.

GOAL: determine whether the NEW class `src/Teleframe/Notify/DialogPeerResolver.php` (added in commit 4190089a) can actually resolve a peer against the REAL `UserAccountScope`, or whether it only works against a test fake.

CONTEXT / THE SUSPECTED BUG I NEED YOU TO CONFIRM OR REFUTE:
`DialogPeerResolver::index()` (around line 141-207 of src/Teleframe/Notify/DialogPeerResolver.php) does:
    $dialogs = $scope->call('messages.getDialogs', [ 'offset_date'=>0, 'offset_id'=>0, 'offset_peer'=>['_'=>'inputPeerEmpty'], 'limit'=>$limit, 'hash'=>0 ]);
then reads `$dialogs['users']` and `$dialogs['chats']` as LISTS OF ARRAYS (helper `rows()` at ~line 257, `peerOf()` at ~line 224), and each row is read as `$row['id']`, `$row['access_hash']`, `$row['username']`.

The reachability test `tests/Notify/UserScopeTransportReachabilityTest.php` passes a FAKE scope (`FakeUserScope`) whose `call('messages.getDialogs')` returns a hand-written array like:
    ['_' => 'messages.dialogs', 'users' => [[ '_'=>'user','id'=>4242,'access_hash'=>987654321,'username'=>'ops']], 'chats' => [...], 'dialogs' => []]

QUESTION TO ANSWER PRECISELY: what does the REAL `UserAccountScope::call('messages.getDialogs', ...)` actually RETURN? Is it a plain nested PHP array in that shape, or a decoded TL OBJECT (e.g. a `Dialogs`/`MessagesDialogs`/`DialogsSlice` model instance, or an object with public properties / getters)? Compare against the REAL, already-shipped `UserAccountScope::getDialogs()` method (the commit claims DialogPeerResolver "sends the same request UserAccountScope::getDialogs() already sends") — find `getDialogs()` in the UserAccountScope class and report EXACTLY what its return value looks like, and whether `call()` and `getDialogs()` return the same kind of thing.

Specifically determine and report with file:line evidence:
1. Where is `UserAccountScope` defined? Full path. What is the signature and return type of `call(string $method, array $params = []): array`? Does it actually return `array` (enforced by PHP return type) or is the declared type wider?
2. What does `UserAccountScope::getDialogs()` do internally and what does it return? Does it unwrap/transform the reply (e.g. `$result['dialogs']`, or a `->getChats()` call) before returning? Quote the real lines.
3. Does `call()` on the real scope return the RAW codec output (which for this repo's TL codec may be nested arrays OR may be `stdClass`/generated data objects)? Find how the TL decoder materializes constructor rows: look at `src/Core/MTProto/TL/` (TLRegistry, the decoder/codec) and at whatever `UserAccountScope::call()` uses. Report whether a `messages.dialogs` reply's `users`/`chats` rows come back as ARRAY rows or as OBJECT rows.
4. Therefore: if `DialogPeerResolver` is handed a REAL scope, would `rows()`/`peerOf()` find anything, or would every lookup silently produce an empty index and then throw "no such id is among the account's dialogs"? That is a CRITICAL finding if the real shape differs from the fake.
5. Also check `InputPeer::user()`, `InputPeer::channel()`, `InputPeer::chat()` in `src/Teleframe/.../Core/Types/InputPeer.php` (find the real path): what EXACTLY do they return, what PHP types (string vs int) for access_hash/id, and is a string access_hash what the TL encoder expects for a `long` field? Quote the lines.
6. Also check: is `messages.getDialogs` in the repo's method/schema catalog, and what does the schema declare as the required constructor params? Does the request shape DialogPeerResolver sends (`offset_date`,`offset_id`,`offset_peer`,`limit`,`hash`) match the real `messages.getDialogs` signature in `src/Schema/schema/methods-mtproto.json`? If `offset_peer` is typed as a specific inputPeer type or `hash` is required/typed, flag any mismatch.

Use graphify if available (`graphify query "..."` with graphify-out/graph.json) but fall back to grep/read freely.

DELIVERABLE: a precise verdict — "DialogPeerResolver works against a real UserAccountScope" or "it only works against the test fake, and against a real scope it would <do X>". Back every claim with quoted real source lines and file:line. Do NOT write any files. Report findings in your final message only.

I'll start by locating the relevant files and understanding the structure.

Now let me examine the MTProto client and the TL codec to determine the actual nested row shape.
