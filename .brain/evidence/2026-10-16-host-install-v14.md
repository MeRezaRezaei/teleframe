# V1.4 HOST-INSTALL REACHABILITY — a `mtproto-all` section for `bin/prove-host-install.php`

**Lane:** `host-install-v14` · **Measured:** 2026-10-17 (filename assigned by the operator on dispatch)
**HEAD baseline:** `ddd95817` (tree dirty from other lanes; the diff below is this lane's alone) · **Fences:** only
`bin/prove-host-install.php` and this file were written; **no `commit`**; no full suite; no `.env`
read or written; no Telegram dial; `LiveEndpointPolicy.php` untouched; nothing added to it.

**Verdict:** V1.4 is now gated in the host-install gate for **both** scopes, **credential-free**, and
the section was observed **red** before it was observed green.

---

## 0. THE GAP, AS MEASURED

The operator's own words (`.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:62-63`,
capability V1.4), verbatim:

> the final is this app must be able to do whatever telegram activity needed
> using mtproto call both for user and bot

Their stated definition of done (`2026-09-25-notes.md:7794`): *"we need to make package ready as I
explained in the verbatims and since i need it to get integrated into other project i need you to
organize task to reach that state"* — and the archive's own scoring records that readiness scored
**from inside this repo** is *"currently UNANSWERABLE"* because the ask is that *"the package installs
and boots in a real host app"*.

So V1.4's readiness is a **host-install** question, and the host-install gate had no V1.4 section.

### BEFORE — the section list, no V1.4 entry anywhere

```
$ grep -n "^// --- [0-9]\." bin/prove-host-install.php
515:// --- 0. the host really is unconfigured (else we proved nothing) ----------
523:// --- 1. Teleframe / TF ----------------------------------------------------
534:// --- 2. TStore ------------------------------------------------------------
554:// --- 3. Notify ------------------------------------------------------------
571:// --- 4. Passport ----------------------------------------------------------
581:// --- 5. TelegramApp -------------------------------------------------------
591:// --- 6. StoreBackup -------------------------------------------------------
602:// --- 7. the publish surface -------------------------------------------------

$ grep -n "^\$out\[" bin/prove-host-install.php
516:$out['host-is-unconfigured'] = [
525:$out['Teleframe/TF'] = [
536:$out['TStore'] = [
556:$out['Notify'] = [
573:$out['Passport'] = [
583:$out['TelegramApp'] = [
593:$out['StoreBackup'] = [
618:$out['publish-surface'] = [...];
```

The only V1.4-adjacent assertions in the whole file were two **refusals**:

```
529:    'transport-user' => mustThrow(static fn () => $tf::user(), 'API ID and API Hash are required'),
530:    'transport-bot'  => mustThrow(static fn () => $tf::bot(),  'Bot Token is required'),
```

A refusal check proves the entry point resolves and says no. It does **not** prove the MTProto
capability is reachable — and note what is missing: `$tf::bot()` is the **Bot API over HTTP**
(`TeleframeClient::bot()` → `BotClient`, `src/Laravel/Services/TeleframeClient.php:210`). V1.4 says
*"using mtproto call … for user and bot"*, so the bot-over-MTProto entry point
(`TeleframeClient::botMtproto()`, `:227`) had **no assertion at all** — not even a refusal.

## 1. WHAT THE NEW SECTION PROVES

Section 8, `$out['V1.4 mtproto-all']`, gates the operator's ask in the two halves it actually has,
with **no credential and no socket**:

**(a) The method surface answers by name, from the host's autoloader.** `Methods` and `TLRegistry`
are plain static — no container, no transport — so this is proof the shipped catalogue loads in a
host, not proof a call succeeds.

