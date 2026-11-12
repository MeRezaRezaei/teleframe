READ-ONLY audit. Repo: /home/me/Documents/projects/teleframe. You MUST NOT modify, create or delete any file. You MUST NOT run composer verify or vendor/bin/phpunit. You MUST NOT run any git write command. Every shell command must be prefixed with `timeout -k 5 <seconds>` (pick the real expected duration, e.g. 30 for file reads, 120 for greps across the tree).

You MAY spawn your own subagents (depth up to 5) and you MUST wait for and collect every one before you finish. Prefer reading files directly; the volume here is small (2-3 files).

TARGET: `src/Core/MTProto/TL/TLEncoder.php` (read it COMPLETELY, every line) and anything it calls that affects flag handling.

Answer these questions with exact file:line citations and QUOTED real code lines (not paraphrase):

1. `TLEncoder::encodeObject($constructor, $args)`: walk the algorithm line by line and describe exactly how the `flags` integer is computed. Does it seed from `$args['flags']` and then OR in the bit of every DECLARED conditional field it finds in `$args`? Quote the code that does the OR-ing. Confirm or refute: "the flag bit for a conditional field is derived purely from whether that field's key is present (and non-null) in $args".

2. Undeclared keys: when `$args` contains a key that the constructor does NOT declare (e.g. `reply_to_msg_id` on `messages.sendMessage`), what happens? Is it silently dropped with no exception, no warning, no error_log, no logger call? Quote the loop that skips it. Is there ANY path (an optional strict mode, a debug flag, a validation call, an assertion) that would make an undeclared key loud? Answer definitively: was the pre-fix behaviour truly SILENT?

3. Is there ANY reachable path where a declared conditional field is PRESENT in $args but its flag bit comes out CLEAR? Consider: (a) value is `null`, (b) value is an empty array `[]`, (c) value is a falsy scalar like `0` or `''` or `false`, (d) the caller passes an explicit `$args['flags']` that has other bits but not this one, (e) a field is present but the encoder's presence check uses something stricter than `array_key_exists`. For each, quote the exact condition the encoder uses and state whether the bit can end up clear. This determines whether the commit message's claim — "TLEncoder derives the bit from field presence, so [field present but bit clear] is unreachable from the args array" — is CORRECT or WRONG. If you find a reachable path, that is a HIGH severity finding: quote the minimal reproducing args array.

4. Type handling: what does the encoder do when a declared field's declared type is a constructor type like `InputReplyTo` or `InputUser` and the caller passes a bare int / scalar? Does it throw / refuse with a message like "cannot encode ... from scalar"? Quote the exact code and the exact error string. Also: what does it do if the caller passes an array with a `_` key naming an UNREGISTERED constructor? And what if the array's `_` names a registered constructor but the nested field names/types are wrong (e.g. `inputReplyToMessage` with a missing `reply_to_msg_id`, or with `reply_to_msg_id` as a string instead of int)? Loud or silent? Quote the code.

5. Does `TLEncoder::encodeObject` require the constructor to be registered in `TLRegistry`, and what happens if not? Quote it.

6. Is there any `preg_*` / regex in these files (repo rule: zero regex outside src/Laravel, src/Schema, src/Bot)? Just report yes/no with file:line if yes.

DELIVERABLE: a precise, evidence-dense report. For each of the 6 questions, give the verdict (CONFIRMED / REFUTED / PARTIAL) plus quoted code with file:line. Then a short list of anything that is genuinely wrong or fragile. Do not speculate: if you cannot determine something from the code, say "cannot determine" and say which file you would need. Do not modify anything.

I'll read the target file completely first.
