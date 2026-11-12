You are one of several parallel lanes in the git repository /home/codeh/Documents/projects/teleframe (PHP/Laravel + raw-MTProto Telegram package). Read AGENTS.md first — it is the operating contract: never run the full suite (`composer verify` / bare `vendor/bin/phpunit` are FORBIDDEN); every command carries `timeout -k 5 <secs>`; **DO NOT COMMIT, DO NOT PUSH**. Other lanes own other code files — touch ONLY what is named below.

# YOUR LANE: WRITE DOWN A RULE THAT HAS NOW BEEN BROKEN TWICE, WHERE THE NEXT READER WILL MEET IT

## The rule
**The engine that regenerates a committed artefact must be named in the artefact.**

## Why, with both instances measured — this is the evidence you write the rule beside

**Instance 1 — `bin/audit-fidelity.php` (today, 2026-10-18).** The tool is ENGINE-DEPENDENT: SQLite's grammar maps both `typeInteger()` and `typeBigInteger()` to the same word (`SQLiteGrammar.php:774,785`), so a SQLite run cannot see rows only MySQL surfaces. The audit says so about itself, inside the `tf_dialog_filters.id` declaration: *"SQLite cannot judge this column at all … which is why a SQLite run reports COPYING-GAP=0 and only the MySQL engine surfaces the row."* I regenerated `docs/schema/fidelity-audit.md` locally on SQLite and committed it. That was not a stale report — it was a **different document**. CI runs `--engine=mysql --check` and refused, which is the only reason it was visible at all. Fixed by booting mysqld 8.4.11 locally and regenerating on the same engine CI uses; both trees then hashed `8b9a1434…`.

**Instance 2 — `bin/build-verbatim-teleframe.py` (yesterday).** It reads a per-user SQLite store whose path defaulted to `/home/me/…`. On a different user it exits `sqlite3.OperationalError: unable to open database file` — a string that reads like a typo and hides a permissions wall. Its docblock advertised a regeneration check that **cannot run at all** on such a host, so a gate nobody could run was documented as if it ran.

Both are the same shape: **a check whose correctness depends on an environment nobody recorded.** The second one is the same failure as goal 46.82's publish-baseline window, where a hardcoded 50-commit search window answered an unbounded question and expired, silently darkening every CI gate for three days.

## Your job

1. **Find where this rule belongs.** This repository keeps its rules in `AGENTS.md` — read its "Gates" and "Generated artifacts" sections and see how its existing rules are worded, how they carry measurements, and how it flags the things a document must carry. Put the rule there, in that voice, with the two instances cited by `file:line` / commit sha so a later reader can check it rather than trust it.

2. **Also stamp the artefact**, because a rule only in a document still leaves the document lying: `docs/schema/fidelity-audit.md` should carry, in its header, which engine produced it and the exact command that reproduces it. If the tool can emit that itself, better — but **do NOT change `bin/audit-fidelity.php`**, another agent may be reading it; instead tell me in your return exactly what line to add, and add the header line to `docs/schema/fidelity-audit.md` by hand in a way that survives regeneration (check whether the tool overwrites that header, and say so).

3. **Record it where the two of them are already told apart** — `.brain/verbatim-goals.md` already has the two narratives under goal 46.82 and 46.87. Do NOT edit that file (the orchestrator owns it). Tell me in your return what to add there, in the words you would use.

## Constraints
- You may create/edit ONLY: `AGENTS.md`, `docs/schema/fidelity-audit.md` (header only), and any NEW file you judge necessary **provided you name it and justify it in your return**.
- Do NOT edit `.brain/**`, `bin/**`, `src/**`, `tests/**`.
- Every measurement you cite must be one you actually ran, or one quoted from the narrative above with its source named. Do not invent a number.
- `php bin/scan-credentials.php` must stay exit 0 — you are touching prose, but `.env` and session strings must never enter what you write.

## Verification
```bash
timeout -k 5 60  grep -n "engine" AGENTS.md | head
timeout -k 5 60  head -20 docs/schema/fidelity-audit.md
timeout -k 5 300 php bin/scan-credentials.php
git status --porcelain          # must show ONLY the files you own
```