| check | what it asserts |
|---|---|
| `method-surface` | `Methods::isCallable('messages.sendMessage')` — a curated name |
| `raw-name` | `Methods::isCallable('account.getWallPapers')` — a name the fluent builder face does **not** carry, so the ceiling is the packaged catalogue, not a hand-kept list. That is the "whatever telegram activity needed" half |
| `signature-derived` | the id is **derived, not invented**: `TLRegistry::isRegistered()`, `signature() !== ''`, and `TLRegistry::id()` equals the `crc32` `describe()` reports |
| `type-not-callable` | `isCallable('userProfilePhoto') === false` — a constructor TYPE is not a callable method, so "reachable" cannot later silently widen to mean "known" |
| `builder-groups` | `Methods::messages()` **and** `Methods::bots()` both return their generated group from the host |
| `user-scope` | a real `UserAccountScope` object is constructed, carrying an `MTProtoClient` + `SessionData` |
| `bot-scope` | a real `BotAccountScope` object is constructed, the same way |
| `scope-parity` | `BotAccountScope` extends `UserAccountScope` AND `(new ReflectionMethod(BotAccountScope,'call'))->getDeclaringClass()` **is** `UserAccountScope` — "both for user and bot" as ONE surface with no second implementation to drift |
| `entry-points` | the container-resolved `TeleframeClient` a host holds exposes `user()`, `botMtproto()` and `dispatch()` |
| `transport-bot-mtproto` | `$tf::botMtproto()` refuses **by name** — `'Bot Token is required for MTProto bot authorization'`. **New coverage**: this entry point previously had no assertion |
| `layers` | informational (no `ok` key, so `$facadeCheck` skips it): `wire=227 schema=229`, deliberately reported under separate names |

Both scopes are constructible **without any credential** because `MTProtoClient` defaults
`apiId=0 / apiHash=''` and `SessionData` is built from nothing. Nothing dials: the socket opens on
the first `call()`, and no check makes one. That is the point — the surface is proven *before* the
host has the credentials to use it with.

**One new helper, `mustBeTrue()`,** placed beside its three siblings. It is required and not
cosmetic: `mustReturn()` cannot judge a predicate. A predicate that answers `false` returns cleanly,
so `mustReturn()` would report `ok:true` for a **dead** capability. A gate nobody can fail is a gate
nobody can trust. It is also what makes the planted failure in §3 possible.

## 2. THE CREDENTIAL WALL — stated, not hidden

**Not reachable without credentials, precisely:**

- **A scope obtained *through the facade*.** `TeleframeClient::user()` guards on api id/hash at
  `src/Laravel/Services/TeleframeClient.php:134` **before** it builds anything; `botMtproto()` guards
  on the token at `:235` and then on api id/hash at `:246`. Both guards precede construction at `:161`
  and `:272`. So the facade→scope hop is credential-gated **by design**, and what section 8 proves is
  the catalogue, the TL registry, and both scopes being **constructible** — not a scope the facade
  hands over. The host here stays unconfigured (section 0 still asserts it), so that hop stays red
  by name, which is the correct unconfigured behaviour and is asserted as such.
- **`auth.importBotAuthorization`** — the one call only a bot makes (`BotAccountScope::login()`).
  It is constructed and refuses, never dialed. This is the same wall the V1.4 audit recorded as
  F14-2 (`.brain/evidence/2026-10-15-v1-4-audit.md`): structurally proven, never dialed against a
  real DC.

This is now printed by the gate itself, in the block that exists so nobody reads a green run as more
than it is (see §4).

## 3. GATES — pasted

### (1) GREEN, the new check present

`timeout -k 5 2400 php bin/prove-host-install.php`

