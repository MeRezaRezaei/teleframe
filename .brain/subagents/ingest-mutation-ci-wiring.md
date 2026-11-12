# Mutation gate — CI wiring and portability specification

Lane: `open_code/ingest-mutation-ci-wiring` (L1, EXECUTION). Owned artifact only:
`.brain/subagents/ingest-mutation-ci-wiring.md`. All paths are relative to the
repository root `/home/codeh/Documents/projects/teleframe-leak-repair` unless stated.
Pinned commit: `54cccb78` on branch `fix/public-history-instrument-and-repair`.

## 1. Measured facts (with citations)

### 1.1 Infection's JSON5 config carries NO environment-variable interpolation

- The config file is decoded by `Infection\Configuration\Schema\SchemaConfigurationFile::getDecodedContents()`
  at `vendor/infection/infection/src/Configuration/Schema/SchemaConfigurationFile.php:72-90`, which calls
  `json5_decode($contents)` at `:97` (`ColinODell\Json5`). There is no templating, no `${VAR}`
  substitution, no `getenv()` anywhere on the decode path. String values (paths) are used verbatim.
- Validation: `vendor/infection/infection/src/Configuration/Schema/SchemaValidator.php` validates the
  decoded object against `vendor/infection/infection/resources/schema.json`. No placeholder syntax is
  defined in the schema.
- Therefore a path written in a config is resolved by Infection's own rules, never by the shell/CI env.

### 1.2 Two different resolution roots exist, and the configs' docblock misattributes one

- `ConfigurationFactory::create()` computes `$configDir = dirname($schema->pathname)` at
  `vendor/infection/infection/src/Configuration/ConfigurationFactory.php:153`.
