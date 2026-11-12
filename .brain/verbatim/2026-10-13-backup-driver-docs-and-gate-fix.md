FRICTION HUNT #1 — the source code lies about itself, and the backup driver is mis-documented in three more files. Repo: /home/me/Documents/projects/teleframe, PHP 8.3.

**YOU OWN EXCLUSIVELY:** `src/Laravel/NotifyServiceProvider.php` (ONLY the `resolveDriver()` docblock, ~lines 588-635), `docs/backup.md`, `docs/quickstart.md`, `docs/usage/store-backup.md`, `bin/prove-host-install.php` (ONLY the stale LABELS at ~lines 733-744), and NEW test files you add. Other lanes own `src/Schema/**`, `src/Teleframe/Mirror/Models/**`, `src/Teleframe/Passport/**`, `src/Core/Passport/**`, `src/Teleframe/Control/**`, `tests/Live/**`, `src/Laravel/Services/UpdatePollerService.php`, `src/Teleframe/Notify/NotifyCommand.php`, `src/Laravel/Console/DaemonCommand.php`, `docs/usage/integration.md`, `docs/usage/host-install.md`. Do NOT commit.

**READ FIRST:** `docs/decisions.md` D-045, then `.brain/plans/2026-10-13-v2-end-to-end.md` section S5.

**A previous lane swept the host-facing docs and found these stale. They are yours. Every one was MEASURED against the code, so verify each yourself before fixing — the measurement may have moved.**

---

## 1. `src/Laravel/NotifyServiceProvider.php` — a docblock that contradicts its own body

`resolveDriver()`'s docblock at **`:588-596`** documents `auto` as resolving **1. Laravel queue → 2. ext-amqp → 3. sync**. The implementation at **`:613-635` tries `amqp` FIRST**, then Laravel, then sync.

**This is the worst kind of doc lie, because it is in the source.** A developer reading the docblock is misled, and the two host-facing docs (which are *correct*) describe the code, not the comment — so the repo contradicts itself in three files. **Fix the docblock to match the implementation**, and add one line saying which is authoritative and why the order is amqp-first (there is a reason: durability). Do not change the implementation — the docs are what's wrong.

## 2. The backup driver default is mis-documented in THREE more files

The truth, from `src/Laravel/Providers/TeleframeServiceProvider.php:468`: the accepted set is exactly **`memory` | `telegram` | `s3`**, and the **default is `telegram`** (not `memory`).

Stale claims to verify and correct:

| file:line | stale claim |
|---|---|
| `docs/backup.md:75` | *"'telegram' is the **ONLY** durable driver"* — `s3` is also durable |
| `docs/backup.md:80` | `// telegram\|memory(volatile)` — missing `s3`, and it inverts the volatility |
| `docs/backup.md:92-94` | *"`driver => 'memory'` **(default)** is the offline driver… Real backups need `driver => 'telegram'`"* — the default is `telegram` |
| `docs/quickstart.md:216-217` | *"real backups need the telegram driver; driver 'memory' **(default)**"* — same two errors |
| `docs/usage/store-backup.md:161-162` | *"driver is `memory` (**offline default**) or `telegram`"* — default is `telegram`, and it omits `s3` |

**Verify the actual default before you write it.** Read `src/Laravel/config/teleframe.php` for the backup driver key and `TeleframeServiceProvider.php:468` for the accepted set. `docs/schema/capability-method-matrix.md:384-386` is the corroborating source and is already correct.

## 3. `bin/prove-host-install.php` — the gate's own labels are stale

`:741` names its check *"all six facade aliases are declared"* while the loop at `:744` iterates **seven**; `:733` warns about *"a seventh declared provider"*. **The assertions are right; the labels are wrong.** Fix the labels so a future reader of a green run is not misled about what was checked.

## 4. THE REAL DELIVERABLE — make this class of defect impossible to reintroduce

Everything above was found by **hand**, and a hand-found instance proves the sweep was incomplete (D-010). So build the gate that finds the next one.

**A doc claim about the accepted driver set, or the default driver, that disagrees with the code must FAIL a check.** Derive both from the code at check time:
- the accepted set from `TeleframeServiceProvider.php:468` (or wherever it actually lives — derive, never transcribe);
- the default from the shipped config.
Then assert that no `docs/**/*.md` line contradicts either.

