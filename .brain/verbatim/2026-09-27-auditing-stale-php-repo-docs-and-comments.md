READ-ONLY SWEEP of a PHP repo at /home/me/Documents/projects/teleframe (branch main).

HARD CONSTRAINTS — violating any is a failure:
1. Do NOT modify, create, or delete ANY file. No git command that writes. Allowed: `git show`, `git diff`, `git log`, `grep`, `read`, `ls`, `find`.
2. Do NOT run the full `vendor/bin/phpunit`, no `composer verify`. The tree is DIRTY (two other agents working) so a test run reports their noise. Reason from source.
3. EVERY command bounded: `timeout -k 5 <seconds>`.
4. Never ask a question you can answer by reading code.
5. You MAY spawn your own subagents (depth up to 5) and MUST wait for and collect all of them.

YOUR SLICE: DOCS AND COMMENTS THAT STATE THE OPPOSITE OF THE CODE.

Context you need: a stretch of ten commits just landed, each fixing a real defect, and each commit message contains sweeping factual claims about the codebase. The project's own history shows that making a change falsified FOUR statements in an existing doc (commit a1d66042, "docs(schedules): the arming commit made four more statements false") and made a test assertion wrong (0a68041d, "test(schedules): the rule changed, so the assertion had to"). So this repo is KNOWN to accumulate stale docs. Your job is to find what is stale NOW.

The ten commits (inspect any with `git show <sha> --stat` or `git show <sha>`):
  cab000e9 fix(backup): backup uploader sent `total_parts` where the schema declares `file_total_parts`; every backup over 10 MB threw
  442be577 fix(store): store channel sent `total_parts` on every putChunk, and `document`+`force_file` where `inputMediaDocument` declares `id:InputDocument`, plus wrong VALUE type
  d88e970c fix(notify): `messages.sendMessage` was sent `reply_to_msg_id` where it declares `reply_to:flags.0?InputReplyTo` — silently dropped
  eb623778 fix(store): reclaim durability proof was reference-shaped not content-shaped; four fail-opens closed, TOCTOU narrowed
  4190089a feat(notify): the MTProto user-scope notify sender was unreachable in any shipped install
  791d6bcd fix(schema): the schema boundary has TWO counts and the prose had them swapped
  8e6b8c9e feat(schedules): three schedule seams could select a driver and none of them armed
  2350ff61 / 9c44f927 / c536d77b — a Temporal worker, the tstore maintenance workflows served, and a tick reaching the real service method
  a94f90c7 fix(config): two config keys were declared, read, and unclassified

SPECIFIC AREAS TO SWEEP, in priority order:
1. `src/Teleframe/Store/TelegramTier.php` — the commit eb623778 says it CORRECTED a docblock at line ~42 that had claimed "a local row is not attacker-writable" (true for `tf_store_objects`, FALSE for `tf_store_media`). Verify the correction is complete and that no equivalent claim survives elsewhere in the file or in neighbouring Store classes. Look for any other docblock in src/ claiming a table is not attacker-writable, or claiming a proof is reference-shaped.
2. `CHANGELOG.md` at repo root — sweep for entries whose factual claims are now false. Especially: counts of commands, counts of tests, "X is not implemented" style statements about things that ARE now implemented, and any statement about which keys/fields are sent on the wire.
3. `docs/` — especially any doc stating schema boundary COUNTS (the two counts: how many MTProto constructors are not dialable vs how many are not serialisable), any doc listing console commands and their count, any doc describing reclaim's guarantees, any doc describing the notify transport, any doc about schedule arming. Cross-check EVERY number and EVERY "does not / cannot / is not" claim against the code.
4. Docblocks of the files touched by the ten commits: src/Teleframe/Backup/TelegramVault.php, src/Teleframe/Store/TelegramStoreChannel.php, src/Teleframe/Notify/UserScopeTransport.php, src/Teleframe/Store/{StoreService,ReclaimOutcome,ReferencePolicy,RemoteTierContract,TelegramTier}.php, the schedules/worker files, the config file, and WorkflowTypeCatalog.
5. `README.md` if present, and `AGENTS.md` — note AGENTS.md is currently MODIFIED in the working tree by another agent, so report what it claims but flag that it is dirty and you did not modify it.

METHOD — be precise, not vibes:
- For each suspicious claim, QUOTE the doc line with file:line, then QUOTE the contradicting code with file:line. A finding without both halves is not a finding.
- Prefer a small number of PROVEN findings over a long list of maybes. If you can only prove three, report three.
- Distinguish severity: a doc that misleads an integrator about a security property is HIGH; a stale test count in a changelog is LOW.

