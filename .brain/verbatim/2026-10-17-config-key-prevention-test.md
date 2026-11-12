In /home/codeh/Documents/projects/teleframe, build the PREVENTION TEST for a friction class that has already bitten this repository three times, at least twice today.

THE FRICTION CLASS: a config key is READ by the code under a path the published config never declares, so the read silently falls back to its default forever. The key looks configurable to a reader of the code and is not configurable at all.

WHY IT IS WORTH A GATE — three real instances:
1. `src/Laravel/StoreBackupServiceProvider.php:376,795,834` read `teleframe.store.backup.schedule.package_schedule.enabled`. That path resolves ONLY because `StoreBackupServiceProvider.php:100` does `mergeConfigFrom(__DIR__.'/config/store-backup.php', 'teleframe.store.backup')`. The other file, `src/Laravel/config/teleframe.php`, has a TOP-LEVEL `backup` key and is a DIFFERENT FILE. An agent (me, orchestrator) grepped the wrong one, concluded the key "had no config entry", and added 61 lines creating `teleframe.backup.schedule.package_schedule` — a key under a prefix NOTHING reads. Caught only by running it.
2. The F12 backup peer keys (`peer_type`/`peer_id`/`premium`) shipped as defaults applied in `TeleframeServiceProvider.php` rather than declared in config, so a doc claimed the wrong provenance (`docs/backup.md:106`).
3. The F13 dump-trigger declaration read `teleframe.store.backup.schedule.*` while the operator-facing env var lived elsewhere.

BUILD A TEST THAT CATCHES THIS CLASS. Design guidance, follow the repo's own conventions:
- Enumerate every `teleframe.<dotted.path>` config key literal read in `src/` (look for `->get(`, `->has(`, `->set(` and `config(` with such a literal).
- Build the EFFECTIVE config set by loading each file in `src/Laravel/config/` under the prefix its provider merges it at. Read the `mergeConfigFrom(...)` calls to learn each prefix — do not hardcode them, and do not assume the file name matches the prefix. That mismatch is the whole defect.
- Assert each discovered key RESOLVES against the effective set.
- HONESTY CONSTRAINT, and it is the hard part: many reads are `->get($key, $default)` or `?? $default` and are LEGITIMATELY optional — an absent key is not a defect there. Do not report those as failures. Handle it explicitly: either detect the fallback and treat those differently, or maintain a small, NAMED allowlist where each entry carries its reason, in the same spirit as `src/Teleframe/Warm/LiveEndpointPolicy.php` (read it — it is the repo's model for a narrow justified allowlist). A gate that cries wolf gets switched off; err toward reporting fewer things, precisely justified.
- The gate must not read `.env` and must not dial anything.

PROOF — all three, pasted:
(a) GREEN on the current tree, with the count of keys checked and any allowlisted entries listed by name and reason.
(b) RED against a PLANTED defect: temporarily add a code read of a deliberately dead path such as `teleframe.backup.nonexistent_key_probe` and paste it flagged by name, then remove it and paste green again.
(c) Prove the allowlist is not a rubber stamp: add an entry that should NOT be allowed and paste it caught, or paste a count showing every entry has a stated reason.

ALSO: if your scan finds a REAL unresolved key in the current tree (not planted), that is a genuine defect — report it with file:line and what the correct path is, and do NOT fix it yourself unless the fix is a one-line constant. Fixing prod code is fenced to you; fixing the TEST is your job.

CONSTRAINTS: every command carries `timeout -k 5 <secs>`. Never run the full suite. `tests/Laravel/**` may use preg_* (allow-listed). Do not commit. Do not edit any file under `src/` except a temporary planted read you remove yourself.

Own ONLY your new test file under `tests/Laravel/Support/` and .brain/evidence/2026-10-16-prevention-config-keys.md.

Reply with only: how many keys you scanned, the green result line, the planted-defect red line, and any real unresolved key you found.

I'll start by probing the repo structure and reading the reference allowlist convention.

Now let me enumerate every `teleframe.<dotted.path>` literal read in `src/`.

Let me build a scratch analyzer (outside the repo) to understand the real data before writing the test.

Now I'll write the gate. First, let me finalize the accessor/cascade detection.

Now let's run it — expecting RED on the three unresolved keys, which tells me the scanner works.

Green. Let me surface the justification for each tolerated read in the output, then verify coverage.

Coverage confirmed across all 5 merged prefixes. Now **PROOF (b)** — planting a real dead-path read in `src/`.

Red on the planted key, flagged by name. Now remove it and prove restoration.

**PROOF (c)** — three illegitimate allowlist entries, each planted into my own test file and each caught.

All three illegitimate entries caught. Removing the plants and restoring the single justified entry.

Now the repo gates: credential scan, phpstan, standalone smoke.

Two refinements: a nearest-declared-path hint in the failure message, and a truncated reason in the printed output.

Now re-run **PROOF (b)** with the hint in place, to confirm the new diagnostic names the correct path.

Final full run: the green proof, plus the sibling suite and repo gates.

Now the evidence file.

**190** config value reads scanned (126 distinct keys, 266 declared keys from 5 derived `mergeConfigFrom` prefixes).

**Green line:** `config-key declaration gate: 190 read(s) across 126 distinct key(s); 266 key(s) declared by 5 mergeConfigFrom() call(s).` → `OK (4 tests, 16 assertions)` — 3 tolerated reads, each printing its reason: `teleframe.secret_token` and `teleframe.default_bot_token` (both right-hand operands of a `??` whose primary IS declared), `teleframe.mirror.result_methods` (single `UNRESOLVED_BY_DESIGN` entry, justified from the docblock at `src/Laravel/MirrorIngesterFactory.php:317-323`).

**Planted-defect red line:** `src/Laravel/Console/BackupCommand.php:130  teleframe.backup.nonexistent_key_probe  (read via get())` / `nearest declared key: teleframe.backup   ← this is where it actually lives` → `Tests: 4, Assertions: 16, Failures: 1.` Plant removed, sha256 `1336d986…72` identical, `git diff` empty.

**Real unresolved keys:** none as defects. All three found reads are accounted for (two structural `??` aliases, one deliberate undeclared escape hatch). Files: `tests/Laravel/Support/ConfigKeyDeclarationGateTest.php`, `.brain/evidence/2026-10-16-prevention-config-keys.md`. Nothing under `src/` changed; nothing committed.

<goal_continuation>
<progress_budget>
turns_remaining: 59
tokens_remaining: 11839414
cost_remaining_usd: 50.00
elapsed_seconds: 459
</progress_budget>
Continue the next concrete step; inspect and repair failures.
Completion format—consecutive plain lines; no Markdown/backticks/blank line:
[goal:evidence] <proof>
[goal:complete]
Need user input? State why before [goal:blocked].
</goal_continuation>
