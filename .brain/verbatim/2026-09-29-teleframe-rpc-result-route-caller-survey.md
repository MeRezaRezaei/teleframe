You are L2 in the Teleframe PHP/Laravel repo at /home/me/Documents/projects/teleframe. READ-ONLY task. Do NOT edit, write, or create ANY file. Do NOT commit. Report findings only.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a reportable failure; name it, never loop on it. Always exclude vendor/ from greps.

BACKGROUND
`src/Laravel/MirrorIngesterFactory::buildResultRoute()` (read the file) returns `callable(array $result, int $accountId): array{inserted:int, fkClues:list<string>}` — the mirror's MISSING RPC-RESULT ingest route. Today `build()` (the update route) is fed only by the Redis bus, so tables fed only by RPC results never get rows. The docblock argues the result route must be OPT-IN per call rather than always-on inside the client, on two grounds:
  (1) an always-on route would write rows for EVERY method the operator ever calls;
  (2) `TeleframeClient::dispatch` calls `user()` with no arguments, so the transport has no account id to scope rows with.

A grep proves `buildResultRoute()` currently has ZERO callers anywhere in the repo — it is dead code. So the key question is: WHERE COULD A REAL CALLER LIVE?

YOUR TASK — find and report the concrete, existing integration surfaces where this callable would be reachable, with file:line evidence:
1. Read `src/Laravel/Services/TeleframeClient.php` — especially `dispatch()` and the public fluent method surface (e.g. `getFullUser`, `bot()`, `fromSession()`). Does ANY public method already know the account id? How is a session/credential resolved? Is there an account-id notion available at the client level at all?
2. Survey the console commands in `src/Laravel/Console/` (there are ~17, one class per file). Which ones already perform RPC calls and already have an account id? Specifically look at any backfill/ingest/doctor/relay command.
3. Look at `src/Teleframe/Backfill/` and `src/Teleframe/Daemon/` — do they have a scope/ingester seam that already resolves per-account work and would be a natural place to invoke a result route?
4. Check the facades in `src/Laravel/` (e.g. `TF`, `Teleframe`) and any service-provider binding — is there a public, documented way a consumer app would reach this?
5. Check how `MirrorChunkSync`-style chunk sync already writes mirror facts from an RPC result (`src/Schema/Mirror/MirrorChunkDecomposer.php` and its callers) — is there ALREADY a working RPC-result→mirror write path somewhere in src/? If yes, name it: that would substantially change the framing of the defect.

RETURN, terse and evidenced:
- Whether the transport can supply an account id at the client level today (with file:line).
- A ranked list of 2-4 concrete existing call sites where a caller COULD be added, each with file:line and a one-line note on what it would take.
- Whether an existing RPC-result→mirror write path already exists (yes/no + file:line).
- Your explicit recommendation on whether wiring a caller is in scope for a small focused change, or whether shipping the tested seam and naming the caller as a gap is the honest call. Do not implement anything.

I'll start by reading the key files.

This is a key find — a seam that already calls `users.getFullUser`.

## Findings

### 1. Can the transport supply an account id at the client level? — **NO, not on the `dispatch()` path. But the client class already has an account-id notion elsewhere.**

- `src/Laravel/Services/TeleframeClient.php:61-79` — `dispatch()` calls `$this->user()->call(...)` / `$this->bot()->call(...)` with **no args**, so no account id. Docblock's claim is accurate.
- `src/Laravel/Services/TeleframeClient.php:119-135` — `user(?int $accountId = null, …)`: the id IS accepted, but it is only stamped onto `SessionData(userId:)` (line 145-149) and is **never stored on the returned `UserAccountScope`** and never exposed as a property. The scope is constructed at line 159 as `new UserAccountScope($mtproto, $sessionData)` — the id is inside `$sessionData`, not surfaced.
- `src/Laravel/Services/TeleframeClient.php:288-300` — `userFromVault()` resolves an account row and knows `$resolvedUserId` (line 289) — the *only* place a resolved account id survives next to a live scope. `bot()` (line 211) and `botMtproto()` (line 233) have **no** account id at all (bot token, not account).
- `src/Laravel/Services/TeleframeClient.php:339` — `resolveVaultAccount()`: resolution is by Telegram **user id**, whereas the mirror's scoping key is `account_id` (the `teleframe.daemon.accounts` / `telegram_accounts` row key). **These are different keys** — `AccountWorker::buildLiveScope()` at `src/Teleframe/Daemon/AccountWorker.php:279` passes `accountId: (int)($config['account_id'] ?? 0)`, so daemon config's `account_id` *is* the mirror key, but the vault path hands the *Telegram* user id to the same parameter. That conflation is itself a trap for any naive wiring.

Net: an always-on route in `dispatch()` genuinely cannot be scoped. The docblock's ground (2) holds.

### 2–3. Ranked candidate call sites

