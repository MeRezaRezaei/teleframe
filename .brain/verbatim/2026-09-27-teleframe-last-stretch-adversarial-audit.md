READ-ONLY adversarial audit in the PHP repo /home/me/Documents/projects/teleframe (branch `main`). Do NOT modify, create or delete ANY file, and do not run any git command that writes. `git show`, `git diff`, `git log`, grep and read are fine.

## GATE DISCIPLINE — the user's standing rule
**The long test runs go to GitLab CI.** Do NOT run the full `vendor/bin/phpunit` or `composer verify`. The tree IS dirty (two agents working), so a phpunit run would report their noise — reason from source and from `glab` job results. If you skip a check, say so.

## YOUR JOB
A second adversarial pass, on the work of the last stretch. The first audit of this cycle produced a table-rewrite brief; this one exists because **that audit's own proposed numbers were partly wrong**, and the project has already been burned once by a trusted number. Verify independently, and treat every claim below as a claim, not as fact.

## The claim under test
That the last stretch closed the real gaps rather than creating new false greens. Ten commits, each of which a report says fixed something:

- `cab000e9` — the backup uploader sent `total_parts` where the schema declares `file_total_parts`; **every backup over 10 MB threw**
- `442be577` — the store channel sent `total_parts` (same bug) **on every putChunk**, and sent `document`+`force_file` where `inputMediaDocument` declares `id:InputDocument`, plus the VALUE type was wrong too (`inputDocumentFileLocation` where `inputDocument` is required)
- `d88e970c` — `messages.sendMessage` was sent `reply_to_msg_id` where it declares `reply_to:flags.0?InputReplyTo`; **silently dropped, flags=0, no exception, no log** — forum-topic notifications landed in General
- `eb623778` — the reclaim durability proof was reference-shaped not content-shaped; four fail-opens closed, TOCTOU narrowed
- `4190089a` — the MTProto user-scope notify sender was unreachable in any shipped install; made reachable from a config value
- `791d6bcd` — the schema boundary has TWO counts (36 not-dialable, 34 not-serialisable) and the prose had them swapped
- `8e6b8c9e` — three schedule seams could select a driver and none of them armed
- `2350ff61` / `9c44f927` / `c536d77b` — a Temporal worker, the tstore maintenance workflows served, and a tick now reaching the real service method
- `a94f90c7` — two config keys were declared, read, and unclassified

## Attack it specifically
1. **For each wire fix, is the claim actually true of the CODE, and is the test able to fail?** A wire test that hardcodes the expected key on both sides proves nothing. The reports claim each reads `TLRegistry` at runtime and round-trips through real `TLEncoder`/`TLDecoder`. Verify that for `cab000e9`, `442be577` and `d88e970c`. For `d88e970c` specifically: does any test prove the FLAG BIT is set, or only that a field name is present?
2. **`eb623778` is the security-critical one.** The trust model settled was a four-clause conjunction, with the caller's `(bucket, msg_id)` the only irreducible trust. Verify each clause is really checked, and hunt for a sixth way to make reclaim delete something it should not: a media row for a DIFFERENT bucket; a row whose `doc_id` is valid but whose `msg_id` is someone else's; a bucket the host never declared; a second reclaim racing the first; a `null` deleter that reports success. Does anything still fail OPEN? And is `REASON_CONTENT_CHANGED` really untested rather than tested-and-passing?
3. **`4190089a`**: the sender is now reachable from a config value. Verify the reachability test starts from CONFIG and ends on a real call, and that the default is still `bot` so no existing host changed behaviour. Then try to break it: an unconfigured transport, an unknown driver, a scope that resolves but has no session, an uploader seam that is bound but throws.
4. **`8e6b8c9e` / `2350ff61` / `c536d77b`**: arming now happens, and a tick now reaches a real service. Is there still a path where a host arms a schedule and NOTHING happens, silently? Specifically: is the `--buckets` precedence (`schedule` payload > `--buckets` > command default) actually implemented as described, and is `buckets_source` really reported on every tick?
5. **`791d6bcd`**: re-derive the two counts YOURSELF from `src/Schema/schema/methods-mtproto.json` and the wire mirror. The reports say 36 dial-blocked and 34 unserialisable, differing by `initConnection` + `invokeWithLayer`. Is that right? A number trusted twice is still unverified.
6. **The honesty machinery, which is the part most likely to rot.** `WorkflowTypeCatalog` has an empty `ACKNOWLEDGED_UNSERVED` with gaps recorded through a constructor map, and `tests/Schema/CatalogueBoundaryIsEnforcedTest` has an empty `KNOWN_PROSE_DISAGREEMENTS` that it ASSERTS is empty. Do those actually still catch what they claim? Try to add an unserved type, add a prose disagreement, and add an unclassified config key, and report whether each is caught.
7. **Docs and comments that state the opposite of the code.** The last stretch made several comments stale and fixed them in follow-ups; others may remain. Sweep `docs/`, `CHANGELOG.md` and the docblocks of the touched files for claims the code now falsifies. Quote file:line for each.

## Report format
Findings: SEVERITY (CRITICAL/HIGH/MEDIUM/LOW) — file:line — what is wrong — evidence — what must change. Then a one-line verdict PER COMMIT: is it true to its message, and is the capability genuinely reachable? Then your answer to question 2 stated plainly, because a fail-open in reclaim deletes a host's data.
Be harsh and specific. If you find nothing in an area, say so and name the strongest thing you tried. An audit that only confirms the previous conclusion has not been an audit.

I'll start by orienting on the repo state and the ten commits under test.

Now I'll fan out six independent adversarial audits in parallel while I personally take the security-critical reclaim path and the schema-count re-derivation.

Six audits in flight. Now I take the security-critical reclaim path myself.

Confirmed the conjunction shape. Now the critical question: which posture supplies the content hash, and is the caller's hash accepted as proof?

Now the crux: is the caller's own `content_sha256` tested as a proof source, and is `REASON_CONTENT_CHANGED` labelled untested *in the code*?

The sixth way is real. Let me confirm the undeclared-bucket path and then re-derive the schema counts myself.

Now I re-derive the two counts myself, from source, not from the reports.
