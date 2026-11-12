Autonomous slice in the PHP repo /home/me/Documents/projects/teleframe (branch `main`; other agents work in the SAME worktree concurrently). Read AGENTS.md first and obey it: zero `preg_*` in `src/`, never hand-edit GENERATED artifacts, modules stay plain-PHP constructible, one test class per file.

## GATE DISCIPLINE — the user's standing rule, do not break it
**The long test runs go to GitLab CI. NEVER run the full `vendor/bin/phpunit` or `composer verify` locally.** Push with `git push gitlab main`; a red pipeline is a later-cycle to-do, not a stop. Locally: `php -l`, phpstan on your paths, SHORT focused suites. Do NOT commit. Do NOT push.

## YOUR SLICE: the MTProto user-scope notify sender cannot be reached by any shipped install
You own EXACTLY: `src/Teleframe/Notify/`, `src/Teleframe/Identity/`, `src/Laravel/NotifyServiceProvider.php`, `src/Laravel/config/notify.php`, and test files under `tests/Notify/` and `tests/Identity/`.
DO NOT touch `src/Teleframe/Store/`, `src/Teleframe/Passport/`, `src/Teleframe/App/`, `src/Laravel/Providers/`, `src/Laravel/StoreBackupServiceProvider.php`, `docs/`, `CHANGELOG.md`, `docs/verbatim*`, `phpunit.xml.dist`, `bin/`.

## The finding, verified by an independent adversarial re-score
`237198e9` shipped `UserScopeTransport` as a first-class MTProto notify sender. It is honest in its own docblock that the host binds the seams. The problem is that **nothing in the package binds them and no config key selects it**, so the capability is unreachable in every shipped install:

- `grep -rn "UserScopeTransport" src/` returns exactly ONE hit: its own `class` line. `src/Laravel/NotifyServiceProvider.php` does not import it.
- `src/Laravel/config/notify.php` has **no** `transport` / `peer` / `uploader` / `user_scope` key.
- All three seams it needs are null-by-default and **none has a production implementor anywhere in `src/`**:
  - `scopeResolver` — host-only;
  - `peerResolver` — `grep -rln InputPeer src/` finds only generated schema, `MirrorTableResolver` and the facade. **No resolver ships.**
  - `uploader` (`upload.saveFilePart`) — **no uploader ships for this path.**

So: a class exists, a contract exists, tests construct it against a fake, and the capability is unreachable. That is the exact defect class this project has spent an entire cycle removing — a class that exists, a key that is read, a test that constructs the object, and a capability that is not there. The re-score called it "declared but unreachable in any shipped install" and held V1.1 at 96 instead of 100 for it.

**The honest outcome is one of two, and picking the second is a legitimate result:**
**(A) Make it reachable.** Ship a real `peerResolver` (peer resolution needs an `access_hash`, which cannot be invented offline — so this likely means a scope-backed API call, lazily, refusing loudly on failure) and a real `uploader` over `upload.saveFilePart`; add the config keys and the provider binding, with the `null`/unset default preserved. Wire it so a host selects it from config with no code.
**(B) Withdraw the claim.** If (A) is genuinely too large or would widen the attack surface, then REMOVE the capability rather than ship a class that nothing can reach — or keep the class and make its unreachability impossible to mistake for availability: the config must say the sender is inert until a host binds both seams, and the tests must prove the inert path refuses rather than silently no-ops. **Do not leave it as it is.** A third option — "reachability is the host's problem" — is only acceptable if it is stated in the class docblock AND the provider AND the config, in words an operator would act on.

## Non-negotiables
- Never dial or resolve at construction. `bin/standalone-smoke.php` must still exit 0 with no container.
- An unconfigured sender refuses LOUDLY; it never silently no-ops, because the notify module's whole purpose is that "a backup did not come in time" reaches a human.
- Never log or echo a credential value. No session string anywhere.
- Do not weaken any existing check to make something pass.

## Definition of done (run these, report the output)
1. `php -l` clean on everything you touch.
2. SHORT focused suites green: `vendor/bin/phpunit tests/Notify/ tests/Identity/ tests/Laravel/` (allowed — not the full suite).
3. `vendor/bin/phpstan analyse --level=5 src/Teleframe/Notify/` → `[OK] No errors`.
4. `grep -rn 'preg_' src/Teleframe/Notify/` → no NEW hits.
5. `php bin/standalone-smoke.php` exits 0.
6. **Prove the reachability claim, do not assert it.** If you take (A), the test must start from a CONFIG VALUE and reach a real send on the user path — that is the test that does not exist today, and its absence is the whole finding. If you take (B), the test must prove the inert path refuses and that no config value can produce a silent no-op.
7. **Falsify, and report counts**: for (A), remove the provider binding and confirm a test fails; for (B), flip the config default and confirm a test fails.

