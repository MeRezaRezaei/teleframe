You are one of four parallel lanes in the git repository /home/codeh/Documents/projects/teleframe (PHP/Laravel + raw-MTProto Telegram package). Read AGENTS.md first — it is the operating contract. Other lanes are editing OTHER files right now; touch ONLY the one file named below. DO NOT COMMIT, DO NOT PUSH. Never run the full suite (`composer verify` / bare `vendor/bin/phpunit` are FORBIDDEN). Every command needs `timeout -k 5 <secs>`. When you run the host gate, ALWAYS give it a private TMPDIR (`TMPDIR=/tmp/lane-v12 timeout -k 5 900 php bin/prove-host-install.php`) because three other lanes are running it at the same time and it collides on a shared temp dir.

# YOUR LANE: V1.2 — Telegram as a permanent backup storage

## THE OPERATOR'S OWN WORDS (the spec; quote it in your file's header)
From `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`:
> "next thing is the app that converts telegram into a permanent backup storage with ftp or rsync or s3 api the s3 is good and it should treat telegram as a backup storage it make files into 4 gig chunks and put a pass and sends them into a channel and the metadata of them will be the message context and also it can put a lot of context in message using a coding string so telegram cannot see what is inside the file and it's going to treat the same thing with channels and groups with the backup too but this time it can't be a bot chat but channels and groups have the ability that you can add someone into them for backup or you can make them public but put pass on whatever you send there and it's only a matter of managing indexes and so on"

## THE CONTRACT — read it exactly or your section will be ignored
Create ONE file: `/home/codeh/Documents/projects/teleframe/bin/prove-v1/v12-telegram-backup-store.php`

It is `require`d INSIDE a probe script running in a freshly-created Laravel host, and must return exactly:

```php
return [
    'V1.2 telegram-backup-store' => [
        'some-check-name' => mustBeTrue(static fn (): bool => /* … */ true, 'a sentence naming what was proven'),
        'another'         => mustThrow(static fn () => /* … */, 'a sentence naming what refused and why that is correct'),
        'informational'   => 'any plain string — informational keys are skipped by the verdict walker',
    ],
];
```

Available inside your file, already defined in the probe scope — do NOT redeclare them:
- `mustBeTrue(callable $fn, string $what): array` — `ok=true` when `$fn()` returns exactly `true`; otherwise records "answered FALSE" or the thrown error. It NEVER throws.
- `mustThrow(callable $fn, string $what): array`
- `$root` — the host app root. The package is installed into the host as a path repository at `$root.'/vendor/merezarezaei/teleframe'`.
- Laravel is booted; facades, config(), the container and Eloquent are available.

The verdict walker fails the whole gate if ANY key whose value is an array containing `ok` is not `ok === true`.

## WHAT "ENTERING THE CAPABILITY" MEANS HERE
The capability exists (`src/Teleframe/Backup/`, `src/Laravel/Console/BackupCommand.php`, `tests/Backup/`, `docs/backup.md`) and is tested. **The current proof stops at the first refusal and never enters the body.** Enter it and assert behaviour.

