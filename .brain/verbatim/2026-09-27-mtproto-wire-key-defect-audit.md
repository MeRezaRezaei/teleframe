READ-ONLY ADVERSARIAL SWEEP. Repo: /home/me/Documents/projects/teleframe (PHP, git branch main). DO NOT MODIFY, CREATE OR DELETE ANY FILE. Do not run any git command that writes. Do not run vendor/bin/phpunit or composer verify. Every bash command must be prefixed with `timeout -k 5 <seconds>` sized to the command's real runtime. Never ask a question you can answer by reading code.

GOAL: find MTProto wire-key defects — call sites in src/ that pass a params key to an MTProto method where that key is NOT a declared field of the constructor in the registry. A wrong key is a real bug because `TLEncoder::encodeObject()` iterates the REGISTRY's declared fields and looks each up BY NAME in the caller's params array: an undeclared key is silently dropped, then the declared field is absent and the encode throws `TLEncoder: missing field '<name>' for <constructor>`.

Known-and-already-FIXED (do not report these, they are committed fixes):
- src/Teleframe/Backup/TelegramVault.php — was `total_parts`, now `file_total_parts`
- src/Teleframe/Store/TelegramStoreChannel.php — was `total_parts` (now `file_total_parts`) and was `document`+`force_file` on inputMediaDocument (now `id`)

METHOD:
1. Read src/Core/MTProto/TL/TLRegistry.php to learn its API (how to get the declared field names for a constructor, e.g. TLRegistry::signatureOf('name')->fields each with 'name'). Also read src/Core/MTProto/TL/TLEncoder.php to confirm the by-name lookup behaviour and the exact exception message.
2. Enumerate call sites across the whole src/ tree. Patterns: `->call('method.name', [ ... ])`, `$scope->call(...)`, `$client->call(...)`, `callBatch(`, `invokeWithLayer`, and any helper that builds a params array for an MTProto method. Also grep for snake_case keys passed as string keys inside such arrays.
3. For each call site, determine the METHOD name, then look up the DECLARED field names in TLRegistry (or in src/Schema/schema/methods-mtproto.json), and compare against the keys actually sent. Report any key that is sent but NOT declared.
4. Pay special attention to multi-key arrays sent to methods with a declared `flags:#` header (where a snake_case key like `no_forwards`, `silent`, `protect_content`, `background`, `clear_draft`, `peer`, `reply_to`, `random_id`, `schedule_date`, `send_message`, `spoiler`, `ttl_period` etc. must be exactly right), to methods with `Vector<X>` fields, to `messages.sendMedia` (`message`, `media`, `reply_to`, `random_id`, `silent`, `background`, `clear_draft`, `no_forwards`, `update_stickersets_order`, `silent` etc.), `upload.getFile`, `upload.saveBigFilePart`, `upload.saveFile`, `messages.sendMessage`, `messages.forwardMessages`, `messages.search`, `messages.getHistory`, `channels.createChannel`, `messages.deleteMessages`, `account.*`, `auth.*`, `contacts.*`, `help.getConfig` and any method whose key is a nested object (`location`, `media`, `peer`, `file`, `id`, `document`).
5. ALSO check VALUE-TYPE mismatches where the key is right but the nested `_` constructor is from a different union than the declared bare type (e.g. sending `inputDocumentFileLocation` where `InputDocument` is required, or `inputDocumentFileLocation` where `InputFileLocation` is required, or `inputUser` where `InputUser` etc.). Use src/Schema/schema/sources/api.tl to find bare-type unions (lines ending in `= InputDocument;`, `= InputFileLocation;`, `= InputPeer;`, `= InputMedia;` etc.) and their member constructor names.

The prior sweep claimed: 126 call-site touch points, 86 distinct MTProto constructors, SIX real wire defects total (one in TelegramVault, three in TelegramStoreChannel, and two others — one described as "genuinely SILENT rather than loud"). Find the ones they may have MISSED, or confirm the six are all that exist. Report every mismatch you can substantiate.

DELIVERABLE (report only, change nothing):
- A table of every mismatch found: file:line — method name — key sent — declared field list (or the specific missing declared field) — the source you verified the declaration in (api.tl line number / TLRegistry line / methods-mtproto.json) — SEVERITY (the encode throws loudly / silent wrong value / etc).
- Explicitly list the distinct constructors you checked and the count, so the coverage claim is checkable.
- If you find NO mismatch in an area, say so explicitly and name what you tried.
- Quote the real code lines as evidence (use grep/read output, small quotes).

I'll start by reading the registry and encoder to learn the API and confirm the failure mode.

Confirmed the failure mode. Now let me enumerate all call sites.

Now the key tool: a static harness that tokenizes PHP, extracts every `->call('method', [...])` array's string keys, and diffs against the registry.

Zero undeclared keys in literal arrays. The remaining defects must live in the **19 dynamic-method sites** and in **nested `_` constructor unions**. Let me fan out on the dynamic sites while I build the nested-union checker.

Union map built (2531 ctors). Now the recursive nested-literal parser + union validator across all of `src/`:
