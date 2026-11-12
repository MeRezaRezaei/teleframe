You are a Teleframe (PHP/Laravel Telegram MTProto package) coding agent in /home/me/Documents/projects/teleframe.

CHILD LEVEL: L1. You own ONE goal end to end: there is no ingest route for RPC RESULT payloads, so every table fed only by an RPC result receives nothing. You MUST NOT expand beyond that. You MAY spawn at most TWO nested subagents (L2) for narrow independent pieces. Do not nest deeper. Keep briefs SHALLOW — shallow-briefed agents return in 2-8 minutes; deep-nested ones ran 50+ minutes and got killed.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it.

THE GOAL. The mirror has exactly two ingest routes today: `MirrorUpdateIngester` (fed from the Redis bus, i.e. Updates) and `IngestGateCommand`. Both consume the UPDATE stream. **There is no route at all for an RPC RESULT** — the payload you get back from calling a method.

Consequence, established by an earlier agent and independently confirmed: 26 of the 36 mirror catalog tables are fed only by constructors that appear exclusively inside RPC results, never inside an Update. So they have a correct schema, a correct model, a correct write path, and **no data ever arrives**. Named examples:
- `tf_bot_infos` ← `userFull.bot_info` (TL:263), `chatFull.bot_info` (TL:107), `channelFull.bot_info` (TL:108). Note `userFull` appears in NO Update at all — only `users.userFull` (RPC 1508) and `users.getFullUser` (RPC 2394).
- `tf_saved_star_gifts` ← `payments.savedStarGifts.gifts` (TL:2026), its only site.

Just today a `sources` mechanism was added (catalog entry declares "this table is filled from this field of that constructor", walked by `src/Schema/Mirror/MirrorNestedSourceWalker.php`, with `context` supplying enclosing values as an overlay merged under the child). It was used to fix `tf_channel_participants` from `updateChannelParticipant`, which IS an Update — so it works. It cannot light the category-C tables on its own, because their parents only ever arrive as RPC results, and nothing routes an RPC result into the mirror at all.

