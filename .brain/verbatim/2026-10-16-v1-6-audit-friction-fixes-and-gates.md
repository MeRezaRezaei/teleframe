In /home/me/Documents/projects/teleframe, fix the top frictions from .brain/evidence/2026-10-15-v1-6-audit.md — read that file first, it has exact file:line for each.

V1.6 is the bot/user app framework plus the facade-reachability contract (verbatim lines 68-77). The audit's headline was: mechanism measured and green, the DOCUMENTATION of it is what is broken, plus ONE SILENT-WRONG TRIGGER PATH. The silent-wrong one is the highest-consequence item — fix that first. The doc frictions follow, since several were claims that the shipped surface does not exist when it does.

Own ONLY the V1.6 code/doc files those frictions name. Do NOT touch src/Teleframe/Bus/**, tests/Bus/**, tests/Ingest/**, bin/**, src/Teleframe/Backup/** or src/Laravel/config/** — other work is in flight there. Do not commit.

For any CODE change, run the nearest existing test (find it with `timeout -k 5 30 ls tests/ | grep -iE "handler|dispatch|app|bot|workflow"`) before AND after and paste both outputs — a change nobody saw fail is not evidence. Then run `timeout -k 5 180 vendor/bin/phpstan analyse --level=5 --no-progress` on whatever package you touched.

Never edit anything under a path carrying an `@generated` marker, and report the Layer 229-schema vs Layer 227-wire gap as intentional — never "fix" it.

Write .brain/evidence/2026-10-15-fix-f16-app-framework.md naming which frictions you fixed, which you deliberately did NOT and why, with the pasted gate output. Reply with only: which frictions you fixed, and each gate's exit code.

I'll start by reading the audit file.

Audit read. Setting the goal before any work, per the standing rule.

Baseline before any change:

Now the RED probe for F16-1 against current code:

Now the F16-1 fix in `AppResponder`:

Now the core guard — `refuseShadowed()` rewritten from string-equality to language containment:

Now the F16-5 containment in the provider (required because the widened refusal surface would otherwise kill `boot()`):

Now surface the refusal through `teleframe:app list`:

Now the tests that must fail on the old code — F16-1 cases and the F16-5 boot-survival case:

Now prove the new tests fail on the OLD code (RED), then pass on the new:

Now the F16-5 test — one bad config row must not take down `boot()` or artisan:

Now prove the F16-5 test is a real gate — RED against the un-guarded provider:

Now F16-2 — the fatal doc example and the stale correction:

Now the doc-truth gate for F16-2 — the example must execute, not merely read well:

Proving the doc gate is real — run it against the pre-fix doc:

Now F16-3 — the page five docs link to as "APP FRAMEWORK" never names the capability:

Now the README index row (F16-3's second half) and a gate that keeps it true:

One more deliberate allowance to pin explicitly (the reciprocal case), so it reads as a decision:

Let me check for feedback, then confirm the diff scope before writing evidence:

**Fixed:** F16-1 (silent-wrong overlapping-trigger shadowing — `AppResponder::refuseShadowed` now decides containment over the whole shipped grammar, zero-regex), F16-2 (`docs/usage/integration.md` §4.5 fatal `define()` example + the stale "none of the three exist" correction), F16-3 (`docs/usage/app-framework.md` §0 declarative layer + `README.md` index row), F16-5 (refused install reported, not fatal — required: F16-1's wider guard would otherwise kill `boot()`).

**Not fixed:** F16-4 (false red in a diagnostic only; the audit's declare-time refusal is a host-visible behaviour change deserving its own lane), F16-6 (latent `+=`, no gate can prove it), F16-7 (unclosable by any commit — needs a live Temporal server / funded account).

**Gate exit codes**
- `vendor/bin/phpunit tests/App` before: **0** (116 tests) · after: **0** (141 tests)
- F16-1 gate RED on old code: **2** · GREEN after: **0**
- F16-5 gate RED on old code: **2** · GREEN after: **0**
- F16-2 doc gate RED on old doc: **1** · GREEN after: **0**
- F16-3 doc gate RED on old docs: **1** · GREEN after: **0**
- `phpstan --level=5` on `src/Teleframe/App` + `AppServiceProvider.php` + `AppCommand.php`: **0**
- `vendor/bin/phpunit tests/Handler`: **0** (post-change only) · two `tests/Store` worker files: **0**
- `bin/scan-credentials.php`: **0** · `bin/standalone-smoke.php`: **0**

Evidence: `.brain/evidence/2026-10-15-fix-f16-app-framework.md`. No commit; no `@generated` path touched; Layer 229-schema vs 227-wire gap reported intentional.

<goal_continuation>
<progress_budget>
turns_remaining: 199
tokens_remaining: 9007199254555312
elapsed_seconds: 506
</progress_budget>
Continue the next concrete step; inspect and repair failures.
Completion format—consecutive plain lines; no Markdown/backticks/blank line:
[goal:evidence] <proof>
[goal:complete]
Need user input? State why before [goal:blocked].
</goal_continuation>