```
prove-host-install: network reachable (repo.packagist.org:443, via the configured proxy).

teleframe host-install proof
  package: /home/codeh/Documents/projects/teleframe
  host:    /tmp/teleframe-host-821954-354de2ac

  … composer create-project laravel/laravel (no scripts, no install)
  … composer update (installs Laravel + this package, runs package:discover)
  … php artisan migrate --force (the host must migrate — friction #6)
  host built; package discovered, booted and migrated.

  ✓ all six providers are auto-discovered in the host manifest
  ✓ every composer.json provider class exists in src/
  ✓ all 7 facade aliases are declared in composer.json
  ✓ every vendor:publish tag lands its config file
  ✓ publishing the umbrella tag "teleframe-config" lands ALL 5 config files
  ✓ no config file is unreferenced by any publish tag
  ✓ the host still boots with the published config in place
  ✓ teleframe:doctor terminates and fails loudly non-interactive
  ✓ php artisan list carries every teleframe command
  ✓ the probe host really is unconfigured
  ✓ Teleframe/TF resolves, is callable, and throws on first transport use (never drops)
  ✓ TStore resolves, is callable, and throws on first transport use (never drops)
  ✓ Notify resolves, is callable, and throws on first transport use (never drops)
  ✓ Passport resolves, is callable, and throws on first transport use (never drops)
  ✓ TelegramApp resolves, is callable, and throws on first transport use (never drops)
  ✓ StoreBackup resolves, is callable, and throws on first transport use (never drops)
  ✓ V1.4 mtproto-all is reachable from the host install for BOTH the user and the bot scope (nothing dials)
```

The per-check probe output for the section (from the `##PROBE##` payload, `ok` per check):

```
"V1.4 mtproto-all": {
    "method-surface":     {"ok": true}
    "raw-name":           {"ok": true}
    "signature-derived":  {"ok": true}
    "type-not-callable":  {"ok": true}
    "builder-groups":     {"ok": true}
    "user-scope":         {"ok": true, "value": "MeRezaRezaei\\Teleframe\\Core\\Services\\UserAccountScope"}
    "bot-scope":          {"ok": true, "value": "MeRezaRezaei\\Teleframe\\Bot\\Services\\BotAccountScope"}
    "scope-parity":       {"ok": true}
    "entry-points":       {"ok": true}
    "transport-bot-mtproto": {"ok": true, "error": "RuntimeException"}
    "layers": "wire=227 schema=229"
}
```

### (2) RED — a planted failure, observed

Two checks were planted between `===PLANTED-RED-START===` markers: one `mustReturn()` returning a
class that does **not** resolve, one `mustBeTrue()` asserting the bot scope is **not** a subclass of
the user scope (i.e. simulating a divergent second implementation). Both must fail.

```
  ✓ StoreBackup resolves, is callable, and throws on first transport use (never drops)
  ✗ V1.4 mtproto-all is reachable from the host install for BOTH the user and the bot scope (nothing dials)
...
FAILURES (a regression, not a friction):
  ✗ V1.4 mtproto-all: PLANTED-red-unresolvable-class → threw instead of returning: Class "MeRezaRezaei\Teleframe\Core\Services\NoSuchScopeAsInstalled" not found | PLANTED-red-parity-inverted → answered FALSE: PLANTED: pretending the bot scope is NOT a subclass of the user scope
...
RESULT: FAIL
EXIT=1
```

Both helper families are demonstrated red by name, and the gate exits **1**, not 0.

### (3) GREEN AGAIN — plant removed

```
  temp host removed.
RESULT: PASS — the package installs and boots in a fresh Laravel host.
EXIT=0
```

The only edit between runs (2) and (3) was deleting the `===PLANTED-RED===` block. Runs (1) and (3)
are the same file content.

### (4) THE FINAL SUMMARY BLOCK, with V1.4 named

```
NOT REACHED BY THIS GATE (stated so nobody reads a green run as more than it is):
  - a live Telegram connection: no account, session string, bot token or auth key is used anywhere;
  - V1.4 past the method surface: a scope obtained THROUGH the facade is unreachable here, because
    TeleframeClient::user() and ::botMtproto() guard on api id/hash/token BEFORE they construct anything,
    and that refusal is exactly what the gate asserts — so section 8 proves the catalogue, the TL registry,
    and both scopes being CONSTRUCTIBLE without any credential, not a scope the facade hands over;
  - auth.importBotAuthorization, the one call only a bot makes: it is constructed and refuses, never dialed, so the bot path
    stays structurally proven rather than proven against a real DC;
  - a non-sqlite database: the host is the stock sqlite skeleton, so the Postgres and MySQL tracks are unproven here;
  - a queue worker actually running: Notify is asserted at the call boundary, not end-to-end through a worker;
  - npm/build assets, and the dashboard views, beyond the config publish above;
  - a second host, or a host with an existing queue/cache/redis configured.

  temp host removed.
RESULT: PASS — the package installs and boots in a fresh Laravel host.
```

