READ-ONLY audit. Repo: /home/me/Documents/projects/teleframe. You MUST NOT modify, create or delete any file. You MUST NOT run composer verify or vendor/bin/phpunit. You MUST NOT run any git write command. Every shell command must be prefixed with `timeout -k 5 <seconds>`.

You MAY spawn your own subagents (depth up to 5) and you MUST wait for and collect every one before you finish.

TARGET: `src/Core/MTProto/TL/TLDecoder.php` (read COMPLETELY) and its interaction with `src/Core/MTProto/TL/TLRegistry.php` and `TLEncoder.php`.

CONTEXT: a new test at `tests/Notify/UserScopeTopicWireTest.php` claims to PROVE that the `reply_to` flag bit (flags.0) is actually set in the ENCODED bytes for `messages.sendMessage`. It does this by:
  - `$bytes = TLEncoder::encodeObject('messages.sendMessage', $args)`
  - `$decoded = TLDecoder::decodeObject($bytes, $offset=0)`
  - then asserting `1 === $decoded['flags'] & 1` and `array_key_exists('reply_to', $decoded)`.

A test like this is only real evidence if the DECODER genuinely reads the flag word out of the bytes and genuinely reconstructs the result from the bytes. If the decoder instead synthesizes/defaults `flags`, ignores the flag word, always returns every declared field, or infers the object without consulting the bytes, the test is a FALSE GREEN.

Answer with file:line citations and QUOTED real code:

1. Does `TLDecoder::decodeObject($bytes, $offset)` read the constructor id from the buffer and use it to look up `TLRegistry`? Quote the lookup.

2. Where does the returned array's `flags` key come from? Is it READ FROM THE WIRE (e.g. `unpack('V', ...)` on the first 4 bytes after the id), or is it hard-coded/defaulted/omitted? Quote the exact lines. This is the single most important question — quote generously.

3. Does the decoder use the flags word to decide whether to read an optional field, or does it decide by some other means (e.g. by checking whether more bytes remain, or by try/catch, or by always reading)? Quote the conditional-field branch. Specifically: is there any path where a field is ABSENT from the bytes but the decoder still puts the key in the returned array (e.g. defaulting it to null)?

4. If the bytes are TRUNCATED or a field is missing, does the decoder throw, or does it silently return a partial array? Quote the error handling.

5. Does `decodeObject` mutate/advance `$offset` by reference, and does the test's usage (`$offset = 0` passed once) work correctly with it? Quote the signature.

6. Is the decoder registry-DRIVEN for nested constructors too (i.e. does it correctly recurse into `InputReplyTo` → `inputReplyToMessage`)? Quote the recursion.

7. Is the test's claim that "the decoder is the one that would report it absent" TRUE? i.e. if `reply_to` were genuinely absent from the bytes, would `$decoded` really lack the `reply_to` key? Prove it from the code, not from reading the test.

8. Sanity check the little-endian assumption: confirm TL constructor ids on the wire are little-endian in this codebase by quoting the encoder's write of the id (`pack('V', ...)` or similar) and the decoder's read.

DELIVERABLE: verdict per question (CONFIRMED / REFUTED / PARTIAL) with quoted code. End with a plain statement: is the decode-based flag assertion in that test genuine byte-level evidence, or is it vacuous? Do not modify anything.

I'll start by reading the target files completely, then fan out verification to subagents.
