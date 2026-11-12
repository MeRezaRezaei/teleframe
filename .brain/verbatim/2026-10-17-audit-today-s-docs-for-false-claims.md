In /home/codeh/Documents/projects/teleframe, AUDIT the documentation that was changed TODAY for claims that are now false, and fix only what you can prove false. Another lane owns bin/check-claim-drift.php; you own docs/ only.

BACKGROUND — today three doc-affecting changes landed, all uncommitted in the working tree:
1. `docs/usage/store-backup.md` gained a subsection "The default is OFF by decision, not by omission", and `docs/decisions.md` gained **D-046**, both about the auto-dump default (`teleframe.store.backup.schedule.package_schedule.enabled`).
2. `docs/decisions.md` and `docs/schema/fidelity-audit.md` were read (not necessarily changed) while resolving the F13 posture.
3. The mirror fix changed `src/Laravel/MirrorIngesterFactory.php` (a `is_subclass_of(..., Model::class)` guard) — the docs may describe the Models/ enumeration and its old guard.

YOUR JOB — find statements in docs/ that the current tree now CONTRADICTS:
- Run `timeout -k 5 60 git diff --stat docs/` FIRST to see exactly which docs changed today, and read those diffs. That is your primary target.
- Then check those docs' factual claims against the code as it is NOW. Examples of the kind of thing worth checking: does `store-backup.md` name the config key with the EXACT path the code reads (`teleframe.store.backup.schedule.package_schedule.enabled`, merged from `src/Laravel/config/store-backup.php` — NOT `teleframe.backup.…`, which is a dead prefix); does D-046 restate the decision correctly; does any doc still claim the old `class_exists()` enumeration guard.
- Be alert to the specific trap that bit the orchestrator today: `src/Laravel/config/teleframe.php` is a DIFFERENT FILE from `src/Laravel/config/store-backup.php`. The provider merges the LATTER at `teleframe.store.backup`. A doc naming the former's path would be wrong.

RULES:
- Fix ONLY what you can PROVE false against the tree. If a claim is merely stale-but-defensible, say so and leave it.
- Do NOT rewrite docs prose to sound better; do not restyle. Change only the factually wrong part, minimally.
- If you find nothing false, that is a real and acceptable answer — report it plainly. Do not invent work.

PROOF, pasted: for each correction, the doc line before, the tree evidence that makes it false (file:line), and the line after. Plus `timeout -k 5 180 php bin/check-claim-drift.php --path=docs` before and after, noting the candidate count — a DROP is good evidence, an unchanged count means you changed nothing measurable, which is fine to report as-is.
Then run the doc-related test if one exists for these files; if none, say so. Do not run the full suite.

CONSTRAINTS: every command carries `timeout -k 5 <secs>`. Do NOT touch bin/check-claim-drift.php. Do not commit. Never hand-edit `src/Schema/Generated/**`.

Write .brain/evidence/2026-10-16-docs-today-audit.md and reply with only: how many docs you checked, how many false claims you found and fixed (list each in one line with the evidence), whether the candidate count changed, or the plain statement that you found none.

I'll start by setting the goal, then look at exactly what changed today in docs/.

Baseline captured: 16 candidates, 90 suppressed. Now reading today's doc diffs.

Config merge at `teleframe.store.backup` (StoreBackupServiceProvider.php:100) and `database.driver` `''` at :306 — both confirm. Now the other five docs.

Potential finding in `docs/backup.md`. Verifying whether the code reads `peer_type`/`peer_id`/`premium` from a backup set row at all.

Now verifying `app-framework.md`'s new §0 claims against the tree.

Now finding the doc-assertion tests.

Verifying the remaining backup.md claim set, then running the doc tests.

Two drift candidates land in today's docs. Checking them.

Confirmed false at the leaf and end-to-end. Now the `store-backup.md` restore claim.

Now a systematic sweep: every config key path named in the 7 changed docs, validated against the code.