## Honest limits to record
No live Telegram run exists in this repo and every test is against fakes. Peer resolution genuinely cannot be done offline — an `access_hash` comes from a prior API call — so if you ship a resolver, say clearly that its correctness is unproven against real Telegram.

Report concisely: which option you took and WHY, the config keys added, what the reachability test actually reaches, falsification counts, gate output, and every limit.

I'll start by reading the relevant code to understand the actual state.

**Decision: option (A)** — make it reachable. Both missing seams are implementable offline-derivably (peer resolution = `messages.getDialogs` walk, which IS "a prior API call"; uploader = the `upload.saveFilePart` loop that `TelegramVault::uploadBytes` already proves). Dispatching the uploader half as a parallel sibling while I do the peer resolver + provider wiring.

Now the registration hook and the resolver:

Now the config keys:

Now the reachability test — the one that does not exist today:

Now the falsification: remove the provider binding and confirm the reachability test goes red.

All gates green. Done — reporting.

## Option taken: **(A) — made it reachable**

**Why (A) over (B):** both missing seams are implementable from what the repo already proves, so withdrawing would have been giving up on real capability. The peer resolver is "a scope-backed API call" exactly as the brief anticipated: `messages.getDialogs` — the same request `UserAccountScope::getDialogs()` already sends — is where Telegram actually hands out `access_hash`. The uploader mirrors `TelegramVault::uploadBytes()`'s proven 512 KiB / 10 MB part math.

## Config keys added (`src/Laravel/config/notify.php`)
- `teleframe.notify.transport` — `'bot'` (default, unchanged behaviour) | `'user_scope'` | unknown ⇒ `RuntimeException`
- `teleframe.notify.user_scope.dialog_limit` — 200 (`TELEFRAME_NOTIFY_USER_SCOPE_DIALOG_LIMIT`)

Provider seams (all win verbatim, all optional): `teleclient.notify.user_scope`, `…user_scope.peer`, `…user_scope.uploader`.

## New shipped classes
`DialogPeerResolver` (mine), `LazyUserScope` + `MtProtoDocumentUploader` (delegated sibling), wired in `NotifyServiceProvider::registerTransport()`.

## What the reachability test actually reaches
`tests/Notify/UserScopeTransportReachabilityTest.php` — 11 tests, all starting from a **config value**, no seam bindings, ending on dialled calls: `config(['teleframe.notify.transport'=>'user_scope'])` → container → `UserScopeTransport` → `messages.getDialogs` → peer with `access_hash '987654321'` → `messages.sendMessage` with `reply_to_msg_id`. Covers `@username`, supergroup→`inputPeerChannel`, basic group→`inputPeerChat` (no invented hash), unknown-chat refusal, no-session inertness, host-seam override, and laziness (0 resolutions until first send). `tests/Notify/PeerResolverSeamTest.php` adds 16 edge tests.

## Falsification counts
| Mutation | Result |
|---|---|
| Removed `$this->registerTransport($config)` | 11 tests → **2 assertions, 9 errors + 2 failures** (`NotificationTransportContract is not instantiable`) |
| Flipped config default `bot`→`user_scope` | 654 tests → **3 errors + 5 failures** |
| Baseline (restored) | **OK, 654 tests, 2553 assertions, 1 pre-existing skip** |

## Gate output
1. `php -l` — clean on all 9 touched files
2. `phpunit tests/Notify/ tests/Identity/ tests/Laravel/` — `OK (654 tests, 2553 assertions, 1 skipped)`
3. `phpstan --level=5 src/Teleframe/Notify/` — `[OK] No errors` (34 files)
4. `grep -rn 'preg_' src/Teleframe/Notify/` — exit 1, **no hits**
5. `php bin/standalone-smoke.php` — **exit 0**
6. Plus: plain-PHP construct verified with no container (`resolved=false` for both lazy seams).

No commit, no push, nothing outside the slice touched (diff is 207 insertions, **0 deletions**).

## Honest limits
- **Nothing here has run against live Telegram.** Every fixture is a captured reply *shape*. `DialogPeerResolver`'s "this is what `messages.getDialogs` returns" and the uploader's media shape are asserted against `TLRegistry.php` declarations — the strongest offline evidence, and no more.
- The resolver only reaches a chat **already in the account's dialog list**. It deliberately does not dial `contacts.resolveUsername`; an unresolvable chat throws naming the chat and the two fixes.
- `access_hash` staleness surfaces as a Telegram-side `PEER_ID_INVALID`, not a misdelivery — never tested live.
- **Out-of-slice finding, not fixed:** `TelegramVault::uploadBytes()` sends `total_parts` on `upload.saveBigFilePart`, but `upload.saveBigFilePart#de7b673d` in `TLRegistry.php:135` declares `file_total_parts`. My uploader sends the declared key; the vault looks wrong. `src/Teleframe/Backup/` is not mine.
- `bin/standalone-smoke.php` and `AGENTS.md` are outside my slice, so the three new classes are **not** yet listed in either. Follow-up for whoever owns them.