### (5) CREDENTIAL GUARD — `timeout -k 5 300 php bin/scan-credentials.php`

```
credential-guard: PASS with 3 receipted exposure(s) still reachable — purge them (SEC-3), then delete their line from .credential-guard-baseline
credential-guard: clean (5753 files scanned (git working tree (tracked + untracked)), min run 200, fragment on, history scanned (every commit reachable from all; 931 of 931 commits present, object set COMPLETE — not shallow, no object absent)
EXIT=0
```

The 3 accepted exposures are pre-existing, in `docs/verbatim/` and `tests/MySql/` history, and are
baseline-receipted — **not** introduced here. Nothing added to this gate is credential-shaped: the
two `FAKE_API_*` constants already in the file remained **unused**, which is the correct outcome for a
credential-free proof.

## 4. A SECOND, DISCLOSED CHANGE — the network preflight

The gate could not run at all on this machine before this change. Its preflight was a single raw
`fsockopen('ssl://repo.packagist.org', 443)`:

```
prove-host-install: cannot reach repo.packagist.org:443 — Connection timed out
  Building a real Laravel host needs the network to install Laravel itself.
  This is NOT a pass and NOT a package regression: run it where the network works,
  or pre-warm the composer cache. Nothing was proven.
EXIT=3
```

That is a **false negative**, and it is a real defect in the gate: `fsockopen()` speaks to no proxy.
This host's egress is an HTTP proxy (`HTTPS_PROXY=http://127.0.0.99:443`); `curl` and `composer`
both resolve and download through it while a raw TLS socket to the same host times out. So the gate
reported "no network" on a machine whose network was working, and proved nothing about anything.

The preflight now asks **one probe or the other**: raw socket first, then a `curl` retry that
inherits the same proxy environment composer does. This makes the gate **stricter, never looser** —
an offline machine satisfies neither probe and still exits 3, and nothing here can turn a failure
into a pass on its own because the host build below must still succeed.

**Disclosed separately from the V1.4 work because it is a different concern** and a reviewer may
want to judge it on its own.

### ENVIRONMENT CHANGE, OUTSIDE THE REPO — the composer mirror

`api.github.com` and `codeload.github.com` return **502** through this host's proxy, so
`composer create-project laravel/laravel` cannot fetch the skeleton from its dist URL. To obtain the
proof at all, the **machine's** global composer config was pointed at a mirror that serves dists from
its own host. This is operator-level environment config, **not** a repo change and **not** in the
gate:

```
composer config -g repos.packagist composer https://mirrors.cloud.tencent.com/composer
```

Undo with:

```
composer config -g --unset repos.packagist
```

**Flagging it because it was not asked for.** It is left in place deliberately: without it the gate
cannot run on this host at all. Revert it if the operator prefers a different mirror.

## 5. FENCES OBSERVED

Only `bin/prove-host-install.php` and this file were written. **No `commit`, no `git add`, no
push.** No file under `src/` was created, edited or deleted — `LiveEndpointPolicy.php` was neither
read-modified nor widened, and no method was added to `LIVE_SAFE`. No `.env` was read or written; the
throwaway host was built from `.env.example` and left deliberately unconfigured, which the gate's own
`the probe host really is unconfigured` check re-asserts on every run. **No Telegram dial**: nothing
in this gate calls `call()` on any scope, and the sole credential-shaped values in the file are the
two `FAKE_API_*` constants, which stayed unused. No `composer verify`, no bare `vendor/bin/phpunit`,
no directory-wide suite — `scan-credentials.php` (whole-tree, fast) was the only whole-tree gate run,
and `php -l` the only syntax gate. `LiveEndpointPolicy` and `tests/Live/*` were read and never run.