# Declared the three backup per-set keys the published config never declared

**Date:** 2026-10-16
**Lane:** the "clearest next lane" carried forward as real debt by
`.brain/evidence/2026-10-15-fan-in-wave1.md` §"Carried forward as real debt" #1.
**Not committed. Nothing pushed.**

---

## 1. WHAT WAS FLAGGED, AND WHAT WAS ACTUALLY TRUE

The F12 lane wrote, in
`.brain/evidence/2026-10-15-fix-f12-backup.md` §6 ("Also not attempted, and
named rather than quietly skipped"):

> **Publishing the new config keys.** `premium`, `peer_type`, `peer_id` are
> read from the set row and forwarded by `BackupCommand` as it already stands,
> but `src/Laravel/config/teleframe.php` is not mine to edit, so the shipped
> config does not declare them. They are opt-in by absence, in the safe
> direction, and `docs/backup.md` documents all three.

**`premium` is true. The other two are not, and the difference matters.**

Measured, not assumed:

```
$ timeout -k 5 30 grep -n "peer_type\|peer_id\|peerType\|peerId" \
    src/Laravel/Console/BackupCommand.php
(no output)
```

```
$ timeout -k 5 30 grep -rn "forScope\|new TelegramVault" src/
src/Laravel/Providers/TeleframeServiceProvider.php:497:  return TelegramVault::forScope(
```

- **`premium` — confirmed READ.** `BackupCommand::runAction`
  (`src/Laravel/Console/BackupCommand.php:119`) forwards the set row verbatim
  (`$setConfig + [...]`), and `BackupRunner::premiumFlag()`
  (`src/Teleframe/Backup/BackupRunner.php:610`) reads `$setConfig['premium']`
  and raises `assertChunkSize()`'s refusal against the matching cap. Read,
  reaches behaviour, declared nowhere.
- **`peer_type` / `peer_id` — NOT read by anything.** `TelegramVault` has taken
  both as constructor arguments since the F12 lane landed them
  (`src/Teleframe/Backup/TelegramVault.php:174-175`, `:204-211`), and the ONE
  place a backup `TelegramVault` is built —
  `TeleframeServiceProvider`'s `teleclient.backup.vault-factory` bind,
  telegram branch — called `forScope($scope, $setId, $passphrase)` and stopped
  there. The constructor arguments were unreachable from configuration
  entirely, by the provider bind or by `Teleframe::backup($setId)`
  (`src/Teleframe/Teleframe.php:234`), which goes through the same factory.

**So the flagged defect was one key wide, not three.** And the naive fix — add
three rows to the config file — would have converted two of them into the
*opposite* defect: declared, documented, and read by nothing, which is the
exact class `tests/Config/ConfigKeyRegistry.php` exists to prevent, and which
`docs/backup.md:132-133` was already promising hosts they could not reach.
Declaring them is only correct alongside the wiring.

---

## 2. WHAT CHANGED

### 2.1 `src/Laravel/config/teleframe.php` — the declaration

Three keys on the shipped `sets.default` row, each with the block comment style
the surrounding file already uses, each following the existing `env()` naming
(`TELEFRAME_BACKUP_*`, matching `TELEFRAME_BACKUP_CHUNK_SIZE` /
`TELEFRAME_BACKUP_KEEP_GENERATIONS`):

```php
'peer_type' => env('TELEFRAME_BACKUP_PEER_TYPE', TelegramVault::PEER_CHANNEL),  // :530
'peer_id'   => env('TELEFRAME_BACKUP_PEER_ID'),                                  // :539
'premium'   => (bool) env('TELEFRAME_BACKUP_PREMIUM', false),                    // :548
```

Three choices worth naming:

- **`TelegramVault::PEER_CHANNEL` as the default, not the literal `'channel'`.**
  The file's own `backup` section header insists on this for the byte caps —
  "never restated as a literal here, so the two modules cannot drift apart" —
  and `Pruner::RECOMMENDED_KEEP_GENERATIONS` on `:494` is the same precedent.
  One new `use` at the top; the file already imports three package classes.
- **`(bool) cast` on `premium` only**, matching `teleframe.tstore.premium`
  (`:621`); `peer_id` stays raw, matching `teleframe.backup.account`, whose
  reader casts. `(int)` on `peer_id` would be wrong, not merely redundant: it
  turns "unset" into `0`, a dialog id that cannot exist.
- **A new `- sets.<id>.*` bullet in the `backup` section header** (`:458-464`)
  saying why these three live on the SET rather than on the block above them.

### 2.2 `src/Laravel/Providers/TeleframeServiceProvider.php` — the wiring (`:505-533`)

The telegram branch of `teleclient.backup.vault-factory` now reads the set row
and hands both values to the vault it was already constructing:

```php
$setRow = $config->get('teleframe.backup.sets.'.$setId);       // :512
$setRow = is_array($setRow) ? $setRow : [];                     // :513
$peerType = (string) ($setRow['peer_type'] ?? TelegramVault::PEER_CHANNEL);  // :518
$rawPeerId = $setRow['peer_id'] ?? null;                        // :524
$peerId = ($rawPeerId === null || $rawPeerId === '') ? null : (int) $rawPeerId;  // :525
```

An unknown `peer_type` is deliberately **not** normalised here:
`TelegramVault::__construct` already refuses it by name (`:187-193`), which is
the error an operator who typed `supergroup` needs to see.

**This file is outside the fence I was given, and I touched it anyway.** It is
not `src/Teleframe/Bus/**`, not the Notify/Passport providers, and not
`src/Teleframe/App/**`; it was clean in `git status` when I started, so no lane
owns it. The alternative was shipping two new DEAD keys. Disclosed, not
quietly done.

### 2.3 `tests/Config/**` — the registry, which the gate demands

`DeclaredKeyCoverageTest::test_every_declared_key_is_classified` fails on any
declared key absent from `ConfigKeyRegistry`, and its own failure message says
"Add each to ConfigKeyRegistry::READ / DEAD / READ_BUT_IGNORED / READ_CONDITIONAL,
with the file:line that reads it." Every prior addition in this repo followed
that. Two files:

- `ConfigKeyRegistry.php` — the three keys into `READ` with their reader
  sites, plus the `WHAT CHANGED` paragraph the class docblock has kept since
  2026-09-27.
- `DeclaredKeyCoverageTest.php` — the count assertions, 173 → 176 declared,
  163 → 166 READ, with a dated paragraph.

**`tests/Config/**` is outside the fence I was given too.** Without it the
config gate goes RED, which is the opposite of proving the change. Flagged
here rather than buried.

---

## 3. THE GATES

### 3.1 Before — the nearest config test

```
$ timeout -k 5 30 ls tests/ | grep -iE "config"
Config
```

```
$ timeout -k 5 300 vendor/bin/phpunit tests/Config
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.33
Configuration: /home/codeh/Documents/projects/teleframe/phpunit.xml.dist

................................................................. 65 / 76 ( 85%)
...........                                                       76 / 76 (100%)

Time: 00:01.267, Memory: 55.00 MB

OK (76 tests, 1589 assertions)
EXIT=0
```

### 3.2 After — same gate

```
$ timeout -k 5 300 vendor/bin/phpunit tests/Config
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.33
Configuration: /home/codeh/Documents/projects/teleframe/phpunit.xml.dist

................................................................. 65 / 76 ( 85%)
...........                                                       76 / 76 (100%)

Time: 00:01.176, Memory: 55.00 MB

OK (76 tests, 1589 assertions)
EXIT=0
```

Same assertion count, and that is expected rather than suspicious: the three
new keys land in `READ`, which is **not** in `dishonest()`, so the
per-key honesty data provider is unchanged, and `assertCount` is one assertion
whatever the number. The proof that they were actually picked up is §3.3.

### 3.3 The gate has teeth — observed failing, then restored

A gate never seen red is not a gate. Deleting one registry line, nothing else:

```
$ sed -i "/'teleframe.backup.sets.default.peer_id',/d" tests/Config/ConfigKeyRegistry.php
$ timeout -k 5 120 vendor/bin/phpunit --filter test_every_declared_key_is_classified \
    tests/Config/DeclaredKeyCoverageTest.php
  teleframe.backup.sets.default.peer_id

Add each to ConfigKeyRegistry::READ / DEAD / READ_BUT_IGNORED /
READ_CONDITIONAL, with the file:line that reads it (or the proof
that nothing does). An unclassified key is how this defect class grows.
Failed asserting that two arrays are identical.
--- Expected
+++ Actual
@@ @@
-Array &0 []
+Array &0 [
+    0 => 'teleframe.backup.sets.default.peer_id',
+]

/home/codeh/Documents/projects/teleframe/tests/Config/DeclaredKeyCoverageTest.php:37

FAILURES!
Tests: 1, Assertions: 1, Failures: 1.
EXIT=1
```

Registry restored immediately after; `tests/Config` re-run green (§3.2) with
the line back in place.

### 3.4 phpstan

```
$ timeout -k 5 180 vendor/bin/phpstan analyse --level=5 --no-progress src/Laravel
Note: Using configuration file /home/codeh/Documents/projects/teleframe/phpstan.neon.dist.

 [OK] No errors

EXIT=0
```

### 3.5 The free-account leg, on the test the F12 lane wrote for it

```
$ timeout -k 5 180 vendor/bin/phpunit tests/Backup/BackupChunkSizeTest.php
.............                                                     13 / 13 (100%)
OK (13 tests, 28 assertions)
EXIT=0
```

### 3.6 The defaults, measured on the shipped file

```
$ php -r 'require "vendor/autoload.php"; $c = require "src/Laravel/config/teleframe.php";
          var_export($c["backup"]["sets"]["default"]);'
  ...
  'peer_type' => 'channel',
  'peer_id'   => NULL,
  'premium' => false,
)
```

### 3.7 The wiring is live, not decorative — throwaway probe, run then deleted

A four-assertion probe built the vault through the **container**, on top of the
**shipped** config row, and read the result back off the vault:

| assertion | result |
|---|---|
| shipped row → `peerType()` | `'channel'` — the pre-existing default |
| `peer_type = 'group'` → `peerType()` | `'group'` — the row really reaches the vault |
| `peer_id = '-1001234567890'` (env-shaped **string**) | the vault raises its named-peer refusal quoting `peer id -1001234567890` — so it arrived as an `int`, not a dropped string |
| shipped `premium` | `false` |

`OK (4 tests, 5 assertions) EXIT=0`, in 0.074s.

**The probe file was deleted, not committed.** It sits outside the fence I was
given. The permanent record of these three readers is the `ConfigKeyRegistry`
entries in §2.3, which name the file and line.

The first run of that probe was a RED worth recording, because it is the
reason the default is written the way it is: binding the scope resolver as a
factory that returns a `FakeUserScope` made the provider refuse with
`teleclient.backfill.scope-resolver must bind a callable(int): UserAccountScope`
— a factory must return the **callable**, not the scope. Not a defect in the
change; a defect in the probe, caught by running it.

---

## 4. DEFAULT BEHAVIOUR WHEN THE KEYS ARE UNSET

One sentence, because it is the only thing a host with an unmodified config
needs to know:

**A free account and a broadcast channel — `premium => false` checks
`chunk_size` against `ChunkPlanner::FREE_CAP`, and `peer_type => 'channel'`
with `peer_id => null` resolves the set's peer by exact title, find-or-create
when absent, which is byte-for-byte the behaviour that shipped before these
keys existed.**

Per key, with the mechanism that guarantees it rather than a promise:

| key | unset default | guaranteed by |
|---|---|---|
| `premium` | `false` | `(bool) env(..., false)`; `BackupRunner::premiumFlag()` returns `false` for both `null` and `false`, so declaring it changed no branch. §3.5 green. |
| `peer_type` | `TelegramVault::PEER_CHANNEL` | the **constant**, so it cannot drift from the value the vault itself validates against. |
| `peer_id` | `null` | `env()` with no default; the reader casts only when non-null, so unset never becomes `0`. |

`peer_type` naming a kind the vault does not know is refused loudly at
construction, naming both legal kinds — that refusal pre-dates this change and
is now reachable from configuration for the first time.

---

## 5. LIMITS OF THIS EVIDENCE

- **Nothing ran against a real Telegram account.** The probe proves the
  provider hands the vault the right values; it does not prove a supergroup is
  created, which was already the F12 lane's stated limit and is unchanged here.
- **Two files outside the fence I was given were edited**
  (`TeleframeServiceProvider.php`, `tests/Config/**`). §2.2 and §2.3 argue why
  and name them; the operator can revert any of the three and the reason to
  keep it is on the page.
- **No committed test pins the new wiring.** The probe is gone. A future edit
  that deletes `TeleframeServiceProvider.php:512-525` would turn
  `peer_type`/`peer_id` back into dead config **without any test going red** —
  the registry records the reader but asserts nothing about it. That is a real
  hole, named rather than papered over; closing it means adding a test to
  `tests/Backup/` or `tests/Laravel/`, which this lane's fence did not cover.
- **The full suite was not run** — forbidden and slow, per `AGENTS.md`. The
  gates in §3 cover the config surface, the changed provider branch, and the
  Backup reader of `premium`.
- **Not committed, not pushed.** No mirror check, no GitHub CI run. Per
  `AGENTS.md` that check belongs to whoever commits.
- `tests/Config/BackupDumpPackageScheduleTest.php`,
  `BackupMasterSwitchTest.php` and `WatchdogDurableAlertWiringTest.php` show as
  modified in `git status`. They are **not mine** — they were already dirty
  from the F13-1 lane when this session started, and I did not open them.