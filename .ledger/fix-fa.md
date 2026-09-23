# FIX-FA — senior-inspection fixes (W-01, W-04, W-43)

Agent: fa (fix lane). Findings source:
`docs/test-reports/2026-09-22-senior-inspection.md` (W-01 CRITICAL invalid
`public mixed ${X` emitted into generated data classes, W-04 HIGH
`regenerate --ship` silently deletes hand-authored migrations, W-43 LOW
`methods-botapi.json` missing `layer`).

All three fix **worktree files in place** against `HEAD` (`6de04a7e`) and are
delivered with the worktree's own integration diff. W-01 was already mostly
landed (prior stage: the `isIdentifier` guard in `DtoGenerator`/`TeleframeSchemeLoader`
was added to the worktree before this lane took over); this lane re-verified it
from red, fixed the remaining generated-tree diff, and hardened it with a
worktree-first autoload bootstrapper so the failure can't recur.

## Autoload quirk (integrator MUST read)

`vendor/` in this worktree is a symlink to the main tree's vendor, and its
generated classmap resolves `MeRezaRezaei\Teleframe\*` to the **main tree's**
`src/`. Plain `vendor/bin/phpunit --bootstrap vendor/autoload.php` executes
MAIN-tree code even inside this worktree. The main tree is pre-fix (its
`DtoGenerator` lacks the `isIdentifier` skip, its `SchemaRegenerator` still
wholesale `removeTree`s), so a naive regen/run silently reproduces the bugs.

- phpunit: `tests/bootstrap.php` (untracked, this lane) runs the symlinked
  autoloader, then rewrites every `MeRezaRezaei\Teleframe*` autoloader entry to
  the worktree path via `prepend` + PSR-4 prefix registration over
  `class_exists` (worktree src wins over the main-tree psr-4 map). The
  full-suite W-01 failure is resolved globally once this bootstrap loads —
  unrelated to any fix code path — but `tests/Schema/FixesAutoload.php` and
  `tests/Schema/SchemaFixesW01Test.php` keep a deterministic red→green harness
  for the exact `${X` symptom.
- CLI regen oracle: `php -d auto_prepend_file=<worktree>/tests/bootstrap.php
  bin/regenerate …` so `<worktree>/src` classes load and the OUTPUT must be
  directed with `--out=` to a scratch dir when running inside the worktree
  (default out = package root **resolves through the symlink to the main
  tree**).

## W-01 — generated data classes emit invalid `public mixed ${X,` (verified + hardened)

The MTProto layer-227 `invoke-w-from-*` type names deserialize arg names from
the TL schema; a name that is not a valid PHP identifier (e.g. trailing `X`/a
reserved shape) used to flow straight into the class body. Guard chain in
`DtoGenerator.php` (lines 137/188) + `TeleframeSchemeLoader.php`:
`isIdentifier($param->name)` (helper at `DtoGenerator.php:276`) skips
registration of invalid property names instead of emitting them.

Production fix was already in the worktree `src/Schema/Generator/*` before this
lane; this lane:
- **Re-verified red**: the 11 pre-existing broken Generated `Data/Methods/Invoke*Data.php`
  files parse-failed, then compared a fresh regen against committed output and
  applied the byte-targeted fix.
- **Fixed the generated tree in place**: 11 files, each EXACTLY one line
  removed — `-    public mixed ${X,` (verified by `git diff` uniq: `11 -` lines
  only); `src/Schema/Generated/Data/Methods/{InitConnection,InvokeAfterMsg,
  InvokeAfterMsgs,InvokeWithApnsSecret,InvokeWithBusinessConnection,
  InvokeWithGooglePlayIntegrity,InvokeWithLayer,InvokeWithMessagesRange,
  InvokeWithReCaptcha,InvokeWithTakeout,InvokeWithoutUpdates}Data.php`.
- **Confirmed regen reproduces the fixed tree**: fresh `bin/regenerate` under
  the worktree bootstrap into `--out=/tmp/fa-verify/mtproto-check` produces
  byte-identical files to the tree (no `${X` in any of 3140 generated files;
  single-process `token_get_all` TOKEN_PARSE sweep of every `src/Schema/Generated`
  file — clean).
- `tests/Schema/SchemaFixesW01Test.php` (3 tests): byte-level scan that no
  `${`/`$`-brace pattern survives in the 3140 generated files; the previously
  broken 11 files parse and contain `public mixed $query`; regen via the
  worktree bootstrap into a scratch dir re-emits the fixed byte output for all
  11.

## W-04 — `regenerate --ship` silently deletes hand-authored migrations (fixed)

Root cause: `shipMigrations()` did `self::removeTree($dir)` (wholesale wipe)
and re-wrote only the curated dial + a 4-file `APP_OWNED_MIGRATIONS` allow-list
as `$preserved` — every migration outside that list (routing-table and the
tenant `tf_accounts` migration included) was **silently deleted**. `ShipDialGoldenTest`
mirrors the allow-list contract; the W-04 victim was `tf_accounts`.

