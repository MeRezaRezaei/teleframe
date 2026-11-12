In /home/codeh/Documents/projects/teleframe, add POSITIVE-EXISTENCE detection to bin/check-claim-drift.php. I measured the exact hole; you fix it.

THE HOLE, measured by me today:
```
$ cat /tmp/posprobe/p.md
The class `MeRezaRezaei\Teleframe\Mirror\Models\ThisModelDoesNotExist` is declared in this repository.
The gate script `bin/verify-nonexistent-gate.php` exists here.

$ php bin/check-claim-drift.php --path=/tmp/posprobe
VERDICT: CLEAN — 0 review candidate(s), 0 suppressed.
```
The tool read the file and said nothing at all — **0 suppressed**, meaning it never even considered those sentences. It is entirely ABSENCE-directed: it finds docs claiming a thing is GONE. It has no ability to find docs claiming a thing EXISTS when it does not.

That direction matters because the cycle's headline waste was exactly this class: the brief's top-priority "security finding" was a claim that had already been fixed and refuted three separate times. Absence claims got the tool; existence claims got nothing.

REQUIRED: detect a doc sentence that asserts a NAMED, RESOLVABLE subject EXISTS, where the tree does not have it. Scope guidance:
- Handle at minimum the two forms I planted: (a) a fully-qualified class in backticks asserted to be declared; (b) a repo-relative path like `bin/….php` asserted to exist.
- Mirror the tool's existing conservative posture: if the subject's KIND cannot be resolved from its own sentence, SUPPRESS with a counted reason. Do not guess. A gate that cries wolf is worse than no gate.
- A doc legitimately naming a class that does not exist YET (planned work, "we will add X") must not be flagged as drift — that is a FALSE claim, not a drift. If you cannot distinguish "asserts exists" from "will add", you must find a way to tell, or suppress. Report which you managed.
- Keep the existing exit policy: a REPORT (exit 0), `--strict` opts into gating. Do not promote it on your own judgement.
- Keep "silence is auditable": every suppression counted and listed.

PROOF — all four, pasted:
(a) the planted probe above now reports the two fabricated subjects as candidates, named;
(b) the SAME probe with the fabricated names replaced by REAL ones (e.g. a class that genuinely exists, a script that genuinely exists) stays silent — a detector that flags everything is not a detector;
(c) the real tree (`--path=docs`) does not go red — paste the candidate count before and after your change and account for every delta;
(d) a PLANNED-WORK sentence is not flagged. If you cannot achieve (d), say so explicitly and explain the ambiguity rather than shipping a check that flags intent.

CONSTRAINTS: every command carries `timeout -k 5 <secs>`. Never run the full suite. Do not touch docs/ (another lane owns it). Do not commit. `bin/**` may use preg_*.

Own ONLY bin/check-claim-drift.php and .brain/evidence/2026-10-17-claim-drift-existence.md.

Reply with only: whether the planted false subjects are now caught, the docs/ candidate count before→after, whether the planned-work case is handled, and one line on how you distinguish "asserts exists" from "will add".

I'll start by reading the existing tool.

Full tool read. Now baselines before touching anything.

Baseline captured: `docs → 42 files, 0 flagged, 106 suppressed`. Probe → 0/0. Now let me calibrate the existence phrasings against the real corpus before writing a pattern.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent session hit an upstream 400 and canceled the child mid-task. Resume with all prior context intact.

Nothing was modified yet — only reads. Let me capture the full **before** ledger so I can diff every delta afterwards.

Baseline ledger captured (`61/9/6/6/4/3/3/2/2/… = 106`). File unchanged. Now the implementation — first the new pattern family:

Now the intent guard and the resolvability rules — the two things that keep this conservative:

`array_merge` isn't a constant expression — switching to a memoized accessor:

Now carry the raw span through subject extraction, so an FQCN is distinguishable from a short name and a directory from a file:

Now the resolver itself — `verifyExistence()`, placed beside `verifyAbsence()`:

Now wire it into the scan. First the hit collection and the two new guards:

Now the dispatch branch and the TRUE-claim accounting:

Proof (a) lands. Now proof (b) — the same probe with **real** names — and (d), the planned-work case:

Proof (b): silent, and the tally proves both subjects were **resolved and found true** — not skipped. Now (d):

My planned-work probe was weak — most of those sentences never reached the existence patterns at all (so silence came from a pattern miss, not the guard). Two fixes: broaden `exists` to the bare verb so the tense pair is visible, and rebuild the probe as strict pairs.

Two real gaps exposed: `must be declared` isn't recognised as an existence assertion at all (a *silent* pattern miss rather than an auditable one), and my probe's own labels were tripping the guard. Fixing both:

The ledger got clipped by my own filter (it stripped count-`1` lines). Re-printing in full:

Proof (d) is exact: 7 prospective sentences silenced by 5 *named* frames, 5 present-tense partners flagged. Now proof (c) — the real tree:

One candidate on the real tree — and it's a **false positive** of a class this file already documents elsewhere: the span is the sentence's *topic*, not the verb's subject ("…`TStore::buckets()` … work before any credential **exists**" is about the credential). Closing that properly:

Now the call site passes the measured gap:

All three probes hold. Now (c) — the real tree, with the full ledger for delta accounting:

`docs/` is being actively edited by another lane (`git status` showed seven modified docs files), so a raw before→after diff would mix my delta with theirs. Let me isolate my change by running the **HEAD version** of the tool against the *same* current docs:

The tool is untracked (`??`), so there's no HEAD copy to diff against. I'll build an **absence-only** twin by surgically reverting just the two `allPatterns()` call sites, and diff the two ledgers over the *same* docs:

The absence-only twin reproduces **106/0 exactly** — so my change left the absence side byte-identical. But the ledger revealed a real accounting flaw: existence suppressions were being filed under *absence* reason strings (the shared `unresolvableSubjectReason`). Fixing that so the direction is legible:

Now the exact delta, per reason, absence-only vs full:

Every delta is now attributable. Four *absence* ledger lines still moved — I need to prove that's a labelling effect and not a behaviour change, so let me test a mixed-direction file on both builds:

Absence finding #1 is byte-identical across both builds. But the full build shows a category error: `exis-exists` also fires on "does **not** exist", re-examining an absence sentence in the wrong direction. Negated existence belongs to the absence family:

Now the `--list` catalogue, the direction-aware banner, and the file's own contract docs:

Now the report banner — an existence finding must not be described as a claim the tree "has outgrown":

Now the file's own contract — the header docblock and the exit-policy note:

All four proofs hold. Now the repo's gates (never the full suite):

All gates green. Now regenerating the absence-only twin from the **final** file so the delta I report is the real one:

The remaining movement is all *labelling* in mixed-direction segments — the historicised guard records existence sentences under absence reason text. Same fix, applied to the guard block:

Delta is now fully attributable: no absence line vanished, only two moved by one. Final proof sweep, captured verbatim for the evidence file:

I touched only `bin/check-claim-drift.php` (`prove-host-install.php` was already modified by another lane before I started). Now capturing the final proof sweep:

Now the evidence file:
