READ-ONLY investigation in the PHP repo at /home/me/Documents/projects/teleframe (branch main). Change NOTHING. Do not create/edit/delete any file. Do not run any git command that writes. `git show`, `git log`, `git grep`, grep, and file reads are fine. Do NOT run the full `vendor/bin/phpunit` or `composer verify`. Wrap EVERY command in a real timeout: `timeout -k 5 <secs> <cmd>`. Exit 124 is a reportable failure, never a silent retry. Never ask a question you can answer by reading code.

CONTEXT: commit d88e970c added `tests/Notify/UserScopeTopicWireTest.php`, which takes the params array that `src/Teleframe/Notify/UserScopeTransport.php` hands to a scope, and then MANUALLY calls `TLEncoder::encodeObject($constructor, $args)` on it, and asserts on the resulting bytes / decoded output. So the test inserts its own encode step.

YOUR JOB: determine whether that manual encode faithfully mirrors the REAL production path, i.e. whether in production those same params actually reach `TLEncoder::encodeObject()` unchanged. This is about test FIDELITY: if production transforms, filters, wraps, or renames the params between the transport and the encoder, the test's manual encode would not be testing the real bytes.

Do all of these:

1. Read `src/Teleframe/Notify/UserScopeTransport.php` in full and find the `dial()` method (or whatever it calls) — trace exactly what happens to the params array between the transport building it and handing it to the scope. Does it pass the SAME array through verbatim, or does it transform/filter/rename/re-wrap it? Give `file:line`.

2. Find the scope class the transport calls into (the test uses a `FakeUserScope` with a `resolver()` returning something with `call()` and `onlyParams()`). Identify the REAL production scope/bridge that `resolver()` returns — search `src/` for the production implementation of the same interface the fake implements (likely in `src/Teleframe/Notify/`, `src/Laravel/Services/`, or `src/Core/`). Trace from THAT class forward: what does it do with the method name (`'messages.sendMessage'`) and the params array? Does it eventually call `TLEncoder::encodeObject()`? Or does it go through a different encoding path entirely (e.g. a generated-methods layer, a `Client::call()`, an `invokeWithLayer` wrapper, a `Methods` fluent layer, or a Bot-API HTTP path)? Give the full chain with `file:line` at each hop.

3. The decisive question: in production, are these params encoded by `TLEncoder::encodeObject($methodName, $params)` with the method name used to look up the SAME registry signature? If the production chain instead serialises via some other route (e.g. `invokeWithLayer` wrapping, a JSON/binary path, or a different constructor-id resolution), then the new test proves the shape is encodable but NOT that this is the exact production byte path. State plainly which it is, with `file:line`.

4. Also check whether anything in the production chain ADDS fields the transport did not set (e.g. `invokeWithLayer`, `no_error`, `query_id`, `peer`, `schedule_date`, `update_starts_at`, or a `layer` wrapper) — because the test's `assertAllDeclared` invariant only covers the keys the TRANSPORT set, and would not catch a key added downstream. Say whether that is a real gap or not.

There is a knowledge graph at `graphify-out/`; you may use `graphify query "<question>"` for scoping instead of blind grepping.

REPORT BACK, terse, with `file:line` for every hop in the chain. Give a clear verdict: does the test's manual `TLEncoder::encodeObject` call faithfully stand in for the production encode step, yes or no, and if no, exactly where the divergence is. Do not speculate — if you cannot determine something, say so explicitly.

I'll start by reading the test file and the transport, then trace the chain.

Now let me find the real production scope class (`UserAccountScope`) and the encoder.
