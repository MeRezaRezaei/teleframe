# Prevention gate — a config key read under a path no merged config declares

Date: 2026-10-16
Lane: prevention test only. Owned files: `tests/Laravel/Support/ConfigKeyDeclarationGateTest.php`
(this document). No `src/` file is changed. Not committed.

## The friction class

A config key is READ by the code under a path the published config never declares, so
the read returns its default forever. The key looks configurable to anybody reading the
code and is not configurable at all.

Three real instances in this repository:

1. `src/Laravel/StoreBackupServiceProvider.php:376,795,834` read
   `teleframe.store.backup.schedule.package_schedule.enabled`. That path resolves ONLY
   because `StoreBackupServiceProvider.php:100` merges
   `src/Laravel/config/store-backup.php` at the prefix `teleframe.store.backup`. The
   other config file, `src/Laravel/config/teleframe.php`, carries a TOP-LEVEL `backup`
   key and is a DIFFERENT FILE under a DIFFERENT prefix (`teleframe`). An agent grepped
   the wrong file, concluded the key "had no config entry", and shipped 61 lines
   declaring `teleframe.backup.schedule.package_schedule` — a key under a prefix nothing
   reads. Running it was the only thing that caught it.
2. The F12 backup peer keys (`peer_type`/`peer_id`/`premium`) shipped as defaults applied
   in `TeleframeServiceProvider.php` rather than declared in config, so a doc claimed the
   wrong provenance (`docs/backup.md:106`).
3. The F13 dump-trigger declaration read `teleframe.store.backup.schedule.*` while the
   operator-facing env var lived elsewhere.

Every one of the three was found by reading a diff, running something, or trusting a doc.
Never by a check. The information needed to catch them was all present and all
machine-readable — reads are literals, declarations are literals in `mergeConfigFrom`
calls — and nothing was ever going to notice they disagreed.

## The gate

`tests/Laravel/Support/ConfigKeyDeclarationGateTest.php`. Four tests, 0.30 s, no app
boot, no provider instantiation, no `.env` read, no socket.

| test | what it holds |
| --- | --- |
| `test_every_config_file_on_disk_is_merged_at_exactly_one_prefix` | The precondition. The declared set is only as good as the merge table behind it. |
| `test_no_config_value_read_targets_a_path_no_merged_config_declares` | **The gate.** Every literal `teleframe.*` config value read in `src/` resolves against the derived declared set. |
| `test_the_unresolved_by_design_allowlist_is_not_a_rubber_stamp` | Three properties on the allowlist: stated reason, still genuinely undeclared, actually exercised. |
| `test_the_scanner_flags_a_deliberately_dead_config_path` | The gate observed working, on every run, against a temp-dir fixture. Nothing under `src/` is touched. |

### The declared set is DERIVED, never guessed

Prefixes come from parsing every `mergeConfigFrom(<path expression>, '<prefix>')` in
`src/`, and the file is resolved from that call's own path expression
(`__DIR__.'/../config/teleframe.php'` → `src/Laravel/config/teleframe.php`). A config
file's name is never used to infer its prefix. That is the load-bearing decision: the
filename/prefix mismatch in instance 1 is not a tooling detail, it IS the defect, and a
gate that guessed `prefix == filename` would reproduce instance 1 rather than prevent it.

The five merges the scan found on the current tree:

| prefix | file | keys contributed |
| --- | --- | --- |
| `teleframe` | `src/Laravel/config/teleframe.php` | 150 |
| `teleframe.notify` | `src/Laravel/config/notify.php` | 94 |
| `teleframe.app` | `src/Laravel/config/app.php` | 7 |
| `teleframe.passport` | `src/Laravel/config/passport.php` | 29 |
| `teleframe.store.backup` | `src/Laravel/config/store-backup.php` | 43 |

266 declared keys after deduplication, including interior array nodes (a read of
`config('teleframe.passport')` legitimately asks for a subtree).

### `.env` and the network

Neither is touched. The declared set is built from PHP array **keys** only; the values
those config files compute from `env()` are loaded and discarded unread-for-purpose, so
the result is byte-identical on a machine with a `.env` and on CI without one. No
provider is booted, no container is built, no `require` of a service class happens, no
socket is opened, no credential is needed. (There is no `.env` in this repository root
at all.) The test extends `PHPUnit\Framework\TestCase` directly rather than the
Testbench `TestCase`, which is both the reason it is that cheap and a second guarantee
that no application boot happens.

## The honesty constraint

