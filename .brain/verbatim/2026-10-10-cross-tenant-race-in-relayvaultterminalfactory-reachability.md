You are an L3 READ-ONLY reachability triage lane in the repo /home/me/Documents/projects/teleframe (a Laravel PHP package: Telegram MTProto client + a "relay" control plane that seats RPCs against a chosen account).

## ABSOLUTE RULES (violating any is a FAILURE)
- NEVER edit/create/stage/commit/revert/stash/checkout any file. Read + static reasoning only.
- NEVER run migrations, NEVER run `php artisan teleframe:*`, NEVER write to a DB, NEVER open a network connection.
- You MAY write throwaway probe scripts to /tmp ONLY.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40s. Exit 124 is a NAMED FAILURE you must report, not retry silently.
- Do NOT `composer install` or run the full phpunit suite.

## WHY THIS LANE EXISTS
A prior wave produced ~27 CRITICAL/HIGH findings. Priority = blast-radius x REACHABILITY. Reachability is UNPROVEN. Your job: CAN A SHIPPED, CONFIGURED-BY-DEFAULT ENTRY POINT ACTUALLY REACH IT? Triaging REACHABILITY, not re-verifying. This lane has exactly ONE finding, but it is potentially the most severe in the whole set (cross-tenant), so be rigorous.

## METHOD
(a) Find the shipped entry point — an HTTP route, an artisan command, a daemon loop.
(b) Walk the call graph from that entry to the defect. Quote each hop (file:line).
(c) Find any guard / feature flag / default config that short-circuits it.
(d) Verdict REACHABLE / UNREACHABLE / REACHABLE-ONLY-WITH-NON-DEFAULT-CONFIG; for REACHABLE give exact config + concrete user action; quote the guard or say plainly none found.

## KEY CONTEXT — read these defaults, they decide the verdict
src/Laravel/config/teleframe.php:
- `relay.enabled` => env('TELEGRAM_RELAY_ENABLED', false) — DEFAULT FALSE.
- `relay.vault_terminal.enabled` => env('TF_RELAY_VAULT_TERMINAL', false) — DEFAULT FALSE.
- `relay.listen_host` default '127.0.0.1', `relay.port_base` default 0.
Routes: src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php has `accounts/{id}/switch` => RelaySwitchController@store, plus presence/ticket routes. Read the whole file including its middleware/prefix group and any auth middleware.
Bindings: src/Laravel/Providers/TeleframeServiceProvider.php:560 registers `RelayVaultTerminalFactory` as a singleton — read that closure for what config gate it checks (it may construct only when the flag is on).

## YOUR ONE FINDING

**C1** `src/.../RelayVaultTerminalFactory.php:177-187` (search the exact path — likely src/Laravel/Services/ or src/Teleframe/Control/) — the dispatch path reads the relay CONTEXT and its GENERATION non-atomically, and gates the "re-seat" on GENERATION ALONE; so a read that straddles a concurrent account switch seats a STALE context but records the NEW generation => CROSS-TENANT RPCs execute against account A while the ACTIVE account says B.

Tasks:
1. Read the file completely. Quote lines 150-220 verbatim with real line numbers.
2. Establish the exact chain: what reads the context, what increments the generation, what performs the re-seat, and what executes the actual RPC (`call()` on a bound client?). Quote each.
3. Establish the CONCURRENCY precondition honestly: two concurrent requests must interleave. Is there any lock (mutex, DB row lock, PSR-16 CAS, atomic compare-and-swap) around the context read + generation write? If there IS one, C1 is UNREACHABLE — quote the lock. If there is NOT, C1 requires (i) the feature enabled and (ii) two overlapping requests.
4. Determine WHO can issue those two concurrent requests. Quote the switch route and the dispatch/terminal route. Is there any per-account serialisation (single worker, queue with one consumer, session affinity)?
5. State the exact config for REACHABLE: which env vars, and what a user does (two browser tabs? a scripted switch + RPC?).
6. BLAST RADIUS if reachable: cross-tenant RPCs — can account A's session make calls as account B (sending messages, reading chats)? Quote what the terminal can actually invoke (read-only enforcement is `TELEFRAME_RELAY_READ_ONLY_ENFORCE` default TRUE — does that cap the damage to reads? Quote where it is enforced).

## DELIVERABLE — return ONLY this, no preamble
A single markdown table row:
| id | verdict | shipped entry point (file:line) | guard found (quoted) or "none found" | config + concrete user action that triggers it | blast radius |
Then:
- **REFUTED**: state plainly if you refuted reachability, and why.
- **WEAK EVIDENCE**: which hop you could not prove.
Quote code for the verdict, including the exact default config values you relied on.

I'll start by locating the file and reading it completely.

Now the provider binding, routes, and the switch controller.

Now let me find who consumes `dispatch()` and check the config defaults.

Key question forming: the shipped singleton factory has `scope = null` (global keys), but the switch route writes a tenant-scoped key. Let me verify who writes the global keys.

