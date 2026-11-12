FIX lane. Repo: /home/me/Documents/projects/teleframe.

Your EXCLUSIVE file: `.github/workflows/verify-php.yml`. Touch NOTHING else — two sibling lanes own other files.

CI failure, verbatim:
```
1) MeRezaRezaei\Teleframe\Tests\Bus\LaravelRedisAdapterStreamVerbsTest::test_xadd_maxlen_argv_binds_to_the_typed_phpredis_xadd_signature
ext-redis is required to assert the phpredis wire signature
Failed asserting that false is true.
tests/Bus/LaravelRedisAdapterStreamVerbsTest.php:159
```

ROOT CAUSE, confirm it first: `.github/workflows/verify-php.yml` runs
`docker-php-ext-install bcmath gmp zip pdo_pgsql sockets intl` (lines 202, 455, 637) — **no `redis`**. So the CI image has no `ext-redis` and the test's precondition assertion fails. Three install sites, so all three jobs are affected.

DECIDE AND JUSTIFY, then implement:
- **(a) install `ext-redis` in CI** so the test can actually assert the phpredis wire signature it was written for. `ext-redis` is a PECL extension: `pecl install redis && docker-php-ext-enable redis`. Note it needs no extra apt build deps beyond the ones already installed.
- **(b) make the test skip with a NAMED reason when the extension is absent.**
- **(c) some third option.**

**Recommendation: (a).** The test's whole purpose is to bind the adapter's argv to the typed phpredis `xadd` signature — a wire-shape assertion that no SQLite or in-process fake can make. Skipping it removes exactly the coverage it was built for, and in this repository a skipped gate is indistinguishable from a green one in the CI rollup, which is the failure mode the whole project exists to prevent. If you choose (b) or (c) instead, say so explicitly and explain what coverage is lost — but do NOT `markTestSkipped` without saying it.

REQUIREMENTS:
1. Add `ext-redis` to ALL THREE install sites, following the file's existing conventions for installing and proving a PECL extension. Read the surrounding blocks first — the file already has a `pdo_mysql + driver proof` pattern in another workflow; check `.github/workflows/db-tracks.yml` (around lines 580-600 and 707) for the house pattern for `pecl install` + `php -r 'print_r(PDO::getAvailableDrivers())'`-style proof, and match it. **A silently-absent extension is worse than a failing one**, so PROVE the extension loaded after installing — the file's own comment at line 163 says these packages are NOT optional and a degraded runner "verified nothing".
2. Keep the change minimal and consistent with the file's style. Do not restructure the jobs.
3. If `pecl install redis` needs `make`/`autoconf`/`gcc`, add only what is genuinely required, and note it.

VERIFY, quoting real output — you CANNOT run GitHub Actions locally, so verify what you can:
- `timeout -k 5 30 python3 -c "import yaml;d=yaml.safe_load(open('.github/workflows/verify-php.yml'));print('YAML OK, jobs:',[k for k in d['jobs']])"` — must parse and list all jobs.
- Confirm all three install sites now include redis: `grep -n "docker-php-ext-install\|pecl install" .github/workflows/verify-php.yml`
- Prove the local machine's ext-redis presence so the test's own precondition is understood: `php -r 'var_dump(extension_loaded("redis"));'` and `php -m | grep -i redis`
- Run the affected test locally if the extension exists: `timeout -k 5 300 vendor/bin/phpunit --colors=never --no-coverage tests/Bus/LaravelRedisAdapterStreamVerbsTest.php`
- `git status --short` — must show ONLY `.github/workflows/verify-php.yml`.

HARD RULES: Every command needs `timeout -k 5 <secs>`. Do NOT modify `tests/Bus/**`, `src/**`, `bin/`, `.gitlab-ci.yml`, or `composer.json`. Do NOT commit and do NOT push.

Return: your chosen option and why (1 line), the three line numbers you changed, whether the local run was possible, and per-command exit code + last 3 lines.
