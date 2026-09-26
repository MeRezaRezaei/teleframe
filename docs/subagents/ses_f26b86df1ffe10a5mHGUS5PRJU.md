# Subagent report `ses_f26b86df1ffe10a5mHGUS5PRJU`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f31c28bd1ffeZf5zKiOzZv0qtc`
- title: Extractor 3: find next goal (@general subagent)
- started: 2026-09-25T15:55:41Z
- messages: 19
- tokens in/out/reasoning: 36189/5564/4330

---

## VERDICT

```
candidate_title: G55 — THE BUILD IS NOT SELF-CONTAINED: wire the cTrader protobuf
                 build step into deploy+CI (bin/generate_protobuf.sh is dead code),
                 and make CI able to go green + gate the deploy
priority_rank:  1
```

### verified_reality

| Claim | Command | Result |
|---|---|---|
| The generation script EXISTS and IS tracked | `git ls-files \| grep -i proto` | `bin/generate_protobuf.sh` tracked, 87 lines, executable; `OUTPUT_DIR="app/Services/CTrader/Proto"` (:11), `protoc --php_out` (:61) |
| Generated output is absent from disk | `ls app/Services/CTrader/Proto/` | `No such file or directory` |
| Absent from the tracked tree | `git ls-files \| grep -c "app/Services/CTrader/Proto/"` | `0` |
| Absent from a **fresh clone** | `git archive HEAD \| tar -t \| grep -c "app/Services/CTrader/Proto/"` | **`0`** — a fresh clone can never contain it |
| Gitignored **twice** | `git check-ignore -v`; `sed -n '33p;51p' .gitignore` | `.gitignore:33` and `.gitignore:51` → `/app/Services/CTrader/Proto/` (identical lines) |
| **NOTHING runs it** | `grep -rn -i "protoc\|protobuf\|Proto" deploy/ .github/` | **empty** — zero hits in all 3 files |
| `avestar-deploy.sh` has no build step for it | 12 `log` steps (:25…:92) | composer install / npm / migrate / seed / optimize / fpm reload / worker / rr+unit. No protoc. No `protobuf-compiler` check. |
| CI has no protoc step and cannot install it | `.github/workflows/ci.yml:36` | `extensions: redis, pdo_sqlite, mbstring, intl` — no protoc; no `bin/generate_protobuf.sh` call; the generated classes are simply never needed *by CI* |
| The 2 suite errors ARE this defect | `php8.5 vendor/bin/phpunit --no-coverage --filter CTraderAuthServiceTest` | `Error: Class "App\Services\CTrader\Proto\ProtoOAApplicationAuthRes" not found` (`tests/Unit/Services/CTrader/CTraderAuthServiceTest.php:33`) |
| **CI can therefore never be green** | full suite → `Tests: 202, Errors: 2` / `PHPUNIT_EXIT=2`; `ci.yml:62` | exit 2 on every push, no tolerance flag → `ROADMAP` M3 gate "CI green" is unreachable by construction |
| **Deploy is ungated by CI** | `grep -n "needs\|workflow_run\|environment\|if:" deploy.yml` | **no matches** — every push to master deploys to `/var/www/myavestar.ir` regardless of a red build |
| Deploy payload ships private brain state | `deploy.yml:33-39`; `git archive HEAD \| grep -c "^\.brain/"` | excludes `.git vendor node_modules .env .opencode` — **`.brain` NOT excluded**; 30 tracked brain files land in the web root, against `BRAIN_PRIVACY_PROTOCOL` ("`.brain` = private IP") |
| The box runs on residual state, not a build | `find /var/www/myavestar.ir -type d -name Proto` | **empty** — the box has no Proto either; cTrader is inert behind the honest gate at `app/Http/Controllers/ConnectionAjaxController.php:133` (`class_exists(...)` → 422) |
| `protoc` is available where it must run | `protoc --version` | `libprotoc 3.21.12` — the tool exists; only the invocation is missing |
| Footgun to not copy | `bin/generate_protobuf.sh:47,50,51` | `rm -rf` the output dir **plus bare `rm -rf App` / `app/App`**, and `/App/` is itself gitignored (`.gitignore:31`) |

**Honest framing (corrected after probing):** a fresh clone still *boots* — no boot-path container binding touches the Proto classes, and cTrader is honestly 422-gated. The defect is therefore not "the app crashes on a fresh clone"; it is that **the tracked build step is dead code, the release is reproducible only in its broken state, CI is permanently red because of it, and the deploy fires on a red build.** `bin/generate_protobuf.sh` has never been wired into anything.

