In /home/codeh/Documents/projects/teleframe, fix the FALSE POSITIVES in bin/check-claim-drift.php. This matters more than any feature it could add.

WHY IT MATTERS: this tool exists to catch documentation asserting a surface the tree has outgrown. In this cycle the cycle's "top priority security finding" was investigated three separate times before anyone discovered it was already enforced. A tool that reliably caught that class would have saved real work. But a tool that cries wolf gets switched off, which is worse than not having it — so its accuracy is the whole product.

CURRENT STATE, measured by me just now:
  $ php bin/check-claim-drift.php --path=docs
  VERDICT: CANDIDATES — 16 review candidate(s), 90 suppressed   → exit 0

I read the first six findings myself. AT LEAST THREE ARE FALSE, and all three fail the same way — the tool resolved the wrong SUBJECT:

1. `docs/decisions.md:272` — claim: "`tf_updates` has **no surrogate primary key** … there is no `id()` column". Reported: `method:id — method id() is implemented at src/Core/Methods/Generated/Users.php:42`. FALSE: that `id()` is an unrelated method; the claim is about COLUMNS ON A TABLE.
2. `docs/schema/decomposition-footprint.md:40` — claim: "There is no reachable MySQL or Postgres server in this environment: `command -v mysql mysqld psql` returned exit code 127". Reported: `path:tests/MySql/MySqlTestCase.php — the file exists`. FALSE: a test FILE is not a reachable SERVER.
3. `docs/schema/fidelity-audit.md:114-116` — claim: "`acked`/`acked_at` … are absent from every TL source". Reported: `path:src/Schema/schema/sources/mtproto.tl — the file exists`. FALSE: the claim is that a FIELD is absent from those files; the tool's subject was the FILES.

ROOT CAUSE: it resolves "there is no X" / "X is absent from Y" by asking whether X or Y exists ANYWHERE, instead of resolving the subject inside the scope the sentence itself names. Global existence is the wrong question.

REQUIRED — make the check scope-aware and prefer silence over a guess:
- For "absent from <path>": the subject is what is said to be absent, the scope is the named path. Verify the SUBJECT is absent from THAT path.
- For "there is no X" where X is a bare identifier with no resolvable scope (a column on a named table, a command on PATH), you must NOT fall back to global existence. Either resolve the scope properly or SUPPRESS with a counted reason.
- Keep "silence is auditable": every suppression still counted and listed by reason.

PROOF — this is the acceptance bar, all three directions pasted:
(a) the three claims above are NO LONGER flagged, and the suppressed counters explain each;
(b) it STILL catches a real one — copy a docs file to /tmp, plant a claim you know is false (a named class that genuinely does not exist), run with `--path=` against that file, paste it flagged;
(c) a claim that is TRUE stays silent.
If you cannot make it tell true from false, SAY SO and recommend whether it should ship at all. That is an acceptable and better answer than shipping noise.

ALSO, separately: the exit policy is currently report-mode (exit 0, `--strict` opts into gating). LEAVE IT THAT WAY unless (a)-(c) all pass convincingly. Do not promote it to a gate on your own judgement.

CONSTRAINTS: every command carries `timeout -k 5 <secs>`. Do not touch docs/ (another lane owns it). Do not commit. `bin/**` may use preg_*.

Own ONLY bin/check-claim-drift.php and .brain/evidence/2026-10-16-claim-drift-scope.md.

Reply with only: the new candidate count, whether each of the three named claims is still flagged (yes/no each), and one line on whether it discriminates true from false.

I'll start by reading the tool and reproducing the reported false positives.

Reproduced. Now let me read the tool.

Root cause is clear. Three distinct mechanisms leak: no scope window, no citation filter, and no noun-kind qualifier. Let me confirm the dead helper first.

`clauses()` is dead code — defined at 422, never called, so the "same claim segment" rule in its docblock was never actually running. Now the fix.

Now the pattern catalogue gains its grammar metadata:

Now the windowing machinery — the core of the fix:

Now remove the duplicated boundary logic in the orphaned `clauses()`:

Now `extractSubjects` — offsets, citation filtering, and the bare kind:

Now `verifyAbsence` gains the noun-kind, bare-kind and scope-path paths:

Now the scan loop — per-assertion windows instead of the whole segment:

Now add the two helpers and fix `lineOfFirstMatch` for the new tuple shape:

16 → 3, and the three named claims are gone. But my own analysis says the remaining 3 are false positives of the same family (`does not exist ON <Class>` = scope, not subject) — the scope split isn't firing. Let me test it directly:

The debug reveals two bugs: greedy `[ \t]+` jumps blanked code spans, and the `, so` cut isn't landing. Let me isolate:

Two real bugs: greedy `[ \t]+` swallows blanked code-span bytes, pushing cuts past end-of-string (so the boundary vanished) and overshooting the subject. Fixing both:

0 candidates — but that also lost the F15-4 real catch, because for `side='before'` the backward window excludes the `src/` scope phrase. Fixing:

F15-4 still not caught. Let me trace it:

The docs changed under me — the doc lane already corrected the F15-4 claim. Let me verify the three named claims still exist, then build the discrimination proof:

All three claims intact. Now let me build the discrimination proof. First, pick subjects I can verify:

It discriminates, but 2 of 4 false claims escaped: `MessageFactory does not exist` puts its subject *before* the verb. That's a real grammar gap. Let me close it narrowly:

4/4 false caught, 5/5 true silent, all 4 regression shapes silent with the right reasons. Now fix the empty filename for out-of-tree paths, and update `--list` and the stale notes:

Now update `--list` to document the grammar, and correct the stale exit-policy note:

Now the full verification sweep — gates, per-claim proof, and the `--strict` path:

Two remaining candidates — and both are false positives of the same family. `**`-markers block sentence boundaries, and `delete()` on a *table* is a table op, not a PHP method:

Now the table-scope case — `no delete() on tf_messages` is a table op, not a PHP method:

CLEAN across the default scan set. Now re-verify the discrimination proof still holds after these last two fixes:

Now prove the gate can actually fail — a gate never observed red is not a gate:

`EXIT_UNMEASUREABLE` is genuinely undefined at runtime — that LSP diagnostic was not stale noise. Let me check whether it pre-existed:

Pre-existing spelling mismatch in a file I own — `EXIT_UNMEASURABLE` declared, `EXIT_UNMEASUREABLE` used, so the promised exit 3 was a fatal255. Let me check all occurrences:

I had it backwards — the declaration has the B, the usage doesn't. Fixing:

Exit 3 as documented, not a fatal 255. Now the repo gates:

phpstan analyses `src` only, so the `preg_*` hits are out-of-scope (bin may use them). But let me clean the 5 real notes — 2 are in code I rewrote:

Lines 675/676 are pre-existing `TreeIndex` code I never touched. Let me review my restructured scan loop end-to-end:

Now capture the exact per-claim explanations for the evidence file:

fidelity-audit gets the generic reason. Let me split that reason so it distinguishes "all spans were citations" from "no code span at all":

Re-verify the discrimination corpus and gates after that last change, then write the evidence file:

**Candidate count: 16 → 0** (`--path=docs`: 0 flagged, 106 suppressed, exit 0; default scan set: 0 of 185, exit 0).

**The three named claims:** `docs/decisions.md:272` **no**; `docs/schema/decomposition-footprint.md:40` **no**; `docs/schema/fidelity-audit.md:114` **no** — each suppressed under a distinct named reason (`id` is a SCHEMA noun / subject is a HOST FACT / assertion names no code span).

**Discrimination:** yes — 4/4 planted FALSE claims flagged (class, path, command, and the definite `X does not exist` form), 5/5 planted TRUE claims silent, and all three gate-failure paths observed red (exit 1 strict, 2 usage, 3 unmeasurable).

Three things you should know beyond the ask:
- I found the tool was also flagging **ten more false positives you hadn't read** (same family, e.g. "There is no `service()` on `NotifyService`" answered against `AppCommand`'s `service()`). Fixing those is why the count went 16 → 0 rather than 16 → 13.
- A pre-existing bug in an owned file: `EXIT_UNMEASURABLE` was misspelled at its use site, so the documented exit 3 was a PHP fatal 255. Fixed, and observed red→green.
- Exit policy left at report mode as instructed, and the source now says *why* it stays there: "0 findings after removing false positives" is indistinguishable from "0 sensitivity", and the proof is a 9-claim corpus whose answers I chose. I also recorded honestly that the one in-repo real catch (F15-4 in `docs/usage/live.md`) was rewritten by the docs lane mid-session, so that behaviour is argued, not re-measured.
