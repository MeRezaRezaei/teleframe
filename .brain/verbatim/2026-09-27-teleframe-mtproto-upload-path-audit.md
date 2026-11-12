READ-ONLY AUDIT. Repo /home/me/Documents/projects/teleframe (PHP, branch main). DO NOT MODIFY, CREATE OR DELETE ANY FILE. Do not run any git command that writes. Do NOT run vendor/bin/phpunit or `composer verify`. Prefix EVERY bash command with `timeout -k 5 <seconds>` sized to the command's real runtime. Never ask a question you can answer by reading code.

CONTEXT — the bug class being hunted:
`TLEncoder::encodeObject()` in src/Core/MTProto/TL/TLEncoder.php walks the fields DECLARED in the registry for a constructor and looks each up BY NAME in the caller's params array:

    if (!array_key_exists($fieldName, $args)) {
        throw new RuntimeException("TLEncoder: missing field '{$fieldName}' for {$constructor}");
    }

An UNDECLARED key in the params array is silently dropped; the declared field it was meant to be is then missing and the encode throws. A wrong key on a `flags:#`-conditional field is quieter still: the flag bit is never set, no exception — a silent wrong value on the wire.

ALREADY FIXED, COMMITTED — DO NOT REPORT THESE:
- src/Teleframe/Backup/TelegramVault.php — was `total_parts`, now `file_total_parts`
- src/Teleframe/Store/TelegramStoreChannel.php — was `total_parts` (now `file_total_parts`) and was `document`+`force_file` on inputMediaDocument (now `id`)

YOUR SLICE — read these three files IN FULL and audit every MTProto params array they build. They are the heaviest upload/download paths in the repo and the most likely place for a missed key:
 1. src/Teleframe/Store/TelegramStoreChannel.php   (~1071 lines)
 2. src/Teleframe/Backup/TelegramVault.php          (~795 lines)
 3. src/Teleframe/Notify/MtProtoDocumentUploader.php

For EVERY `->call(...)` and EVERY nested object literal (any array with a `'_' => 'ctorName'` key, which is how this codebase represents a nested TL object), determine:
 (a) KEY CHECK — the method's declared field names vs the keys actually sent. Oracle (read-only, safe, does not touch the network or the DB):
       cd /home/me/Documents/projects/teleframe && timeout -k 5 30 php -r 'require "vendor/autoload.php"; $s=MeRezaRezaei\Teleframe\Core\MTProto\TL\TLRegistry::signatureOf("upload.getFile"); foreach($s->fields as $f){echo $f["name"]," : ",$f["type"],"\n";}'
     Batch many methods into one `php -r` call. Cross-check anything suspicious against src/Schema/schema/sources/api.tl (grep the method, note the line number) and/or src/Core/MTProto/TL/Schema/UserScopeSchema.php.
 (b) NESTED CONSTRUCTOR UNION CHECK — for each `'_' => 'ctor'` literal, the ctor's BARE type (the text after `=` in its api.tl line, e.g. `inputDocumentFileLocation#bad07584 ... = InputFileLocation;`) must be assignable to the DECLARED type of the parent field. Collect union membership by grepping api.tl for lines ending in `= <Type>;`. The classic bug: `inputDocumentFileLocation` is a member of the `InputFileLocation` union, NOT `InputDocument` — sending it where `InputDocument` is declared encodes fine locally and is wrong on the wire. Same class of mistake for `InputPeer` vs `InputUser` vs `InputChannel`, `InputMedia` members, `InputFile` vs `InputFileBig`.
 (c) VECTOR FIELDS — where a declared field is `Vector<X>`, check the value is a list of the right nested shape (an associative array keyed by name where a list is required is a real defect).
 (d) `flags:#` HEADERS — where a constructor declares `flags:#`, verify each conditional field the caller intends to set is named EXACTLY as declared. Watch for the layer rename `no_forwards` -> `noforwards` (the registry serves `noforwards`), and for `invert_media`, `update_stickersets_order`, `clear_draft`, `background`, `silent`, `spoiler`, `ttl_period`, `ttl_seconds`, `force_file`, `nosound_video`.

DELIVERABLE (report only, change nothing — do NOT edit any file):
- A table of every mismatch: `file:line` — method name — key sent (or nested ctor sent) — the declared field list / the specific missing or wrongly-typed declared field — the source you verified the declaration in (api.tl line number / UserScopeSchema.php line / methods-mtproto.json) — SEVERITY (encode throws loudly / silent wrong value / dead-but-harmless).
- The distinct MTProto constructors you checked and the count, so the coverage claim is checkable.
- Explicitly list which areas you checked and found CLEAN, and what you tried.
- Quote the real offending code lines verbatim as evidence (small quotes with file:line).

Be adversarial and thorough. Assume the previous sweep MISSED something. Report every mismatch you can substantiate; do not speculate without quoting the evidence.

I'll start by reading the three files in full, then verify every constructor against the schema oracle.