### verbatim_slice

> "also make ci for github and **deploy from github to this server at /var/www/myavestar.ir**"

(Block 9, `.brain/VERBATIM.md:114` — the only verbatim that names the GitHub→server deploy path. Secondary: "the app must be **ready for production both back and front**" — `.brain/VERBATIM.md:41`.)

### objective

Make the release path self-contained and gated, **without** touching trading:

1. Wire a **non-destructive** protobuf build step into `deploy/avestar-deploy.sh` (after `composer install`, before `artisan optimize`) that calls a hardened `bin/generate_protobuf.sh` — add an idempotency guard (skip if `Proto/ProtoMessage.php` exists) and remove the bare `rm -rf App` / `rm -rf app/App` footguns; fail the deploy loudly if the classes are still absent afterwards.
2. Add a matching step to `.github/workflows/ci.yml` (install `protobuf-compiler`, run the same script) so CI builds what the box builds.
3. Make CI able to reach green: after generation the 2 `CTraderAuthServiceTest` errors disappear, so the suite must go to **0 errors / 0 failures** — pin that in `TEST_GATE.md` (which still expects the stale "7 errors" set).
4. Gate `deploy.yml` on CI (`workflow_run` on CI success, or `needs:`) so a red build can never reach production.
5. Add `--exclude=.brain` to the `deploy.yml` tarball.
6. Leave `TRADING_LIVE_ENABLED=false`; do **not** enable cTrader trading, do not touch the `ConnectionAjaxController:133` honest 422 gate, do not wire any order path.

### success_criteria

1. `git archive HEAD` piped through the deploy path (or `bash bin/generate_protobuf.sh` on a clean tree with `Proto/` deleted) produces `app/Services/CTrader/Proto/ProtoMessage.php` and `ProtoOAApplicationAuthRes` — verified with `php8.5 -r 'require "vendor/autoload.php"; var_dump(class_exists("App\Services\CTrader\Proto\ProtoOAApplicationAuthRes"));'` → `bool(true)`.
2. `grep -n "generate_protobuf" deploy/avestar-deploy.sh .github/workflows/ci.yml` ⇒ **≥1 hit each**; the step is idempotent (second deploy skips, exit 0) and absent-protoc fails loudly with a non-zero deploy exit.
3. `php8.5 vendor/bin/phpunit --no-coverage` ⇒ **202 passed / 0 failed / 0 errors** and **`PHPUNIT_EXIT=0`** (today: `Errors: 2`, `EXIT=2`). The 2 `CTraderAuthServiceTest` errors are gone because the class now exists — not because a test was skipped or a failure was baselined.
4. `grep -c "needs:\|workflow_run" .github/workflows/deploy.yml` ⇒ ≥1; a workflow_run/branch-protection proof that a red CI run cannot trigger deploy. `--exclude=.brain` present in the `tar` list (`deploy.yml:33-39`).
5. Deploy to the box over SSH-2022, `DEPLOY_EXIT:0`, and the box has a real `app/Services/CTrader/Proto/` afterwards; `curl` probes per `TEST_GATE.md` P2 → site **200**, `/connection/websocket` **101**, broker `history` returns a persisted `trade.executed`.
6. Zero-money-boundary proof: `TRADING_LIVE_ENABLED=false` unchanged in `.env`, `.env.example`, `config/app.php`; `git diff` on order/place-order/gate files is **0 bytes**; no new live HTTP calls.
7. Scope: **≤ 8 files** (`bin/generate_protobuf.sh`, `deploy/avestar-deploy.sh`, `.github/workflows/ci.yml`, `.github/workflows/deploy.yml`, `.brain/TEST_GATE.md`, append-only `.brain/VERBATIM_GOALS.md` G55 + `SESSION_STATE.md` C14 + `verbatim-coverage.md` deferred→done row); independent read-only verifier green.

**Not proposed (checked, lower rank, real but smaller):** no `/health` or infra-status route exists (`route:list` → only `admin/api/bot-status` at `routes/web.php:66`, permission-gated, a widget API — no queue/worker/temporal/centrifugo state surface); and `.env.example` is 3 keys ahead of `.env` (`CTRADER_SANDBOX_CLIENT_{ACCESS,REFRESH}_TOKEN`, `VITE_CENTRIFUGO_WS_URL`) with no drift check anywhere.
