You are a Teleframe (PHP/Laravel Telegram MTProto package) coding agent in /home/me/Documents/projects/teleframe.

CHILD LEVEL: L1. You own ONE goal end to end: two mirror defects found while wiring the collection caller — a paginated slice that places no rows, and an uncaught exception on a reachable payload. You MUST NOT expand beyond these two. You MAY spawn at most TWO nested subagents (L2), one per defect — they are genuinely independent, so dispatch them in PARALLEL. Do not nest deeper. Keep briefs SHALLOW — shallow-briefed agents return in 2-8 minutes; deep-nested ones ran 50+ minutes and got killed.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it.

Two defects, reported (not fixed) by the previous agent. Verify each yourself before fixing; the accounts may be partly wrong.

**DEFECT A — a paginated slice places nothing.** The catalog's `tf_saved_dialogs.sources` names only `ctor: "messages.savedDialogs"`. But `messages.getSavedDialogs` is PAGINATED and returns a **slice** constructor on subsequent pages. A slice response inserts 0 rows — so the very first page mirrors and every subsequent page is silently lost. A multi-page collection therefore captures only its head. Fix: declare the slice carrier too (and any other paging constructor the scheme actually defines for it), and prove a slice response places rows.

**DEFECT B — an uncaught exception on a reachable payload.** `starGiftUnique` carries `availability_issued:int`, which has no column in the shipped DDL. `MirrorFactWriter` catches only FK / NOT-NULL violations and RETHROWS everything else, so a `QueryException` escapes `ingest()` and the call blows up. The parent row lands first, so the failure is partial and confusing. The previous agent noted this is reachable from a real account with collectible gifts — i.e. by exactly the `payments.getSavedStarGifts` call that was just made well-formed, so it is now live.

THE DEEPER QUESTION ON B, which is the part that matters: is an unknown column in a payload a per-type problem, or is `MirrorFactWriter`'s catch policy wrong in general? A payload legitimately carries fields the DDL does not model — that is expected in a mirror, and the decomposer already exists to select what fits. So the honest fix is probably at the WRITER's policy (a column the DDL does not have is not a data error, it is an unmapped field, and it should be skipped or reported as a clue, not thrown) rather than special-casing `starGiftUnique`. Investigate which, and justify it. Beware the opposite failure: swallowing every exception would hide genuine bugs — `MirrorFactWriter` rethrowing is deliberate and correct for constraint violations, so do not weaken it broadly. Find the narrow, principled line.