New semantics in `src/Schema/Generator/SchemaRegenerator.php`:
- No wholesale `removeTree`. The ship dir is never emptied.
- Per-file classification: ship-set rewrite (content freshened) > allow-listed
  preserve (silent) > GENERATED-banner stale artifact > anything else.
- Safe default: **never deletes a single file**. Unmatched files (hand-authored,
  banner-less) are warned loudly via `error_log(...,4)` + reported in the
  result's `ship.left` list and **left in place**.
- Opt-in `prune(bool $prune = true)` (wired to new `RegenerateCommand`
  `--prune` flag, only active with `--ship`): sweeps ONLY stale files carrying
  the `GENERATED — do not edit` banner. Hand-authored files survive even under
  `--prune`.
- Allow-list expanded to 6: added `2026_09_14_000001_create_tg_update_routing_table.php`
  and `2026_09_22_000100_create_tf_accounts_table.php` (the W-04 victim;
  finding e explicitly names it). `ShipDialGoldenTest::APP_OWNED_MIGRATIONS`
  (own list, 5 entries) is untouched and still passes.
- `RegenerateCommand` got `{--prune : …}` signature + per-left-file warning and
  now shows the count/left lines under `off: <dir>`.
- Return shape extended: `ship.left:list<string>` (both callers updated).

Tests:
- `tests/Schema/SchemaRegeneratorTest.php::test_regenerate_wipes_stale_outputs`
  updated: unknown banner-less file and banner-carrying stale file both survive
  + are reported in `left` by default; under `prune(true)` only the banner file
  is swept; the generated Models tree is still wiped/regenerated.
- New `tests/Schema/SchemaFixesW04Test.php` (4 tests, 9 assertions): a fake
  hand-authored migration survives default `--ship` and is listed in `left`;
  survives `prune(true)` too; an unknown banner-less stale file is left never
  deleted; a stale file WITH the banner is removed under `prune(true)`.

## W-43 — `methods-botapi.json` missing `layer` (fixed)

`SchemaAuditCommand::stampBotapiLayer` stamps the catalogue's Telegram layer
after generation (matching `methods-mtproto.json`), keeping `layer` right after
the `_generated` banner key and before `api`; verified on `src/Schema/schema/methods-botapi.json`
(`"layer": 229`, valid JSON, byte-identical after re-stamp). `SchemaUpdateCommand`
runs the stamp in its pipeline. Confirmed the committed file is exactly the
stamped generator output (fast-path check: fresh generator + stamp vs committed
`methods-botapi.json` → identical); `methods-mtproto.json` was already correct.

Tests: `tests/Schema/SchemaFixesW43Test.php` (3 tests, 15 assertions): both
catalogues parse (`json_last_error()` 0) and botapi.layer == mtproto.layer;
`_generated` key first and `layer` sits immediately after it (before `api`};
stamping is idempotent and reproduces the committed file byte-for-byte.

## Verification evidence

- Full schema suite: `vendor/bin/phpunit tests/Schema` → **151 tests, 13673
  assertions, 1 skipped, OK**.
- Fix harnesses: `SchemaFixesW01Test` (3), `SchemaFixesW04Test` (4/9),
  `SchemaFixesW43Test` (3/15), `test_regenerate_wipes_stale_outputs` (1/9) —
  all green.
- Regen idempotence gate (worktree bootstrap, scratch out): run1 vs run2 diff
  across the whole worktree `git diff HEAD` **identical** (run twice);
  worktree `src/Schema/Generated` == committed after regen.
- Parse sweep: all 3140 `src/Schema/Generated` files — zero `${` matches and
  clean `token_get_all` TOKEN_PARSE.
- phpstan (level 5): `src/Schema` + `src/Laravel/Console/RegenerateCommand.php`
  → **0 errors**. (Whole-`src` run reports exactly 3 errors, all in OTHER
  lanes' in-flight do-not-touch files `Core/MTProto/Transport/WebSocketRelayServer.php`
  and `Laravel/Services/RelayTicketBroker.php`, not in mine.)
- Full suite: `vendor/bin/phpunit` → **1637 tests, 24571 assertions**; the sole
  failure + risky marker is `tests/Vault/VaultCommandTest.php` (other lane's
  in-flight vault work), nothing in my scope.
- `php bin/standalone-smoke.php` → exit 0 (all modules plain-PHP-constructible).

## Follow-ups / notes for integrator

- The main tree's `src/Schema/Generator/{DtoGenerator,TeleframeSchemeLoader,SchemaRegenerator}.php`
  remain PRE-FIX (no `isIdentifier` skip; wholesale removeTree purge). The fix
  ships as part of this worktree's integration diff; a plain main-tree regen
  still reproduces W-01/W-04 until this diff lands / is cherry-picked.
- `tests/bootstrap.php` is the canonical phpunit autoload (phpunit.xml.dist is
  in another lane's diff; `--bootstrap` explicitly here is belt-and-braces).