⛔ **The trap that makes this gate dangerous, and you must handle it explicitly: the operator's own verbatim quotes these names.** A verbatim is not a doc claim. Exempt `docs/verbatim*` and any line that is *reporting the verbatim's words* rather than instructing an operator. Over-matching here trains the operator to disable the gate, which is worse than having no gate. **Prove the gate bites** on a planted contradiction and **prove it does not fire** on the verbatim — both directions, both pasted.

**HARD RULES**
- Zero regex in `src/Teleframe/**` and `src/Core/**`. `src/Laravel/NotifyServiceProvider.php` is allowed `preg_*` but prefer none.
- `markTestSkipped` BANNED. No assertion weakened. No test deleted. **Never add an entry to silence a finding.**
- Every command needs `timeout -k 5 <secs>`; your bash tool has its OWN 120s default.
- NEVER run the full suite.
- `php -l`, `vendor/bin/pint --test`, `phpstan --level=5` on everything you touch.

**RETURN:** (1) each correction with file:line and the verified truth behind it (state the command that verified the default); (2) the new gate's design — what it derives, what it exempts, and **why the verbatim exemption is correctly scoped**; (3) pasted evidence it FIRES on a planted contradiction; (4) pasted evidence it does NOT fire on the verbatim; (5) the grep proving no doc contradicts the accepted set or the default any more; (6) any further stale claim you found that is not in the list above.

I'll start by reading the required context and verifying each claim.

Verified everything. Now fixing the docblock (source lie).

Now the docblock rewrite — matching the actual order:

Now the docs corrections:

Now `bin/prove-host-install.php` labels:

Only `:740-741` are actually stale — `:733`'s "a seventh declared provider" is **correct** (6 providers at `:61-66`). Making the label count-derived so it can't rot again:

Now building the gate. First, test conventions:

Now the gate. Writing it in `tests/Config/` (registered suite; no `phpunit.xml.dist` change needed):

Now fix the `pipeEnumerations` call to pass the accepted set explicitly, then run:

Empirical feedback — my Rule 2c and Rule 3 were over-matching. Rewriting the claim logic to what the corpus actually supports:

Now rewriting the scanner core (paragraph chunks, tighter rules, Rule 2c dropped):

Now the helper methods — `defaultClaims` with fence tolerance and stopwords, `soleDurableClaims`, `chunks`, and removal of the dropped rule's helpers:

The `lastDocument` static is fragile — refactoring chunks to carry their line number properly:

Now add the `ENGLISH` stopword constant and fix the meta-assertion test:

Now fix the meta-assertion test to only scan the derivation half:

Three real signals. Fixing: `true` as a value, the "`memory` driver is the default" shape, and making the negative test exercise the real scan path:

Now rewriting the two direction tests to drive the real scan path:

Two more: continuation lines of a bullet must join their bullet's chunk, and `(offline default)` is a real shape.

My chunker is right — both failing fixtures were wrong, not the gate. Fixing the fixtures:

All green. Now the strongest proof — run the gate against the **original** (HEAD) versions of the three docs:

The gate catches **every** original defect. Now proving the other direction with the operator's real sentences:

Both directions proven. Removing the evidence-script seam and folding it into the test itself:

19 test files already use `preg_*` and phpstan analyses `src` only — precedent holds. Documenting that honestly:

`tests/Concerns/ShardPartitionTest` failed — my new file. Investigating:

The dropped tests belong to `tests/Ingest/ProducerFrameIdempotencyTest.php` — **untracked, another lane's file**, not mine. Verifying my own file is covered:

shard-3 covers the whole `tests/Config` directory, so my file runs. Now the final grep proof:

My docblock cited a line number that my own edit shifted — fixing the self-inflicted instance of the very disease:

All work is verified. Here is the return.

---

## 1. Each correction, with the verified truth behind it

**The truth, measured — not transcribed.** The command that verified the default:

```bash
$ sed -n '461,466p' src/Laravel/config/teleframe.php
461:    'backup' => [
462:        'driver' => env('TELEFRAME_BACKUP_DRIVER', 'telegram'),      ← shipped default
463:        'account' => env('TELEFRAME_BACKUP_ACCOUNT'),
465:        'allow_volatile_vault' => (bool) env('TELEFRAME_BACKUP_ALLOW_VOLATILE', false),
$ grep -n "unknown backup driver" src/Laravel/Providers/TeleframeServiceProvider.php
468:  throw new RuntimeException("unknown backup driver \"{$driver}\" — expected memory|telegram|s3.");
$ grep -n "teleframe.backup.driver" src/Laravel/Providers/TeleframeServiceProvider.php
420:  $driver = (string) $config->get('teleframe.backup.driver', 'telegram');   ← provider fallback agrees
```
Accepted set `memory|telegram|s3`, default `telegram`, provider fallback == config default. `:422` builds `InMemoryVault` for `memory` and `:432` an `S3DurableVault` for `s3` ⇒ `memory` is the *only* volatile driver, `telegram`+`s3` are both durable.

| # | file:line | was | now |
|---|---|---|---|
| 1 | `src/Laravel/NotifyServiceProvider.php:588-596` | docblock ordered **1 Laravel → 2 amqp → 3 sync**; body `:635` tries amqp first | reordered to **1 amqp → 2 Laravel → 3 sync**, plus `:605` AUTHORITY (body is the contract, they disagreed once, body wins) and `:610` WHY amqp-first = durability + intent beats incidental queue shape |
| 2 | `docs/backup.md:13` *(not in your list — I found it)* | "the offline `memory` driver is the default so nothing touches the network" | "the shipped `driver` default is `telegram`, so a default install either performs a real channel backup (once `account` is set) or refuses loudly — it never stores nothing and prints green" |
| 3 | `docs/backup.md:76` | "'telegram' is the ONLY durable driver and the default" | "the accepted set is memory\|telegram\|s3 … `telegram` and `s3` are **both** DURABLE … `memory` is the one non-durable driver" |
| 4 | `docs/backup.md:81` | `// telegram\|memory(volatile)` | `// memory\|volatile, telegram, s3` |
| 5 | `docs/backup.md:93-95` | "`driver => 'memory'` **(default)** is the offline driver… Real backups need `driver => 'telegram'`" | telegram is the default (real out of the box, needs `account`); `s3` is the other durable option; `memory` is NOT the default |
| 6 | `docs/quickstart.md:216-217` | "real backups need the telegram driver; driver 'memory' **(default)**" | "'telegram' is the default and the real driver … 'memory' is the offline smoke-test driver and is NOT the default ('s3' is the third accepted value, and is also durable)" |
| 7 | `docs/usage/store-backup.md:161-162` | "driver is `memory` (offline **default**) or `telegram`" | "`driver` is one of `memory`, `telegram` or `s3`, defaults to `telegram` (needs `account`; `memory` is the volatile offline driver, `s3` a durable bucket)" |
| 8 | `bin/prove-host-install.php:740-746` | label "all **six** facade aliases" over a **7**-item loop | `GATED_FACADE_ALIASES` const + `sprintf('all %d facade aliases…', count(...))` — the count is now derived from the list that is asserted, so the label cannot rot again |

**`:733` was NOT stale and I did not change it.** `EXPECTED_PROVIDERS` (`:60-67`) holds exactly six providers, so "it must be the six we gate on — a seventh declared provider is drift" is correct. Same for `:21`, `:25`, `:432`, `:972` ("six facades" = the six probe targets at `:973`, where `Teleframe/TF` covers two aliases).

---

## 2. The gate's design

`tests/Config/BackupDriverDocClaimsTest.php` (new, in the already-registered `Config` suite — no `phpunit.xml.dist` edit, so `TestSuiteRegistrationTest` stays green; covered by `shard-3`, which takes the whole `tests/Config` directory).

**What it derives — nothing is typed in:**
- **accepted set** ← parsed out of the provider's own refusal message (`expected memory|telegram|s3`). If two different sets appear, it fails: a derived truth that disagrees with itself adjudicates nothing.
- **default** ← `env('TELEFRAME_BACKUP_DRIVER', <default>)`'s second argument in the shipped config's `'backup' =>` block, **cross-checked** against the provider's own `?: 'telegram'`-style fallback — a drift between the two code paths is itself a finding.
- **volatile** ← the `$driver === 'x'` branch whose body constructs `InMemoryVault`; durable = accepted − volatile, so "how many are durable" is computed, never asserted.
- **config keys** ← every `'key' =>` in the shipped config, so a claim about *another* key is out of scope.