Critical: no shipped code writes the GLOBAL keys. Let me verify this and the read-only enforcement.

Confirmed the provider does **not** pass `scope:`. Let me verify the read-only enforcement and check docs for any shipped global-key writer.

Two more checks: ticket mint read-only intent, and daemon concurrency.

## | id | verdict | shipped entry point (file:line) | guard found (quoted) or "none found" | config + concrete user action that triggers it | blast radius |

| **C1** | **UNREACHABLE** (shipped) — defect logic is real, but **no shipped code ever populates the key the shipped factory reads**, so dispatch dies at the null-context throw before the generation gate is ever evaluated. Becomes reachable only if a **host writes `RelayActiveAccount::switchTo()` in its own application code** (no shipped caller) **plus** two processes overlap. | `src/Laravel/Console/RelayCommand.php:160-185` (`teleframe:relay --socket=websocket`) builds `new VaultMtprotoAnswerer($vaultFactory->dispatch(), …)`. The only `RelayVaultTerminalFactory` in `src/` is the provider singleton: `src/Laravel/Providers/TeleframeServiceProvider.php:575-584`. | **A guard exists, and it is structural: a hard key-scope mismatch.** Provider does **not** pass `scope:`, so `$scope = null` (ctor default, `RelayVaultTerminalFactory.php:105`) ⇒ `currentContext()` → `activeAccount->current()` → `currentFor(SCOPE_GLOBAL)` → key `relay:active:account` **unsuffixed** (`RelayActiveAccount.php:176`, `:207-212`). The only shipped writer is `RelaySwitchController.php:50` `switchFor($this->scopeId($request), …)` whose scope is `User::class.'#'.getKey()` (`:80-85`) ⇒ writes `relay:active:account:<owner>`. **Different key.** `grep -rn "switchTo(" src/` returns **zero non-comment callers**. Result — `RelayVaultTerminalFactory.php:180-182`: `if ($ctx === null) { throw new RuntimeException('relay vault terminal: no active account — call RelayActiveAccount::switchFor first'); }` fires **before** line 184's generation gate. **No lock is present or needed to stop it — the path is dead.** | **Would require:** `TELEGRAM_RELAY_ENABLED=true` **AND** `TF_RELAY_VAULT_TERMINAL=true` **AND** `TF_RELAY_RSA_KEY` (≥2048-bit) **AND** `teleframe.relay.accounts[]` **AND** `--socket=websocket` **AND — the blocker — host code calling `RelayActiveAccount::switchTo()`**, then two processes interleaving: the `teleframe:relay` daemon mid-`dispatch()` while a separate web worker switches. Two browser tabs are **not** the trigger — the daemon loop is single-threaded (`RelayCommand.php:274-282`, no fork/thread). | If a host did call `switchTo()`: **cross-tenant MTProto against the stale account's session.** Executes `RelayVaultTerminalFactory.php:201-204` `relay->send(new RelayMessage(OUTBOUND, $method, $params), $terminal)` → `RelayFactory::terminalFor($ctx)` → bound client `call()` — i.e. **any catalogued MTProto method** as account A. **Capped to READS by default:** provider injects `ReadOnlyScope` (`:579`) so `:217-224` wraps in `ReadOnlyVaultDispatch`; `mustRefuse()` finds daemon `scope->isReadOnly()===false` (no request frame) and falls through to the grant registry (`enforce` defaults **true**, `:582`), fail-closed on undeterminable grant. A session-backed dashboard user gets a read-only ticket (`RelayTicketController.php:122-128`, `session_minted_tickets` default **true**), so writes are refused with `READONLY_SCOPE_FORBIDDEN` and residual damage is **confidentiality only** — `messages.getHistory`, `users.getFullUser`, `contacts.resolveUsername` against A while the UI shows B. |

### The decisive quote — defect lines 176-195 verbatim

```php
176:        $inner = function (string $method, array $params, ?array $ticketGrant = null): array {
177:            $ctx = $this->currentContext();
178:            $generation = $this->currentGenerationScoped();
179:
180:            if ($ctx === null) {
181:                throw new RuntimeException('relay vault terminal: no active account — call RelayActiveAccount::switchFor first');
182:            }
183:
184:            if ($generation !== $this->seatedGeneration || $this->terminal === null) {
185:                $this->relay = $this->factory->forAccount($ctx);
186:                $this->terminal = $this->factory->terminalFor($ctx);
187:                $this->seatedGeneration = $generation;
188:
189:                $this->logger?->info(sprintf(
190:                    'relay vault terminal: seated account id=%d (dc=%d) at generation %d',
191:                    $ctx->accountId,
192:                    $ctx->dcId,
193:                    $generation,
194:                ));
195:            }
```