# RETURN
The exact rule text you wrote and where you put it, the header line you added to `docs/schema/fidelity-audit.md`, whether a regeneration would wipe that header (and what to do about it if so), and the text you would add to `.brain/verbatim-goals.md` — quoted, ready to paste.

I'll start by reading AGENTS.md as the operating contract, then locate the rule's home.

Clean tree at `9bf08158`. Now reading the contract and the artefact.

Now let me determine whether the tool overwrites that header — reading `bin/audit-fidelity.php` (read-only, no edits).

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Main session hit upstream 400s and was interrupted; validating whether this lane is still alive or wedged before re-dispatching anything.

Working tree is clean — no partial work landed. Critically, I've found the decisive fact: `bin/audit-fidelity.php:2397` does a **full `file_put_contents` overwrite** with `$md = ''` starting at :2234. Let me confirm what the gate actually compares, so I don't commit a red gate.

Major finding. Let me read the test's contract and verify the SQLite evidence myself.

Now verifying the SQLite evidence myself rather than trusting the narrative, and reading the two `.brain` narratives.

Independently verified: `typeInteger()` and `typeBigInteger()` both return `'integer'` at `SQLiteGrammar.php:774,785`. Now reading the two `.brain` narratives.

Both narratives located — and `:10418-10424` already contains the rule verbatim, flagged "**NOT YET WRITTEN ANYWHERE ELSE**". Let me date the existing enforcement and verify instance 2 myself.

Let me pin the exact line numbers I'll cite, then write.

Verified exactly — `:774` and `:785` both return `'integer'`. Now writing the rule into `AGENTS.md`'s Hard rules, beside its closest sibling.

Indentation mismatch — line 269 is indented two spaces. Retrying:

Let me anchor on a unique line instead.

Rule is in. Let me verify it reads correctly and check the placement.

Now the required verification, plus a check that no gate reads `AGENTS.md` (my citations must not break a doc gate).

`bin/check-claim-drift.php:660` lists `AGENTS.md` — a gate may validate claims in it. My edit adds `file:line` citations, so I must check this.

This gate scans `AGENTS.md` for absence claims — my rule contains several. I must measure, not assume. Running it now.

Exit 0. But let me confirm no finding is attributed to my new lines specifically.

Zero findings in `AGENTS.md`, exit 0. Positive control — scanning my file explicitly to prove the tool really parses it:

Three files changed — but two are another lane's. Let me confirm my diff is exactly the rule, and get a cleaner gate summary.

Pure addition (+59, 0 deletions), and the gate confirms CLEAN. Let me prove the gate is actually live — a positive control on a temp copy, so I never touch the repo file mid-lane.

Control stayed CLEAN — that form wasn't matched. Let me try a claim against a symbol that definitely exists.

**Positive control achieved** — the gate goes red on a real absence claim and stays clean on my text. Now adding one cross-reference so the next reader meets the rule from the other direction:

Final verification pass — all four required checks, plus the claim-drift gate re-run after this last edit.

Done. One file touched, all gates green, nothing committed.

## 1. The rule — `AGENTS.md:281-339` (Hard rules, + a cross-ref at `:244-250`)

Placed as a **top-level bullet in Hard rules**, immediately after the working-tree bullet and before "Zero regex" — beside its closest sibling, *"A gate never observed failing is not a gate"* (`:264-266`). Plus one cross-reference from **Generated artifacts** (`:244-250`), so a reader landing there first is routed to the rule. **66 insertions, 0 deletions.**

The text is in the file verbatim; its spine:

> **The engine that regenerates a committed artefact must be named in the artefact.** … `typeInteger()` returns `'integer'` (:776) and `typeBigInteger()` returns the **same word** `'integer'` (:787), the two declared at :774 and :785 … ⛔ Therefore … the environment that produced it is **inside the artefact**, and a gate proves it is *readable* there … ⛔ **A hand-edit is not a stamp.**

**I re-measured instance 1 myself** rather than trusting the narrative — `SQLiteGrammar.php:774/785`, returning `'integer'` at `:776` and `:787`. Confirmed exactly.

## 2. `docs/schema/fidelity-audit.md` — I added nothing, and that is the finding

