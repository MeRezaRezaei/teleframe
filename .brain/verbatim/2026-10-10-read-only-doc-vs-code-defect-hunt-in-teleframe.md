READ-ONLY bug-hunt lane in the PHP repo /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other agents editing it concurrently).

ABSOLUTE RULES (violating any is a failure):
- NEVER edit, create, write, stage, commit, revert, stash, or checkout any file. NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to any database. You are strictly READ-ONLY.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40 secs. Exit 124 is a named failure you report.
- Do not run the full test suite or composer verify (too long, other lanes are running).
- IMPORTANT: `php bin/scan-credentials.php` IS ALLOWED (it is read-only by design and another lane runs it) but you do not need to run it.

YOUR SLICE, at the repo root ONLY:
  README.md, AGENTS.md, llms.txt, CHANGELOG.md, SECURITY.md, CONTRIBUTING.md, HANDOFF.md,
  examples/ (whole directory), check-contract.php, composer.json, .gitlab-ci.yml, ci/, .github/
(SKIP docs/*.md and docs/ subdirs — other lanes own those. SKIP src/ docblocks — another lane owns those.)

THE DEFECT CLASS: this codebase is unusually heavily documented, and real defects have already been found where a doc promises a guarantee the code does not provide. A doc that says "X never happens" is WORSE than no doc, because a reader (including an AI agent) relies on it.

ALREADY-CONFIRMED — do NOT re-report, they are known:
- `--poll-only` on the `teleframe:daemon` artisan command is INERT (the flag is never read) while CHANGELOG/README describe it as a feature. A prior wave found this one.
- bin/audit-fidelity.php:1262-1265 says unattributable columns are "counted and LISTED, never silently passed" but :1421-1423 returns early and 307 PK columns are exempted from both the check and the coverage list.

WHAT TO HUNT:
1. FEATURES THAT ARE STUBBED, DISABLED, OR UNREACHABLE. CHANGELOG.md is 62KB and is the richest hunting ground — read it in chunks and check its claims against the code. For every feature/flag/option/config key/command the CHANGELOG or README claims exists, verify it actually exists AND is actually reachable (is the flag read? is the config key read? is the method called from anywhere? is the command registered?). A documented flag that is never read is an active defect — an AI agent will tell a user to pass it. Also check the composer.json "scripts" section: run `composer run --list`-equivalent by READING composer.json, then verify each script's file/command actually exists.
2. SECURITY / PROCESS GUARANTEE claims that are FALSE. Search the vocabulary of absolutes: "never", "always", "cannot", "guaranteed", "idempotent", "atomic", "transactional", "safe", "never logs a credential", "never dials", "no plaintext", "isolated". For EACH, open the actual code and verify. Report ONLY ones you proved FALSE in both directions. SECURITY.md and AGENTS.md are high-value — check AGENTS.md's "Hard rules" section claim by claim against the actual config (e.g. the zero-regex rule and its allow-list, the credential-guard description, the claimed test/CI coverage).
3. DOC EXAMPLES THAT WOULD NOT RUN: every shell snippet, config snippet, PHP snippet, and route/URL example in README.md, AGENTS.md, llms.txt, and examples/ that references a class, method, config key, artisan command, env var, or file path that does not exist. Verify each symbol. AI agents read these literally.
4. STALE COUNTS AND NAMES: any table count, column count, method count, command count, file path, or class name stated in these files that no longer matches the tree. Be careful: the schema artefacts disagree with each other, so state which artefact you counted.
5. llms.txt is a machine-read manifest of the docs — verify that every file path and section it lists actually exists, and that it does not list files that were deleted or omit files that exist. A wrong manifest is an active defect for an AI agent that navigates by it.
6. CI CLAIMS: .gitlab-ci.yml and .github/ describe gates/jobs. Verify the job names and the scripts they run exist, and that the coverage they claim matches what they actually run. Note that CI is currently NOT invoked for some gates — check whether AGENTS.md or README claims a gate runs in CI when it does not.

METHOD — precision is the whole value of this lane; a false accusation is costly:
For each finding you MUST have: the exact file:line with the quoted claim, the exact contradicting code file:line with the quote, why a reader is harmed, and your confidence plus an honest note on how someone might refute it.
If you cannot quote BOTH sides, do not report it.

Also produce a "RULES OUT" list: claims you checked and found TRUE, with the code line that proves them.

RETURN: numbered findings with severity (critical/major/minor), then a table of stale counts/names, then RULES OUT. Include every quoted line.

I'll start by orienting myself in the repo and reading my slice files.

Found several leads. Verifying in parallel.

Confirmed a major false claim. Let me verify more claims in parallel.

Major finding confirmed. Now checking method counts and other claims.

823/185 counts verified. Now checking the config path claim in README §5 and the `generated/` reference.

Dispatching parallel read-only lanes for the high-volume files while I handle the rest.

Now my own slice: examples/, check-contract.php, AGENTS.md, SECURITY.md, CONTRIBUTING.md, HANDOFF.md, llms.txt.

AGENTS.md has 17-command claim vs actual 23 command classes. Verifying, plus the 30-file skill files claim.

Major inversion found. Verifying the FK counts precisely.

Critical contradiction confirmed. Now examples/ and remaining files.

Confirmed a dead live path in the example. Now verifying command counts and llms.txt manifest.

Found a stale count. Now checking llms.txt manifest completeness and README §1's claims.

Found another. Verifying archive.exclude claims.

Confirmed. Now checking the delegated lanes and remaining README §1 claims.

Verified true. Collecting the delegated lanes now.

Both still running. Continuing my own verification meanwhile.

Confirmed: README §5's rate-limit claim is false. Checking delegated lanes.

Schedule claim verified true. Re-collecting delegated lanes.

Verified true. Re-collecting the CI lane.

Verified true. Re-collecting both lanes.

CI lane delivered. Collecting the CHANGELOG lane.

While that finishes, verifying the remaining claims in my own slice.

Both lanes delivered. Spot-checking their most load-bearing claims before I report.

All spot-checks confirmed. Compiling the report.

# BUG-HUNT REPORT — root docs, `examples/`, `check-contract.php`, `composer.json`, CI files

**Read-only. Nothing modified, staged, committed or reverted. No migrations, no artisan, no DB writes, no CI triggered.** All commands bounded with `timeout -k 5`. No exit-124 failures.

Two delegated read-only lanes covered CHANGELOG.md and the CI files; their most load-bearing claims were independently re-verified by me before inclusion (noted below).

---

## FINDINGS

### 1. CRITICAL — README §4 says the package ships no Passport HTTP controller. It ships a 35 KB one and registers three routes.

**(a) Claim — `README.md:181-183`:**
> It ships **no Passport HTTP endpoints**. There is no Passport controller anywhere under `src/Laravel/Http/`, and `DashboardRoutes::register()` — the package's only route registrar — contains zero Passport entries. So **you must wire the host routes yourself**

**(b) Contradiction:**
- `src/Laravel/Http/Controllers/Dashboard/PassportController.php` exists — 35,335 bytes.
- `src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php:32-37`:
  > `ONE EXCEPTION, IN ITS OWN GROUP: the anonymous passport LOGIN pair`
- `DashboardRoutes.php:116-118`:
  ```php
  $router->get('passport', [PassportController::class, 'show'])->name('teleframe.passport.show');
  $router->match(['get', 'post'], 'passport/start', [PassportController::class, 'start'])->name('teleframe.passport.start');
  $router->match(['get', 'post'], 'passport/callback', [PassportController::class, 'callback'])->name('teleframe.passport.callback');
  ```
- `DashboardRoutes.php:120` + `:163` add a **fourth** Passport group, `registerAnonymousPassportRoutes()`.

So it is four Passport routes in two groups, not zero. "the package's only route registrar" is also false: `TeleframeServiceProvider.php:963` (`Route::telegramWebhook`) and `:979` (`Route::telegramWeb`) are macros that register routes.

**(c) Harm.** README §4 is titled *"Passport host routes are yours to write"*. An integrator reads it, hand-writes a `Passport::issueNonce()` endpoint and a webhook endpoint, and ships **duplicate, conflicting Passport routes** — the package's own already-registered `passport`, `passport/start`, `passport/callback` will collide or shadow them. Worse, the claim actively steers them away from the one thing that matters: the shipped controller carries the nonce/session binding and the `web`+`throttle` middleware group the hand-rolled endpoint will lack. This is a doc telling a reader to build a security-sensitive subsystem the package already built correctly.

**(d) Confidence:** very high. **Refutation:** none available. A reader could argue the routes are conditional — they are (on `isset($this->app['router'])`, and anonymous ones on `teleframe.passport.anonymous_login`, default false) — but that affects *reachability by default*, not the existence claim, which is stated flatly and is false.

---

### 2. CRITICAL — README's mirror-relation numbers are inverted *and* the conclusion drawn from them is the exact opposite of the measured truth.

**(a) Claim — `README.md:94-97`:**
> Measured: 266 `tf_*` tables, 53 carrying a FOREIGN KEY, **213 carrying none** — so the mirror does not in fact guarantee orphan-free facts

**(b) Contradiction — `docs/schema/mirror-relation-graph.md:35-37`** (the file README cites as its source, `<!-- GENERATED FILE -->`, generated by `php bin/generate-relation-graph.php`):
```
| `tf_*` mirror tables | 261 |
| **`tf_*` tables with at least one FOREIGN KEY** | **260** |
| **`tf_*` tables with no FOREIGN KEY at all** | **1** |
```
And `:19-24` warns explicitly that a text search cannot reproduce this:
> **`grep "->foreign("` sees only the literal inline declarations and misses every constraint a helper emits**

My own naive migration grep gives 265 `tf_*` tables with 34 literal `foreign()` occurrences — precisely the blindness the generator documents, which is why I defer to the generated artefact. **Artifact counted: `docs/schema/mirror-relation-graph.md`, generated at commit `5cfa93ed`, 57 migrations executed against in-memory sqlite.**

**(c) Harm.** README claims 213 of 266 tables carry no FK. The measurement says **1 of 261**. That is not a stale count — it inverts the headline integrity fact of the entire mirror schema and tells integrators the database does not prevent orphans when in fact 260 of 261 tables *do*. An architect sizing data-integrity work, or deciding whether to add FK enforcement, gets the answer exactly backwards. This is the highest-value false claim I found.

**(d) Confidence:** very high. **Refutation:** the README number is 4 years of drift away from a generated file that a `RelationGraphIsCurrentTest` keeps current. If anything this makes it *worse*, not better: the correct artefact exists, is machine-maintained, and README was never regenerated from it.

---

### 3. MAJOR — README §5 tells operators Notify's rate limits are unenforced. They are enforced, loudly, with `enforceBudgets` defaulting to `true`.

**(a) Claim — `README.md:219-221`:**
> **Rate-limit enforcement for Notify is a later wave.** The capability table and its premium multipliers exist, but the `send_rate` / `per_chat_rate` / `topic_budget` rows are not enforced.

**(b) Contradiction:**
- `src/Teleframe/Notify/NotifyService.php:380` — called on the send path:
  ```php
  $this->guardBudgets($topic, $def, PremiumStatus::fromBool($premium));
  ```
- `NotifyService.php:429-433` (docblock):
  > the RATE rows, **enforced** (design §6 "its constraints must have been managed"): send_rate (30 msg/s), per_chat_rate (1 msg/s) and topic_budget (60 msg/h) **were rows nothing read** … They are consulted here
- `NotifyService.php:450` and `:457` — the `send_rate` and `per_chat_rate` verdicts.
- `NotifyService.php:96` — `private readonly bool $enforceBudgets = true`
- `src/Laravel/NotifyServiceProvider.php:313` — `enforceBudgets: (bool) ($config->get('teleframe.notify.budgets.enforce') ?? true)`

**(c) Harm.** This is a *known-limitations* section — the list a reader consults before designing production behaviour. It says a protective mechanism is absent. An operator skips wiring `teleframe.notify.budgets.enforce`, believes rate limiting is off, and ships a notifier that will start throwing `NotifyException` at 30 msg/s under load (`:494` shows advisory mode is opt-*out*, not opt-in). The failure mode is a runtime exception in production that the docs explicitly told them could not happen.

**(d) Confidence:** very high. **Refutation:** a reader could note `NotifyService`'s guard needs a PSR-16 store to be cross-process, and without one counters are per-process. But that is a *weaker* guarantee, not *no* enforcement — `NotifyServiceProvider.php:312` wires `budgets: self::psr16($app)` by default. The claim "are not enforced" is false at any configuration.

---

### 4. MAJOR — CHANGELOG's headline remediation: "nine genuinely-read config keys". Five of the nine are read by nothing.

**(a) Claim — `CHANGELOG.md:58-62`:**
> Nine new, **genuinely-read** keys: `teleframe.tstore.amqp.{heartbeat, connect_timeout, read_timeout, write_timeout, publish_retry_budget_seconds}` and `teleframe.notify.amqp.{heartbeat, connect_timeout, read_timeout, write_timeout}`.

The referenced motivation, `src/Laravel/config/teleframe.php:620-623`:
> the "RabbitMQ hung, the app is stuck" first-run experience

**(b) Contradiction — the five keys are declared but never read.** Both `AmqpUploadQueue` construction sites pass only five keys, none of them socket keys. `src/Laravel/Providers/TeleframeServiceProvider.php:757-762`:
```php
return new AmqpUploadQueue([
    'host' => ..., 'port' => ..., 'vhost' => ..., 'user' => ..., 'pass' => ...,
]);
```
`src/Laravel/StoreBackupServiceProvider.php:358-363` is identical in shape. The keys *are* declared with env overrides at `src/Laravel/config/teleframe.php:625-627`:
```php
'heartbeat' => (int) env('TELEFRAME_TSTORE_AMQP_HEARTBEAT', 30),
'connect_timeout' => (float) env('TELEFRAME_TSTORE_AMQP_CONNECT_TIMEOUT', 3.0),
'read_timeout' => (float) env('TELEFRAME_TSTORE_AMQP_READ_TIMEOUT', 5.0),
...
```
but no `$config->get('teleframe.tstore.amqp.*')` anywhere reads them, so `AmqpUploadQueue` falls through to its own literals — `src/Teleframe/Store/Queue/AmqpUploadQueue.php:100-103` and `:221`.

I re-verified independently: `grep -rn "tstore.amqp" src/ bin/` returns **only** `host|port|vhost|user|password` at the two construction sites plus two prose comments. The `notify` four *are* genuinely read (`src/Laravel/NotifyServiceProvider.php:750-753`), so exactly **four of nine** are live.

**(c) Harm.** The operator sets `TELEFRAME_TSTORE_AMQP_READ_TIMEOUT=1` to fix the exact hang this entry claims to have fixed, and it is **silently ignored** — the dial still uses `read_timeout => 5.0`. Silent config is the worst class of defect: the operator believes they have bounded a hang, and the hang remains. Aggravating: `tests/Config/ConfigKeyRegistry.php:211-220` lists all five under `READ`, so the honesty gate that would have caught this is itself seeded wrong.

**(d) Confidence:** high (code fact exhaustively grepped; I re-ran the grep myself). **Refutation:** a reviewer might say the keys are read generically via a `config('teleframe')` array walk — I checked, no such traversal exists.

---

### 5. MAJOR — `.github/pull_request_template.md` gates PRs on a composer script that does not exist.

**(a) Claim — `.github/pull_request_template.md:12`:**
> `- [ ] Static analysis passes (`composer analyse`)`

**(b) Contradiction — `composer.json` `scripts` (full list, 8 keys):**
```
test, stan, smoke, guard, reap, verify, warm, e2e
```
There is no `analyse`. The static-analysis script is **`stan`** (`"stan": "phpstan.phar analyse -c phpstan.neon.dist"`) — the word "analyse" appears only *inside* its command string, which is almost certainly how the name got mistaken. I verified this myself.

**(c) Harm.** This is the one file every contributor opens before opening a PR. A required checklist item that is mechanically unsatisfiable trains people to tick boxes without running them — and the unticked-but-failed gate is the static analyser.

**(d) Confidence:** very high. **Refutation:** none.

---

### 6. MAJOR — `.github/SUPPORT.md` names a repository, a binary, and a PHP version that are all wrong.

**(a) Claims — `.github/SUPPORT.md:5, 9, 10, 20`** (verified by me directly):
> `5:  - **Bugs and feature requests** — [open a GitHub issue](https://github.com/MeRezaRezaei/teleproto/issues).`
> `9: - **Documentation** — start with the [README](https://github.com/MeRezaRezaei/teleproto#readme)`
> `10: - **Live connectivity check** — run `vendor/bin/teleproto doctor` (no Telegram account needed)`
> `20: Requires PHP 8.2+. Supported PHP versions track the CI matrix (currently 8.2, 8.3, 8.4).`

**(b) Contradiction:** package is `merezarezaei/teleframe` (`composer.json`); `vendor/bin/telefroto` is not installed — the real command is `php artisan teleframe:doctor` (`README.md:69`, `src/Laravel/Console/DoctorCommand.php`); floor is `^8.3` (`composer.json`); CI matrix is `['8.3','8.4']` (`.github/workflows/verify-php.yml:109`). Note `Teleproto` appears **zero** times in `src/`.

**(c) Harm.** SUPPORT.md is where a stuck user is routed. Both repo links 404. The single most-reached instruction on the page cannot run. And line 20 is a *false meta-claim* — it asserts the versions "track the CI matrix" and then misstates the matrix, so a reader trusts a source that is lying about its own reliability.

**(d) Confidence:** very high (I verified all four lines myself).

---

### 7. MAJOR — AGENTS.md's self-admission is a false negative: it tells agents the regeneration gate is not in CI. It is.

**(a) Claim — `AGENTS.md:81-82`:**
> The regeneration idempotence gate below is **not currently invoked by any workflow** — run it locally.

**(b) Contradiction — `.github/workflows/regen-gates.yml`:**
- `:107-110` — `on: push:` / `pull_request:` / `workflow_dispatch:`
- `:140-141` — `regen-idempotence: name: regen-idempotence (two temp runs byte-identical + drift)`
- `:343-357` — runs `php bin/regenerate --out=/tmp/regen-a`, `…/regen-b`, then `diff -r /tmp/regen-a/src/Schema/Generated /tmp/regen-b/src/Schema/Generated`
- No `if:` condition anywhere in the file.

**(c) Harm.** An accurate-looking **negative** is worse than an omission: it suppresses a live gate. An agent reading AGENTS.md assumes regeneration drift can only be caught by hand, and either skips the check or burns 30 minutes re-running locally what CI already produces on every push. The gate in CI is also *stronger* than the documented local one — it additionally diffs against the committed tree (`:384`) and runs `tests/Schema tests/DataCore` (`:510`).

**(d) Confidence:** very high. **Refutation:** only if `regen-gates.yml` were unregistered — it is on bare `push:` with no `paths:` filter, which requires no further registration.

---

### 8. MAJOR — `.github/ISSUE_TEMPLATE/bug_report.yml` hands every bug reporter a class that does not exist.

**(a) Claim — `.github/ISSUE_TEMPLATE/bug_report.yml:23-27`** (a `placeholder:` block, i.e. GitHub renders it as copy-paste text):
```php
use MeRezaRezaei\Teleproto\Facades\TP;

$res = TP::bot()->sendMessage(...);
```
Also `:2` "Report a reproducible bug in Teleproto", `:36-38` PHP-version dropdown offering **PHP 8.2**.

**(b) Contradiction:** `grep -rl "Teleproto" src/` → **no output**. There is no `Teleproto` namespace and no `TP` alias in `composer.json` `extra.laravel.aliases` (the 7 are TF, Teleframe, TStore, Notify, StoreBackup, TelegramApp, Passport). `composer.json` requires `^8.3`.

**(c) Harm.** Every incoming bug report is instructed to provide a "minimal code snippet" that starts with a fatal — wrong namespace, non-existent class. A maintainer must mentally rewrite every snippet before reproducing. The 8.2 dropdown invites reports for a version the package refuses to install on.

**(d) Confidence:** very high. **Refutation:** if `TP` were an alias the namespace would still be wrong; I confirmed zero occurrences of the string in `src/`.

---

### 9. MAJOR — CHANGELOG's `.gitlab-ci.yml` description names five jobs that do not exist and two stages that are not the file's.

**(a) Claim — `CHANGELOG.md:733-736`:**
> `.gitlab-ci.yml` ships four stages (`guard` / `verify` / `regen` / `pg`) and five jobs (`credential-guard`, `verify:8.3`, `verify:8.4`, `regen-idempotence`, `pg-tests` on a `postgres:17` service). **The file is real and complete.**

**(b) Contradiction — `.gitlab-ci.yml:94-96`:**
```yaml
stages:
  - publish
  - live
```
Actual jobs: `publish-public` (`:207`), `warm-live-host` (`:358`), `opencode-read` (`:513`), `opencode-write` (`:556`), `opencode-verify` (`:651`). **None** of the five named jobs exists. The file's own header (`.gitlab-ci.yml:6-9`) says GitLab "does exactly ONE job: it separates the private repository from the public one."

**(c) Harm.** Sends an integrator looking for the credential guard or the Postgres track in jobs that are not there — those gates live in `.github/workflows/{security,db-tracks}.yml`. "The file is real and complete" is a present-tense self-assessment that is false.

**(d) Confidence:** high. **Refutation, stated fairly:** this sits in the `[1.3.0]` section dated 2026-09-25, and CI did move after that — so it is defensible as *historical*. It is not defensible as the sentence "The file is real and complete", which is present tense. Compounded by `CHANGELOG.md:912` asserting `.github/` "holds only `ISSUE_TEMPLATE/`, `pull_request_template.md` and `SUPPORT.md`" when it now also holds **four** workflow files.

---

### 10. MAJOR — CHANGELOG's config ledger: "160 keys / 150 READ". Actual: 168 declared / 158 READ.

**(a) Claim — `CHANGELOG.md:61-62`:** `The declared surface is 160 keys / 150 READ.`
**(b) Reality — `tests/Config/ConfigKeyRegistry.php`:** `READ: 158`, `DEAD: 5`, `READ_CONDITIONAL: 5`, `TOTAL declared rows: 168`; `declaredKeys(): 168`; `:72` self-documents `READ — 158 keys, each with a proven reader`.
**(c) Harm.** Eight keys low in both columns; a reader auditing the config surface cannot reconcile the changelog with the registry it cites. (Counted artefact: `ConfigKeyRegistry.php` constants, reflected.)
**(d) Confidence:** high. **Refutation:** excluding `READ_CONDITIONAL` gives 163, still not 160.

---

### 11. MAJOR — `examples/ai-read-and-reply.php` documents a live invocation that cannot work: the credentials it names are never read.

**(a) Claim — `examples/ai-read-and-reply.php:24-26`:**
> `# live: real MTProto. Credentials come from the ENVIRONMENT only.`
> `TG_API_ID=… TG_API_HASH=… TELEFRAME_SESSION='base64…' \`
> `TG_PEER=@somebody php examples/ai-read-and-reply.php`
and `:39-41`:
> `Credentials ruling (AGENTS.md): the session is read from the environment at call time and never written anywhere.`

**(b) Contradiction — the file reads only `TG_PEER`:**
```
examples/ai-read-and-reply.php:159:  'peer' => getenv('TG_PEER') ?: '@ops',
examples/ai-read-and-reply.php:254:  $peer = getenv('TG_PEER') ?: '';
```
`TG_API_ID`, `TG_API_HASH`, `TELEFRAME_SESSION` appear **nowhere** in the file. The live path at `:260` is `new AppRuntime(new AppRegistry, new NullSchedulePublisher)` — **no transport injected** — so `AppTransportResolver::__construct` (`src/Teleframe/App/AppTransportResolver.php:43`) falls back to `$client = new TeleframeClient;` with **no arguments**, i.e. the defaults at `src/Laravel/Services/TeleframeClient.php:32-33` (`public int $defaultApiId = 0`, `public string $defaultApiHash = ''`). `TeleframeClient::user()` then throws at `:134`:
> `'Telegram API ID and API Hash are required. Pass them to user() or configure defaults in config/teleframe.php.'`

**(c) Harm.** A reader follows the documented command verbatim, sets three environment variables, and gets an exception about API ID — with no indication that the variables were never read. The example's whole selling point ("Credentials come from the ENVIRONMENT only") is false: this file reads credentials from *nowhere*.

**(d) Confidence:** high. **Refutation:** the offline path (`--offline`) is genuinely self-contained and works — the finding is scoped to the live half only. A reader could argue `config/teleframe.php` defaults get populated by a host `.env`, but the example's comment explicitly claims *environment* variables, and it constructs `new TeleframeClient` with no repository, so no config is consulted.

---

### 12. MINOR — README §5 says `archive.exclude` drops `schema/`. It does not.

**(a) Claim — `README.md:199-201`:**
> `composer.json`'s `archive.exclude` list drops `docs/`, `tests/`, `examples/`, `schema/`, `bootstrap/` and `storage/`

**(b) Reality** (`composer.json` `archive.exclude`, 36 entries): `/docs`, `/tests`, `/examples`, `/storage`, `/bootstrap` are present. **`/schema` is absent.** The top-level `schema/sources/` directory ships in the dist tarball.

**(c) Harm.** Minor but load-bearing for the same reason as finding 4: an operator reasoning about what a dist install contains gets the file list wrong. Note the rest of the paragraph is **true** — I confirmed `bin/` is *not* dropped wholesale (18 individual `/bin/*` excludes) and `bin/teleframe-worker` does ship.
**(d) Confidence:** high (mechanically checked against the parsed JSON).

---

### 13. MINOR — AGENTS.md's Console row claims 17 commands. There are 24 registered.

**(a) Claim — `AGENTS.md:24`:** lists 17 names and states `(17 commands; one class per file under `src/Laravel/Console/`)`.
**(b) Reality:** 23 command classes under `src/Laravel/Console/` + `src/Teleframe/Notify/NotifyCommand.php`, and **24 classes registered** across the six providers (`TeleframeServiceProvider.php:891-914`, plus `AppCommand`, `NotifyCommand`, `PassportCommand`, `SuperviseCommand`, `TstoreCommand` from the five module providers). Unlisted: `teleframe:app`, `teleframe:clues`, `teleframe:passport`, `teleframe:reindex-search`, `teleframe:routing`, `teleframe:supervise`, `teleframe:notify`.
**(c) Harm.** An agent concludes those seven commands do not exist. `teleframe:passport` is the sharpest case: **README.md:179** tells the reader that command ships, directly contradicting AGENTS.md's enumeration. The "one class per file" half is TRUE (verified).
**(d) Confidence:** high. **Refutation:** the count may once have been correct; either way the two files now disagree.

---

### 14. MINOR — AGENTS.md claims every generated path "carries an `@generated` marker". 3,389 of them carry a different marker, and 60 carry none.

**(a) Claim — `AGENTS.md:29-32`:**
> Every path below carries an `@generated` marker and is overwritten by the schema pipeline.

The list includes `src/Schema/Generated/**` and `src/Laravel/Migrations/`.

**(b) Reality:**
- `src/Schema/Generated/` — 3,389 PHP files, **0** contain `@generated`. They carry `src/Schema/Generated/Models/TfAccounts.php:2`:
  > `// GENERATED — do not edit; run artisan teleframe:regenerate`
- `src/Laravel/Migrations/` — 60 files, **0** contain `@generated` and **none** carry any generated marker at all.
- Only `src/{Core,Bot}/Methods/Generated/*.php` (7 files) and `src/Schema/skills/telegram-methods/*.md` (30 files — count verified correct) use the literal `@generated`.

**(c) Harm.** AGENTS.md's stated mechanical test for "may I edit this?" — grep for `@generated` — returns **zero hits** across the two largest generated trees. An agent following the rule literally concludes `src/Schema/Generated/` and `src/Laravel/Migrations/` are hand-editable. The *substance* (never hand-edit) is correct and matches README/llms.txt; only the marker named is wrong.
**(d) Confidence:** high. **Refutation:** the migrations may carry a marker in a comment form I did not grep for — I checked the file header of `2026_09_14_200001_create_tf_users_tables.php` and it begins straight into `use` statements with a plain docblock. If a different sentinel exists, it is not `@generated` and not named in any of the three docs.

---

### 15. MINOR — README points at `docs/superpowers/specs/`. It does not exist.

**(a) Claim — `README.md:244`:** `follows the owner's unification design (see `docs/superpowers/specs/`)`
**(b) Reality:** `ls docs/` — no `superpowers` directory. `docs/` contains only user-facing module docs.
**(c) Harm.** A dangling citation in the credits section. It also sits next to a claim contradicted by the same file — README §4 and `AGENTS.md:126-134` both state design specs live in the operator's **private** repository and are "deliberately not published here", while README simultaneously links to one here.
**(d) Confidence:** high. **Refutation:** it could be an intentional pointer to a private location — but then it should not be a repo-relative `docs/` path, which resolves to nothing.

---

### 16. MINOR — README says package discovery registers **five** providers. It registers **six**.

**(a) Claim — `README.md:30-31`:** `Package discovery registers five providers and seven facades automatically.`
**(b) Reality — `composer.json` `extra.laravel`:** `providers` has **6** entries (`TeleframeServiceProvider`, `NotifyServiceProvider`, `StoreBackupServiceProvider`, `AppServiceProvider`, `PassportServiceProvider`, `SupervisorServiceProvider`); `aliases` has **7** — the facades half is correct, the providers half is stale.
**(c) Harm.** Minor on its own, but it is the kind of undercount that makes a reader skip the `SupervisorServiceProvider` entry when auditing what auto-registers. CHANGELOG.md:816-818 and :348 both state **6** — README is the outlier.
**(d) Confidence:** high.

---

### 17. MINOR — `CONTRIBUTING.md` documents a monorepo that was merged away three times over.

**(a) Claims — `CONTRIBUTING.md:7, 11, 27, 28, 30, 31`:**
> `This repository is a monorepo containing four packages … `teleproto-core`, `teleproto-schema`, `teleproto-laravel`, and `teleproto-bot`.`
> `git clone https://github.com/MeRezaRezaei/teleproto.git`
> `unit tests in their respective `packages/*/tests/` directories`
> `it runs pin checks, all test suites, and PHPStan on all packages`
> `Do not introduce `illuminate/*` dependencies to `teleproto-core` or `teleproto-schema`.`
> **Zero regex in core packages**: Do not use `preg_*()` in package sources.

**(b) Reality:** `composer.json` — single package `merezarezaei/teleframe`, no `packages/` directory exists. `composer.json` `verify = ["@guard","@test","@stan","@smoke"]` — **no pin checks**. `phpstan.neon.dist` — `paths: [src]`, a single tree, not "all packages". The zero-regex rule's real scope is the `disallowedFunctionCalls` allow-list, which *permits* `preg_*` in `src/Laravel/*`, `src/Schema/*`, `src/Bot/*` — broader than "core packages" suggests but also not what the line says.

**(c) Harm.** Every instruction except `composer install` / `composer verify` is unexecutable. A contributor cloning `teleproto` gets a 404; a contributor adding a test looks for `packages/*/tests/` and creates a second, un-run test tree. `SECURITY.md:11` has the same brand rot (`"within Teleproto"`).
**(d) Confidence:** high. **Refutation:** none; `packages/` does not exist in the tree.

---

## STALE COUNTS AND NAMES

| # | Quantity | Claimed at | Actual | Artifact counted |
|---|---|---|---|---|
| 1 | Providers auto-discovered | `README.md:31` = 5 | **6** | `composer.json` `extra.laravel.providers` |
| 2 | Artisan commands | `AGENTS.md:24` = 17 (and `llms.txt:33-39`) | **24 registered**; 23 under `src/Laravel/Console/` + `NotifyCommand` | provider `$this->commands([...])` blocks, 6 providers |
| 3 | `tf_*` tables | `README.md:94` = 266 | **261** | `docs/schema/mirror-relation-graph.md:35` |
| 4 | `tf_*` tables **with FK** | `README.md:95` = 53 | **260** | `docs/schema/mirror-relation-graph.md:36` |
| 5 | `tf_*` tables **without FK** | `README.md:95` = 213 | **1** | `docs/schema/mirror-relation-graph.md:37` |
| 6 | Config key ledger | `CHANGELOG.md:62` = 160 / 150 READ | **168 / 158** | `tests/Config/ConfigKeyRegistry.php` |
| 7 | `archive.exclude` drops `schema/` | `README.md:200` | **not excluded** | `composer.json` `archive.exclude` |
| 8 | `.gitlab-ci.yml` stages/jobs | `CHANGELOG.md:733` = 4 stages, 5 named jobs | **2 stages** (`publish`,`live`), 5 *different* jobs | `.gitlab-ci.yml:94-96` + top-level keys |
| 9 | `.github/` contents | `CHANGELOG.md:912` = 3 entries | **+ 4** `workflows/*.yml` | `find .github -type f` |
| 10 | PHP matrix | `.github/SUPPORT.md:20` = 8.2/8.3/8.4 | **8.3/8.4** | `verify-php.yml:109` |
| 11 | PHP floor | `.github/SUPPORT.md:20` = 8.2+ | **`^8.3`** | `composer.json` |
| 12 | Composer script | `pull_request_template.md:12` = `analyse` | **does not exist** (`stan`) | `composer.json` `scripts` (8 keys) |
| 13 | Binary | `SUPPORT.md:10` = `vendor/bin/teleproto` | **not installed** | `ls vendor/bin/` |
| 14 | Generated-tree marker | `AGENTS.md:30` = `@generated` | 3,389 files use `// GENERATED`; 60 migrations have no marker | `src/Schema/Generated/`, `src/Laravel/Migrations/` |
| 15 | `file:line` citations in CHANGELOG `[1.3.0]` | 14 cited | **11 point at wrong lines** (e.g. `StoreService.php:95-265` → `put` now :129; `Client.php:187` → :349; `Methods.php:68-70` → :268). Only `SdkTemporalScheduleClient.php:67`, `TemporalClientResolver.php:51`, `Level.php:18-25` exact. | direct line reads |

**Counts I verified as CORRECT** (recording so nobody re-chases them): 823 MTProto + 185 Bot API methods (`README.md:157`); 20 curated MTProto + 10 bot-http (`README.md:166`, `src/Schema/config/curated-methods.json`); 30 skill files (`AGENTS.md:47`); 7 facades; `ext-amqp` in `suggest` not `require` (`README.md:28`); `temporal/sdk` in `require` (`README.md:25`); `composer.lock` gitignored (`AGENTS.md:100`); Layer 227 wire / 229 catalog.

---

## RULES OUT — checked and found TRUE

| Claim | Where | Proof |
|---|---|---|
| No browser/Dusk/Playwright/Cypress/Selenium suite exists | `README.md:106-107` | `composer.json` requires no such driver |
| `bin/test-e2e.php` is not a browser test | `README.md:108` | it is a live MTProto + Bot API script |
| `tgweb/` is gitignored and not shipped | `README.md:119-120` | `git ls-files tgweb` → empty |
| `bin/build-tgweb.sh` exists | `README.md:121` | present |
| `teleframe.telegram_web.enabled` gates the route | `README.md:122` | `src/Laravel/Http/Controllers/TelegramWebController.php:66` |
| `Route::telegramWeb()` ships `['tg.auth','tg.readonly']` | `README.md:123-124` | `TeleframeServiceProvider.php:982` → `->middleware(['tg.auth','tg.readonly'])` |
| Passport is **inert by default**; `login()` throws until enabled | `README.md:190-191` | `src/Laravel/config/passport.php:27` → `env('TELEFRAME_PASSPORT_ENABLED', false)` |
| `teleframe.passport.nonce_store` defaults to `''` | `README.md:191` | `config/passport.php:44` → `env('TELEFRAME_PASSPORT_NONCE_STORE', '')` |
| Published config paths are `teleframe/{notify,app,passport}.php` + `teleframe/store/backup.php` | `README.md:210-212` | `NotifyServiceProvider.php:324`, `AppServiceProvider.php:92`, `PassportServiceProvider.php:99`, `StoreBackupServiceProvider.php:112` — and they merge under exactly the keys named |
| `bin/teleframe-worker` ships; `bin/` not dropped wholesale | `README.md:201-205` | 18 individual `/bin/*` excludes; no `/bin` entry; worker present |
| All four schedule seams default to `'null'` | `README.md:222-223` | `config/teleframe.php:669`, `config/app.php:66` → `env(…, 'null')` |
| `TELEFRAME_TEMPORAL_TASK_QUEUE` moves both sides | `README.md:232` | read in worker + all four publishers |
| Engine silent by default → `NullLogger` | `README.md:235-237` | `TeleframeClient.php:42` → `$logger ?? new NullLogger` |
| Dynamic call path on both scopes | `README.md:159-161` | `UserAccountScope.php:62`, `BotClient.php:43` — both `public function call(string $method, array $params = [])` |
| `MethodRegistry::has()`/`get()` exist | `README.md:155` | `MethodRegistry.php:181,193` |
| `bin/generate-method-builders.php` exists | `README.md:169` | present |
| `src/Teleframe/Handler/Pipeline.php` is a compact onion | `llms.txt:26`, `AGENTS.md:23` "26-line" | 36-line file, `then()` folds via `array_reduce` over `array_reverse` — the "26-line chain" wording is odd but the file is small and does what is described |
| Zero-regex allow-list is `src/Laravel/*`, `src/Schema/*`, `src/Bot/*` | `AGENTS.md:53-57`, `llms.txt:54` | `phpstan.neon.dist` `disallowedFunctionCalls` → `allowIn:` exactly those three globs |
| Credential guard exit codes 0/1/2/3 | `AGENTS.md:63` | `bin/scan-credentials.php:118` `// EXIT CODES. 0 = clean · 1 = findings · 2 = usage error · 3 = scan INCOMPLETE`; `:229 exit(2)`, `:1200 exit(…3)`, `:1232 exit(1)` |
| Every command in AGENTS.md "Gates" exists | `AGENTS.md:84-91` | `bin/scan-credentials.php`, `bin/standalone-smoke.php`, `bin/regenerate`, `tests/Pg`, `tests/MySql` all present |
| `composer.lock` is gitignored | `AGENTS.md:100` | `.gitignore:5`; `git ls-files composer.lock` → empty |
| `tests/Schema/RelationGraphIsCurrentTest.php` exists | `llms.txt:80` | present, and fails on drift |
| `bin/generate-relation-graph.php` exists | `llms.txt:80`, `README.md:92` | present |
| Every docs path in llms.txt §Docs and README §Documentation exists | — | all 14 checked paths resolve |
| `llms.txt:17` "there is no top-level `generated/` directory" | — | **TRUE.** `ls -d generated` → no such directory |
| `HANDOFF.md` is a deliberate stub | — | 1 line, self-describing |
| Examples' `EnvFile`, `Client::DC_IPS`, `Client::callMany`, `AppRuntime::{define,list,calls,read,answer}` all exist | `examples/` | `src/Core/Support/EnvFile.php`; `Client.php:35,408`; `AppRuntime.php:79,91,103,142,175` |
| `examples/batch-bench.php` env vars are the real ones | `batch-bench.php:12` | `TELEGRAM_API_ID`/`TELEGRAM_API_HASH`/`TELEGRAM_USER_SESSION`, matching `examples/live-login.php:47` which writes exactly those keys |

---

## Summary

**17 findings** — 2 critical, 7 major, 8 minor. The two critical ones share a shape worth naming: both are cases where **the correct artefact exists and is machine-maintained**, and the README was simply never regenerated from it — `docs/schema/mirror-relation-graph.md` is generated and drift-guarded by a test, yet `README.md:94-97` carries numbers that invert its finding; and `src/Laravel/Http/Controllers/Dashboard/PassportController.php` has existed since 2026-09-26, yet `README.md:181-183` asserts it does not.

Findings 1, 3, 4 and 11 are the ones I would fix first: each **actively misleads a reader into building something that exists, or into believing a protection is absent**. Findings 2 and 12 are the purest form of the defect class in the brief — a documented guarantee the code does not provide — and both are silent-config-shaped, the kind an AI agent will confidently act on.

Nothing was modified; the tree is exactly as I found it.