REPORT FORMAT:
- Findings: SEVERITY (CRITICAL/HIGH/MEDIUM/LOW) — file:line — the false claim (quoted) — the contradicting code (quoted, with file:line) — what must change.
- Then a short list of claims you CHECKED AND FOUND CORRECT, so the parent audit knows the sweep had breadth.
- Name the strongest thing you tried to falsify. If docs are clean, say so and name what you tried.

I'll start by orienting myself in the repo and the ten commits, then fan out the sweep.

## Objective
- Perform a strictly read-only audit of `/home/me/Documents/projects/teleframe` on branch `main` for documentation and comments that state facts contradicted by current code.
- Report only proven stale claims with quoted documentation and contradicting code, plus checked-correct claims and the strongest falsification attempt.

## Important Details
- Do not modify, create, or delete files; do not run any write-capable Git command.
- Do not run full `vendor/bin/phpunit` or `composer verify`; the dirty tree belongs to two other agents.
- Bound every command with `timeout -k 5 <seconds>`.
- Allowed inspection includes `git show`, `git diff`, `git log`, `grep`, reads, `ls`, and `find`.
- If subagents are spawned, collect and wait for all of them, up to depth 5.
- Priority claims to falsify:
  - Security/reclaim assertions around `src/Teleframe/Store/TelegramTier.php` and neighboring Store classes.
  - `CHANGELOG.md` counts, implementation status, and wire keys/fields.
  - `docs/` schema boundary counts, command counts, reclaim guarantees, notify transport, and schedule arming.
  - Docblocks in files touched by the ten listed commits.
  - `README.md` and dirty `AGENTS.md`.
- Every finding requires both:
  - Exact false quote with `file:line`.
  - Exact contradicting code quote with `file:line`.
  - Required correction and severity.
- Final report must also list claims checked and found correct, and name the strongest falsification attempted.
- Commits under audit: `cab000e9`, `442be577`, `d88e970c`, `eb623778`, `4190089a`, `791d6bcd`, `8e6b8c9e`, `2350ff61`, `9c44f927`, `c536d77b`, and `a94f90c7`.
- Relevant history: `a1d66042` says arming made four documentation statements false; `0a68041d` changed a test assertion after the schedule rule changed.

## Work State
### Completed
- Confirmed commit history and branch context with bounded `git log --oneline -14`.
- Confirmed working tree reports ` M AGENTS.md`; it belongs to another agent and must be flagged as dirty.
- Began bounded `git show --stat` inspection of `cab000e9`, `442be577`, `d88e970c`, and `eb623778`; no files were changed.
- No proven stale-documentation findings have yet been recorded.

### Active
- Inspecting the ten commits and current source to identify claims falsified by those changes.
- Beginning with Store reclaim/security wording, then changelog/docs counts and touched-file docblocks.
- No subagents have been spawned or collected yet.

### Blocked
- (none)

## Next Move
1. Inspect the full diffs for all ten commits and read `src/Teleframe/Store/TelegramTier.php` plus neighboring Store classes, recording exact line-numbered claims and code contradictions.
2. Sweep `CHANGELOG.md`, `docs/`, touched-file docblocks, `README.md`, and dirty `AGENTS.md`; then produce the required proven findings, checked-correct list, and strongest falsification attempt.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/TelegramTier.php`: primary reclaim-proof and table-writability claim.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/`: neighboring security, reclaim, reference-policy, and contract claims.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/StoreService.php`: reclaim implementation and guarantees.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/ReclaimOutcome.php`: reclaim outcome semantics.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/ReferencePolicy.php`: reference/content proof policy.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/RemoteTierContract.php`: remote-tier contract documentation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/TelegramStoreChannel.php`: store wire fields including `inputMediaDocument`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backup/TelegramVault.php`: backup wire field `file_total_parts`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/UserScopeTransport.php`: notify reachability, transport, and reply-to wire field.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: command/test counts, implementation claims, and wire-field statements.
- `/home/me/Documents/projects/teleframe/docs/`: schema counts, command inventory, reclaim, notify, and schedule claims.
- `/home/me/Documents/projects/teleframe/README.md`: repository-level factual claims if present.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: inspect current claims but explicitly flag it as modified by another agent.
- Schedule/worker files touched by `2350ff61`, `9c44f927`, and `c536d77b`: exact paths still need resolution.
- Config file touched by `a94f90c7`: exact path still needs resolution.
- `WorkflowTypeCatalog`: exact path still needs resolution.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Continuing the read-only audit. Let me re-establish the tree and read the priority files in parallel.