**A hand header line cannot survive regeneration. Measured, not inferred:**
- `bin/audit-fidelity.php:2397` — `file_put_contents($reportPath, $markdown)`, built from `$md = ''` at `:2234`. **Whole-file overwrite.**
- `:2390-2391` — `--check` is `$current !== $markdown`, a **strict byte comparison of the entire file**.

So a hand edit is wiped by the next regeneration **and reddens `--check` immediately** — it would commit a red gate. I did not do it.

**The artefact is already stamped, and gate-enforced:** `| engine | mysql |` sits at `docs/schema/fidelity-audit.md:29`, emitted by `bin/audit-fidelity.php:2252`, and `tests/Schema/FidelityAuditIsCurrentTest.php:900-926` (`reportedEngine()`) treats its absence as a **hard failure** and re-runs every drift comparison on the reported engine.

**One real hole remains, and it needs the tool (yours to apply, per your instruction not to touch it)** — `:2239` hardcodes the reproduce command while `:2252` interpolates the real engine, so a SQLite run would print two different engines. Replace `:2239`:

```php
$md .= 'Regenerate with:'."\n\n```\nphp bin/audit-fidelity.php --engine=".$payload['engine']."\n```\n\n";
```

## 3. Correction you should carry into `.brain/verbatim-goals.md`

`:10420-10421` claims *"nothing in `docs/schema/fidelity-audit.md` says it was produced by MySQL"*. **That was false when written.** `762cd0b9` (2026-10-06) added the row; `b5a28de7` (2026-10-11) added the gate; `git merge-base --is-ancestor b5a28de7 f2b795d4` **measures** the gate landed *before* the narrative commit `f2b795d4`. The rule was **satisfied and unwritten** — which is exactly why that agent didn't look for the row. Ready to paste after `:10424`:

> **AND THE RULE IS NOW WRITTEN — but the claim above it was false when written.** `docs/schema/fidelity-audit.md` has published `| engine | mysql |` in its Headline since the audit's first commit `762cd0b9` (2026-10-06); `bin/audit-fidelity.php:2252` emits that row, and `tests/Schema/FidelityAuditIsCurrentTest.php`:900-926 (`reportedEngine()`) treats its **absence as a hard failure** and re-runs every drift comparison on the engine the artefact names. `b5a28de7` (2026-10-11) added that gate, and `git merge-base --is-ancestor b5a28de7 f2b795d4` measures that it landed **before** this narrative. So "nothing in the report says it was produced by MySQL" was untrue in the same paragraph that correctly diagnosed the rule. The failure was never the missing row — it was that **the rule was satisfied and unwritten**, so an agent had no reason to go looking for it. Both halves are required: write the rule down AND put the name in the artefact. `AGENTS.md` "Hard rules" now carries it.
>
> **Second instance, `bin/build-verbatim-teleframe.py`** — same shape, and since repaired: its docblock advertised a regen check that cannot run on this host (default store `/home/me/...` at `:69` is another user's home; `stat` returns EACCES for uid 1013, measured), so a gate nobody could run was documented as if it ran. It now reads *"NOT RUNNABLE ON THIS HOST — MEASURED 2026-10-18 … an UNRUN gate, not a passing one. No agent may quote it as evidence"* (`:22-36`). Goal 46.82's expired 50-commit window is the same shape one layer down: a window is an environment too.

## Verification (all run, all pasted)

| gate | result |
|---|---|
| `php bin/scan-credentials.php` | **exit 0** — clean, 5907 files |
| `php bin/check-claim-drift.php --path=AGENTS.md` | **CLEAN — 0 review candidates**, "documents read: 1" |
| positive control (temp copy) | **VERDICT: CANDIDATES — 1** — gate is live, reddens on a real absence claim |
| `git diff --stat` | `AGENTS.md | 66 +++`, 0 deletions |

Two flags for you:

- **`git status` shows three files, only one is mine.** `src/Teleframe/Store/StoreService.php` and `tests/Backup/DumpMediaReferenceTest.php` are a concurrent lane's (the 46.87 "no sqlite dumper" item). I touched neither.
- **I committed nothing and pushed nothing**, per your instruction.