| # | Site | file:line | What it would take |
|---|---|---|---|
| **1** | `BackfillCommand` ingester seam | `src/Laravel/Console/BackfillCommand.php:214` (`$ingester = $this->resolveIngester()($accountId)`), bound at `src/Laravel/Providers/TeleframeServiceProvider.php:324-341` | Strongest. `--account=` is already the mirror `account_id` (line 79, 214). The bound callable receives `$accountId` today and only wraps it in a synthetic `messages.messages` root. Adding a second `buildResultRoute()` invocation on the same `$accountId` is a ~5-line change inside the existing factory closure — no new seam, no new key, no new argument. **But:** the batch it receives is `messages.messages`, and pages are a *history* fetch, so it would only ever see message ctors — it would not naturally produce `userFull`. The wiring is cheap; the payoff is low unless backfill also starts fetching `getFullUser`. |
| **2** | `RelayTerminal::defaultExecutor()` | `src/Teleframe/Control/RelayTerminal.php:103-127`, result at line 119 | Every outbound relay RPC result flows through exactly one line, and `RelayContext` carries `public readonly int $accountId` (`src/Teleframe/Control/RelayContext.php:16`). So the *account id is right there* next to `$result`. Would take a `$resultRoute` ctor arg + one call after line 119. Caveat: relay is a **generic** surface — blindly ingesting every relayed method's result reintroduces exactly objection (1) from the docblock, and relay traffic is tenant-remote, so it needs a method allow-list, not a blanket call. |
| **3** | `RelayVaultTerminalFactory` / `RelayFactory::terminalFor()` | `src/Laravel/Services/RelayFactory.php:48`, `src/Laravel/Services/RelayVaultTerminalFactory.php:186` | The per-account seam that binds a scope to a context. A result route injected here is per-account by construction and naturally opt-in (only accounts relayed). Same allow-list requirement as #2. |
| **4** | `PremiumProbe` (strong signal, weak payload) | `src/Teleframe/Notify/PremiumProbe.php:85-101` — `($this->call)('users.getFullUser', ['id' => $userId])` | This is the **only place in `src/` that already dials `users.getFullUser`**, the exact ctor named in the docblock. It caches a bool, discards the response, and its transport is `callable(string, array): array` (line 44) — **no account id in the signature**, so the seam would have to widen to carry one. Cheapest possible proof the route works end-to-end on a real result. |

`src/Teleframe/Backfill/` and `src/Teleframe/Daemon/` have **no** result seam: `BackfillWorker` is purely a scheduling/queue machine (zero `accountId`, zero `call(`), and `CursorStoreContract` is scoped `int $accountId` throughout but is a *cursor* ledger, not a fact writer. `DoctorCommand` (`:67-109`) has an account id but only probes sessions. `DaemonCommand:301,863` consumes the **update** mirror seam only.

### 4. Facades / public surface
`src/Laravel/Facades/Teleframe.php` + `TF.php` expose the `TeleframeClient` surface (`user`, `fromSession`, `bot`, `botMtproto`, `userFromVault`, `dispatch`, …) — **no ingest method at all**. Neither facade, nor `TeleframeServiceProvider`, nor any config key exposes `MirrorIngesterFactory` or the result route. The only public reach is a static class call in host code.

### 5. Does an existing RPC-result→mirror write path exist? — **NO.**
- `src/Schema/Mirror/MirrorChunkDecomposer.php:37` — `decomposeChunk(int $accountId, array $chunk)` is a `updates.getDifference` **response** path, not a generic RPC result. Its only caller is `src/Laravel/Console/IngestGateCommand.php:74-75` (a correctness gate), via `src/Teleframe/Ingest/MirrorChunkSync.php:32`.
- It decomposes **top-level** `new_messages` / `users` / `chats` vectors only, with no nested-source walker — it structurally cannot reach `userFull`.
- So `MirrorResultIngester` really is the first and only RPC-result route. The defect framing in the docblock is accurate.

## Recommendation

**Ship the seam, name the caller as a documented gap. Do NOT wire a caller in this change.**

Reasons:
1. **No tests reference it.** `grep -rln "ResultIngester\|buildResultRoute" tests/` returns **nothing** — the seam is not merely caller-less, it is *unproven*. Committing a caller on top of an untested seam makes any failure ambiguous.
2. **Every viable caller has a real design question attached**, not just a missing line: the relay sites need a method allow-list (or they defeat the opt-in property the shape exists to guarantee); the backfill site has the right `$accountId` but a payload that cannot produce `userFull`; the `PremiumProbe` site has the right payload but no account id in its transport signature. Each is its own small change with its own decision.
3. **The two objections in the docblock are still true and still load-bearing** — so the shape is correct as designed; the missing piece is a *product* decision (which methods are mirrored on result, per account), not an implementation gap.

The honest deliverable: the seam plus a docblock line stating explicitly that no caller exists yet and naming the three candidate surfaces. If a caller must land, the highest-value low-risk one is `PremiumProbe` (real `getFullUser` payload, opt-in by nature) — but that is its own goal, not a bolt-on.
