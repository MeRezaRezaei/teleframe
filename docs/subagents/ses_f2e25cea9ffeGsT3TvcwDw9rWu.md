# Subagent report `ses_f2e25cea9ffeGsT3TvcwDw9rWu`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e262a5cffe2F9sIC3t0WX666`
- title: Explore scheduled commands (@explore subagent)
- started: 2026-09-24T05:18:52Z
- messages: 6
- tokens in/out/reasoning: 65668/3064/0

---

All investigation complete. Findings below.

## Findings

**1. Signatures**
- `law:prune-tokens {--retention-days=90 : Keep quota_usage rows newer than this many days}` (one optional option, no args)
- `law:expire-trials` (no options/args)

**2. Description / docblock**
- prune: "Delete expired personal access tokens and stale quota_usage rows"; docblock: "Sweep the authentication/accounting graveyard… Never touches live data."
- expire: "Expire trialing subscriptions whose trial_ends_at has passed"; docblock: "Selective (only due trialing rows) and idempotent (a re-run matches nothing)."

**3. Cadence documented**
- prune docblock: none. expire docblock line 17: "Scheduled daily alongside law:prune-tokens." Actual cadence lives in `routes/console.php` (`dailyAt('04:00')` / `dailyAt('03:50')`).

**4. Idempotency**
- prune: bulk `delete()` only on expired tokens / usage rows older than retention-days — no live data, re-run matches none. Safe.
- expire: `update()` only where `status=Trialing` AND `trial_ends_at < now()` — re-run matches none. Safe.

**5. routes/console.php lines 13 & 17 — CONFIRMED:**
```
11: // Daily maintenance (audit #6): expired PATs and over-retention quota_usage
12: // rows must not accumulate forever. Runs before the daily quota reset day.
13: Schedule::command('law:prune-tokens')->dailyAt('04:00');
14:
15: // Trial expiry (audit #2): flip lapsed trialing rows to Expired just before
16: // the prune sweep so no trialing row starts a day past its trial_ends_at.
17: Schedule::command('law:expire-trials')->dailyAt('03:50');
```

**6. Existing scheduling:** Only `routes/console.php` (Schedule facade; no `app/Console/Kernel.php` exists — Laravel 11+ convention). Tests call `$this->artisan(...)` directly (PruneCommandTest, TrialLifecycleTest); no schedule-registration test. Per open GOAL 31 (docs/verbatim-goals.md:87, unchecked), no crontab `schedule:run` line exists yet, so the definitions are registered but the scheduler isn't currently running on the box.

## Summary (~150 tokens)

`law:prune-tokens {--retention-days=90}` and `law:expire-trials` — descriptions: delete expired PATs + stale quota_usage; expire past-due trialing subscriptions. No cadence in prune's docblock; expire's says "Scheduled daily alongside law:prune-tokens." Idempotent: prune bulk-deletes only expired tokens/over-retention rows (never live data); expire updates only status=Trialing AND past-due rows — re-runs match nothing. routes/console.php:13 `Schedule::command('law:prune-tokens')->dailyAt('04:00');` and :17 `Schedule::command('law:expire-trials')->dailyAt('03:50');` — CONFIRMED verbatim. Already scheduled only there (no Kernel.php; Laravel 11 convention). Tests invoke commands directly; no schedule test. Open GOAL 31 notes no crontab `schedule:run` exists yet — registered but not actually ticking in production.
