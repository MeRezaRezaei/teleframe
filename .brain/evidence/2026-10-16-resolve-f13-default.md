# F13 DEFAULT POSTURE RESOLVED — the premise was wrong, and that was the finding

**Date:** 2026-10-16
**Closes:** the F13 open decision left by `.brain/evidence/2026-10-15-fix-f13-1-dump-default.md`:
the trigger declaration was made coherent, but the **default posture** was deliberately left
undecided because, per that note, ON "conflicts with an explicit earlier *dump disabled* instruction."

## That instruction does not exist

The lane was told the conflict was with an operator instruction. It checked, and the "dump disabled"
text lives at `.brain/verbatim/2026-09-27-notes.md:1885` — **inside an agent dispatch prompt**, under
`## YOUR SLICE: …`, followed by `## Definition of done (run these, report the output)`. I read that
region and confirmed it: it is agent text, not operator text.

So there was no operator instruction choosing OFF, and none requiring ON. **The premise the previous
lane deferred on was false**, and a decision deferred on a false premise is worse than no decision —
it looks settled.

## What actually settled it — measurement, not deference

A stock install ships `database.driver = ''`, so the dumper **refuses by naming the key** at dump()
time. Arming the trigger would *also* arm the watchdog expectation. ON would therefore buy a
heartbeat that structurally cannot arrive.

Note the direction of the risk, which was assumed backwards: default-ON would **not** fill a disk —
it is refused before any byte is spooled. The real cost is a permanently red job plus a guaranteed
false `backup.missing`.

The verbatim's modal is **"can"** (*"so it can simply dump"*) — a capability, which is what ships.

## Decision (b): the default stays OFF, now as a recorded decision

- **Config key** `teleframe.store.backup.schedule.package_schedule.enabled`: `false` → **`false`**
  (unchanged). `src/Laravel/config/store-backup.php:133`.
- **`docs/usage/store-backup.md`** gained a headed subsection, *"The default is OFF by decision, not by
  omission"*, carrying both reasons.
- **`docs/decisions.md` D-046** added.
- The trigger is **proved by a gate**, so "off" is a decision rather than an oversight.

## Independently re-verified by the orchestrator — not taken on the lane's word

| check | result |
|---|---|
| `vendor/bin/phpunit tests/Store` | `Tests: 584, Assertions: 2837, Skipped: 5`, exit 0 |
| `phpstan --level=5 src/Laravel` | `[OK] No errors` |
| `D-046` present in `docs/decisions.md` | yes |
| doc subsection present in `docs/usage/store-backup.md` | yes |
| the "dump disabled" text really is agent text | confirmed by reading lines 1880-1887 |

## The mistake I made while checking this, recorded because it nearly shipped

I asserted the key had **no config entry** and that "off" was expressed by *omission*. I had grepped
`src/Laravel/config/teleframe.php` — the wrong file. `StoreBackupServiceProvider.php:100` merges
**`src/Laravel/config/store-backup.php`** at `teleframe.store.backup`, and that file already declared
the key with its own env var. I added 61 lines creating a `teleframe.backup.schedule.package_schedule`
under a prefix **nothing reads** — the exact shape of the config-peer-key defect fixed earlier in this
cycle — and reverted it with `git checkout` once I found the real merge.

I caught it only because I ran the config and got `MISSING` instead of trusting the grep.

## Gate was falsified, not asserted

Setting `'driver' => 'mysql'` turned the gate red and the dumper actually forked `mysqldump`, reaching
the live database (`1045 Access denied`). That probe was **not hermetic** — it attempted a live
connection. The file was restored byte-identical. Worth recording as a caution: a falsification probe
that touches a real resource is a defect in the probe.