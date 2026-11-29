# V1.5 — a Laravel user really logs in when a host configures Passport

**Date:** 2026-10-17
**The lane that wrote this was cancelled after landing its work, so the numbers below were measured by
me, not reported by it.**

## The gap

The audit found V1.5's host-install section proved only the refusal:

```php
'transport-login' => mustThrow(static fn () => $pp::login(['_' => 'probe'], 1), 'passport login not enabled'),
```

so no decrypt, no credential binding, no `Auth` — against the operator's words at
`.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:65-66`:
*"it must be able to let laravel users login using it when one configures them"*.

The existing refusal is **kept**; the new section adds to it. It uses `MemoryPassportWire`, which ships
and binds at `PassportSupport::WIRE_KEY` — so the real chain runs against an in-memory wire rather than
a path invented for the gate.

## 13 checks, and the one that matters most

`no-credential` · `configured-enabled` · `fixture-source` · `nonce-issued` · `chain-entered` ·
`chain-result` · **`identity-bound`** · `provenance-stamped` · **`auth-reflects-login`** ·
`session-rotated` · `replay-refused` · `foreign-session-refused` · `document-table`

`identity-bound` and `auth-reflects-login` are the ones that answer the operator's clause: a Laravel
`Auth` actually reflects the login.

**`no-credential` is the load-bearing check, not a footnote.** It asserts `api_id===0`, `api_hash===''`,
`bot_token===''`, `user_session===''`, `bot_session===''`. Without it the section would *look* like it
proved a real Telegram login and prove only a fixture one — which is exactly the claim-strength failure
this repository has been repeatedly bitten by. `configured-enabled` closes the mirror-image hole: it
asserts the host's `TELEFRAME_PASSPORT_*` values actually **reached the booted config**, so the rest of
the section cannot pass on a `config()` poke that never landed.

`replay-refused` and `foreign-session-refused` matter because a login chain that accepts a replayed or
foreign credential is a worse outcome than one that does not run at all.

## Verified by me, from a real run

```
✓ V1.5 passport-login is reachable from the host install: with Passport CONFIGURED a Laravel user
  really logs in (no credential, no socket)
✓ V1.4 mtproto-all is reachable from the host install for BOTH the user and the bot scope (nothing dials)
RESULT: PASS — the package installs and boots in a fresh Laravel host.
```
18 checks ran, 0 failed, temp host removed, `php -l` clean, `scan-credentials.php` exit 0.

## Still not reached, and the gate says so itself

The run's own NOT REACHED block now names, among others: the Bot API webhook carrying a **REAL
Telegram-issued** envelope, the **REAL** bot public key, the `account.getAuthorizationForm` /
`acceptAuthorization` handshake, a file arriving from Telegram rather than a scripted answer, the
`anonymous_login` capability, and `users.setSecureValueErrors` — *"which names a refusal to Telegram
and so needs Telegram"*. Also: a non-sqlite database (so the Postgres and MySQL tracks are unproven on
the stock skeleton), and a queue worker actually running — Notify is asserted at the call boundary, not
end-to-end through a worker.

Stating those in the gate's own output is the point: a green run must not be readable as more than it
is, and this repository's history shows V1.3 being marked **down** for precisely that substitution.

## Three of the five audited gaps now closed

| capability | status |
|---|---|
| V1.4 mtproto-all | **closed** — §8, both scopes, credential-free |
| V1.5 Passport | **closed** — 13 checks, real chain, no credential |
| V1.1 Notify | open — closable: topic-per-log-level, the file+context split and the browser-rendered HTML are never entered because `log()` refuses on `'no target chat'` first |
| V1.2 TStore | open — closable: the 4-GiB split, passphrase and metadata-as-context never run because `put()` refuses before the chunk plan; `ChunkPlanner::planChunks()` is a pure static |
| V1.3 StoreBackup | partly open — a real dump needs a pg/mysql **container**, which is a service rather than a credential |

Plus one cosmetic defect left in place deliberately: the new section is labelled `// --- 0. V1.5`,
duplicating section 0's number, because it was appended below section 8. It executes correctly — the
verdict is emitted at line 1767, well after it — so this is a naming inconsistency, not a fault, and
renumbering the whole file was not worth the churn.