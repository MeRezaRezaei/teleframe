You are an L1 implementation agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE goal: make `teleframe:doctor` and the client honest, so an operator debugging "my bot stopped receiving messages" is not told everything is fine. Depth <= 5 if you nest; do not widen past your file list.

=== READ THIS FIRST: the shared tree contains a LARGE amount of VERIFIED, COMMITTED work. Do not redo, revert, or "improve" any of it. ===
Last commit `b0d05c53` shipped the Redis/RabbitMQ/Temporal first-release fixes. Current verified state: phpstan level 5 CLEAN, standalone-smoke exit 0 (113 checks), tests/Laravel 361 green, tests/Config 52 green. GitLab pipeline #314 is running against that commit.

=== DEFECT 1 (most misleading of all): `teleframe:doctor` reports OK for a REVOKED session. It never touches the user's session. ===
`src/Laravel/Console/DoctorCommand.php:46` hardcodes a throwaway `new SessionData(dcId: $dcId, authKey: '')`. So `ensureAuthKey()` (`src/Core/MTProto/Client.php:478`, a `strlen($authKey) === 256` check) always fails, a FRESH handshake always runs, and the probe is `help.getNearestDc` at `:460` — a method that needs NO authorization. It then prints `OK handshake+getNearestDc …` at `:79` and returns 0.
SYMPTOM: actively misleading. The package's own health check goes GREEN for a user whose only symptom is "my bot stopped receiving messages". No flag exists (only `--dc`, `--bot` at `:19-21`) to check a stored session.
FIX: add an `--account=` option that loads the STORED session (via `SessionData::importString()` on the encrypted `telegram_accounts.session` column) and probes with it instead of the blank one, so the existing catch at `:86` surfaces the real `AuthKeyException`. Read the file and the account model (`src/Teleframe/Vault/TelegramAccount.php`) first. The command must stay usable with NO account configured — that is the current, tested behaviour and must not regress.

=== DEFECT 2: `teleframe:doctor` has NO Redis or bus check. ===
A grep for `redis|bus|stream` in `src/Laravel/Console/DoctorCommand.php` returns nothing. Add a bus probe reporting, in order: `PING`; `XLEN tg:stream:updates`; `XINFO GROUPS tg:stream:updates` — specifically whether the consumer group `teleclient` is PRESENT, because its absence is exactly the bug that killed `teleframe:ingest`; and the size of `tg:stream:dead-letter`. A missing consumer group should be reported as a FINDING, not a hard failure. NEVER hardcode the stream/group/DL key strings — read them from `StreamSchema` (the constants are `StreamSchema::STREAM`, `::GROUP`, `::DL`). Every command must be bounded by a timeout so a hung Redis cannot hang the doctor.

=== DEFECT 3: `live_mode` defaults to `false`, so a first deploy gets FABRICATED SUCCESS instead of an error. ===
`src/Laravel/config/teleframe.php:68` is `'live_mode' => env('TELEFRAME_LIVE', false)`. `Client::call()` then returns a synthetic `['_'=>'rpc_result','_offline'=>true,…]` at `src/Core/MTProto/Client.php:258-264`.
SYMPTOM: SILENT WRONG DATA. A new user calling `TF::user()->call('messages.getDialogs')` gets `[]`/`0` with no error and no log, because nothing throws. `TeleframeClient::dispatch()` (`src/Laravel/Services/TeleframeClient.php:60-82`) logs nothing for the same reason.
FIX: in the offline branch (`Client.php:251`) emit ONE `$this->logger->warning(...)` naming the method, before returning at `:258`. The class already holds `$this->logger` (`:77`) — READ it and confirm the null-safety convention used elsewhere in that file before you call it.
IMPORTANT: do NOT change the offline RESULT itself. `tests/Core/MTProto/ClientOfflineContractTest.php` genuinely asserts the offline marker is correct (`test_offline_valid_method_returns_the_marked_offline_result:35`, `test_offline_marker_is_absent_from_a_real_wire_answer:45`) — the fabrication is deliberately pinned as a contract. Turning the marker into a throw is a BREAKING change, not a bug fix, and is out of scope. Add the warning only, and say so in your report.

=== YOUR FILES ===
You own: `src/Laravel/Console/DoctorCommand.php`, `src/Core/MTProto/Client.php` (ONLY the offline branch — read immediately before editing, another agent may be nearby), `src/Laravel/Services/TeleframeClient.php` (ONLY if needed).