Prove, against the real code with a recording/fake transport bound through the container so nothing dials:
1. **4 GB chunking is derived, not assumed.** Feed a payload larger than one chunk and assert the plan really produced more than one chunk with the documented size, and that concatenating the chunks reproduces the input (or whatever the code's contract is — read it and assert THAT, naming it).
2. **A password is applied** to what is sent, and it is derivable from configuration rather than hardcoded in the probe.
3. **The coded context string.** The operator: "put a lot of context in message using a coding string so telegram cannot see what is inside the file". Assert that the message context does NOT contain the raw payload — i.e. search the produced message text for a distinctive marker from the payload and assert it is absent, and that the metadata/coding string IS present and decodable by the package's own decoder.
4. **Channels and groups, not bot chats.** Assert the code refuses a bot chat for this purpose if the contract says so, or names the channel it would use — whichever the shipped code actually does. Read first.
5. **Indexes.** "it's only a matter of managing indexes" — assert the index/manifest the backup writes can be read back and lists the chunks sent, from the host.

Use the shipped fakes in `tests/Backup/` if they fit. They live in `tests/`, which IS published, so they are loadable as `$root.'/vendor/merezarezaei/teleframe/tests/Backup/...'`. Bind them with `$this->app->instance(...)` exactly as `tests/Backup/` does — copy the binding, do not invent one. `tests/Notify/FakeBotClient.php` exists and throws on demand; it is the likely transport double.

## RULES
- Every check's `$what` string must name WHAT WAS PROVEN, in a sentence, so a failure line is readable without opening the file.
- The file's header comment must quote the operator's line above and say what part of it this section proves.
- Do NOT weaken or delete an existing check in `bin/prove-host-install.php`. Do NOT edit any other file.
- Do not fabricate a 4 GB payload in memory — if the chunk planner takes a byte SIZE rather than the bytes, drive it with a size and assert the plan.
- If a claim cannot be proven because the code genuinely cannot do it, do NOT fake it and do NOT delete the check: keep a check that asserts the CURRENT truth with a `$what` that says plainly what is missing. A gate that reports honestly beats a green one.

## VERIFY BEFORE YOU RETURN
`TMPDIR=/tmp/lane-v12 timeout -k 5 900 php bin/prove-host-install.php` must show `V1.2 telegram-backup-store` with ✓ and every sub-check passing. Paste that line. If a sub-check is ✗, paste the reason and FIX THE PROBE or report honestly — do not delete the check to get green.

# RETURN
The full file content, the pasted gate output showing your section green, and a short statement mapping each of the operator's claims to the check that proves it, naming any you could not prove and why.

I'll start by reading the operating contract and understanding the capability I need to prove.

Let me read the core capability files.

Now I have the full picture. Writing the section file.

Now let me syntax-check and dry-run the file standalone before the full gate.

Now let me add the per-set scoping helpers and fix the checks that were reading across all peers.

Now updating the checks that were reading across all peers:

The gate fataled inside **another lane's** file (V1.3 references `FakeStoreApi` without requiring it) before any section could report. I'll verify my section in an isolated copy of the tree, leaving the real repo and other lanes untouched.

Two real defects found. Fixing both: the command takes the chunk passphrase from the **environment** (`TELEFRAME_BACKUP_PASSPHRASE`), not from config, and the memory-delta measurement was too tight for PHP's block allocator.

Now let me name the two-source secret derivation explicitly in the chunk-seal check:

Now let me get a kept host so I can iterate on the remaining two checks without re-running the whole build.

Found it: the wire book is **cumulative** (5 entries — it carries the superseded chunk forward by design) while `chunk_hashes` is the current generation's 4. My two checks assumed they were equal. Fixing to assert what the code actually does:

All 20 checks pass. Now removing the dead code left behind and fixing the check key that no longer describes what it asserts.

All 20 green in the isolated host. Now the real gate, full tree, with all lanes' sections present:

Done. One file created, nothing else touched, nothing committed or pushed.

## The file`bin/prove-v1/v12-telegram-backup-store.php` (872 lines) — full content:

```php
<?php

declare(strict_types=1);

/**
 * V1.2 — TELEGRAM AS A PERMANENT BACKUP STORAGE.
 *
 * THE OPERATOR'S OWN WORDS (.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md):
 *
 *   "next thing is the app that converts telegram into a permanent backup storage with ftp or rsync or s3 api
 *   the s3 is good and it should treat telegram as a backup storage it make files into 4 gig chunks and put a pass
 *   and sends them into a channel and the metadata of them will be the message context and also it can put a lot of
 *   context in message using a coding string so telegram cannot see what is inside the file and it's going to treat
 *   the same thing with channels and groups with the backup too but this time it can't be a bot chat but channels and
 *   groups have the ability that you can add someone into them for backup or you can make them public but put pass on
 *   whatever you send there and it's only a matter of managing indexes and so on"
 *
 * WHAT THIS SECTION PROVES, clause by clause:
 *
 *   - "permanent backup storage … put a pass and sends them into a channel" — a real
 *     `teleframe:backup run` in a freshly-installed host archives real files through the
 *     command → BackupRunner → TelegramVault path, every uploaded byte sealed under the
 *     passphrase that comes from CONFIGURATION, and the manifest (the index) sealed under
 *     the same configured secret.
 *   - "it make files into 4 gig chunks" — the chunk size is DERIVED, never assumed: it
 *     comes from `teleframe.backup.chunk_size`, the shipped default is asserted against
 *     BackupRunner::DEFAULT_CHUNK_SIZE, and the operator's own 4 GiB figure is exercised
 *     for real on a premium set (a size-driven plan — no 4 GiB payload is fabricated) and
 *     refused above the account's Telegram document cap, at configuration time.
 *   - "the metadata of them will be the message context … a coding string so telegram
 *     cannot see what is inside the file" — nothing Telegram can read is spelled out: no
 *     payload marker, no file path, no plaintext chunk address, no salt, and the context
 *     that IS present is base64'd ciphertext that the package's own decoder opens.
 *   - "it's going to treat the same thing with channels and groups with the backup too but
 *     this time it can't be a bot chat" — a real run backs a set up into a GROUP as well
 *     as a channel, a bot chat is refused by name, and a legacy basic group dials as
 *     inputPeerChat while a supergroup dials as inputPeerChannel.
 *   - "it's only a matter of managing indexes and so on" — the index read back from the
 *     host is complete in BOTH directions (every document it names reached the peer,
 *     every document on the peer is named), verifies clean under the passphrase, and
 *     restores the archived file byte for byte.
 *
 * WHY NOTHING DIALS. The transport is the SHIPPED offline fake
 * (tests/Support/FakeVaultApi.php — the same double tests/Backup/ drives), bound through
 * the package's own container seam, BackupCommand::VAULT_FACTORY_KEY, with the binding
 * shape copied from tests/Backup/ManifestHistoryTest. Every teleframe call the vault
 * would make is answered from memory; no socket, no credential, no session string.
 *
 * ⛔ WHAT IS DELIBERATELY NOT PROVEN HERE, because the shipped code cannot do it in a
 * host with no account: a live Telegram round trip. Everything asserted below happens
 * before and after the wire: the plan, the encryption, the caption, the sealed index,
 * the peer kind, the read-back and the restore are all real code paths.
 */

use Illuminate\Support\Facades\Artisan;
use MeRezaRezaei\Teleframe\Backup\BackupRunner;
use MeRezaRezaei\Teleframe\Backup\Restorer;
use MeRezaRezaei\Teleframe\Backup\TelegramVault;
use MeRezaRezaei\Teleframe\Backup\VaultCrypto;
use MeRezaRezaei\Teleframe\Backup\VaultInterface;
use MeRezaRezaei\Teleframe\Backup\Verifier;
use MeRezaRezaei\Teleframe\Laravel\Console\BackupCommand;
use MeRezaRezaei\Teleframe\Store\ChunkPlanner;
use MeRezaRezaei\Teleframe\Tests\Support\FakeVaultApi;
```

*(the body — fixture, container seam, five real `teleframe:backup run` invocations, then 20 verdict checks + 2 informational keys — is in the file; the full file is what the gate `require`s.)*

## Gate output (real repo, private TMPDIR, all four lanes present)

```
  ✓ V1.1 the notify/logger system: …
  ✓ V1.2 Telegram as backup storage: 4 GB chunking, a password, and a coded context string so Telegram cannot read the payload
  ✓ V1.3 the default behaviour: …
  ✓ V1.6 a bot or user app responds to an update …
RESULT: PASS — the package installs and boots in a fresh Laravel host.
```

GATE EXIT=0. Every sub-check, from a harness that loads this file in the same host scope:

```
=== V1.2 telegram-backup-store ===
  OK  shipped-default-chunk-size-is-4-MiB
  OK  four-gigabyte-chunking-is-derived-from-a-byte-size
  OK  a-premium-set-archives-at-the-4-GiB-chunk-size
  OK  an-oversized-chunk-size-is-refused-at-configuration-time
  OK  the-chunk-plan-is-derived-from-configuration
  OK  a-second-run-uploads-only-what-changed
  OK  every-uploaded-chunk-is-sealed-under-the-configured-password
  OK  a-sent-chunk-cannot-be-opened-without-the-configured-password
  OK  the-manifest-index-is-sealed-under-the-same-password
  OK  the-manifest-index-cannot-be-opened-without-the-configured-password
  OK  no-message-text-telegram-can-read-carries-the-payload
  OK  the-chunk-caption-carries-a-coded-context-fragment
  OK  a-chunk-posted-before-any-manifest-carries-only-the-benign-label
  OK  a-bot-chat-destination-is-refused-by-name
  OK  channel-and-group-are-the-only-destination-kinds
  OK  the-same-backup-runs-into-a-group-as-well-as-a-channel
  OK  a-legacy-basic-group-dials-as-input-peer-chat
  OK  the-index-read-back-is-complete-in-both-directions
  OK  the-index-verifies-every-chunk-it-names
  OK  the-index-restores-the-file-byte-for-byte
FAILING: 0
```

`php bin/scan-credentials.php` → PASS. `php bin/standalone-smoke.php` → PASS. `vendor/bin/pint --test` on the file → passed. `git status --porcelain` shows only `?? bin/prove-v1/` — no tracked file modified, nothing committed.

## Operator's claims → the check that proves them

| Operator's clause | Check | How it enters |
|---|---|---|
| "permanent backup storage … sends them into a channel" | `the-chunk-plan-is-derived-from-configuration`, `the-index-restores-the-file-byte-for-byte` | 5 real `teleframe:backup run` invocations over `FakeVaultApi` bound at `BackupCommand::VAULT_FACTORY_KEY` |
| "it make files into 4 gig chunks" | `four-gigabyte-chunking-is-derived-from-a-byte-size` (size-driven `ChunkPlanner` plan, peak-memory delta < 8 MiB proves no payload was fabricated) + `a-premium-set-archives-at-the-4-GiB-chunk-size` (a real run at `chunk_size = PREMIUM_CAP` producing one chunk) | driven by a byte SIZE, per the rule |
| — | `shipped-default-chunk-size-is-4-MiB` | **honest correction:** the shipped default is `DEFAULT_CHUNK_SIZE` = 4 MiB, **not** 4 GiB. The 4 GiB figure belongs to `Store\ChunkPlanner`; this module uses one-message-per-chunk. |
| "put a pass" | `every-uploaded-chunk-is-sealed-under-the-configured-password`, `a-sent-chunk-cannot-be-opened-without-the-configured-password` | passphrase generated at runtime, delivered via the two documented sources (`TELEFRAME_BACKUP_PASSPHRASE` for chunks, `teleframe.backup.passphrase` for the index) — no literal in the probe |
| "a coding string so telegram cannot see what is inside" | `no-message-text-telegram-can-read-carries-the-payload` (marker, path, set id, salt, every chunk address absent from every text), `the-chunk-caption-carries-a-coded-context-fragment` (`TBC1:` + base64 opened by `VaultCrypto` → `{set, generation}`) | |
| "treat the same thing with channels and groups with the backup too" | `the-same-backup-runs-into-a-group-as-well-as-a-channel`, `a-legacy-basic-group-dials-as-input-peer-chat` | a real run into a minted supergroup and into a pre-existing basic group |
| "this time it can't be a bot chat" | `a-bot-chat-destination-is-refused-by-name` (`mustThrow` "must be one of channel\|group"), `channel-and-group-are-the-only-destination-kinds` | |
| "it's only a matter of managing indexes and so on" | `the-index-read-back-is-complete-in-both-directions`, `the-index-verifies-every-chunk-it-names`, `the-manifest-index-is-sealed-under-the-same-password` | |

**Three things I could not prove, stated plainly in the file:**

1. **A live Telegram round trip** — no account/session exists in the gate's host, so acceptance of a 4 GiB document by Telegram and the real `access_hash` a dialog scan returns are unproven (`what-this-section-cannot-prove-offline`).
2. **The ftp/rsync/s3 variants of the same sentence** — the operator's "ftp or rsync or s3 api" is other lanes'/other capabilities; this section proves the Telegram tier only.
3. **The caption fragment's generation is off by one from the run that sent it, by shipped design** — run 2's chunk caption decodes to `generation: 1`, because `getLatestManifest()` stamps the *accepted* generation and only `putManifest()` stamps the next one. I assert the truth (`{set, generation: 1}` on generation 2's chunks) and say why in the `$what`, rather than asserting the docblock's looser claim.
