READ-ONLY audit in the PHP repo /home/me/Documents/projects/teleframe (branch main). ABSOLUTELY NO WRITES: no file modification/creation/deletion, no git write commands, do NOT run `vendor/bin/phpunit` or `composer verify`. Read-only: read/grep/glob/`git show`/`git log`. EVERY shell command wrapped in `timeout -k 5 <seconds> <cmd>`; exit 124 is a reportable failure.

GOAL: adversarially verify the correctness of the NEW `src/Teleframe/Notify/MtProtoDocumentUploader.php` (added in commit 4190089a) against the repo's OWN proven reference implementation, and check the encoding of the peer/`InputPeer` shapes it and `DialogPeerResolver` produce.

PART 1 — the uploader vs its claimed reference.
The commit message claims: "MtProtoDocumentUploader mirrors TelegramVault::uploadBytes()'s proven 512 KiB / 10 MB part math."
- Read `src/Teleframe/Notify/MtProtoDocumentUploader.php` in full.
- Find `TelegramVault` (search for the class; likely under `src/Teleframe/Vault/`) and read its `uploadBytes()` in full.
- Compare: the part-size math, the part-count computation, the loop bound, the `messages.uploadMedia` / `inputMediaUploadedDocument` construction, the field names used for `upload.saveFilePart` and for the final media, and the file-size/limit checks.
- The commit message admits a possible real wire bug in the VAULT: "`TelegramVault::uploadBytes()` sends `total_parts` on `upload.saveBigFilePart`, but the schema declares `file_total_parts`." VERIFY this claim against `src/Schema/schema/methods-mtproto.json` and/or `src/Core/MTProto/TL/TLRegistry.php`: what keys does `upload.saveFilePart` / `upload.saveBigFilePart` / `inputMediaUploadedDocument` ACTUALLY declare? Then state clearly whether the NEW uploader uses the DECLARED keys (good) and whether the claim about the vault is true.
- Report whether the new uploader has any catch block that could swallow a mid-upload failure (quote it), and whether a partial upload leaves anything behind.

PART 2 — do the produced arrays actually encode?
- Find `InputPeer` (search `class InputPeer`; the import says `MeRezaRezaei\Teleframe\Core\Types\InputPeer`) and read `user()`, `channel()`, `chat()`.
- Find the TL encoder/serializer (under `src/Core/MTProto/TL/`) and determine: when `messages.sendMessage` is encoded, are `access_hash`, `user_id`, `channel_id` expected as PHP `int` or is a numeric `string` accepted and encoded correctly? Look at how the encoder writes `long` fields and whether it casts. Quote the real lines.
- Compare with what `InputPeer::user()` etc. actually return (string vs int), and with what `DialogPeerResolver::peerOf()` passes in (it passes the raw `$hash` from the dialog row, which in the test fixture is an int `987654321` but in the reachability test the assertion is on the STRING `'987654321'` — find out why the test expects a string, i.e. what `InputPeer::user()` does to its argument).
- Flag any type mismatch that would make the encoded wire value wrong (e.g. a `long` field encoded as a string where the codec requires int, or a `string` field given an int).

PART 3 — is the uploader's scope plumbing right?
- `MtProtoDocumentUploader` is constructed by the provider with a `LazyUserScope`. Confirm how it obtains the scope and that it cannot dial at construction. Note whether it calls `$scope->call('messages.getDialogs')` or similar discovery (it should not need to).

DELIVERABLE: a findings list with SEVERITY (CRITICAL/HIGH/MEDIUM/LOW), file:line, quoted evidence, and what must change. If an area is clean, say so and name what you checked. Do NOT write any files. Report in your final message only.

I'll start by reading the new uploader and locating the reference implementation.

Key early signal: the vault at line 612 already uses `file_total_parts`. Let me verify the commit ordering and the TL declarations.

Now the encoder, registry declarations, and the peer/scope plumbing.