WHAT TO DELIVER:
1. Establish the real seam first and report it with file:line evidence: read `src/Laravel/MirrorIngesterFactory.php` (the factory + the closure it returns, ~lines 55-100), `src/Schema/Mirror/MirrorUpdateIngester.php`, and find where RPC results are produced in the client path — grep for the RPC response handling, e.g. `src/Core/MTProto/Client.php`, `src/Laravel/Services/TeleframeClient.php`, and any `Rpc/` types under `src/Core/Exceptions/Rpc/`. Identify every place an RPC result is available and NOT currently fed to the mirror. Do not assume a single obvious hook exists — if there is no clean seam, say so and describe what the real options are.
2. Decide where the route belongs. A mirror write on every RPC result is a large behavioural change (it would write rows for every method call, including ones the operator never asked to be mirrored) — so weigh it seriously against a narrower alternative (an explicit opt-in per method, or a hook only for methods the catalog declares as mirror-feeding). Justify your choice against the project's existing seams and conventions, and state the trade-off plainly. Do not silently pick the broadest option.
3. IMPLEMENT the route you choose, wired so the SAME nested-source walker and the SAME decomposer handle RPC results — do not write a second, divergent write path. A second implementation of the same write is how the two paths drift apart.
4. The test: at least one table in category C must place a row from a realistic RPC result payload, using the real shipped migrations via `tests/Store/ShippedStoreSchema.php::capsuleFor()` (do NOT hand-build sqlite tables — a test that constructs its own schema is a test of the author's imagination, a lesson this project has paid for repeatedly today). Assert on ROWS, not on SQL. Prove it bites: without the route the row is absent, with it present. Paste both.
5. HONEST SCOPING: report how many of the 26 category-C tables your route actually unblocks, and which remain blocked and why. A partial fix clearly labelled beats a broad one quietly wrong.

IMPORTANT CONTEXT — three things are ALREADY KNOWN and must not be re-litigated:
- The catalog DOES have FK→Type declarations (52 of them); they are JSON-escaped as `FK\u2192Type`, which is why an ASCII grep for `FK->` misses them. Do not report that as a finding.
- The live TL parse input is `schema/sources/TL_telegram_v227.tl` at the PACKAGE ROOT, not `src/Schema/schema/sources/*.tl` (those are source-of-record copies with matching line numbers).
- `tf_message_medias` and `tf_message_actions` are reachable and nested under a reachable parent, but ship a fabricated key (`message_media_id` / `message_action_id`) that no payload can fill — verified empirically as `keying column 'message_media_id' missing from payload`. Fixing them needs changed migration DDL (protected) or an invented identity (which violates the telegram-reliance invariant). They are NOT your problem; do not attempt them, and do not declare a `sources` entry that promises rows which cannot land.

HARD CONSTRAINTS (enforced — a violation is a failure):
- `declare(strict_types=1);` at top of every PHP file. Every class `final`, one class per file.
- ZERO `preg_*()` in `src/Teleframe/**` and `src/Core/**` (phpstan `disallowedFunctionCalls`). Allowed in `src/Laravel/*`, `src/Schema/*`, `src/Bot/*`.
- PHPStan is scoped to `src/` only, level 5.
- Every public element needs a provenance docblock.
- Core classes (`src/Core/**`) must not call the Laravel container. Log via PSR-3 and RE-THROW.
- FROZEN WIRE KEYS — never rename: `tg:stream:updates`, consumer group `teleclient`, `tg:bus:routes`, the dead-letter stream, the reload channel. FROZEN PUBLIC BIND KEYS — never rename: `teleclient.backfill.scope-resolver`, `teleclient.backfill.ingester`, `teleclient.backfill.vault-factory`.
- NEVER-COMMIT / protected paths: `src/Schema/Generated/**`, `src/Laravel/Migrations/**` (shipped DDL is the TRUTH; a migration header COMMENT is acceptable only if a claim in it is false), `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/config/teleframe.php`, `src/Laravel/Console/RelayCommand.php`, all relay files, `docs/verbatim*`, `docs/evidence/*`, `docs/superpowers/**`.
- `docs/verbatim-goals.md` is append-only and main-agent-owned — do NOT touch it.
- SHARED WORKTREE: another agent may be working. `git status --short` may show files you did not write. Do NOT `git add -A`. Do NOT commit. Do NOT push. Do NOT revert or clean anything you did not create.

VERIFICATION — bounded and targeted only. The ingest path is shared, so check beyond your own lane:
  timeout -k 5 300 vendor/bin/phpunit tests/Schema tests/Ingest tests/Mirror 2>&1 | tail -30
  timeout -k 5 300 vendor/bin/phpunit tests/Core tests/Laravel tests/Bus tests/Store tests/Teleframe 2>&1 | tail -20
  timeout -k 5 300 vendor/bin/phpstan analyse src --level=5 --no-progress 2>&1 | tail -20
  timeout -k 5 300 php bin/regenerate 2>&1 | tail -3   (twice — idempotent; paste both and the manifest hash, known-good is aef6e07cc498)
Do NOT run full `composer verify`, the full phpunit suite, or `TELEFRAME_PG=1` — those belong to GitLab CI, not a blocking terminal.

REPORT BACK (this exact structure, tight):
1. The seam: every place an RPC result is available and not currently fed to the mirror, with file:line. State plainly whether a clean hook exists or whether you had to create one.
2. Your decision on scope (broad always-on vs narrow opt-in vs something else), the trade-off, and why it fits this project's conventions.
3. Confirmation the SAME walker and decomposer are reused — no second write path.
4. How many of the 26 category-C tables your route unblocks, and the list of those still blocked with reasons.
5. The test name and the row-absent-before / row-present-after proof, pasted verbatim.
6. Every file changed, one line each.
7. Both phpunit runs + phpstan + regen idempotence, pasted, with the manifest hash.
8. Anything that contradicts this brief or the three already-known facts above — say so plainly with evidence.
9. Confirmation you edited no migration DDL, nothing under `src/Schema/Generated/**`, no `docs/**`, renamed no frozen key, and staged/committed/pushed nothing.

I'll start by establishing the seam.

Seam picture is clear enough to parallelize two narrow probes. Dispatching now, then continuing on the design myself.

Seam established. Now let me examine the decomposer and dispatch a parallel probe on which category-C tables are provably declarable.

Seam confirmed. Now the design. Dispatching a provability inventory in parallel while I build the route.

Seam established. Now implementing the route.

Seam is established. Now the design decision and implementation.

Now I'll write the route. Decision: a narrow, explicit opt-in seam, reusing the same walker + decomposer.

Now the wiring in the factory — a narrow, explicit opt-in seam.

Now let me check the parallel inventory result before deciding the catalog declarations.

Meanwhile, let me verify my two named cases against the shipped migrations directly.

The inventory flagged a critical uncertainty about whether method names resolve. Let me verify empirically rather than reason about it.

Confirmed empirically: **result** ctors resolve (`payments.savedStarGifts`), method names do not. That corrects the inventory's "no-sources-possible" rows. Let me build the declaration set empirically.