Most config reads are `->get($key, $default)` or `A ?? B`, and an absent key there is
NOT a defect — the fallback IS the contract. Reporting those trains a reader to ignore
the gate, and a gate that cries wolf gets switched off. Absence is tolerated in exactly
two mechanically-stated ways and nothing else.

**(i) Right-hand operand of `??`, whose primary IS declared.** A `??` exists precisely
because the author expected the key to be absent, so the read is a fallback by
construction. It is tolerated only if the key on the LEFT of that `??` resolves against
the declared set. A cascade whose primary is also undeclared is a defect and the gate
says so.

The `??` sits BEFORE the accessor (`A ?? config('key')`), so it is found by asking what
precedes the accessor name, not what precedes the quote. Getting that backwards would
exempt every `($config->get('k') ?? $fallback)` — a read with a default, not a cascade
operand — and would have hidden exactly the
`StoreBackupServiceProvider::triggerArmed()` shape this gate exists to catch:

```php
return (bool) ($config->get('teleframe.store.backup.schedule.package_schedule.enabled') ?? false)
    || (bool) ($config->get('teleframe.store.backup.schedule.external_trigger') ?? false);
```

**(ii) `UNRESOLVED_BY_DESIGN`**, the repo's narrow-justified-allowlist convention,
modelled on `src/Teleframe/Warm/LiveEndpointPolicy.php`. Deny-by-default: an unlisted
unresolved key fails. One entry today:

- **`teleframe.mirror.result_methods`** — a deliberate operator escape hatch that is not
  in the shipped config, and says so in the code at the read site
  (`src/Laravel/MirrorIngesterFactory.php:317-323`): *"The key is deliberately NOT added
  to the shipped `teleframe.php`: an operator who wants to narrow or widen the list
  publishes the config and adds the key, and a host that has not touched it gets the
  catalog-derived default. A missing key and a null key both fall back."* The read has no
  default argument precisely because the guard is the very next statement
  (`if (! is_array($configured)) return MirrorResultPolicy::default();`), which is a
  deliberate internal fallback. Declaring it in the shipped config would make every host
  publish a four-method list it never chose, so absence is the correct shipped state.
  Documented as a supported override at
  `src/Laravel/Console/BackfillCommand.php:1116-1123` and exercised by
  `tests/Console/MirrorResultSyncPlacesRowTest.php:192`.

A deny-by-default accessor set is the other half of the honesty work. A quoted
`teleframe.*` reached through anything other than `config` / `Config::get` /
`->get` / `->has` / `->string` / `->int` / `->bool` / `->float` / `->array` / `->value`
/ `->integer` / `->boolean` / `->double` / an invoked `($this->config)(` resolver is not
considered a read. That single filter accounts for the ~270 non-read occurrences the scan
walks past: class constants, PSR-3 log event names, Laravel route names, container bind
keys, PSR-16 cache-key prefixes and publish paths. None of those is something a config
array is supposed to declare, and treating them as reads would bury a real finding in a
wall of noise.

## Proof (a) — GREEN on the current tree

```
$ vendor/bin/phpunit tests/Laravel/Support/ConfigKeyDeclarationGateTest.php
.
  config-key declaration gate: 190 read(s) across 126 distinct key(s); 266 key(s) declared by 5 mergeConfigFrom() call(s).
  tolerated (NOT failures):
            teleframe.secret_token @ src/Laravel/Http/Controllers/TelegramWebhookController.php:24
              why: right-hand operand of a `??` whose primary teleframe.webhook_secret IS declared
            teleframe.default_bot_token @ src/Laravel/Http/Middleware/VerifyMiniAppInitData.php:28
              why: right-hand operand of a `??` whose primary teleframe.bot_token IS declared
            teleframe.mirror.result_methods @ src/Laravel/MirrorIngesterFactory.php:327
              why: UNRESOLVED_BY_DESIGN: A deliberate operator escape hatch that is NOT in the shipped config, and says so in the code at the read site (...)

...                                                                4 / 4 (100%)

Time: 00:00.297, Memory: 34.50 MB

OK (4 tests, 16 assertions)
```

**190 config value reads across 126 distinct keys. 266 declared keys from 5 merges.
Three tolerated reads, each with the reason printed. Zero failures.**

Coverage check — all five merged prefixes are actually exercised by reads, so the gate is
not green because it is blind:

| read root | reads |
| --- | --- |
| `teleframe.notify` | 30 |
| `teleframe.tstore` | 28 |
| `teleframe.store.*` | 24 |
| `teleframe.passport` | 18 |
| `teleframe.backup` | 13 |
| `teleframe.relay` | 10 |
| `teleframe.telegram_web` | 8 |
| `teleframe.app` | 7 |
| `teleframe.daemon` | 7 |
| `teleframe.bot_token`, `teleframe.live_mode`, `teleframe.dashboard`, `teleframe.realtime` | 5–6 each |

The instance-1 key itself is in the scan, at both read sites:

```
bitten-key probe (teleframe.store.backup.schedule.package_schedule.enabled):
  2 read site(s) -> src/Laravel/StoreBackupServiceProvider.php:376, src/Laravel/StoreBackupServiceProvider.php:795
```

## Proof (b) — RED on a planted defect

Planted into `src/Laravel/Console/BackupCommand.php` (chosen because it was UNMODIFIED
in the working tree, so restoration is verifiable by `git diff` as well as by hash),
sitting next to its real `teleframe.backup.chunk_size` sibling:

```php
'chunk_size' => (int) $this->getLaravel()->make('config')->get('teleframe.backup.chunk_size', 4194304),
'retention_probe' => (int) $this->getLaravel()->make('config')->get('teleframe.backup.nonexistent_key_probe', 7),
```

```
$ vendor/bin/phpunit tests/Laravel/Support/ConfigKeyDeclarationGateTest.php
.F..                                                                4 / 4 (100%)

There was 1 failure:

1) MeRezaRezaei\Teleframe\Tests\Laravel\ConfigKeyDeclarationGateTest::test_no_config_value_read_targets_a_path_no_merged_config_declares
1 read(s) of 1 key(s) name a path no merged config declares:
  src/Laravel/Console/BackupCommand.php:130  teleframe.backup.nonexistent_key_probe  (read via get())
      nearest declared key: teleframe.backup   ← this is where it actually lives

  The key looks configurable and is not. Either declare it under the prefix its provider
  MERGES (read the mergeConfigFrom call — the file name does not tell you), or if the
  absence is the design, name it in UNRESOLVED_BY_DESIGN with a reason.

FAILURES!
Tests: 4, Assertions: 16, Failures: 1.
```

Note the read carried a default (`', 7'`). A gate that treated "has a default" as
"therefore fine" would have passed this — which is the point.

Removal, and proof the tree is back:

```
### plant removed. sha256 now vs pre-plant:
1336d98672f7c94aff5b316277db396e8ca62b12f97293d377130d7da3a18172
1336d98672f7c94aff5b316277db396e8ca62b12f97293d377130d7da3a18172
### git diff for the file (must be empty):
### planted key anywhere under src/ (must be none):
(none)
```

Green again — the (a) paste above is the post-removal run.

### The `nearest declared key` hint

The failure names where the key actually lives, because "this key is dead" is only half
a finding. Two passes: the deepest dotted ancestor of the offending key, and the nearest
declared key by edit distance, with the nearer one winning. Measured on the real
instance-1 keys:

```
teleframe.backup.schedule.package_schedule          -> teleframe.store.backup.schedule.package_schedule
teleframe.backup.schedule.package_schedule.enabled  -> teleframe.store.backup.schedule.package_schedule.enabled
teleframe.store.backup.chunk_size                   -> teleframe.backup.chunk_size
teleframe.bakcup.driver                             -> teleframe.backup.driver
teleframe.tstore.passpharse                         -> teleframe.tstore.passphrase
```

The shared ancestor `teleframe.backup` is twenty-five edits from the offending key and
tells the reader nothing; `teleframe.store.backup.schedule.package_schedule` is six
edits away and is the actual answer. The hint costs nothing on green — it is only
computed on failure.

## Proof (c) — the allowlist is not a rubber stamp

Three illegitimate entries planted into the test's own `UNRESOLVED_BY_DESIGN`, one at a
time, each caught, each removed afterwards.

**Plant 1 — an entry with no reason at all:**

```
teleframe.backup.nonexistent_key_probe is allowlisted with NO REASON.
An entry without a reason is not an exemption, it is a habit.
Failed asserting that two strings are not identical.
```

**Plant 2 — an entry for a key that IS declared, carrying a full reason so it slips past
the reason check:**

```
teleframe.store.backup.schedule.external_trigger is allowlisted as "deliberately
undeclared" but a merged config now declares it — remove the entry, and let the read be
checked like any other
Failed asserting that an array does not have the key
'teleframe.store.backup.schedule.external_trigger'.
```

