READ-ONLY audit. Repo: /home/me/Documents/projects/teleframe. You MUST NOT modify, create or delete any file. You MUST NOT run composer verify or vendor/bin/phpunit. You MUST NOT run any git write command. Every shell command must be prefixed with `timeout -k 5 <seconds>`.

You MAY spawn your own subagents (depth up to 5) and you MUST wait for and collect every one before you finish.

TWO TARGETS.

=== TARGET A: verify a factual claim made in commit d88e970c's message ===
The commit message claims about `src/Teleframe/Notify/PremiumProbe.php` (line 88 area):
  "`PremiumProbe.php:88` is confirmed a DIFFERENT class — LOUD, not silent: it sends a bare int where `InputUser` is declared and the encoder refuses (\"cannot encode InputUser from scalar\"), so it cannot misfile. It is caught at `:91` and degrades to `unknown()`, which is a masking problem, not a misdelivery one. Reported, not fixed — outside this slice."

Verify EVERY part of that claim against the actual current file:
1. Read `src/Teleframe/Notify/PremiumProbe.php` completely. What is actually at line 88 and line 91? Quote them.
2. Is the field really declared as `InputUser` in the registry? Check `src/Core/MTProto/TL/TLRegistry.php` (or wherever the signature lives) for the constructor it calls, and confirm the declared type is `InputUser` and not something else.
3. Does the encoder REALLY refuse a bare int for an `InputUser` field, with an error containing the substring "cannot encode InputUser from scalar"? Search the encoder source for that exact message shape and quote the code that produces it. If the message string differs, that is a finding (the commit message quotes a string that does not exist verbatim).
4. Is the call actually wrapped in a try/catch that swallows it and returns/degrades to `unknown()`? Quote the catch block and what it returns. Is the catch LOGGING anything at all, or totally silent?
5. VERDICT: is the "LOUD, not silent / cannot misfile" claim TRUE? Consider carefully: does the encoder refuse BEFORE writing any bytes, or could a partial/mis-encoded request still go out on the wire? If the refusal happens at encode time before any network write, the claim holds. Say so. If there is any path where a bare int reaches the network under an `InputUser` label, the claim is WRONG and that is a HIGH finding.

=== TARGET B: is there any logging on the notify failure path? ===
Read `src/Teleframe/Notify/UserScopeTransport.php` COMPLETELY, plus whatever it depends on for error handling.
1. Does `UserScopeTransport` accept a PSR-3 `LoggerInterface`? Does it log ANYTHING — on encode failure, on RPC failure, on send failure? Quote every logger call site in the file, or state plainly that there are none.
2. The old defect was: topic silently dropped. After the fix the wire is well-formed. QUESTION: is there now a DIFFERENT silent-drop path? Specifically check: what happens if `message_thread_id` is a string like `"3"` rather than int 3 (the `replyTo()` guard does `! is_int($thread)`) — is a numeric-string thread id silently IGNORED (topic lost, no log, no exception)? Trace where `message_thread_id` comes from and whether a string is plausible. Quote the guard and the ignore path.
3. Same question for a thread id that is `0`, negative, or a float. Does it silently degrade to a plain send with no signal?
4. Does the `dial()` helper catch exceptions? If a send fails, does anything reach a human, or is it swallowed? Quote it.
5. Is there any PSR-3 logger wired into the Notify module at all (check the service provider / config / DI bindings)? Find where `teleframe.logging.logger` is bound and whether Notify classes receive it. Quote the binding and the Notify constructor.

DELIVERABLE: two clearly separated sections (A and B), each with verdict + file:line + quoted code. List any claim in the commit message that turns out to be INACCURATE. Do not modify anything.

I'll start by reading the target files, then fan out subagents for the independent verification threads.
