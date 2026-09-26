# Subagent report `ses_f3b8e3572ffe3Qnjqp8ixt1aIF`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b91722cffeNTQUBlGZOXE8Si`
- title: Ops/CI audit (@general subagent)
- started: 2026-09-21T14:49:46Z
- messages: 35
- tokens in/out/reasoning: 139334/28536/0

---

Wrote `/tmp/pubg-g5/ops.md`. Summary (no P0/P1):

- **P2** Composer `php:^7.4` vs PHP 8.3; CI only passes via undocumented `--ignore-platform-req=php` (ci.yml:49).
- **P2** `tests/Browser/` (Dusk) never runs — not in phpunit.xml, no CI Dusk step.
- **P2** `AdminControllerSnapshotTest.php.bak` disabled; `spatie/phpunit-snapshot-assertions` missing from composer/vendor; 1MB snapshot orphaned.
- **P2** Untracked, brittle `ControllerStandardsTest.php` (hard-coded 157 literal baseline) won't run in CI.
- **P2** `Kernel.php` has no `schedule()`; `AdsAiReview` command never scheduled.
- **P3** gd/imagick absent from CI `extensions` (defaults cover it); docs say `php artisan test` vs CI `vendor/bin/phpunit`; unused deps (braintree, ipe/smsir-php, vielhuber/stringhelper, phabel); stale `.phpunit.result.cache` (904 tests/424 errors) vs current green 744/0.

CI env, `--colors=never`, sqlite `:memory:`, and migrations match local. 4 skips are conditional/justified; no flakiness found. Local run: **744 tests, 5557 assertions, 4 skipped, exit 0**.
