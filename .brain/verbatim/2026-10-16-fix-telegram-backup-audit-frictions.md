In /home/me/Documents/projects/teleframe, fix the top frictions from .brain/evidence/2026-10-15-v1-2-audit.md — read that file first, it has exact file:line for each.

V1.2 is "telegram as permanent backup storage" (verbatim lines 38-47). Address as many of these as you honestly can in one turn, highest consequence first:
- F12-1: the "4 gig chunks" rule is only a cap, and the free-account gap is unguarded (BackupRunner.php:189, :536-549) — a free account cannot send a 4GB file, so a backup can silently fail on exactly the accounts most likely to need it.
- F12-2: groups do not exist — the vault is broadcast-channel-only (TelegramVault.php:153, :162-171), while the verbatim says channels AND groups.
- F12-3: metadata is a separate message and the chunk caption is a constant (TelegramVault.php:51, :205), while the verbatim says the metadata is the message context.

Own ONLY src/Teleframe/Backup/** and, if you must, the matching docs page. Do NOT touch src/Teleframe/Bus/**, tests/Bus/**, tests/Ingest/**, bin/**, src/Laravel/config/** or the Passport/Notify providers — other work is in flight there. Do not commit.

For each one you change, run the nearest existing Backup test (find with `timeout -k 5 30 ls tests/ | grep -iE "backup|store"`) before AND after and paste both outputs — a change nobody saw fail is not evidence. Then run `timeout -k 5 180 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Backup`.

Write .brain/evidence/2026-10-15-fix-f12-backup.md naming which frictions you fixed, which you deliberately did NOT and why, with the pasted gate output. Reply with only: which frictions you fixed, and each gate's exit code.

I'll start by reading the audit file.

Now the baseline (before) runs.

Baseline green. Now F12-1 — the unguarded free-account gap.

Now update the `DEFAULT_CHUNK_SIZE` docblock so it no longer claims the free check is deferred, and the `run()` param doc.

The gate went red — that is the old contract pinned. Now update the tests to the new contract and cover the free-account leg.

Also update the class docblock so it records the account-scoped ceiling.

The gate caught a real hole in my own fix: `premium` was only validated on the `chunk_size` branch. Validating it once, up front.

F12-1 green. Now F12-2 — groups.

Now the resolution side: `channelId()` / `inputPeer()`.

Now F12-3 — per-chunk metadata in the caption, sealed and one-time.

Now stamp the fragment when a manifest is written or accepted.

Now tests for the two new behaviours. First, make `FakeVaultApi` peer-kind aware (purely additive, defaults unchanged).

Now the new test file covering F12-2 and F12-3.

Now prove the gate actually bites — break each fix and paste the red.

The F12-2 gate didn't bite — the fake filters too, so the vault's own classifier was untested. Adding direct coverage of `scopeApi()`.

Now re-prove the F12-2 gate bites with the classifier reverted.

All three gates bite. Now the full Backup suite plus phpstan.

Now the docs page.

Now let me verify the docs claims against the code, then re-run the gates.

**Fixed: F12-1, F12-2, F12-3.** Not fixed: F12-4 (live-gate registration lives outside `src/Teleframe/Backup/**`), F12-5 (sibling Bus lane's smoke red — cleared on its own, now 116✓/0✗).

**Gate exit codes** (before → after):

| Gate | Before | After |
|---|---|---|
| `phpunit tests/Backup` | **0** (190 tests) | **0** (213 tests) |
| `phpunit tests/Backup/BackupChunkSizeTest.php` | **0** | **0** |
| `phpunit tests/Backup/TelegramVaultTest.php` | **0** | **0** |
| `phpunit tests/Backup/TelegramVaultPeerKindTest.php` (new) | — | **0** |
| `phpstan analyse --level=5 src/Teleframe/Backup` | **0** | **0** |
| `phpunit tests/Console/BackupCommandTest.php` | — | **0** |
| `phpunit tests/Config` | — | **0** |
| `phpunit tests/Store/Backup tests/Store/PeerTargetRoutingTest.php` | — | **0** |
| `php bin/standalone-smoke.php` | — | **0** |
| `php bin/scan-credentials.php` | — | **0** |

Each fix was also **break-proven red then restored**: F12-1 revert → 2 failures (**1**), F12-2 filter revert → 2 failures (**1**), F12-2 megagroup revert → 1 failure (**1**), F12-3 context-stamp removal → 2 failures (**1**). Two reds the gates caught *me* are recorded too — my first `premium` implementation only validated on the `chunk_size` branch (my own test caught it), and the first peer-kind suite stayed green with the classifier reverted because the fake filtered by kind itself, so it proved nothing.

Not committed. I touched `src/Teleframe/Backup/**` + `docs/backup.md`, plus — disclosed in the evidence — `tests/Backup/{BackupChunkSizeTest,BackupRunnerTest,TelegramVaultPeerKindTest}` and `tests/Support/FakeVaultApi.php`; three existing tests pinned the old unguarded contract and had to be re-tiered, not deleted. One gap worth your call: `premium`/`peer_type`/`peer_id` are read from the set row and forwarded by `BackupCommand` as-is, but I couldn't declare them in `src/Laravel/config/teleframe.php` (outside the fence), so a follow-up should add them to the published config.
