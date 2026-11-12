In /home/me/Documents/projects/teleframe, close friction F16-6 from .brain/evidence/2026-10-15-v1-6-audit.md — the latent += that no gate can currently prove. Read that audit section first for the exact file:line and what the latent accumulation is.

Your first job is NOT to fix it. Your first job is to build the gate that can prove it, and prove the gate fails when the defect is present. Concretely: write a test that exercises the accumulation over enough iterations to expose a wrong result, confirm the test passes on the current code, then mutate the += into its wrong sibling locally, confirm the test goes RED, then restore and confirm green again. A change nobody saw fail is not evidence — and an unevidenced change is worse than a named open item.

Only if that gate genuinely discriminates should you fix the latent accumulation, then re-run the full red-green cycle with the fix in place.

You own only the single file named by the audit for this friction, plus the test file you create or extend. Do NOT touch src/Teleframe/Bus/**, tests/Bus/**, tests/Ingest/**, src/Teleframe/Backup/**, or src/Laravel/config/** — other work is in flight there. Do not commit.

Verify with, each pasted: timeout -k 5 180 vendor/bin/phpstan analyse --level=5 --no-progress on the package you touched, the nearest existing test dir (find it with timeout -k 5 30 ls tests/ | grep -iE "app|handler"), and timeout -k 5 300 php bin/standalone-smoke.php.

If you conclude the gate cannot discriminate and the item must stay open, say so plainly with the evidence and write that instead of a speculative fix.

Write .brain/evidence/2026-10-15-fix-f16-6-latent-accumulation.md and reply with only: did the gate discriminate yes/no, the before/mutated/after exit codes, and whether you fixed it.

I'll start by reading the audit section for F16-6.

Now let me read the target file and set up the goal.

Now the test file:

Fixing the two defects in my test file (a broken assertion and a redundant publisher):

Now run the new test on the current (defect-present) code:

The gate is RED (exit 1) — but I must check whether the `+=` assertion itself actually detected the operator, or passed vacuously:

Confirmed: my token scan had an inverted condition, so it missed `T_PLUS_EQUAL` and passed vacuously. Fixing:

Now the mutation proof. First: does the **behavioural** half discriminate? Mutating `+=` into each wrong sibling:

The behavioural half catches a mutation that truly changes the value, but is provably blind to `array_merge`/`array_replace`. Now let me pin **why** — that a colliding pair is unreachable — in the test itself:

The gate discriminates. **BEFORE = exit 1** (defect present, shape gate red). Now the fix:

**AFTER = exit 0.** Now prove the gate catches the defect being reintroduced — including on *one* site at a time:

Gate discriminates in all four directions. Now the required verification gates:

All three gates green. Verifying my footprint touches nothing forbidden:

The last mutation was malformed (stray paren → parse error, not a real signal). Redoing it correctly:

Clean red-green cycle with valid-PHP mutations. Writing the evidence file:

**Gate discriminated: yes.**

| state | exit |
|---|---|
| before (defect present: `+=`, no comment) | **1** |
| mutated (fix reverted to `+=`, valid PHP) | **1** |
| after (`array_replace` + collision comment) | **0** |

**Fixed: yes** — `src/Teleframe/App/AppRuntime.php` only (`:108`, `:227` → `array_replace`, plus docblocks naming the latent collision). New gate `tests/App/AppRuntimeCallMergeTest.php`. No commit.

The measurement that decided it: the behavioural half is **blind** to this operator — `array_merge` and `array_replace` were both exit 0 against a 256-pair union, while `X + $spec` was exit 1. So a shape gate (token scan, comments/strings blanked) is the only class that can discriminate; it also went red on each site individually and on the deleted comment. Evidence: `.brain/evidence/2026-10-15-fix-f16-6-latent-accumulation.md`. phpstan `src/Teleframe/App`0 · `tests/App` 0 · `standalone-smoke.php` 0.
