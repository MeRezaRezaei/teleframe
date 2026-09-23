# FIX-FG — senior-inspection fixes, patch lane (W-07, W-13, W-14, W-15, W-37, W-38, W-39, W-40, W-41)

Agent: fg (fix lane). Deliverable: 9 git patches in
`inspection-snapshot/fixes-for-main/` (main tree read-only — patches are the
write vehicle). Findings source:
`docs/test-reports/2026-09-22-senior-inspection.md`.

## Deliverables

`inspection-snapshot/fixes-for-main/`:
- `README.md` — apply instructions (`git apply --3way` per-agents convening),
  patch manifest with before/after rationale, verification notes.
- `fixes-fg-W07-phpunit-control-suite.patch` — `phpunit.xml.dist`: dedicated
  `Control` suite (inline `<directory>tests/Control</directory>` lifted out of
  the `Teleframe` suite).
- `fixes-fg-W13-observer-throwable-catch.patch` —
  `src/Teleframe/AccountLifecycle/AccountLifecycleObserver.php`: reload-publish
  catch widened `RuntimeException` → `\Throwable`; unused import dropped.
- `fixes-fg-W14-scoped-boot-reset.patch` —
  `tests/Control/AccountLifecycleObserverTest.php`: `replayModelBoot()` clears
  only `TfAccount`'s boot slot (no process-wide `$booted` wipe; dispatcher
  re-armed on `TfAccount` only).
- `fixes-fg-W15-redact-redis-dsn.patch` — `bin/live-hot-reload-proof.php`:
  `redactDsn()` (parse_url-based; drops password; `<unparsable-dsn>` fallback)
  used at both printf sites (lines ~85, ~130).
- `fixes-fg-W37-verbatim-fullcopy-and-stub-name.patch` —
  `docs/verbatim.md`: 2026-09-22 entry count 2 → 3, header clarified to digest
  (full copy in `docs/verbatim/`); `tests/Schema/MySqlDialPortabilityTest.php`:
  `test_curated_dial_has_exactly_24_migrations` →
  `test_curated_dial_count_is_pinned`.
- `fixes-fg-W38-build-tgweb-robust-inject.patch` — `bin/build-tgweb.sh`:
  anchor-grep detects layout drift (loud `exit 1`, no silent no-op); values
  emitted as JSON-style double-quoted JS literals via `relay_js_quote()` (single
  quotes/control chars can no longer break emitted JS).
- `fixes-fg-W39-0003-lazy-server-keys.patch` — `tgweb-patches/0003-…patch`
  (RSA.ts hunk): `RelayAwareServerKeys` materializes the lazily-derived relay key
  before EVERY access (`get`/`has`/`forEach`/`entries`/`keys`/`values`/
  `[Symbol.iterator]`), not just `get`.
- `fixes-fg-W40-0003-collect-timing-guard.patch` — `tgweb-patches/0003-…patch`
  (connector.ts hunk): ORDERING REQUIREMENT docblock + runtime `console.warn`
  guard turns a silent bootstrap-script-order miss into a visible warning.
- `fixes-fg-W41-301-cache-headers.patch` —
  `src/Laravel/Http/Controllers/TelegramWebController.php`: 301 redirect now
  carries `Cache-Control: no-store, no-cache, must-revalidate` (301 is cached
  permanently); HTML-shell cache header normalized to same ordering.

## Verification evidence

- All nine patches `git apply --check` clean against the reconstructed WIP
  snapshot (scratch `/tmp/fixfg-fg`, commit `c1b6ead` = HEAD + tracked-diff +
  wip overlay).
- Sequential apply of all nine onto a fresh snapshot copy
  (`/tmp/fixfg-fg-verify`) is byte-identical to the fixed scratch
  (`diff -r --exclude=.git` clean).
- W-39/W-40 split out of the authoritative `git diff` by hunk; each verifies
  independently against the snapshot and co-applies.
- `php -l` clean on all 5 touched PHP files; `bash -n` clean on
  `bin/build-tgweb.sh`.
- `relay_js_quote()` exercised with embedded `'`, `"`, `\` values → valid JS
  string literals. `redactDsn()` exercised with `redis://:p@ss@host:1/w` →
  `redis://host:1/w`.
- Full engine gates (composer verify, PG) not runnable in this lane: main tree
  read-only; touched files are outside phpstan `src only` scope / not in a
  zero-regex zone.

## File set (contract)

`inspection-snapshot/fixes-for-main/` (README + 9 patches). No other files
written in the worktree. Scratch `/tmp/fixfg-fg`,
`/tmp/fixfg-fg-verify`, `/tmp/fixfg-split` are disposable.