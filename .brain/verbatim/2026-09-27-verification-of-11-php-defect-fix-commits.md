Verification task in the PHP repo /home/me/Documents/projects/teleframe (branch `main`). Read-only: do NOT modify, create or delete ANY file, and do not run any git command that writes. `git show`, `git diff`, `git log`, grep and file reads are fine.

## The project's standing rule
**The long test runs go to GitLab CI.** Do NOT run the full `vendor/bin/phpunit` or `composer verify`. Another agent is working in this tree right now, so a test run would report their in-flight changes rather than the code under review — reason from source. If you skip a check, say so explicitly.

## The task
Eleven commits landed in one stretch, each intending to close a specific defect. For each, verify three things: **is the claim true of the code, is the test able to fail, and is the remaining limit stated where an operator would read it?** Where a claim does not hold, say so plainly with file:line and what must change. Where it holds, say so briefly and move on — a pass that invents problems is as useless as one that misses them.

1. `cab000e9` — the backup uploader sent `total_parts` where the schema declares `file_total_parts`; the claim is that **every backup over 10 MB threw**.
2. `442be577` — the store channel sent `total_parts` (same defect) on **every putChunk**, and sent `document`+`force_file` where `inputMediaDocument` declares `id:InputDocument`; the claim is the VALUE type was also wrong (`inputDocumentFileLocation` where `inputDocument` is required) and that a rename-only fix would encode cleanly yet be rejected by the server.
3. `d88e970c` — `messages.sendMessage` was sent `reply_to_msg_id` where it declares `reply_to:flags.0?InputReplyTo`; the claim is the key was **silently** dropped with flags=0 and no exception, so forum-topic notifications landed in General. Check specifically whether any test proves the FLAG BIT is set on the wire, or only that a field name is present in a params array.
4. `eb623778` — the reclaim durability proof was reference-shaped rather than content-shaped. The settled trust model is a four-clause conjunction: the caller names `(bucket, msg_id)`; the RESOLVED row must be addressable; the authority must be re-consulted this call rather than served from cache; the bytes at the path must hash to the bytes the remote holds. Verify each clause is genuinely checked. This one is security-critical — a fail-open deletes a host's data — so also check paths that were not reported: a row for a different bucket, two reclaims racing, and a deleter that reports success without unlinking. Also check whether `REASON_CONTENT_CHANGED` is untested rather than tested-and-passing.
5. `4190089a` — the MTProto user-scope notify sender was previously unreachable in any shipped install; the claim is it is now reachable from a config value with the default still `bot`. Then try to break it: an unknown transport value, a scope that resolves but has no session, an uploader seam bound but throwing.
6. `791d6bcd` — the schema boundary has TWO counts: 36 methods a host cannot DIAL BY NAME, and 34 that cannot be SERIALISED at all, differing by exactly `initConnection` and `invokeWithLayer`. **Re-derive both yourself** from `src/Schema/schema/methods-mtproto.json` and the wire mirror — a number inherited from a report is unverified.
7. `8e6b8c9e`, `2350ff61`, `9c44f927`, `c536d77b` — the three schedule seams can now arm, a Temporal worker exists and serves the tree's workflow types, and a tick reaches the real service method. Verify the `--buckets` precedence (schedule payload, then `--buckets`, then the command's own default) is implemented as described and that `buckets_source` is reported on every tick. Then ask: is there still a path where a host arms a schedule and nothing happens, silently?
8. **The honesty machinery**, the part most likely to rot. `WorkflowTypeCatalog` has an empty `ACKNOWLEDGED_UNSERVED` with gaps recorded through a constructor map; `tests/Schema/CatalogueBoundaryIsEnforcedTest` has an empty `KNOWN_PROSE_DISAGREEMENTS` that it asserts is empty. Confirm each still catches what it claims: introduce an unserved workflow type, a prose disagreement, and an unclassified config key, and report whether each is caught. **Restore anything you change** (`git checkout -- <file>`) and say that you did.
9. **Documentation accuracy**: sweep `docs/`, `CHANGELOG.md`, and the docblocks of the files these commits touched, for statements the code now falsifies. Quote file:line for each. `docs/verbatim*` is a byte-frozen archive — read it, never write it.