`observe` exists on `Teleframe`, not `HandlerRegistry`. Checking whether that README fragment predates today.

Three provably-false claims found. Making the minimal fixes.

Now re-running the drift gate and the doc tests.

The 4 dropped candidates are in files I never touched — investigating before I report that as a result of my edits.

The other lane is mid-edit on `bin/check-claim-drift.php` (fatal at :1155) — that explains the count churn, not my edits. Waiting for it to settle.

Now a true apples-to-apples with the *current* tool version: revert my 3 edits, measure, restore, measure — with a tool hash check to prove the comparison was sound.

Clean result: with an identical tool hash, **3 → 3 candidates, list identical** — the earlier 16→12 was the owning lane's in-flight rewrite, not my fix. Verifying my edits landed and re-running the doc tests.

Now writing the evidence file.

The four docs I did not edit retain their exact session-start diff stats (49 / 150 / 71 / 51) — scope held.

**7 docs checked** (all `git diff docs/`); 3 false claims found and fixed:

1. **`docs/usage/live.md:186`** — "nothing in `src/` invokes `decryptDataCredentials()`/`decryptFileCredentials()`". False: `src/Teleframe/Passport/PassportDataEnvelope.php:103` and `PassportFileEnvelope.php:233` call them, reached from `PassportDocumentResolver.php:191,330`. Fixed to say `src/` *does* reach them and the bullet is about the lane, not dead code.
2. **`docs/backup.md:106`** — "The shipped defaults are in `config/teleframe.php`" for `peer_type`/`peer_id`/`premium`. False: `config/teleframe.php:503-513` ships only `paths`/`excludes`; the three defaults are applied at `TeleframeServiceProvider.php:518,525` and `BackupRunner.php:611-613`. Provenance sentence corrected; the table's **values** were all correct and are untouched.
3. **`docs/usage/README.md:31`** — "`HandlerRegistry` (`on`/`onMessage`/`observe`)". False: `HandlerRegistry` has only `on()`/`onMessage()` (`:61`,`:79`); `observe()` is on `src/Teleframe/Teleframe.php:132`. Reattributed.

**Candidate count did not change.** It moved 16→12→3 during the session, but that was `bin/check-claim-drift.php` being rewritten under me by its owning lane (one run died with a fatal at `check-claim-drift.php:1155`). Measured properly — same tool md5 `8888321a…` for both runs, my edits reverted then restored around them — it is **3 candidates / 103 suppressed before and after, candidate list byte-identical**. None of the three false claims was among them.

**The named traps did not fire:** `store-backup.md` and D-046 both name the exact key `teleframe.store.backup.schedule.package_schedule.enabled` (merge at `StoreBackupServiceProvider.php:100`), no `teleframe.backup.…` dead prefix appears, and no doc claims the old `class_exists()` mirror guard. D-046's measured facts (`store-backup.php:306`, `registerDumper()` at `:140-164`) and both verbatim citations are exact.

**Tests:** `AppFrameworkDocNamesTheCapabilityTest` + `TelegramAppIntegrationDocExampleTest` + `BackupDriverDocClaimsTest` → OK (14 tests, 1485 assertions); `StockInstallDumpTriggerDefaultPostureTest` → OK (4 tests). No test asserts on `live.md`, `decisions.md` or `store-backup.md` — that gap is why Fix 1 sat unnoticed.

Evidence: `.brain/evidence/2026-10-16-docs-today-audit.md`. Not committed; `bin/` and `src/` untouched.

<goal_continuation>
<progress_budget>
turns_remaining: 39
tokens_remaining: 254269
cost_remaining_usd: 5.00
elapsed_seconds: 290
</progress_budget>
Continue the next concrete step; inspect and repair failures.
Completion format—consecutive plain lines; no Markdown/backticks/blank line:
[goal:evidence] <proof>
[goal:complete]
Need user input? State why before [goal:blocked].
</goal_continuation>