DELIVERABLES:
1. **Verify then fix both**, each with a test that runs the REAL shipped migrations via `tests/Store/ShippedStoreSchema.php::capsuleFor()` (do NOT hand-build sqlite tables — a test that constructs its own schema is a test of the author's imagination, a lesson this project has paid for repeatedly today). Assert on ROWS, not on SQL. Prove each bites: for A, a slice response places 0 rows before the fix and ≥1 after; for B, the payload throws before the fix and does not after. Paste both.
2. If you change `src/Schema/schema/mirror-catalog.json`: write it **SURGICALLY**. The file contains 52 `FK→Type` declarations JSON-escaped as `FK\u2192Type`; re-serialising with a non-ASCII JSON library unescapes all 52 and produces a ~116-line diff. After editing, paste `git diff --stat` and confirm the diff is small, that there is no `→` churn, that the file still parses with 36 top-level tables, and that all 52 `FK\u2192` escapes survive. (Today 20 nested sources are declared across 14 tables.)
3. Report whether other paging constructors for the same methods are ALSO undeclared — the same class of bug as A, one page further on. If there are more, say so with the evidence; wiring the obvious ones is in scope, wiring all of them is not.

HARD CONSTRAINTS (enforced — a violation is a failure):
- `declare(strict_types=1);` at top of every PHP file. Every class `final`, one class per file.
- ZERO `preg_*()` in `src/Teleframe/**` and `src/Core/**` (phpstan `disallowedFunctionCalls`). Allowed in `src/Laravel/*`, `src/Schema/*`, `src/Bot/*`.
- PHPStan is scoped to `src/` only, level 5. Every public element needs a provenance docblock.
- Core classes must not call the Laravel container. Log via PSR-3 — but note the rule here: logging never SWALLOWS; decide deliberately whether swallowing is right for this case and justify it.
- FROZEN WIRE KEYS — never rename: `tg:stream:updates`, consumer group `teleclient`, `tg:bus:routes`, dead-letter stream, reload channel. FROZEN PUBLIC BIND KEYS — never rename: `teleclient.backfill.scope-resolver`, `teleclient.backfill.ingester`, `teleclient.backfill.vault-factory`.
- NEVER-COMMIT / protected paths: `src/Schema/Generated/**`, `src/Laravel/Migrations/**` (shipped DDL is the TRUTH — do not "fix" a NOT NULL column by changing the migration; that is how the unfixable tables became unfixable), `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/config/teleframe.php`, `src/Laravel/Console/RelayCommand.php`, all relay files, `docs/verbatim*`, `docs/evidence/*`, `docs/superpowers/**`. `docs/verbatim-goals.md` is append-only and main-agent-owned.
- ALREADY KNOWN, do not re-report: the catalog has 52 `FK\u2192` declarations (ASCII grep for `FK->` misses them); live TL parse input is `schema/sources/TL_telegram_v227.tl` at the PACKAGE ROOT; a `sources` parent must name a wire CONSTRUCTOR never a METHOD name; `IngestGateCommand` is not an opt-in precedent — `ReadOnlyVaultDispatch::READ_ONLY_METHODS` and `MirrorResultPolicy` are; six tables (`tf_message_actions`, `tf_message_entities`, `tf_message_medias`, `tf_reactions`, `tf_saved_reaction_tags`, `tf_todo_lists`) have unfillable fabricated keys and are deliberately undeclared; `tf_sticker_sets` and `tf_web_pages` have shipped NOT NULL columns the constructor does not carry and cannot be fixed without editing protected DDL; `messages.getAllStickers` is NOT in the admitted method list.
- SHARED WORKTREE: `AGENTS.md` is the operator's, not yours. Do NOT `git add -A`. Do NOT commit. Do NOT push. Do NOT revert anything you did not create.

VERIFICATION — bounded and targeted only. The writer and the decomposer are on the shared ingest path:
  timeout -k 5 300 vendor/bin/phpunit tests/Schema tests/Ingest tests/Mirror tests/Console 2>&1 | tail -30
  timeout -k 5 300 vendor/bin/phpunit tests/Core tests/Laravel tests/Bus tests/Control tests/Store tests/Teleframe 2>&1 | tail -20
  timeout -k 5 300 vendor/bin/phpstan analyse src --level=5 --no-progress 2>&1 | tail -20
  timeout -k 5 300 php bin/regenerate 2>&1 | tail -3   (twice — idempotent; paste both, known-good manifest hash aef6e07cc498)
Do NOT run full `composer verify`, the full phpunit suite, or `TELEFRAME_PG=1` — those belong to GitLab CI, not a blocking terminal. Note the shell tool itself has a 120s ceiling — for the long phpunit run, keep the suite narrow or accept it may need a second bounded invocation; report honestly if a run aborts at the tool ceiling rather than at your `timeout`.

REPORT BACK (this exact structure, tight):
1. Defect A verified? The exact carrier constructors you declared, with TL line numbers, and the before/after row counts.
2. Defect B verified? Your diagnosis of whether the fix belongs in the writer's catch policy or in the decomposer, the narrow line you drew, and why swallowing broadly would be wrong.
3. Other undeclared paging constructors you found, with evidence, and which you wired.
4. Each test's name and its bites, pasted verbatim.
5. If the catalog changed: the `git diff --stat`, the parse check, the 36-table count, and the 52 `FK\u2192` count.
6. Every file changed, one line each.
7. Both phpunit runs + phpstan + regen idempotence, pasted, with the manifest hash.
8. Anything that contradicts this brief or the previous agent's account — say so plainly with evidence.
9. Confirmation you edited no migration DDL, nothing under `src/Schema/Generated/**`, no `docs/**`, renamed no frozen key, and staged/committed/pushed nothing.

I'll start by understanding the codebase state before dispatching.

Both defects are structurally confirmed. Dispatching two parallel L2 subagents.

Both L2 agents dispatched in parallel. Waiting on them.

Defect A landed. Waiting on the Defect B agent.
