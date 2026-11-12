In /home/me/Documents/projects/teleframe, resolve the LAST open decision on the F13 auto-dump work: what the package schedule default should be. A previous lane deliberately did not decide this, and I want the decision DERIVED FROM THE REPO rather than guessed. If the repo does not actually settle it, say so and give me the one question that would.

BACKGROUND, measured. The audit flagged that the store auto-dump default was an unenforced recommendation — docs said the package default schedule was on, code had it off. A fix lane made the DECLARATION coherent (evidence: .brain/evidence/2026-10-15-fix-f13-1-dump-default.md): the watchdog now fires only when an external trigger is declared, so "dump disabled" cannot leave a watchdog armed forever. That lane deliberately left the DEFAULT POSTURE untouched, and said so: turning the package schedule on by default is a DISK-QUOTA decision, not a documentation one, and it conflicts with an explicit earlier "dump disabled" instruction.

WHAT TO DO:
1. Read .brain/evidence/2026-10-15-fix-f13-1-dump-default.md, the F13 section of .brain/evidence/2026-10-15-fan-in-wave1.md, the relevant lines in .brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md, and docs/decisions.md. The operator's own words outrank any doc.
2. Find the actual current default: the config key(s) in src/Laravel/config/teleframe.php and whatever the Tstore/store command reads. Report the exact key and its current value.
3. Decide, on the evidence, which of these is true and implement it:
   (a) the operator asked for the package schedule ON by default → set it on, update the docs to match, and say which line of the verbatim drove it;
   (b) the operator explicitly chose OFF, or the repo is genuinely silent → leave the default OFF, but make the docs state it unambiguously as a deliberate choice with the reason, and make the ENABLED path proven by a test so "off" is a decision rather than an oversight.
   Either way the outcome must be: a reader of the code and a reader of the docs get the same answer.
4. IMPORTANT: if you set anything ON by default, you must show it is SAFE — that enabling it cannot start dumping on a host that has not opted in, that the quota story is documented, and that the store package tests still pass. Do not turn on a behaviour that fills someone's disk.

PROOF, pasted: the exact config key before and after, the doc line before and after, and `timeout -k 5 400 vendor/bin/phpunit tests/Store` green. Also `timeout -k 5 200 vendor/bin/phpstan analyse --level=5 --no-progress src/Laravel` exit 0. If you did not change behaviour, say exactly what evidence settled it and paste the quote.

CONSTRAINTS: every command carries `timeout -k 5 <secs>`. Never run the full suite. Do not commit. Never widen src/Teleframe/Warm/LiveEndpointPolicy.php. Do not touch .env.

Own ONLY the F13 auto-dump config/docs/tests. Do not edit store credentials or vault code.

Write .brain/evidence/2026-10-16-resolve-f13-default.md and reply with only: the decision (a or b) in one line, the verbatim quote or doc quote that settled it, the config key before→after, and the tests/Store result.

I'll start by reading the evidence files and the verbatim.

Let me search the verbatim archive for the "dump disabled" instruction the prior lane cited, and check the actual dump-path preconditions.

Now let me measure the exact current state and check whether any doc still claims ON.

Let me measure the safety preconditions — what actually happens if the trigger were ON on a stock install.

Let me sweep for any remaining doc/code incoherence on the default posture.

Let me verify whether the safety argument for OFF is actually *proven* by an existing test, or is currently just an assertion.

Critical finding: the "dump disabled" instruction the prior lane cited may not be operator words. Let me verify authorship.

I now have the decisive evidence. Let me verify the stock-install safety argument empirically before deciding.

I have the decisive evidence. Let me read the watchdog test and get a baseline.

I have the decisive evidence. Let me verify the safety facts empirically before deciding.

I have the decisive evidence. Let me establish a baseline and verify my key empirical claim.

Baseline is green (tests/Store 580 OK, phpstan exit 0). Now let me verify my key safety claim by reading the actual dump path.

Two decisive checks: is the "dump disabled" instruction actually operator words, and is the safety claim proven by any test?

Let me check the enabled-path test is actually green, and inspect remaining doc context.

Decision evidence is complete. Let me verify my key safety claim empirically — that an *armed* trigger on a stock install still cannot dump.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent session hit an upstream 400 and the child was canceled mid-task. Resume with all prior context intact.