NOT YOURS: `src/Laravel/config/teleframe.php` (read-only for you — defect 3 needs no config change, only a log line), `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/Console/DaemonCommand.php`, `src/Laravel/Console/IngestCommand.php`, every other console command, `src/Laravel/config/notify.php`, `src/Teleframe/**` outside the two named files, `composer.json`, `bin/**`, `AGENTS.md`, `docs/**`, `tests/Config/ConfigKeyRegistry.php`, and every existing test file. You may create ONE new test file: `tests/Laravel/DoctorHonestyTest.php`.

=== ACCEPTANCE (machine-checkable) ===
1. `php -l` on every file you changed.
2. `tests/Laravel/DoctorHonestyTest.php` proves: (a) with no `--account`, doctor behaves EXACTLY as it does today (no regression on the tested default path); (b) with `--account=<id>` for an account whose stored session is invalid/revoked, doctor does NOT print a success line — it surfaces the auth failure by name; (c) the bus probe reports whether consumer group `teleclient` is present, distinguishing present from absent; (d) a hung/unreachable Redis does not hang the probe — assert with a hard wall-clock bound. NO real Redis, NO real Telegram, NO real credentials: use the existing doubles.
3. `vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` is CLEAN.
4. `timeout -k 5 200 vendor/bin/phpunit tests/Laravel/ tests/Core/MTProto/` green — report the FULL summary lines. `tests/Laravel/Wire/DoctorCommandTest.php` has exactly one method and must stay green.
5. FALSIFICATION: for each of defects 1, 2 and 3, demonstrate your assertion FAILS when the behaviour regresses. Report the observed failure for each.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- NEVER run the full test suite, `composer verify`, or a bare `vendor/bin/phpunit`. Long runs belong in GitLab CI. EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`. Only the named files, always behind a timeout.
- **A HANGING TEST IS WORSE THAN NO TEST.** Earlier in this session a test used a registered stream wrapper and hung the process, crashing the session three separate times. NEVER register a stream wrapper, never write an unbounded loop, NEVER block, never sleep in a loop. Defect 2 makes you touch Redis — every Redis call in a test MUST be bounded, and you must NOT try to start a redis-server. If a test cannot be bounded, do not write it.
- Do NOT `git add`, `git commit`, or `git push`. Do NOT `git checkout` or `git stash`.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is BANNED and phpstan enforces it. `src/Core/**` is one of them — `Client.php` must contain NO regex. `src/Laravel/**` MAY use regex.
- Session strings and credentials are SECRETS: zero real credentials, never read a `.env` value, never print one. Tests must pass with NO credentials present.
- Never ask a question whose answer is discoverable in this repo. Read the code and decide. If genuinely ambiguous, choose the option that fails SAFE and state the decision.
- Do NOT weaken an assertion to obtain green.
- Comment only where a constraint is non-obvious.

=== REPORT BACK (terse) ===
1. For defects 1, 2, 3: FIXED / PARTIAL / BLOCKED with file:line. 2. The exact `--account` flag shape you added. 3. The four Redis commands you report, and how each is bounded. 4. phpstan result. 5. Test result lines. 6. Falsification evidence per defect. 7. Anything you could not do and the exact blocker. No praise, no narrative.

I'll start by reading the files I own.

Now I'll write the new `DoctorCommand`.

Now the probe methods:

Now defect 3 — re-reading `Client.php` immediately before editing:

Now falsification runs. First defect 3 (temporarily removing the warning):

Now defect 2 falsification (drop the alarm bound, and always report the group present):

**1. Defects**

- **Defect 1 — FIXED.** `--account` loads the stored session and probes with it: `DoctorCommand.php:69-107` (row lookup + `credentials()` + stored DC), `DoctorCommand.php:172-190` (`clientForStoredSession()` → `SessionData::importString()`, refuses a session without a 256-byte key). Probe line is now labelled `stored session account={id} dc={dc}` (`DoctorCommand.php:145-156`), so a revoked session's `AuthKeyException` (SESSION_REVOKED / AUTH_KEY_UNREGISTERED) surfaces by name and the OK line is impossible for it.
- **Defect 2 — FIXED.** `DoctorCommand.php:196-224` (`probeBusIfConfigured`, skipped + silent when nothing is bound), `:226-286` (`probeBus`), `:288-322` (`reportGroups`), `:324-355` (`bounded`).
- **Defect 3 — FIXED (log line only).** `src/Core/MTProto/Client.php:256-268`: one `$this->logger->warning('teleframe.mtproto.offline.result: no Telegram answer — this result was fabricated locally (live_mode is off; nothing was sent).', ['method' => …, 'dc_id' => …])` before the offline return. `$this->logger` is never null (constructor defaults to `NullLogger`, `Client.php:84-88`) and the file's existing convention is direct `$this->logger->debug/info/error(...)` calls, so no null guard was added. **The offline result is unchanged** — `ClientOfflineContractTest` passes identically with and without the warning (verified, see falsification 3).

**2. Flag shape** `--account=<telegram_accounts.id>` (plus `--bus-timeout=<seconds>`, default 3). The stored session's own `dc_id` overrides `--dc` when `--account` is given; a wrong-DC probe of a real auth key would be a misleading failure.

**3. Redis commands** (keys read from `StreamSchema::STREAM`/`::GROUP`/`::DL` — no literals): `PING` (`command('ping')`), `XLEN tg:stream:updates` (`llen(STREAM)`), `XINFO GROUPS tg:stream:updates` (`command('xinfo', ['groups', STREAM])` — reports `present` / `ABSENT` / `NOT CONFIRMED` + the raw error), `XLEN tg:stream:dead-letter` (`llen(DL)`, flagged as a FINDING when > 0). Each is wrapped in `bounded()`: `pcntl_alarm` + a `SIGALRM` handler that throws, cancelled in `finally`. `pcntl_alarm` has 1-second granularity, so the tightest honest bound is 1s. Exit codes: unreachable/hung Redis = **1** (ingest is provably dead — a green doctor here is the lie being fixed); missing consumer group or non-empty DL = **0** with a `FINDING` line.

**4. phpstan** — `vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` → `[OK] No errors`. `php -l` clean on all three files; `grep -c preg_` = 0 in `Client.php` and `DoctorCommand.php`.

**5. Tests**
- `tests/Laravel/DoctorHonestyTest.php tests/Laravel/Wire/DoctorCommandTest.php` → `OK (9 tests, 30 assertions)`
- `vendor/bin/phpunit tests/Laravel/ tests/Core/MTProto/` → `Tests: 531, Assertions: 7048, Skipped: 1` — `OK, but some tests were skipped!` (the skip is pre-existing, in neither of my files)
- `vendor/bin/phpunit tests/Config` → `OK (52 tests, 112 assertions)` (unaffected, checked for the config-adjacency risk)

**6. Falsification**
- **D1:** replaced `SessionData::importString($stored)` with `new SessionData(dcId: 2, authKey: '')` → `test_stored_session_is_imported_not_replaced_by_a_throwaway_key` ERROR: `RuntimeException: Stored session does not carry a 256-byte auth key (got 0 bytes)`. Restored.
- **D2 (group):** forced `$found = true` → `test_bus_probe_names_an_absent_consumer_group_as_a_finding` FAILED: `Failed asserting that '…consumer group teleclient present…' contains "ABSENT"`. **D2 (bound):** made `bounded()` unbounded → `test_hung_redis_is_abandoned_within_the_timeout` FAILED: `Failed asserting that 0 is identical to 1` (and the suite took 8.06s instead of 1.05s, i.e. it really waited the 4s sleep out). Restored.
- **D3:** deleted the `warning` call from `Client.php` → all four warning assertions FAIL (`exactly one warning emitted` FAIL, exit 1) while `ClientOfflineContractTest` stays `OK (27 tests, 93 assertions)` — proving the warning is additive and the offline contract is untouched. Restored; the post-restore check prints 5/5 PASS.

**7. Not done / notes**
- The `--account` DB lookup itself is not covered by a test (no test database in this package's suite); the covered seam is `clientForStoredSession()` + `probeConnectivity()`. Account→DB plumbing is 12 lines guarded by `try/catch`.
- The shared tree is being edited concurrently: something removed my four `use` imports from `DoctorCommand.php` mid-task (I re-added them), and `git diff --stat` shows other agents' changes to `config/teleframe.php`, `BackupCommand.php`, `Notify/*`, `docs/*`, `AGENTS.md` — untouched by me. No `git add`/`commit`/`push` performed. Long suites / `composer verify` left to CI.
