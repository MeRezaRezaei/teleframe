READ-ONLY audit. Repo: /home/me/Documents/projects/teleframe. You MUST NOT modify, create or delete any file. You MUST NOT run composer verify or vendor/bin/phpunit. You MUST NOT run any git write command (no add/commit/checkout/stash/restore/reset/apply). `git show`, `git log`, `git diff`, `git grep` are allowed. Every shell command must be prefixed with `timeout -k 5 <seconds>`.

You MAY spawn your own subagents (depth up to 5) and you MUST wait for and collect every one before you finish.

GOAL: falsify the claim in commit d88e970c that the "silent drop" was REAL and that the post-fix sweep is complete.

=== PART 1: the pre-fix code was truly silent ===
1. Run: `timeout -k 5 30 git show d88e970c^:src/Teleframe/Notify/UserScopeTransport.php` and read the send path. Quote the exact pre-fix lines that set `reply_to_msg_id`.
2. Read `src/Core/MTProto/TL/TLEncoder.php` and determine: when an args key is not a declared field of the constructor, is it dropped with NO exception, NO log, NO warning? Quote the loop. State CONFIRMED or REFUTED for "the pre-fix failure was truly silent (no exception, no log, no warning)".
3. Was there any OTHER layer that would have caught it? E.g. does `UserScopeTransport::dial()` or the client validate args before encoding? Check `src/Laravel/Services/TeleframeClient.php` or `src/Core/MTProto/Client.php` for a pre-encode arg validation step. If one existed, the "silent" claim is wrong. Quote what you find.

=== PART 2: is the declared schema actually as claimed ===
The commit claims `messages.sendMessage#fef48f62` declares `reply_to:flags.0?InputReplyTo` and NO `reply_to_msg_id`, citing `src/Schema/schema/sources/api.tl:2495` and `api_full.tl:2439`.
1. Grep `src/Schema/schema/sources/api.tl` and `api_full.tl` for `messages.sendMessage`, `messages.sendMedia`, and `inputReplyToMessage`. Quote the ACTUAL lines with their real line numbers. Do the line numbers match the commit's citation? If not, that is a finding.
2. Confirm `inputReplyToMessage`'s exact constructor id in the .tl source. The commit's PHP docblock says `inputReplyToMessage#3bd4b7c2`. The test asserts `'3bd4b7c2'` equals `dechex(TLRegistry::id('inputReplyToMessage'))`. Is `3bd4b7c2` the real id in the shipped schema? Quote the .tl line. (Layer 227 wire / layer 229 catalog per AGENTS.md — check whether the id differs between the .tl source and the vendored schema, and whether the test hard-codes a value that is true for the shipped catalog.)
3. List ALL four `inputReplyTo*` constructors found in the schema with their required fields. Confirm the commit's reasoning that only `inputReplyToMessage` has a bare message id as its required field.

=== PART 3: sweep completeness — the strongest falsification ===
The commit claims "Sweep: 12 shapes checked, 0 remaining mismatches, 0 unset flags."
The generalised guard in the test only covers `messages.sendMessage` and `messages.sendMedia` as reached via `UserScopeTransport`.
1. Grep ALL of `src/` for other places that build MTProto args arrays and send method calls — especially other `reply_to` / `reply_to_msg_id` / `message_thread_id` / `top_msg_id` usages, and any other `_ => 'input*'` nested constructor construction that might suffer the same undeclared-key silent drop. Use `timeout -k 5 60 grep -rn` across src/. Report every hit with file:line.
2. For each hit, check whether the key it puts on the wire is actually a DECLARED field of the constructor it targets (consult `src/Core/MTProto/TL/TLRegistry.php` / the .tl). Flag ANY that would be silently dropped. This is the real value of your work — be exhaustive.
3. Specifically re-examine the OTHER classes the commit mentions were "fixed alongside it" (the two "loud" ones) — find them, confirm they were actually fixed in this commit or an adjacent one, and check whether the fix is complete (e.g. does the same class still have another instance of the pattern?).

DELIVERABLE: three sections, each with CONFIRMED/REFUTED/PARTIAL verdicts, file:line and quoted code. Be adversarial: your job is to find a remaining undeclared-key drop, a wrong schema citation, or a wrong line number. If you genuinely cannot find one, say so explicitly and name what you searched. Do not modify anything.

I'll start by examining the commit and the pre-fix code, then fan out parallel audits.