I'll assess what exists on disk, then finish. Let me check for partial work from the interrupted run.

No partial work from my run exists (evidence file absent); the modified files are prior-lane F13-1 work. Let me examine the Store-side test wiring I can reuse.

Baseline green, no partial work from my run. Let me confirm the namespaces I need for a Store-side safety test.

I have the decisive evidence. Let me verify the last two facts needed for the safety test.

I have all the evidence. Let me read the rest of the test I'll model mine on.

I have all the evidence I need. Let me check the test base classes before writing.

I have all the evidence. Baseline is green. The decision is **(b)**, and here's the decisive finding:

I have the decisive evidence. The key finding: the prior lane's justification cites an **agent-authored ledger ruling**, not operator words. Let me verify that authorship claim precisely.

I have the decisive evidence, and it **overturns the prior lane's premise**. Let me verify the safety claim empirically before writing any doc that asserts it.

LSP error is in an untouched file (stale-autoload noise per AGENTS.md). Let me run the new gate.

4 green. But a gate never observed red is not a gate. Let me falsify both halves.

Now the gate must go RED — this proves the safety argument is load-bearing, not decorative.

The gate is genuinely falsifiable — RED observed. Note what it revealed: with a real driver, the dumper **actually forked `mysqldump` against the live host DB**. Restoring now.

Green restored, config byte-identical. Now the docs must state the ruling unambiguously.

The doc table is good but doesn't state *why off is the chosen default*. Let me record the ruling in the module page.

Now let me record the ruling in the decision log, where a reader looks for "why".

I'll append the new decision as D-046 at the end of the file instead.

Now the full proof: tests/Store green and phpstan clean.

`tests/Store` green: 584 tests (was 580, +4 new), exit 0.

All gates green. Now the evidence file.

Let me verify I changed only what I own.

`src/Laravel/config/store-backup.php` shows modified — but that's prior-lane F13-1 work. Let me confirm I added nothing to it.

Confirmed: zero config values changed by me. Not committed, per constraints.

**Decision: (b)** — the package schedule default stays OFF; behaviour unchanged, but "off" is now a recorded, gated decision.

**The quote that settled it — and it overturned the premise.** The brief said the prior lane deferred this because ON "conflicts with an explicit earlier *dump disabled* instruction." That instruction **is not operator text**. It lives at `.brain/verbatim/2026-09-27-notes.md:1885` inside an **agent dispatch prompt** addressed *"## YOUR SLICE: two schedule seams build a publisher and never ARM it"*. So there is no operator instruction choosing OFF — and none requiring ON. What settled it instead is measured: a stock install ships `database.driver = ''`, so the dumper **throws naming the key** at dump() time, while arming the trigger *also* arms the watchdog expectation. ON would buy a heartbeat that structurally cannot arrive. The verbatim's modal is **"can"** (*"so it can simply dump"*) — a capability, which is exactly what ships.

**Config key:** `teleframe.store.backup.schedule.package_schedule.enabled` — `false` → **`false`** (unchanged; `store-backup.php:133`).

**Doc line:** `docs/usage/store-backup.md` gained a headed subsection **"### The default is OFF by decision, not by omission"** with both reasons, plus new **`docs/decisions.md` D-046**. A reader of the code and of the docs now get the same answer.

**tests/Store:** `Tests: 584, Assertions: 2840, Skipped: 5` — exit **0** (580 → 584 with the 4 new gates). `phpstan src/Laravel` exit **0**.

Two things worth flagging: the gate was **falsified**, not just asserted — setting `'driver' => 'mysql'` turned it red and the dumper actually forked `mysqldump`, returning `1045 Access denied for user 'codeh'@'localhost'`, i.e. it reached for the live DB (restored byte-identical; that probe was not hermetic). And the risk direction is the opposite of what was assumed: default-on would **not** fill a disk — it's refused before any byte is spooled. The cost is a permanently red job plus a guaranteed false `backup.missing`.

**The one question that would flip it:** on a default `composer require`, should the package arm the dump *and* the alarm — an unconditional daily dump? That's a host disk/ops choice, recorded in D-046 rather than inferred.
