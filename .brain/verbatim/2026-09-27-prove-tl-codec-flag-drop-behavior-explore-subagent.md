READ-ONLY investigation in the PHP repo at /home/me/Documents/projects/teleframe (branch main). Change NOTHING. Do not create/edit/delete any file. Do not run any git command that writes (no commit/add/checkout/restore/stash/reset). `git show`, `git log`, `git grep`, grep, and file reads are fine. Do NOT run the full `vendor/bin/phpunit` or `composer verify` (another agent is working in the tree; long runs belong in CI). Wrap EVERY command in a real timeout: `timeout -k 5 <secs> <cmd>`. Exit 124 is a reportable failure, never a silent retry. Never ask a question you can answer by reading code.

GOAL: prove or disprove, from the codec source, these four claims about this repo's TL codec. The codec lives under `src/Core/MTProto/TL/` (e.g. `TLEncoder.php`, `TLDecoder.php`, `TLRegistry.php`).

CLAIM 1 (THE CRITICAL ONE): `TLEncoder::encodeObject()` silently IGNORES a params-array key that is NOT a declared field of the target constructor — it does NOT throw, does not warn, does not log. So sending an undeclared key like `reply_to_msg_id` to `messages.sendMessage` (which declares `reply_to:flags.0?InputReplyTo`) encodes fine and the value is simply lost, with the `flags` word left 0. Prove this by reading `encodeObject` and tracing what it does with a key it does not recognise. Give me `file:line` for the exact code that performs this walk-and-drop (or, if instead it throws, the exact file:line of the throw — that would FALSIFY the claim).

CLAIM 2: `TLEncoder::encodeObject()` seeds the `flags` word from `$args['flags']` and then ORs in the bit number of every declared conditional field it FINDS present in `$args`. Therefore it is IMPOSSIBLE from the args array to get a state where a conditional field IS present but its flag bit is clear (passing `flags => 0` alongside the field does not clear the bit — the OR restores it). Give me `file:line` for both the seeding and the OR-ing, and for whatever makes "present but bit clear" unreachable.

CLAIM 3: `TLDecoder::decodeObject()` returns a decoded object array that INCLUDES a `'flags'` key holding the integer flag word read off the wire, and includes conditional fields only when their flag bit is set. Give me `file:line`. This matters because a test asserts `$decoded['flags'] & 1 === 1`.

CLAIM 4: `TLRegistry::signatureOf($constructor)` returns an object whose `fields` is a list of arrays each having keys `name`, `type`, `flagWord`, `bit` (with `bit` an int and `flagWord` a string like `'flags'`, and `bit` possibly null for non-conditional fields). Give me `file:line`. Also confirm: does `TLRegistry` load its data from `src/Schema/schema/methods-mtproto.json` (or a similar committed JSON) at runtime without needing a network call or a Laravel app bootstrap? Trace the loading path and say whether it is a plain static/file-backed load.

Also please report, for `messages.sendMessage` and `messages.sendMedia` as they exist in the live registry data file: the exact declared field list, confirming (i) `reply_to` exists and is `flags.0?InputReplyTo`, and (ii) NO field named `reply_to_msg_id` exists at top level. Quote the actual JSON entry. Give the file:line of that JSON entry.

There is a knowledge graph at `graphify-out/`; you may use `graphify query "<question>"` for scoping instead of blind grepping.

REPORT BACK, terse, with `file:line` for every single claim, stating VERIFIED or FALSIFIED per claim. Quote the decisive lines of code. Do not speculate — if you cannot determine something, say so explicitly.

I'll start by locating the codec files and the registry data.

I'll read the encoder and decoder in full.

Now the registry, parsed signature, and serializer.

Now the parser, `SchemaArtifacts`, the generated schema, and the JSON entries.