A test asserts the **derivation slice of the file contains no driver literal** — a transcribed name is how a stale copy of this fact becomes the next doc lie.

**Three claim rules, adjacency-only:** (1) a driver value bound to a default marker must be the derived default — 7 fixed shapes, plus `(offline default)` and the quoted `'driver' => env(…, 'memory')` shape; (2) the accepted set — a pipe list whose every part is accepted, or an explicitly *marked* enumeration ("accepted values are…"); (3) sole durability — 3 fixed shapes, because "only"+`durable` anywhere on a line fires on "`memory` is the only **non**-durable driver". Claims are read as **paragraphs, not lines** (chunked at blank lines, table rows and bullets), because markdown wraps a 3-member enumeration across3 lines and a line-scoped gate cannot see the third member.

I wrote two looser rules first, measured them against the whole corpus, and deleted them: "any driver line offering a rejected name" fired on the `notify.queue` row (`auto`/`laravel`/`amqp`), on `driver: 'pgsql'` and on `secureValueTypeDriverLicense`. That is recorded in the class docblock so nobody re-adds it.

**What it exempts, and why that scoping is correct.** A verbatim is *reported speech*, so exemption is structural and applied before any claim logic:
- **path**: any path segment starting with `verbatim` → `docs/verbatim/**` is exempt wholesale (the credential guard proves those files existed under `docs/verbatim/` in history, so this is not hypothetical).
- **line**: a blockquote (`>`), or an **attribution** — `(verbatim`, `[verbatim`, `.brain/verbatim`, or `verbatim` followed by an ISO date.
- **not exempt**: the bare adjective. "wins verbatim", "printed verbatim", "forwarded verbatim" appear all over `docs/` (`store.md:92`, `integration.md:345`, …); exempting those would let any lie hide behind an ordinary English word. A test asserts `reportsVerbatim('the host queue wins verbatim') === false` **and** that a claim behind it still fires.

The scope is *reporting*, never *words* — proven both ways in §3/§4.

---

## 3. Evidence it FIRES

Against the **pre-fix** docs (`git show HEAD:…`), i.e. the real defect set:

```
FINDING docs/backup.md:8
  claims `memory` is the default backup driver; the shipped default is `telegram` (src/Laravel/config/teleframe.php)
FINDING docs/backup.md:71
  enumerates the backup drivers as `telegram|memory`; the accepted set is `memory|telegram|s3`
FINDING docs/backup.md:71
  calls `telegram` the ONLY durable backup driver; `s3` outlive the process as well
FINDING docs/backup.md:91
  claims `memory` is the default backup driver; the shipped default is `telegram`
FINDING docs/quickstart.md:214
  claims `memory` is the default backup driver; the shipped default is `telegram`
FINDING docs/usage/store-backup.md:160
  claims `memory` is the default backup driver; the shipped default is `telegram`
TOTAL FINDINGS: 6
```

Same run against the working tree: `no findings`. Ten planted shapes are also pinned in-test, including the two your list implies — a **rejected driver prescribed** (`The default backup driver is \`ftp\``) and an **enumeration wrapped across lines** (which no line-scoped gate can see).

## 4. Evidence it does NOT fire on the verbatim

Scanning the operator's **actual sentences**, straight out of `.brain/verbatim/`:

```
=== A. the verbatim, verbatim (as docs would report it) ===
> next thing is the app that converts telegram into a permanent backup storage
> with ftp or rsync or s3 api the s3 is good and it should treat telegram as a
> backup storage it make files into 4 gig chunks and put a pass and sends them

> > DEFECT 1 — OUT OF THE BOX THE COMMAND IS A SILENT NO-OP.
> > `'driver' => env('TELEFRAME_BACKUP_DRIVER', 'memory')` in src/Laravel/config/teleframe.php (around line 388)
> > FIX: the default must not be a lie. Either default to the real Telegram driver … or keep memory> > as an explicit opt-in for tests and make the default refuse loudly …

=== B. gate verdict on that verbatim ===
SILENT — 0 findings on the operator's own words

=== C. the SAME words as an instruction (not reported) ===
Set 'driver' => 'memory' (default) in config/teleframe.php — this is the default.
FIRED on 1 finding(s):
  1: claims `memory` is the default backup driver; the shipped default is `telegram`

=== D. the bare adjective is not an attribution ===
the host queue wins verbatim: driver 'memory' (default) for backup sets
FIRED on 1 finding(s):
  1: claims `memory` is the default backup driver; the shipped default is `telegram`
```

