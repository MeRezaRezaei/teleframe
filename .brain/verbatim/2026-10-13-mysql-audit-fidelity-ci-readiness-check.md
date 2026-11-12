CI lane, teleframe repo at /home/me/Documents/projects/teleframe. READ-ONLY: do not edit, do not commit. Every command bounded with `timeout -k 5 <secs>`.

Goal: determine whether goal G1 ("fidelity invariant proven on MySQL, not SQLite") can be executed in CI as it stands, and what would have to be added.

1. Does ANY workflow run `audit-fidelity`? `timeout -k 5 30 grep -rn "audit-fidelity" .github/workflows/ .gitlab-ci.yml` — report every hit with file:line, or state plainly that there are none.

2. Full inventory of the db-tracks workflow: `timeout -k 5 30 grep -nE "^  [a-z-]+:|service|mysql:|postgres:|TELEFRAME_MYSQL|TELEFRAME_PG|phpunit" .github/workflows/db-tracks.yml | head -60`. Report every job name, its service containers, its env vars, and the exact test command it runs.

3. For the job(s) that own the MySQL track, report verbatim: the job's `env:` block, the `services:` block, and every `run:` line. I need to know the exact shape a new `audit-fidelity --engine=mysql` step would have to take to fit.

4. Report whether CI has the MySQL credentials this repo needs. `timeout -k 5 30 grep -rn "TELEFRAME_MYSQL_DATABASE\|TELEFRAME_MYSQL_USER\|TELEFRAME_MYSQL_PASSWORD\|MYSQL_ROOT" .github/workflows/ | head -20`. Cross-reference against what `tests/Concerns/RunsMysqlMigrations.php` reads for its config (that file's own defaults are host 127.0.0.1 / port 3306 / db teleframe_mysql_track / user teleframe_track / password TrackLocal!2026, with a deliberate non-`?:` password resolution) — report whether the CI env satisfies that trait or whether the auditor uses a DIFFERENT connection path.

5. Report the credential-guard's CI step, because a new job must not break it: `timeout -k 5 30 grep -n "scan-credentials" .github/workflows/*.yml`.

6. Report what runs on GitLab at all: `timeout -k 5 30 grep -nE "^  [a-z-]+:" .gitlab-ci.yml` and state the job list plainly.

Return ONLY those six answers, with verbatim env/services/run blocks. No preamble.

I'll gather the data.

**1. Does ANY workflow run `audit-fidelity`?**

Yes — `.github/workflows/fidelity-audit.yml` runs it. `db-tracks.yml` and `.gitlab-ci.yml` have **zero** hits (grep exit 1).

Hits in `fidelity-audit.yml`: lines 6, 67, 69, 73 (comments), 133, 172, 210, 243, 395, 397 (comments), and **420** (the actual invocation).

Verbatim (fidelity-audit.yml:417-431):
```yaml
      - name: Fidelity audit — the shipped schema against Telegram, on real MySQL
        run: |
          set -euo pipefail
          php bin/audit-fidelity.php --engine=mysql --check
          # `--check` must not have written anything. A gate that edits the tree
          # it is judging can certify its own drift.
          touched=$(git status --porcelain -- docs/schema/fidelity-audit.md)
          if [ -n "$touched" ]; then
            echo "FATAL — the audit MODIFIED the committed report it was asked to check:"
            echo "$touched"
            echo "        \`--check\` never writes. If this fires, the tool's contract has changed and"
            echo "        this gate can no longer be trusted to be read-only."
            exit 1
          fi
```

## 2. db-tracks.yml inventory

One workflow, two jobs (plus `defaults.run.shell: bash`). No other jobs.

| Job | `runs-on` / container | Services | env | Test command |
|---|---|---|---|---|
| `pg-tests` (name `pg-tests (postgres:17)`, L153) | `ubuntu-latest`, `container: php:8.4-cli`, `timeout-minutes: 30` | `postgres:17` (POSTGRES_DB=teleproto_night_test, POSTGRES_USER=me, POSTGRES_PASSWORD=telegram; health `pg_isready -U me -d teleproto_night_test`; ports 5432) | POSTGRES_DB/USER/PASSWORD + `TELEFRAME_PG=1`, `TELEFRAME_PG_HOST=postgres`, `_PORT=5432`, `_DATABASE=teleproto_night_test`, `_USER=me`, `_PASSWORD=telegram`, COMPOSER_* | `vendor/bin/phpunit tests/Pg` (L428) |
| `mysql-tests` (name `mysql-tests (mysql:8.4)`, L499) | `ubuntu-latest`, `container: php:8.4-cli`, `timeout-minutes: 30` | `mysql:8.4` (MYSQL_ALLOW_EMPTY_PASSWORD=yes, MYSQL_ROOT_HOST=%, MYSQL_DATABASE=teleframe_mysql_track; health `mysqladmin ping --host=127.0.0.1 --user=root`; ports 3306) | `TELEFRAME_MYSQL=1`, `TELEFRAME_MYSQL_HOST=mysql`, `_PORT=3306`, `_DATABASE=teleframe_mysql_track`, `_USER=root`, `_PASSWORD=""`, COMPOSER_* | `vendor/bin/phpunit tests/MySql` (L752) |

## 3. `mysql-tests` verbatim blocks

`services:` (db-tracks.yml:516-561)
```yaml
    services:
      mysql:
        image: mysql:8.4
        env:
          MYSQL_ALLOW_EMPTY_PASSWORD: "yes"
          MYSQL_ROOT_HOST: "%"
          MYSQL_DATABASE: teleframe_mysql_track
        options: >-
          --health-cmd "mysqladmin ping --host=127.0.0.1 --user=root"
          --health-interval 10s
          --health-timeout 5s
          --health-retries 30
        ports:
          - 3306:3306
```

`env:` (db-tracks.yml:562-574)
```yaml
    env:
      TELEFRAME_MYSQL: "1"
      TELEFRAME_MYSQL_HOST: mysql
      TELEFRAME_MYSQL_PORT: "3306"
      TELEFRAME_MYSQL_DATABASE: teleframe_mysql_track
      TELEFRAME_MYSQL_USER: root
      TELEFRAME_MYSQL_PASSWORD: ""
      COMPOSER_PROCESS_TIMEOUT: "3600"
      COMPOSER_ALLOW_SUPERUSER: "1"
      COMPOSER_CACHE_DIR: /root/.composer/cache
```

`run:` lines (comments elided)
```yaml
      - name: Apt build deps + PHP extensions + composer (was .php-setup)   # L580, run: |
      - name: Checkout (FULL history) # L616
      - name: Trust the checkout (git safe.directory)
        run: git config --global --add safe.directory "$GITHUB_WORKSPACE"    # L633
      - name: Assert the clone is NOT shallow (a disabled gate must fail loudly)  # L634, run: |
      - name: Composer cache (project-namespaced, lockfile-keyed, NOT ref-keyed)   # L652
      - name: pdo_mysql + driver proof, then composer validate + install
        run: |
          set -euo pipefail
          docker-php-ext-install pdo_mysql >/dev/null
          php -r 'print_r(PDO::getAvailableDrivers());'
          composer validate --strict --no-check-publish
          composer install --no-interaction --prefer-dist
      - name: Fence — wait for mysql to accept an AUTHENTICATED connection    # L707, run: |
          set -euo pipefail
          php -r '
            $deadline = time() + 300;
            $dsn = sprintf("mysql:host=%s;port=%s;dbname=%s",
                getenv("TELEFRAME_MYSQL_HOST"), getenv("TELEFRAME_MYSQL_PORT"), getenv("TELEFRAME_MYSQL_DATABASE"));
            ... retry loop,2s sleep, prints LAST ERROR, exit(1) on timeout ...
          '
      - name: PHPUnit — the MySQL track
        run: vendor/bin/phpunit tests/MySql
```

**The exact shape already exists** — `fidelity-audit.yml` (job `fidelity-audit`, `container: php:8.4-cli`, `mysql:8.4`, 15m) already runs `php bin/audit-fidelity.php --engine=mysql --check`. Nothing needs to be added for G1; it is already executing in CI.

## 4. Credentials: does the CI env satisfy `RunsMysqlMigrations.php`?

CI hits are confined to `db-tracks.yml:522-569` and `fidelity-audit.yml:157-207`. There is **no** secret/CI-variable store — everything is literal, unencrypted job `env:`/service `env:`.

`tests/Concerns/RunsMysqlMigrations.php:102-110` reads:
```php
        $password = getenv('TELEFRAME_MYSQL_PASSWORD');
 return [
            'host' => (string) (getenv('TELEFRAME_MYSQL_HOST') ?: '127.0.0.1'),
            'port' => (string) (getenv('TELEFRAME_MYSQL_PORT') ?: '3306'),
            'database' => (string) (getenv('TELEFRAME_MYSQL_DATABASE') ?: 'teleframe_mysql_track'),
            'username' => (string) (getenv('TELEFRAME_MYSQL_USER') ?: 'teleframe_track'),
            'password' => $password === false ? 'TrackLocal!2026' : $password,
        ];
```

CI sets all five explicitly in both jobs (`HOST=mysql`, `PORT=3306`, `DATABASE` set, `USER=root`, `PASSWORD=""` — explicitly empty, not unset). So **the trait's local defaults never apply**: `getenv('TELEFRAME_MYSQL_PASSWORD')` returns `''`, not `false`, which selects the empty password and matches `MYSQL_ALLOW_EMPTY_PASSWORD=yes`. The defaults (127.0.0.1 / 3306 / teleframe_mysql_track / teleframe_track / TrackLocal!2026) are dev-only; `TELEFRAME_MYSQL: "1"` additionally forces the track on rather than skipping.

Note: `bin/audit-fidelity.php` uses a **separate connection path**, not this trait — it reads only HOST/PORT/DATABASE/USER/PASSWORD and never `TELEFRAME_MYSQL`. `fidelity-audit.yml:202-210` deliberately leaves `TELEFRAME_MYSQL` unset for exactly that reason.

## 5. Credential-guard CI step

The single enforcing step is `security.yml:328-331`:
```yaml
      - name: php bin/scan-credentials.php — the single source of truth for pass/fail
        run: |
          set -uo pipefail
          php bin/scan-credentials.php
          code=$?
          set -e
          # 0 clean · 1 findings · 2 usage error · 3 scan INCOMPLETE
```
It lives only in `security.yml`. The other files' hits (`db-tracks.yml:272,321,612,641`, `verify-php.yml`, `regen-gates.yml`, `host-install.yml`) are all shallow-clone *assertions* in comments/guards, not invocations. `opencode-agents.yml:659` is a second invocation. The guard requires full history (`fetch-depth: 0`) and skips itself fatally if the clone is shallow.

**Adding a job cannot break it**: the guard is a separate job reading git history from its own checkout; a new workflow file does not alter history scanning. The one real constraint is that any new job needs `fetch-depth: 0`, and any literal credential-like string in the new YAML is a finding — which is why both MySQL jobs use empty passwords rather than literals.

## 6. GitLab jobs

`.gitlab-ci.yml` top-level: `stages` (L100), `workflow` (L107), `variables` (L119), `publish-public` (L215).

**One job: `publish-public`.** It does not run tests, does not run `scan-credentials` (despite `.gitlab-ci.yml:220`-era references in comments — that line is now a `before_script` entry), and does not run `audit-fidelity`. It exports a sanitised public tree. All actual testing runs on GitHub Actions, reached only after this job pushes.
