# Subagent report `ses_f2e06ea83ffe19rkB4PFN1s7NN`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e0836ecffeSUC1pBaiOLNVRf`
- title: Analyze Console/Jobs diff legacy vs main (@general subagent)
- started: 2026-09-24T05:52:37Z
- messages: 11
- tokens in/out/reasoning: 79201/6678/0

---

# Console (Kernel + Commands) & Jobs — L vs M

## SCHEDULE (cron)
L `schedule` block lives under a **misspelled method `schedule_esegregrs`** (`Kernel.php:23` L) — Laravel's `defineConsoleSchedule()` only calls `schedule()`, so **this block is dead code in L** (never ran via `schedule:run`). M has **no `schedule()` and no scheduler fragments anywhere** (`grep` for `every*|dailyAt|Schedule::` across M app/routes → 0 hits). All 5 L entries → **MISSING**:

| L entry file:line | task | cadence | M |
|---|---|---|---|
| L `Console/Kernel.php:25` | closure: `hamsterkeyController->check_code(false)` | `everyMinute()` | MISSING |
| L `Console/Kernel.php:35` | closure: `check_code(false)` | `everyMinute()` | MISSING |
| L `Console/Kernel.php:44` | closure: `expireOldLogins()` | `everyFiveMinutes()` | MISSING |
| L `Console/Kernel.php:59` | closure: `check_webshare()+login_for_code("free")+deactivateDuplicateCodes()` | `everyTenMinutes()` | MISSING |
| L `Console/Kernel.php:65` | closure: `User::update(['coins'=>80])` | `dailyAt('00:00')` | MISSING |

Registration: `commands()` byte-identical (L `Kernel.php:75-80` = M `Kernel.php:18-23`, both `load(Commands)` + `routes/console.php`; routes/console.php `diff` = empty). `$commands` array commented-out in both (L `Kernel.php:13-15`, M `Kernel.php:9-11`).

## COMMANDS
L Commands = 20 files; M = 19 (only `PgwCreateViewer.php` absent).

- **PgwCreateViewer — MISSING in M.** L `Console/Commands/PgwCreateViewer.php:19`, signature `pgw:create-viewer {--name=مصطفی} {--perm=index_partnergw}` (`:21-23`). `handle()` (`:27-69`) creates a read-only panel admin in the `cms` table: validates perms against `NextPanel\SystemController::ALL_PERMISSIONS` (`:35`), rejects existing name (`:43`), generates username/password/keys via `createinput::randcode` (`:49-57`), `Hash::make` + `permission` implode (`:55,59`), then prints credentials once. M grep for `pgw:create-viewer|PgwCreateViewer|create_viewer` → **0 hits**. M's `pgw*` (PartnerGw/PgwGateway/PgwSettlement/etc.) are payment-layer code only — the admin-provisioning command is dropped, not covered.

| L file | result | M signature parity + note |
|---|---|---|
| AiBackfill / AiDistill / AiLabelRoles / AiPoll / AiPricebook / mahdnovin | SAME | byte-identical files (diff -q PASS); signatures L `:19`/`:21`/`:18`/`:21`/`:17`/`:15` == M `:19`/`:21`/`:18`/`:21`/`:17`/`:15` |
| AdsAiReview | DIFF | M `:34` == L `:29`, byte-equal (409B). M file +691B; equivalent handle w/ once()/liveSweep |
| AiAnalyze | DIFF | M `:18` == L `:18`. filesize 1816→1815 (−1B) |
| AiAssist | DIFF | M `:26` == L `:25`, byte-equal (980B). +37B; same option set + handle |
| AiBotBackfill | DIFF | M `:24` == L `:23`. +138B |
| AiHealthcheck | DIFF | M `:25` == L `:25`. +6B |
| AiPurgeDownAlerts | DIFF | M `:21` == L `:21`. +3B |
| ExpireOldAds | DIFF | M `:36` == L `:32`, byte-equal (272B). +744B; same LIVE-states sweep |
| PhoneNormalize | DIFF | M `:31` == L `:28`. +159B |
| PruneAdVideos | DIFF | M `:29` == L `:28`, byte-equal (220B). +196B |
| RegpriceAiReview | DIFF | M `:40` == L `:31`, byte-equal (201B). +869B |
| TranscodeVideo | DIFF | **signature changed** (287B→290B): option help "ستون id جدول clash"→"ستون id جدول listings" (L `:27` vs M `:31`); command+flags unchanged; handle/ffmpeg flow intact |
| UcCancelStale | DIFF | M `:28` == L `:23`, byte-equal (207B). +501B |
| VerifyBackfillAutoApprove | DIFF | M `:33` == L `:30`, byte-equal (296B). +222B |

`$signature` diff-per-command: 13/13 run-identical; 12/13 byte-equal multi-line signatures (Exact match), 1 altered only in embedded help text. All M commands retain equivalent `handle()` logic (same private method names/flow verified).

## JOBS
- `app/old_Jobs/SendSmsJob.php` — **byte-SAME** in both (1497B). M has **no `app/Jobs/`** folder (confirmed absent).
- **Dispatches — both sides dormant:** L tree = 1 `SendSmsJob` mention total (the class itself, `app/old_Jobs/SendSmsJob.php:15`); **0 dispatches**. M production (app/routes) = 1 mention (same class file); remaining 10 refs are all in `tests/Feature/SendSmsJobTest.php:6-65` (test-only `SendSmsJob::dispatch`). No production dispatch in either tree.
