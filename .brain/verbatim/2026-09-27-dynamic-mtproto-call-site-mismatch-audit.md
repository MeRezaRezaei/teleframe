READ-ONLY AUDIT. Repo /home/me/Documents/projects/teleframe (PHP, branch main). DO NOT MODIFY, CREATE OR DELETE ANY FILE. Do not run any git command that writes. Do NOT run vendor/bin/phpunit or `composer verify`. Prefix EVERY bash command with `timeout -k 5 <seconds>` sized to the command's real runtime. Never ask a question you can answer by reading code.

CONTEXT — the bug class being hunted:
`TLEncoder::encodeObject(string $constructor, array $args)` in src/Core/MTProto/TL/TLEncoder.php iterates the fields DECLARED by the registry for $constructor (via `TLRegistry::signatureOf($constructor)->fields`) and looks each one up BY NAME in the caller's $args array:

    if (!array_key_exists($fieldName, $args)) {
        throw new RuntimeException("TLEncoder: missing field '{$fieldName}' for {$constructor}");
    }

So: an UNDECLARED key in the params array is SILENTLY DROPPED. The declared field it was *meant* to be is then absent and the encode throws "TLEncoder: missing field '<name>' for <constructor>". A wrong key targeting a `flags:#`-conditional field is even quieter: the flag bit is simply never set, no exception at all — a silent wrong value on the wire.

YOUR SLICE — these are the `->call($method, $params)` sites where the method name AND/OR the params array is built dynamically (a variable), so a static regex cannot see the keys. Trace each one to the concrete method name(s) and the concrete array keys actually sent, then diff the keys against the declared fields.

SITES (file:line of the `->call(`):
 1. src/Teleframe/Passport/PassportProfileFetcher.php:39
 2. src/Teleframe/Passport/AuthorizationExporter.php:37
 3. src/Teleframe/Passport/AuthorizationFormService.php:56
 4. src/Teleframe/Passport/AuthorizationFormService.php:96
 5. src/Teleframe/Passport/AuthorizationImporter.php:69
 6. src/Teleframe/Passport/UserScopePassportWire.php:59
 7. src/Teleframe/Notify/MtProtoDocumentUploader.php:171
 8. src/Teleframe/Notify/UserScopeTransport.php:384
 9. src/Teleframe/Daemon/AccountWorker.php:195
10. src/Core/Services/UserAccountScope.php:63
11. src/Teleframe/Control/RelayTerminal.php:118
12. src/Teleframe/BotMap/BotEntry.php:71
13. src/Laravel/Services/TeleframeClient.php:67 and :68

Also read `src/Teleframe/Passport/PassportWireContract.php` (or wherever the METHOD_* constants are defined) and `src/Teleframe/Notify/*` and any params-builder helper those files call (e.g. functions that assemble the `['hash' => ..., 'dc_id' => ...]` arrays) — the real keys live in the builders, not at the call line.

METHOD — for each site, determine the concrete MTProto method name, then get the declared field names. The fastest oracle is a read-only PHP one-liner against the already-bootstrapped registry, e.g.:

    cd /home/me/Documents/projects/teleframe && timeout -k 5 30 php -r 'require "vendor/autoload.php"; $s=MeRezaRezaei\Teleframe\Core\MTProto\TL\TLRegistry::signatureOf("account.getAuthorizationForm"); foreach($s->fields as $f){echo $f["name"]," : ",$f["type"],"\n";}'

Run it once per distinct method (batching many methods into a single `php -r` is fine and faster). Cross-check any suspicious declaration against src/Schema/schema/sources/api.tl (grep the method name; report the line number) and/or src/Core/MTProto/TL/Schema/UserScopeSchema.php.

ALSO check the VALUE-TYPE / nested-constructor-union dimension at these sites: for every nested params value of the form `['_ '=>'someCtor', ...]` (i.e. `['_ ' => 'someCtor']` with no space — literally `'_' => 'ctorName'`), the parent's DECLARED field type (from the registry) must be satisfied by the ctor's bare type. Bare types are declared in api.tl as lines ending in `= InputDocument;`, `= InputUser;`, `= InputPeer;`, `= InputFileLocation;`, `= InputMedia;`, `= InputFile;`, `= InputChannel;` etc. — collect the member constructor names of each such union with a grep. Example of the class of bug: sending `inputDocumentFileLocation` (which is `= InputFileLocation`) where the declared field is `InputDocument` — the encoder happily encodes the wrong union, and Telegram rejects or misreads it.

DELIVERABLE (report only, change nothing — do NOT edit any file):
- A table with one row per mismatch: `file:line` — concrete method name — the exact key sent — the declared field list (or the specific declared field that is missing/unsatisfied) — the source you verified the declaration in (api.tl line number, or UserScopeSchema.php line, or methods-mtproto.json) — SEVERITY (encode throws loudly / silent wrong value / dead-but-harmless).
- The list of distinct MTProto constructors you checked and the count, so coverage is checkable.
- For each of the 13 sites above, one line: either "CLEAN — method X, keys Y all declared" or the mismatch.
- If an area has NO mismatch, say so explicitly and name what you tried.
- Quote the real offending code lines verbatim as evidence (small quotes with file:line).
- If a site turns out to be Bot API over HTTP (not MTProto/TL), say so and exclude it explicitly rather than reporting it as a TL defect.

Be adversarial and thorough. Assume the previous sweep MISSED something. Report every mismatch you can substantiate; do not speculate without quoting the evidence.

I'll start by reading the call sites and the registry, then verify declarations against the schema sources.

Now let me get the registry declarations and read the remaining sites in parallel.
