In /home/codeh/Documents/projects/teleframe, build the check that catches the single most expensive friction class in this repo: DOCS AND LEDGERS THAT CLAIM A THING DOES NOT EXIST WHEN IT DOES.

WHY THIS EXISTS — measured today, not hypothetical. Of the six V1 capability audits run this week, THREE found exactly this: the ledger and the docs asserted a surface was absent while 59 files shipped it. Examples you can read for yourself in .brain/evidence/2026-10-15-v1-5-audit.md (which lists three refuted ledger claims with file:line), .brain/evidence/2026-10-15-v1-3-audit.md and docs/usage/passport.md. A stale claim is not a cosmetic problem: it is what caused the top-priority "security finding" of the entire cycle to be investigated three times before it was found to be already fixed.

DELIVERABLE: `bin/check-claim-drift.php`. It scans documentation and ledger files for assertions that a named capability, class, method, command, config key or file does NOT exist, and verifies each against the actual tree, reporting any claim the tree has outgrown.

Design constraints you must honour:
- It must be CONSERVATIVE. A false positive trains the operator to ignore it, which is worse than the bug it hunts. Only flag a claim when the claim names something specific enough to verify and the tree positively contradicts it. When in doubt, stay silent — but count what you suppressed and print the count, so silence is auditable rather than invisible.
- Patterns to recognise include phrasings like "not implemented", "does not exist", "no such", "is not shipped", "not available", "TBD", plus the reverse form "never used" / "zero call sites" / "no construction site" — the last group matters because this repo has twice shipped a class with no call site and once claimed a decryptor was dead when it shipped.
- For each flag, print file:line, the claim text, and what the tree actually shows. That trio is the deliverable; a bare filename list is useless.
- Support `--list` to show what it recognises without running, and a `--quiet` flag.

Constraints: this is bin/, so regex is allowed here, but keep it to clearly readable patterns with a comment each. Zero new dependencies, plain PHP. Never read .env values. Never execute anything from a doc claim — verify by reading the tree, never by running a command a document suggests. Do not commit.

PROOF, not assertion: run it and paste the REAL output. Then prove it discriminates — feed it a temporary copy of a doc containing a claim you know is false and show it flags it, and one containing a true claim and show it stays silent. Both halves, pasted. A checker nobody saw catch something is not evidence.

Write .brain/evidence/2026-10-15-claim-drift-checker.md with the design, the real output, and both discrimination cases. Reply with only: how many claims it flagged in the real tree, the number it suppressed, and one line confirming both discrimination cases passed.

I'll start by reading the evidence files that motivated this check, then study the repo's existing gate conventions.

Rich evidence. Now let me study the V1-3 audit, the passport doc, and the closest existing gate (`check-public-surface.php`) for conventions.

Let me honour the AGENTS.md probe contract and simultaneously survey the real corpus of negation claims — patterns must be measured, not guessed.

Stack is absent locally and not at the probed global roots — let me confirm where it resolves, set the goal, and survey the in-scope corpus.

LAW 18 is directly on point for building a gate. Let me read it.

LAW 18 binds this gate: resolve ROOT from the invocation, never `dirname(__DIR__)`, and the discrimination cases the operator asked for *are* the law's canary. Now the corpus survey — patterns must be measured.

Now let me check the concrete verifiable subjects against the real tree, and read the contexts that decide flag-vs-suppress.

Real drift is surfacing. Let me verify each candidate against the tree precisely.

Let me measure the deadness cases precisely — this decides whether a rule can be both useful and non-noisy.

Confirmed: `fkViolations` claim is scoped-to-MySQL (true), `IdentityLock` has zero construction sites (true), and `setPassportDataErrors` exists only as a **JSON schema string**, not a PHP implementation. That last one is the key honesty rule. Let me check bin/ conventions and PHP.

I have everything I need. Writing the checker now.

Syntax errors from a broken global cache and a nonexistent accessor. Let me fix them.

Now let me clean up that block properly.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent HTTP 400 canceled the child; bin/check-claim-drift.php is written, finish the real run, the discrimination cases and the evidence file.

The gate runs but is **far too noisy — 107 flags, most of them false positives**. That is exactly the failure mode the brief warns about. Root causes are diagnosable from the output:

1. **Subjects are pulled from the whole paragraph, not the claim** — `docs/scaling.md:9` "There is no shared event loop" stole `call()` from `callMany()` in a different sentence. Unsound attribution.
2. **Method existence isn't scoped to the named class** — all four `service()` claims are *true* (I verified `StoreService`/`AppRuntime`/`NotifyService` lack it); the gate matched an unrelated `service()` in `AppCommand.php`.
3. **Qualifiers ignored** — "there is no Laravel `Vault` facade" is true; the gate saw a `Vault` *service*.

Let me fix the root causes rather than filter the symptoms.

Now I'll rewrite the matching core to fix the root causes: sentence+segment scoping, class-qualified method binding, qualifier awareness, and scope-honouring deadness.

Both confirmed true claims. Now the corrected implementation:

Down from 107 to 8. Let me inspect all eight and judge each.

Root cause of the remaining noise found: `/u`-flagged splitting corrupted byte offsets, so clause boundaries failed and subjects leaked across clauses. Let me fix that properly with a byte-safe clause scanner, plus three targeted correctness fixes.

Now the three targeted correctness fixes: ownership binding, `::class` exclusion, and path subject precision.