## Report format
Per commit: VERIFIED / PARTLY VERIFIED / NOT VERIFIED, with file:line evidence and, where something does not hold, what must change. Then your own re-derivation of the two schema counts. Then the list of stale documentation with file:line. Be specific and proportionate: a MEDIUM finding should be a real inconsistency, not a stylistic preference.

I'll start by orienting myself in the repo and reading the eleven commits under review.

Let me gather the raw material for all eleven commits before dispatching verification.

Eleven commits, six separable areas. I'll fan out a parallel wave of read-only verification agents and personally handle the schema count re-derivation and the honesty machinery (which needs temporary file mutation).

While that wave runs, I'll personally re-derive the two schema counts from source (item 6) — a number inherited from a report is unverified.

The JSON self-reports `787` callable and `36` not. Now let me independently derive the second number (34) from the wire mirror rather than trusting either.

Now I'll independently derive both counts, mirroring `TLRegistry::mirrorFileLines` line rules exactly rather than trusting the JSON's own summary.

My independent derivation gives **36 absent from the mirror**, not 34. Let me examine this carefully — it may be a coincidence of numbers or a real discrepancy.

The 36 sets coincide exactly — but that contradicts the claim that envelopes are "present in BOTH mirrors". Let me check my parser against the actual mirror text.

Envelopes live on brace lines, which `mirrorFileLines` skips. So how does the registry treat them? Let me check whether envelopes are seeded some other way.

The crux: `assertEncodable` calls `TLRegistry::signatureOf()`. Let me determine exactly which methods have a signature.

Found it — line 589: the encodable closure also includes hand-built generic wrappers in the curated `SCHEMA`. My first derivation missed that. Let me redo it correctly.

Now I can derive it correctly. The closure = curated `SCHEMA` ∪ `UserScopeSchema::LINES` ∪ non-brace mirror lines. Let me compute it mechanically.

I get **33**, with a delta of **3** (including `req_pq`), not 34/2. Let me verify this carefully before calling it — it may be my parser.

My parser over-included mirror lines lacking `#`. `mirrorFileLines` requires `#`; the curated arrays don't. Let me redo with the exact per-source rules.

Both counts confirmed: **36** and **34**, delta exactly `initConnection` + `invokeWithLayer`. But I found a problem in the docblock's own decomposition — let me confirm.

Confirmed a real defect in the commit's own arithmetic. Now let me handle item 8 (the honesty machinery) — this requires temporary mutation, which I'll snapshot and restore.

Now the item-8 experiments. I'll snapshot the exact files first, mutate, run only the single targeted test files (bounded, not the full suite), then restore and verify.

Snapshot taken; `AGENTS.md` (the other agent's in-flight work) is untouched. Now experiment 1 — introduce an unserved workflow type.

Now the mutation: add a genuinely unserved workflow type to a real producer, and see whether the guard catches it.

Experiment 1: **CAUGHT** — two tests fail, naming the exact unserved type. Now restore and run experiment 2 (prose disagreement).

Restored cleanly. Experiment 2 — introduce a prose disagreement by falsifying a boundary number in a maintained source.

Experiment 2: **CAUGHT** by both the number-check and the anchor-check. Restore, then experiment 3 (unclassified config key).

Experiment 3 — add a declared-but-unclassified config key.

Experiment 3: **CAUGHT** by both classification tests. Now restore everything and verify the tree is clean.

All three experiments caught, everything restored, tree clean. Let me confirm the empty-list assertion the commit claims, then collect the agent wave.

The empty-list assertion is genuine. Let me check whether any test pins the 34's *composition* (relevant to the arithmetic defect I found).

Test pins the totals and delta but not the 34's forward composition — so the docblock's arithmetic survives. Now collecting the agent wave.