The race is **correctly characterised**: `$ctx` (177) and `$generation` (178) are two independent PSR-16 reads, and line 187 stamps the **new** generation against the **old** context. I found **no lock** — `grep -rniE "lock|mutex|flock|semaphore|compareAndSet"` across `RelayVaultTerminalFactory.php`, `RelayActiveAccount.php`, `RelayFactory.php`, `RelayTerminal.php`, `AccountRelay.php` returns exactly one hit, a *docblock* at `RelayActiveAccount.php:59`. `bumpGeneration()` (`:131-153`) is an atomic INCR — but that protects the **writer**, not the reader's two-read pair, which is the actual defect.

### Config defaults I relied on

```
src/Laravel/config/teleframe.php:243:  'enabled'      => env('TELEGRAM_RELAY_ENABLED', false),
src/Laravel/config/teleframe.php:244:  'listen_host'  => env('TELEGRAM_RELAY_LISTEN_HOST', '127.0.0.1'),
src/Laravel/config/teleframe.php:245:  'port_base'    => (int) env('TELEGRAM_RELAY_PORT_BASE', 0),
src/Laravel/config/teleframe.php:256:  'enabled'      => (bool) env('TF_RELAY_VAULT_TERMINAL', false),
src/Laravel/config/teleframe.php:290:  'enforce'      => (bool) env('TELEFRAME_RELAY_READ_ONLY_ENFORCE', true),
src/Laravel/config/teleframe.php:298:  'session_minted_tickets' => (bool) env('TELEFRAME_RELAY_READ_ONLY_SESSION_TICKETS', true),
src/Laravel/config/teleframe.php:304:  'undetermined_grant'     => (string) env('TELEFRAME_RELAY_READ_ONLY_UNDETERMINED', 'readonly'),
```

Switch route and its stack — `DashboardRoutes.php:93` inside the group at `:58-69` (`middleware => [...(web, auth), 'tg.readonly']`):

```php
 93:            $router->post('accounts/{id}/switch', [RelaySwitchController::class, 'store'])->whereNumber('id')->name('teleframe.accounts.switch');
```

---

## REFUTED

**Yes — reachability is refuted, and not marginally.** The shipped switch route and the shipped terminal factory operate on **two disjoint PSR-16 key namespaces**, so the dispatch can never reach line 184 in a default install; it throws `RuntimeException('… no active account …')` at `:181` first. `switchTo()` — the *only* writer of the global keys the factory actually reads — has **zero non-comment callers in `src/`** (grep-verified; the only hits are `tests/`). The `switchFor()` path the dashboard exercises writes `relay:active:account:<owner>` and the factory never looks there.

Note this refutation cuts **against** the package's own docs, which describe the switch as re-pointing the shared relay (`tg.blade.php:189-205` posts to `switch_url`, then re-dials). With shipped wiring that path cannot seat anything — a live correctness/usability defect, but **the opposite of a cross-tenant one**.

I also **do not** grant reachability on "two browser tabs": the daemon is a single-threaded `while` loop with no fork/thread/parallel primitive. A genuine interleave needs a **separate web worker process** switching while the daemon is mid-dispatch — which presupposes the `switchTo()` call that doesn't exist.

**C1 should be downgraded from CRITICAL to a latent defect**, with the accurate framing: *the generation gate is not a valid CAS on a two-read context read; the shared singleton (`src/../RelayVaultTerminalFactory.php:65-69`, `$relay`/`$terminal`/`$seatedGeneration` as mutable instance state) is not safe for concurrent or re-scoped writers, and the guard that currently protects it is an accident of a key mismatch rather than a designed invariant.* That mismatch is one line of host wiring away from closing.

## WEAK EVIDENCE

- **The `switchTo()`-in-host-code path is unproven by construction** — reachability there depends on application code I cannot see. I proved only its absence from `src/`, `tests/`, and `docs/`; I did not audit arbitrary host apps.
- **Concurrency precondition is reasoned, not demonstrated.** No fork/thread was found in `WebSocketRelayServer.php`, `RelayServer.php`, `RelayListener.php`, or `RelayCommand.php`; I read the loop structure, but did not trace socket-read callbacks for any re-entrancy path that could interleave *within* the daemon process. A single `read()` returning multiple frames, or a signal handler re-entering the factory, would change this.
- **Cache store is unproven.** I confirmed `bumpGeneration`'s `instanceof Repository` → `increment()` branch (`RelayActiveAccount.php:135-141`) is atomic **only** on a Redis-backed Laravel store; the plain-PSR-16 fallback (`:143-150`) is a best-effort CAS the class itself documents as having a lost-bump window. Which store a host runs determines the *generation* half of the race, though not the verdict.
- **Read-only cap is config-dependent and I read only the shipped branch.** `mustRefuse()` fails **open** in two documented ways — `enforce=false` (`:582` default true) and `undetermined_grant='allow'` (`:304` default `'readonly'`). With a session-less host or either flag flipped, blast radius escalates from reads to **writes as the wrong tenant**.
