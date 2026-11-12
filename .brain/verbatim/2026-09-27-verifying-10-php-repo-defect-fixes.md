Verification task in the PHP repo /home/me/Documents/projects/teleframe (branch `main`). You are checking recent work for accuracy and completeness before it is recorded in the project's goals ledger. Do NOT modify, create or delete ANY file, and do not run any git command that writes. `git show`, `git diff`, `git log`, grep and file reads are all fine.

## GATE DISCIPLINE — the project's standing rule
**The long test runs go to GitLab CI.** Do NOT run the full `vendor/bin/phpunit` or `composer verify`. Another agent is working in this tree right now, so a test run would report their in-flight changes rather than the code under review — reason from source and from `glab` job results. If you skip a check, say so explicitly.

## The task
Ten commits landed in one stretch, each intending to close a specific defect. For each, verify three things: **is the claim true of the code, is the test able to fail, and is the remaining limit stated where an operator would read it?** Where a claim does not hold, say so plainly and give the file:line and the fix. Where it does hold, say so briefly and move on — this is a verification pass, not a hunt for criticism, and a pass that invents problems is as useless as one that misses them.

1. `cab000e9` — the backup uploader sent `total_parts` where the schema declares `file_total_parts`; the claim is that every backup over 10 MB threw.
2. `442be577` — the store channel sent `total_parts` (same defect) on every `putChunk`, and sent `document`+`force_file` where `inputMediaDocument` declares `id:InputDocument`; the claim is that the VALUE type was also wrong (`inputDocumentFileLocation` where `inputDocument` is required) and that a rename-only fix would have encoded cleanly yet been rejected by the server.
3. `d88e970c` — `messages.sendMessage` was sent `reply_to_msg_id` where it declares `reply_to:flags.0?InputReplyTo`; the claim is that the key was silently dropped with flags=0 and no exception, so forum-topic notifications landed in General. Verify specifically whether any test proves the FLAG BIT is set on the wire, or only that a field name is present in a params array.
4. `eb623778` — the reclaim durability proof was reference-shaped rather than content-shaped. The trust model settled was a four-clause conjunction: the caller names `(bucket, msg_id)`; the RESOLVED row must be addressable; the authority must be re-consulted this call rather than served from cache; and the bytes at the path must hash to the bytes the remote holds. Verify each clause is genuinely checked, and check whether `REASON_CONTENT_CHANGED` is untested rather than tested-and-passing. This is the security-critical one, so also check the paths that were not reported: a row for a different bucket, a second reclaim racing the first, and a deleter that reports success without unlinking.
5. `4190089a` — the MTProto user-scope notify sender was previously unreachable in any shipped install; the claim is that it is now reachable from a config value with the default still `bot`.
6. `791d6bcd` — the schema boundary has TWO counts: 36 methods a host cannot DIAL BY NAME, and 34 that cannot be SERIALISED at all, differing by exactly `initConnection` and `invokeWithLayer`. Re-derive both numbers yourself from `src/Schema/schema/methods-mtproto.json` and the wire mirror. A number inherited from a report is unverified.
7. `8e6b8c9e`, `2350ff61`, `9c44f927`, `c536d77b` — the three schedule seams can now arm, a Temporal worker exists and serves the tree's workflow types, and a tick reaches the real service method the artisan command reaches. Verify the `--buckets` precedence (schedule payload, then `--buckets`, then the command's own default) is implemented as described and that `buckets_source` is reported on every tick.
8. **The honesty machinery**, which is the part most likely to rot. `WorkflowTypeCatalog` has an empty `ACKNOWLEDGED_UNSERVED` with gaps recorded through a constructor map; `tests/Schema/CatalogueBoundaryIsEnforcedTest` has an empty `KNOWN_PROSE_DISAGREEMENTS` that it asserts is empty. Confirm each still catches what it claims: introduce an unserved workflow type, a prose disagreement, and an unclassified config key, and report whether each is caught. Restore anything you change.
9. **Documentation accuracy**: sweep `docs/`, `CHANGELOG.md`, and the docblocks of the files these commits touched, for statements the code now falsifies. Quote file:line for each. `docs/verbatim*` is a byte-frozen archive — read it, never write it.

## Report format
Per commit: VERIFIED / PARTLY VERIFIED / NOT VERIFIED, with the file:line evidence and, where something does not hold, what must change. Then your own re-derivation of the two schema counts. Then the list of stale documentation with file:line. Be specific and proportionate: a MEDIUM finding should be a real inconsistency, not a stylistic preference.

I'll start by orienting myself in the repo and confirming the ten commits exist.

Repo and commits confirmed. Let me check CI history (the sanctioned evidence channel per the gate discipline) before fanning out.

Pipeline #265 ran at exactly HEAD and **failed**. Let me get the job breakdown — this is decisive evidence for the whole review.

Both `verify` jobs failed. Let me read the failure logs.

Decisive CI evidence found: both verify jobs failed at HEAD, and there's a real `F` at ~33% plus a composer timeout. Now fanning out the code verification in parallel.