- `source.directories` (relative) → joined to the **config file's directory**, not to `phpUnit.configDir`:
  - `PositionalPathsClassifier::resolveAbsoluteSourceDirectories()` at
    `vendor/infection/infection/src/Configuration/PositionalPathsClassifier.php:99-108` uses
    `Path::join($configDir, $directory)` when not absolute.
  - `PhpUnitAdapterFactory::makeSourcePathsAbsolute()` at
    `vendor/infection/infection/src/TestFramework/PhpUnit/Adapter/PhpUnitAdapterFactory.php:185-194` calls
    `Path::makeAbsolute($sourceDirectory, $sourceDirectoryBasePath)`, and `$sourceDirectoryBasePath` is
    `dirname($configuration->configurationPathname)` passed at
    `vendor/infection/infection/src/TestFramework/Factory.php:170`.
  - Conclusion: the docblock claim in `infection.json5` ("Infection resolves RELATIVE `source` paths
    against `phpUnit.configDir`") is **falsified**. Relative `source` resolves against the config
    file's own directory. For the root config (`infection.json5` at repo root) that happens to be the
    repo root; for a per-scope config under `infection/` it is `infection/`, which is wrong.
- `phpUnit.configDir` (relative) → joined to the **config file's directory**:
  `PhpUnit::withAbsolutePaths()` at `vendor/infection/infection/src/Configuration/Entry/PhpUnit.php:50-67`
  uses `Path::join($basePath, $configDir)` where `$basePath` is the `$configDir` from
  `ConfigurationFactory::retrievePhpUnit()` at `:294` (= `dirname(pathname)`). So a per-scope config's
  `"configDir": "bus"` resolves to `infection/bus`.
- phpunit.xml relative paths (`bootstrap`, `<file>`, `<directory>`) → joined to **`phpUnit.configDir`**:
  `PathReplacer::replaceInNode()` at
  `vendor/infection/infection/src/TestFramework/PhpUnit/Config/Path/PathReplacer.php:60-66` prefixes a
  non-absolute path with `$this->phpUnitConfigDir`. `XmlConfigurationManipulator::replaceWithAbsolutePaths()`
  at `.../Config/XmlConfigurationManipulator.php:72-80` applies this to `/phpunit/@bootstrap`,
  `//file`, `//directory`, `testsuite/exclude`.

So there are THREE distinct roots: repo root (only for the root config's own directory), the config
file's directory, and `phpUnit.configDir`. Relative paths are only safe when the config file sits at
the repo root; per-scope configs cannot use repo-root-relative paths without `../` traversal.

### 1.3 Absolute-path inventory (tracked files only, excluding `.git`, `.vendor`, `vendor`, `node_modules`)

Search literal: `/home/codeh/Documents/projects/teleframe`. Every tracked file under `infection/` that
matches is listed; the only non-infection tracked matches are `bin/build-verbatim-teleframe.py`
(unrelated, a build script) and `.brain/*` evidence (archives, out of scope).

Infection JSON5 configs (9):
- `infection.json5`
- `infection/bus.json5`
- `infection/bus.notimeouts.json5`
- `infection/ingest.json5`
- `infection/methods.json5`
- `infection/schema.json5`
- `infection/schema-core.json5`
- `infection/schema-ingest.json5`
- `infection/schema-mirror.json5`

Infection per-scope phpunit.xml (20):
- `infection/bus/phpunit.xml`
- `infection/entity/phpunit.xml`
- `infection/ingest/phpunit.xml`
- `infection/ingest-slice01/phpunit.xml` … `infection/ingest-slice11/phpunit.xml` (11 files)
- `infection/methods/phpunit.xml`
- `infection/schema/phpunit.xml`
- `infection/schema-core/phpunit.xml`
- `infection/schema-ingest/phpunit.xml`
- `infection/schema-mirror/phpunit.xml`
- `infection/warm/phpunit.xml`

Total: 29 committed files hardcode the absolute root. `infection/warm/phpunit.xml` has no matching
JSON5 (warm has no config of its own); it is a phpunit-only scope.

### 1.4 Vendor is a tracked symlink; autoloader is split between relative and absolute

- `vendor` is a symlink (`lrwxrwxrwx`, mode 120000) to `.vendor`:
  `ls -ld vendor` → `vendor -> .vendor` (measured).
- `vendor/composer/autoload_psr4.php:5-6`: `$vendorDir = dirname(__DIR__); $baseDir = dirname($vendorDir);`
  (relative to the file's own location).
- `vendor/composer/autoload_static.php` uses `__DIR__ . '/..'` (relative to vendor dir location)
  for all prefix dirs. So the effective static loader resolves relative to where `vendor/` actually
  lives; the PSR-4 file pins `$baseDir` to `dirname(vendor)` which is the repo root only when
  `vendor` is not relocated. On a CI checkout the symlink may be absent, so a CI install must
  produce a real `vendor/` (composer install does), not rely on the symlink.

### 1.5 CI landscape

- `.gitlab-ci.yml` has ONE job: `publish-public` (line 215), stage `publish`. Its `rules:` publish
  only on default-branch pushes. GitLab's only role is producing the sanitised public tree and
  pushing it; there is no mutation (or any other) job there.
- `.github/workflows/` holds 8 files: `db-tracks.yml`, `fidelity-audit.yml`, `host-install.yml`,
  `opencode-agents.yml`, `pr-review-agent.yml`, `regen-gates.yml`, `security.yml`, `verify-php.yml`.
  The full suite runs on GitHub after the mirror.
- `bin/public-manifest.txt` does NOT list `infection/` or `infection-baseline.json`. `src/**`,
  `tests/**`, `bin/**`, `ci/**` are listed. So for a mutation job to run on the public GitHub tree,
  `infection/**` (and `infection-baseline.json`, `infection/bus-baseline.json`) must be added to the
  manifest — otherwise the exported public tree lacks the configs and the gate cannot run.

### 1.6 Baseline mechanism — already multi-scope in the assert; bus-only in the richer report

- `bin/infection-result-assert.php:120-135`: reads `$baselinePath = __DIR__.'/../infection-baseline.json'`;
  requires `$argv[2]` scope (or env `TELEFRAME_INFECTION_SCOPE`) at `:124`; decodes JSON and requires
  `$baselines['scopes'][$scope]` with `killed` and `total` at `:168-185`. This is multi-scope.
- `infection-baseline.json` (root) has a `scopes` object with keys: entity, bus, ingest, schema,
  schema-ingest, schema-mirror, schema-core — multi-scope already. But ingest/schema/schema-mirror/
  schema-core have `total: 0, killed: 0` placeholders.
- `infection/bus-baseline.json` is a separate, richer, Bus-only baseline (metrics, mutators,
  targets, nextSteps). It is not read by the assert. So the *escape-report* baseline is Bus-only.
- `bin/infection-preflight.php:232-250`: per-scope config/phpunit existence check; supports `all`
  (checks entity, bus, schema, ingest). Note: scopes like schema-ingest, schema-mirror, schema-core,
  methods, warm are NOT covered by `all` and have no `infection/<scope>.json5`? Actually they do have
  json5 except warm. Preflight's `all` list is only 4 scopes.

### 1.7 mutation-escaped-by-file.py

- `bin/mutation-escaped-by-file.py` reads an Infection TEXT log and writes one markdown work tree
  per source file, each listing escaped mutants (line, mutator name, diff). It contributes the
  per-file escape report that a kill-test lane is dispatched from. It does not assert anything; it is
  the input to targeted test writing.

## 2. Portability

### (a) No interpolation (measured). See 1.1.

### (b) Inventory. See 1.3 — 29 files (9 JSON5 + 20 phpunit.xml).

### (c) Shape comparison and choice

Shape 1 — tracked generator materialises per-scope configs with absolute paths at run time from one
tracked source of truth; generated files gitignored.
- Pro: preserves the current certainty (absolute paths, no silent empty scope); templates (with a
  `{{REPO_ROOT}}` placeholder) are tracked and diff-reviewable; generator is a single file.
- Con: generated files are not in the diff, so a reviewer must run the generator to see them; CI must
  run the generator before the gate; a stale generated file is invisible until a run fails.

Shape 2 — tracked configs use relative paths.
- Falsified premise: relative `source` does not resolve against `phpUnit.configDir` (it resolves
  against the config file's directory, per 1.2), and phpunit.xml relative paths resolve against
  `phpUnit.configDir`, not the repo root. So per-scope configs cannot be "relative to repo root"
  without `../` traversal, and a misplaced `../` is a silently empty scope (worse than red).
- Pro: fully tracked and diff-reviewable.
- Con: two different resolution roots make it fragile; the existing docblock already got this wrong
  once; a silently empty scope reports a green number on no mutants.

Recommendation: Shape 1. The master goal is "Fix mutation testing hollow runs" — a gate that can
silently measure nothing is worse than one that cannot be diff-reviewed. Shape 2's premise is
falsified by the vendored source (1.2), so its risk is realised, not theoretical.

### (d) Risks

- Shape 1 risk: generated gitignored file cannot be reviewed in a diff; mitigated by tracking the
  template and a committed "expected" sample, and by the preflight checking config existence.
- Shape 2 risk: relative path resolved against the wrong root → silently empty scope (no mutants
  measured, MSI undefined/0, gate meaningless). This is the failure mode the absolute paths were
  introduced to prevent (see `infection.json5` docblock).

## 3. File-by-file change list (Shape 1)

New files:
- `bin/generate-infection-configs.php` (or `.sh`) — reads templates, substitutes `{{REPO_ROOT}}`
  with the absolute repo root (from `getcwd()` / `dirname(__DIR__)`), writes to the same paths
  `run-mutation-gate.sh` expects (`infection.json5`, `infection/<scope>.json5`,
  `infection/<scope>/phpunit.xml`). Idempotent.
- Templates: `infection.json5.tpl`, `infection/<scope>.json5.tpl`, `infection/<scope>/phpunit.xml.tpl`
  (tracked source of truth), OR rename existing committed configs to `*.tpl` and add a generator.
- `.gitignore`: add `infection.json5`, `infection/*.json5`, `infection/*/phpunit.xml` (the generated
  outputs) — currently these are tracked, so this requires `git rm --cached` (parent's job).

Changed files:
- `bin/run-mutation-gate.sh` — call the generator first (or require generated files exist);
  `CONFIG`/`SUMMARY` paths unchanged.
- `bin/infection-preflight.php` — `all` scope list should include every scope that has a config
  (add schema-ingest, schema-mirror, schema-core, methods) OR keep `all` = the 4 primary scopes;
  document which.
- `bin/public-manifest.txt` — add `infection/**`, `infection-baseline.json`, `infection/bus-baseline.json`
  so the configs ship to the public tree (required for the GitHub job to run the gate).
- `.github/workflows/mutation-gate.yml` (new) — see section 4.
- `.gitlab-ci.yml` — no new job; only ensure publish-public succeeds (it already does). Optionally
  add a comment. The mutation gate cannot run here because GitLab only publishes.

## 4. Paste-ready YAML (new file `.github/workflows/mutation-gate.yml`)

```yaml
name: mutation-gate

on:
  push:
    branches: [main]
  pull_request:

concurrency:
  group: teleframe-mutation-gate
  cancel-in-progress: false

jobs:
  mutation-gate:
    name: mutation-gate (${{ matrix.scope }})
    runs-on: ubuntu-latest
    timeout-minutes: 120
    strategy:
      fail-fast: false
      matrix:
        scope: [entity, bus, schema, ingest, schema-ingest, schema-mirror, schema-core, methods]
    env:
      COMPOSER_PROCESS_TIMEOUT: "3600"
      COMPOSER_ALLOW_SUPERUSER: "1"
      COMPOSER_CACHE_DIR: /root/.composer/cache
      TELEFRAME_MYSQL_SKIP: "1"
    container:
      image: php:8.4-cli
    steps:
      - name: Composer binary cache
        uses: actions/cache@v4
        with:
          path: /usr/local/bin/composer
          key: teleframe-composer-bin-${{ runner.os }}-phar-v1
          restore-keys: |
            teleframe-composer-bin-${{ runner.os }}-phar-

      - name: Apt build deps + PHP extensions + composer
        run: |
          set -euo pipefail
          apt-get update -qq || echo "apt-get update FAILED"
          apt-get install -y -qq --no-install-recommends git curl unzip libgmp-dev libzip-dev libpq-dev libicu-dev >/dev/null
          apt-get clean && rm -rf /var/lib/apt/lists/*
          docker-php-ext-install bcmath gmp zip pdo_pgsql sockets intl >/dev/null
          printf "memory_limit=1G\n" > /usr/local/etc/php/conf.d/ci-memory.ini

      - name: Composer cache
        uses: actions/cache@v4
        with:
          path: ~/.composer/cache
          key: teleframe-composer-${{ runner.os }}-${{ hashFiles('composer.lock') }}
          restore-keys: |
            teleframe-composer-${{ runner.os }}-

      - name: Checkout (FULL history)
        uses: actions/checkout@v4
        with:
          fetch-depth: 0

      - name: Trust the checkout
        run: git config --global --add safe.directory "$GITHUB_WORKSPACE"

      - name: composer install
        run: composer install --no-interaction --prefer-dist

      - name: Generate infection configs (portability)
        run: php bin/generate-infection-configs.php

      - name: Run mutation gate for scope
        run: |
          set -euo pipefail
          sh bin/run-mutation-gate.sh "${{ matrix.scope }}" 80
        timeout-minutes: 90

      - name: Upload mutation artefacts
        if: always()
        uses: actions/upload-artifact@v4
        with:
          name: mutation-${{ matrix.scope }}
          path: |
            infection/*-infection.log
            infection/*-infection-summary.json
            infection/*-infection.json
          retention-days: 7
          if-no-files-found: warn
```

Pass/fail criterion (per master goal): a scope passes iff skipped share < 5% (asserted by
`infection-result-assert.php` with default `TELEFRAME_INFECTION_MAX_SKIPPED_SHARE=0.05`) AND covered
MSI >= 80% (`--min-covered-msi=80` passed via `run-mutation-gate.sh $scope 80`). Entity's 92% is
preserved because 80 is a floor, not a target, and the ratchet (`--min-covered-msi`) only fails
below 80; a regression below 92 would still be visible in the artefact but the gate floor is 80.
Wait — the goal says "The Entity scope's measured 92% MSI must not be lowered." So for entity, pass
`--min-covered-msi=92` (or 90) rather than 80, to lock the 92%. Specify: per-scope floors:
entity=92, others=80. The matrix above passes `80` for all; change the entity leg to `92` or use a
per-scope map. I recommend a second matrix dimension or a case statement in the script. Actually
`run-mutation-gate.sh` takes MIN_MSI as second arg, so the YAML can do:

```yaml
matrix:
  include:
    - { scope: entity, min_msi: 92 }
    - { scope: bus, min_msi: 80 }
    ...
```

Every scope run uses `--with-timeouts` (already in `run-mutation-gate.sh`: `--with-timeouts`).

## 5. Baseline change

The kill-count floor (`infection-result-assert.php`) is already multi-scope (1.6). Required changes:
- `infection-baseline.json`: replace placeholder scopes (ingest, schema, schema-mirror, schema-core)
  with real measured `total`/`killed` after first green runs; add scopes for any new scope run
  (e.g. methods) if missing.
- `infection/bus-baseline.json` is Bus-only. Extend the richer escape-report baseline to every scope
  by creating `infection/<scope>-baseline.json` (entity, ingest, schema, schema-ingest, schema-mirror,
  schema-core, methods) following the bus file's schema (generated, scope, metrics{total,killed,
  escaped,timedOut,skipped,ignored,coveredMsi,skipRate,measuredScope}, mutators{highEscape, ...},
  targets{coveredMsi,skipRate,measuredScope}, nextSteps). Alternatively extend the root
  `infection-baseline.json` with a `metrics`/`mutators` block per scope. Recommend separate
  per-scope files to match bus-baseline.json and avoid one giant file.
- `bin/mutation-escaped-by-file.py` contributes per-file escape reports from the text log; use it
  to populate `mutators.highEscape` and `nextSteps` per scope.

## 6. Ordered work list

Serial:
1. (parent) Add `infection/**`, `infection-baseline.json`, `infection/bus-baseline.json` to
   `bin/public-manifest.txt` — required for the public tree to carry the gate. Prove:
   `php bin/check-public-surface.php --list | grep infection`.
2. (parent) Create `bin/generate-infection-configs.php` + convert committed configs to templates
   (`git rm --cached` the generated outputs, update `.gitignore`). Prove: run generator twice into
   two temp dirs, `diff -r` identical, and a run from a different cwd resolves paths correctly.
3. (parent) Update `bin/run-mutation-gate.sh` to invoke the generator; verify `sh bin/run-mutation-gate.sh
   entity 92` passes on this tree.
4. (parent) Create `.github/workflows/mutation-gate.yml` (section 4). Prove: workflow lints
   (`actionlint` if available) and a dry run on a fork.

Parallel (after 1-4):
5. Create per-scope baselines for all scopes (run gate, copy numbers). One lane per scope.
6. Populate `infection/<scope>-baseline.json` escape reports using `mutation-escaped-by-file.py`.

Serial last:
7. Update `bin/infection-preflight.php` `all` scope list if expanding beyond 4 scopes.
8. Update AGENTS.md/docs if any public surface changed.

## 7. What I did NOT determine

- Whether the CI runner can finish a full mutation run within 120 minutes for all 8 scopes in
  parallel (matrix) — not measured; the timeout is a sizing guess from local runs (~entity 92% in
  minutes, schema larger). The parent should measure one scope on a hosted runner.
- The exact generator implementation language (PHP vs shell) — I specified the contract (input
  templates, placeholder, output paths, idempotency) but not the code; the implementing lane chooses.
- Whether `infection/warm` should be a mutation scope at all (it has a phpunit.xml but no JSON5) —
  not determined; out of scope for this lane.
- Whether per-scope baselines should live as separate files or extend the root file — I recommended
  separate files to match bus-baseline.json, but the final call is the parent's.
- The `schema` vs `schema-core`/`schema-ingest`/`schema-mirror` split and which are "scopes" for CI —
  the matrix includes all four; if some are redundant, the parent trims.
- I did not run the mutation gate (forbidden by the read-only fence and time budget); all numbers
  cited are from committed baselines and docblocks, not fresh runs.
