READ-ONLY verification slice in repo /home/me/Documents/projects/teleframe (branch main). You must change NOTHING. No edits, no git write commands, no file creation.

HARD CONTRACTS (absolute, inherited):
1. Do NOT modify, create, or delete ANY file. No git write commands (no commit/add/checkout/restore/stash/reset). `git show`, `git log`, `git grep`, grep, and file reads are fine.
2. Do NOT run the full `vendor/bin/phpunit` or `composer verify`. ANOTHER AGENT IS WORKING IN THIS TREE. Reason from source.
3. Wrap EVERY command in a real timeout: `timeout -k 5 <secs> <cmd>`, sized to that command's real expected duration. Exit 124 is a reportable failure, never a silent retry.
4. Never ask a question you can answer yourself by reading code, docs, or git history. Decide and state your reasoning.
5. You may spawn your own parallel subagents (depth <= 5) for independent sub-slices, and they inherit this contract verbatim.

YOUR SLICE: verify the SCHEMA SIDE of a fix, commit cab000e9 ("fix(backup): every backup over 10 MB threw, on a key the schema does not declare"). The fix changed `src/Teleframe/Backup/TelegramVault.php` to send `file_total_parts` instead of `total_parts` on `upload.saveBigFilePart`.

TASK 1 — Verify these four citations, each with real `file:line` and a quoted line. A citation that is WRONG is a finding.
- `src/Schema/schema/sources/api.tl:2758` — claimed to declare `file_total_parts`
- `src/Schema/schema/sources/api_full.tl:2699` — claimed to declare `file_total_parts`
- `src/Core/MTProto/TL/TLRegistry.php:135` — claimed to declare `file_total_parts`
- `src/Schema/schema/methods-mtproto.json:33140` — claimed to declare `file_total_parts`
Note these line numbers may have DRIFTED since the commit (5 commits landed after cab000e9: a94f90c7, d88e970c, 442be577, c536d77b, plus cab000e9 itself). So: check the line AT the cited number, AND if the content is not there, `git grep -n` to find where it actually is NOW, and report both "cited line" and "actual line" if they differ.

TASK 2 — The bare-function vs method-form distinction. Telegram's real API has BOTH a method declaration form (`upload.saveBigFilePart#... file_id:long file_total_parts:int ... = Bool;`) and a BARE/simplified-TL form (`upload.saveBigFilePart file_id:long file_total_parts:int part_number:int data:bytes = Bool;` — no constructor id). Determine:
  (a) Which of the four citations is the METHOD declaration form and which is the BARE-function form. Be explicit per citation.
  (b) Does the BARE-function form ALSO use `file_total_parts`, or does it use a different name (e.g. `total_parts`)? This matters: if the bare form used `total_parts`, the severity of the bug would depend on which form is actually encoded at runtime. Quote the actual bare-form line.
  (c) WHICH form does the runtime actually encode? Read `src/Core/MTProto/TL/TLRegistry.php` and the TL loading path (check `src/Core/MTProto/TL/` and `src/Core/Schema/MethodRegistry.php`) and determine definitively whether the runtime registry is fed by the methods catalog (`methods-mtproto.json`) or by the raw `.tl` sources, and whether constructors carry numeric ids. Then confirm which of the two forms the registry's declared field list for `upload.saveBigFilePart` came from.

TASK 3 — Verify the claimed encoder behaviour. The claim is: `TLEncoder::encodeObject()` iterates the REGISTRY's fields and looks each up BY NAME in the params array, so an undeclared key (like `total_parts`) is SILENTLY DROPPED, and the declared-but-absent field (`file_total_parts`) is then reported as MISSING, throwing. Read the encoder (find it under `src/Core/MTProto/TL/`) and:
  (a) Quote the code that does the by-name field iteration / lookup.
  (b) Confirm or refute that an undeclared extra key is silently dropped rather than raising.
  (c) Quote the exact exception message format for the missing-field throw, and verify it is literally `TLEncoder: missing field 'file_total_parts' for upload.saveBigFilePart` in shape (message may interpolate).
  (d) Does the encoder TYPE-CHECK constructor args? Specifically: for a bare union type (e.g. `bytes`/`string`, or a union like `file_id:long`), does it validate the value's type and throw on a wrong type? Quote the relevant code. (A sibling commit claims it does NOT type-check a bare union.) If it does not, say so and quote the code showing the absence of a check.
  (e) Same question for the DECODER: read `TLDecoder` and say whether it type-checks on decode.

Be proportionate. Do NOT manufacture findings. If a citation is correct, say it in one line and move on. If the bare form uses a DIFFERENT name than the method form, that is a HIGH-severity finding and you must state it plainly with the quoted line.

REPORT BACK, terse, with exactly these sections:
- TASK 1 VERDICT: one line (all four citations correct / N wrong).
- TASK 1 EVIDENCE: bullets with real `file:line` + quoted lines.
- TASK 2 VERDICT + EVIDENCE: which form each citation is; bare-form field name; which form the runtime encodes, with file:line.
- TASK 3 VERDICT + EVIDENCE: quotes for the by-name iteration, the drop-vs-throw behaviour, the exception message shape, encoder type-checking, decoder type-checking.
- FINDINGS: each with severity (LOW/MEDIUM/HIGH) and what must change.
- CHECKS SKIPPED: anything you could not verify and why.

I'll start by locating the four cited locations and the encoder/decoder.
