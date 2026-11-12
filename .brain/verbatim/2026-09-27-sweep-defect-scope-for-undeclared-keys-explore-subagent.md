READ-ONLY investigation in the PHP repo at /home/me/Documents/projects/teleframe (branch main). Change NOTHING. Do not create/edit/delete any file. Do not run any git command that writes. `git show`, `git log`, `git grep`, grep, and file reads are fine. Do NOT run the full `vendor/bin/phpunit` or `composer verify`. Wrap EVERY command in a real timeout: `timeout -k 5 <secs> <cmd>`. Exit 124 is a reportable failure, never a silent retry. Never ask a question you can answer by reading code.

CONTEXT: commit d88e970c fixed `src/Teleframe/Notify/UserScopeTransport.php`, which was sending an UNDECLARED key `reply_to_msg_id` on `messages.sendMessage` (whose declared field is `reply_to:flags.0?InputReplyTo`). Because the encoder walks only DECLARED fields, an undeclared key is silently dropped: no exception, no log, the value is lost. The fix routes it as `['_' => 'inputReplyToMessage', 'reply_to_msg_id' => $thread]`.

YOUR JOB — answer whether the defect SCOPE was correctly described, i.e. are there OTHER places in `src/` that still send undeclared/wrongly-named params keys to an MTProto method (a different class of silent drop), and whether any remaining `reply_to_msg_id` misuse exists.

Specifically, do all of these:

1. `git grep -n "reply_to_msg_id" -- src/` — list EVERY occurrence in `src/` (source, not tests). For each, determine: is it a legitimate use (a correctly nested `inputReplyToMessage` field, or a declared field of some OTHER constructor) or is it being set at the TOP LEVEL of a params array destined for a method whose constructor does NOT declare it? Give `file:line` for each and a one-line verdict.

2. Find every place in `src/` that calls or dials an MTProto method with a literal params array (look for `'messages.sendMessage'`, `'messages.sendMedia'`, `'messages.sendPhoto'`, `'messages.forwardMessages'`, `->call(`, `dial(`, `->methods(`, `Methods::`, etc.). For the TOP send/notify-shaped call sites (especially anything under `src/Teleframe/Notify/`, `src/Teleframe/Control/`, `src/Laravel/Services/`, `src/Bot/`), list the keys actually put into the params array. Then, for the most important ones, cross-check each key against the DECLARED field list of the target constructor in the live registry data (`src/Schema/schema/methods-mtproto.json` — read the JSON directly). Report ANY key that is not a declared field. This is the same defect class the commit claims to have swept ("Sweep: 12 shapes checked, 0 remaining mismatches").

3. Verify the commit message's specific out-of-scope claim about `PremiumProbe.php`: it says "`PremiumProbe.php:88` … sends a bare int where `InputUser` is declared and the encoder refuses ("cannot encode InputUser from scalar")". Find that file (search for it, likely under `src/` somewhere) and confirm or refute: (a) it is at line 88, (b) it sends a bare int where `InputUser` is declared, (c) the encoder really throws with a message along the lines of "cannot encode InputUser from scalar" — find the actual throw site and its actual message text in `TLEncoder` and quote it, (d) the throw is caught at line ~91 and degrades to `unknown()`. Give `file:line` for each.

4. Also check: does anything else in `src/` send `message_thread_id` (a Bot-API-only field) onto an MTProto wire params array without translating it? `git grep -n "message_thread_id" -- src/`.

There is a knowledge graph at `graphify-out/`; you may use `graphify query "<question>"` for scoping instead of blind grepping.

REPORT BACK, terse, with `file:line` for every claim. Clearly separate REAL findings (an undeclared key actually being sent) from non-findings. Do not manufacture findings; if the scope is clean, say so plainly. If you cannot verify something, say so explicitly.

I'll start by orienting in the repo and confirming the commit, then fan out the searches.

Commit confirmed. Now let me read the key files and dispatch parallel investigations.

Now let me verify the encoder throw site and sweep the call sites.

Confirmed `TLEncoder.php:71`. Now the schema and the encoder path.

Let me understand the schema JSON structure, then read the main MTProto call surface.