**Plant 3 — an entry for a key nothing reads, i.e. an exemption that exempts nothing:**

```
teleframe.some.key.nobody_reads is allowlisted but NOTHING in src/ reads it — an entry
for an unread key exempts nothing
Failed asserting that an array has the key 'teleframe.some.key.nobody_reads'.
```

So a reason is necessary but not sufficient: an entry must still be genuinely undeclared
AND still be exercised. All three plants removed; the single justified entry remains.

The fourth test is the standing version of this. `test_the_scanner_flags_a_deliberately_dead_config_path`
writes a fixture to a temp directory containing a deliberately dead read and a
deliberately live one, and requires the scanner to find the dead path, flag it, and NOT
flag the live one. It runs on every invocation, so the gate cannot decay into "found zero
reads, therefore green" — which is the way a scanner-based gate rots silently.

## Real unresolved keys found on the current tree

**None as defects.** Three reads name a path no merged config declares; all three are
accounted for:

| key | file:line | disposition |
| --- | --- | --- |
| `teleframe.secret_token` | `src/Laravel/Http/Controllers/TelegramWebhookController.php:24` | Right-hand operand of `??`, primary `teleframe.webhook_secret` IS declared (`teleframe.php:59`). Undeclared historical alias. |
| `teleframe.default_bot_token` | `src/Laravel/Http/Middleware/VerifyMiniAppInitData.php:28` | Right-hand operand of `??`, primary `teleframe.bot_token` IS declared (`teleframe.php:58`). Second name in a five-way cascade. |
| `teleframe.mirror.result_methods` | `src/Laravel/MirrorIngesterFactory.php:327` | `UNRESOLVED_BY_DESIGN`, deliberate, justified above. |

Neither alias is a defect in this friction class: the declared surface of the cascade
resolves, so no operator is misled about what they can configure. If either is ever
promoted out of its cascade it becomes a defect and this gate says so.

## Repository gates

```
$ vendor/bin/phpunit tests/Laravel/Support          -> OK (18 tests, 59 assertions)  0.43 s
$ php bin/scan-credentials.php                      -> exit 0  (clean)
$ php bin/standalone-smoke.php                      -> exit 0
```

`vendor/bin/phpstan analyse tests/Laravel/Support/ConfigKeyDeclarationGateTest.php`
reports 5 `preg_*` `disallowed.function` errors — but `phpstan.neon.dist` sets
`paths: [src]`, so `tests/` is never analysed by `composer verify` or by CI, and the
whole of `tests/` is already red under that invocation (the neighbouring
`ConfigPublishSurfaceTest.php` reports 4 errors without using `preg_*` at all). Twelve
existing test files use `preg_*`, including `tests/Laravel/Facades/FacadeAdvertisedMethodsTest.php`
in this same suite. This file is consistent with the repo's stated position that
`tests/Laravel/**` may use `preg_*`. No `src/` file changed, so there is no `src` package
to analyse.

## Known limits, stated rather than hidden

- **Literal paths only.** A read through a variable-cased key
  (`config($prefix.'.x')`) is out of scope. This gate resolves literal `teleframe.` paths,
  which is the shape the friction class takes.
- **Non-`teleframe.` namespaces.** `config('telegram.bot_token')` and friends at
  `VerifyMiniAppInitData.php:29-30` are deliberately host-owned probes and are out of
  scope by the `teleframe.` namespace rule.
- **The inverse direction is deliberately NOT asserted.** Instance 1 as it actually
  shipped was a *declaration* under a dead prefix
  (`teleframe.backup.schedule.package_schedule` in config, read by nothing). Asserting
  "every declared key must be read somewhere" would produce hundreds of false findings,
  because most config keys are reached through `config('teleframe.passport')` followed by
  `$cfg['enabled']` rather than through a literal read. It would cry wolf on its first
  run. Not added.
- **A hand-maintained sibling exists.** `tests/Config/ConfigKeyRegistry.php` (with
  `DeclaredKeyCoverageTest`) classifies declared keys as READ / DEAD /
  READ_BUT_IGNORED / READ_CONDITIONAL by hand. That is the *declaration-side* gate; this
  file is the *read-side* gate and derives its reads mechanically. They are
  complementary. If the two ever disagree, this gate's derivation is the one to believe,
  because nobody had to remember to update it.
- **Precondition coupling.** If a provider stops merging its config file, the precondition
  test fails loudly and precisely rather than the gate turning red on every key under it.
  That ordering is deliberate.