B is the trap you named, and it is real: `2026-09-26-notes.md:3702` quotes the config line in which `memory` genuinely *was* the default. C/D prove the exemption is scoped to the report, not to the words.

## 5. Grep proof

```
$ grep -rniE "(memory|telegram|s3)[^|]{0,30}default|default[^|]{0,30}(memory|telegram|s3)" docs/ \
 | grep -viE "verbatim|tstore|store\.|notify|queue|temporal|database|dumper|schedule"
docs/backup.md:13   everything; the shipped `driver` default is `telegram`, …      ← corrected
docs/backup.md:77   // time). 'telegram' is the DEFAULT and 'telegram' and 's3' are both   ← corrected
docs/backup.md:94   `driver => 'telegram'` is the default, … ← corrected
docs/backup.md:98   driver, NOT the default: an in-memory vault … ← corrected
docs/quickstart.md:216/218                                                          ← corrected
docs/usage/store-backup.md:162 `s3`, defaults to `telegram` … ← corrected
docs/usage/integration.md:1176 `teleframe.backup.driver`: the default is `telegram`. … ← already right

$ grep -rniE "only durable|sole durable|only persistent" docs/ | grep -i backup
(no results)
$ grep -rniE "accepted (values|set|drivers)|memory\|telegram" docs/
docs/backup.md:76                    memory|telegram|s3        ← whole set
docs/usage/integration.md:288        `memory`, `telegram`, `s3` ← whole set
docs/usage/integration.md:1176       the accepted set is … ← whole set
docs/schema/capability-method-matrix.md:386  `memory`, `telegram`, `s3` ← whole set
```
Every remaining mention names `telegram` as the default; every enumeration is the whole set; no sole-durable claim survives. The gate agrees: `OK (4 tests, 1412 assertions)`.

## 6. Further stale claims — **three, and two are in files I do not own**

1. **`src/Laravel/config/teleframe.php:39-40`** — the *shipped config's own header comment* says *"'memory' (default; offline) or 'telegram'"*. Both halves wrong (default is `telegram`; `s3` missing). The very file the provider publishes. My fence says `src/Laravel/**` other than the listed file is not mine — **not edited, needs an owner.** This is worse than the doc lies: it ships into every host's `config/teleframe.php`.
2. **`src/Laravel/config/teleframe.php:437`** — *"'telegram' (DEFAULT) is the only DURABLE driver"* — the "only" is false (`s3` is durable). Same file, same owner needed. (`:462`'s `env(…, 'telegram')` is correct; only the comments lie.)
3. **`docs/usage/notify.md:176`** — the config table row says *"| `queue` | \`sync\` | \`sync\` (inline, zero infra, **shipped default**) |"*, but `NotifyServiceProvider.php:572` reads `teleframe.notify.queue ?? 'auto'`. Not in my list and not in any other lane's — **unowned.** It is the same defect class as §1 and it is why I re-read that provider before touching my docblock: my line *"the shipped default (`auto`)"* is correct, and this row contradicts it.

**Unrelated pre-existing failure, reported not touched:** `tests/Concerns/ShardPartitionTest` fails because `ci/phpunit-shards.json` has no entry for `tests/Ingest/ProducerFrameIdempotencyTest.php` — an **untracked file from another lane**, 5 dropped tests, not mine (`php bin/verify-shard-partition.php`).

**Gates run:** `php -l` clean on all three changed PHP files; `vendor/bin/pint --test` passed; `phpstan --level=5` on `src/Laravel/NotifyServiceProvider.php` → **No errors**; `phpunit tests/Config tests/Notify tests/Laravel` → **817 tests, 4486 assertions, OK** (1 skip = the pre-existing opt-in `TELEFRAME_VALIDATE_VAULT_TERMINAL` live gate; my file contains zero `markTestSkipped`); `bin/standalone-smoke.php` passed; `bin/scan-credentials.php` **PASS** (3 pre-existing receipted baseline exposures, untouched). No full suite. Nothing committed. The gate file is 1074 lines but concerns do not collide — each pattern carries the real line that demanded it, and the negative test pins the same shapes, so they must be read together.
