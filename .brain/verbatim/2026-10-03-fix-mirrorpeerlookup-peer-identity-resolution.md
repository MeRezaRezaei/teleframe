Child level L2. Repo /home/me/Documents/projects/teleframe. You MAY nest (depth 3, disjoint files). **WRITE EARLY** — three sibling lanes were just killed mid-run and left nothing.

**Your entire `src/` write surface is the ONE method `BackfillCommand::mirrorPeerLookup()`** in `src/Laravel/Console/BackfillCommand.php`.

=== THE DEFECT — reproduced LIVE against the operator's real Telegram account ===

The channel hash store exists and works (`tf_chats_access_hash`, **127 real rows landed live**).
But the lookup gates that branch on the SIGN of the id:

```php
return static function (int $peerId) use ($db, $accountId): ?array {
    if ($peerId < 0) {
        $row = $db->table('tf_chats_access_hash')...->first(['id','access_hash']);
        return ['_' => 'inputPeerChannel', 'channel_id' => $peerId, 'access_hash' => $hash];
    }
    $user = $db->table('tf_users_access_hash')...->first(['id','access_hash']);
    ...
```

**The premise is wrong.** Measured live:
- `tf_chats_access_hash`: `id=1232026269 hash=-8347482207780687720`
- `tf_dialogs`: `peer_type=3  peer_id=1232026269` — **POSITIVE**
- discovery printed: `discovered channel:1232026269 {3:1232026269, top_message:38826534}`

`DialogDiscovery` reports channels with a POSITIVE id. `-100…` is the **Bot API** convention; MTProto ids are positive. So `$peerId < 0` is never true for a channel this command produces → the channel branch is **dead code** → the id falls through to the user table, misses, and the run refuses:

    peer_without_access_hash: --peer=1232026269 cannot be crawled — this account holds no
    access_hash for peer id 1232026269 in tf_chats_access_hash / tf_users_access_hash / tf_chats

**while `SELECT * FROM tf_chats_access_hash WHERE id=1232026269` returns a row.** Confirmed twice.

=== WHAT TO CHANGE ===

**Resolve peer IDENTITY from `tf_dialogs.peer_type` (1=user, 2=chat, 3=channel), never from a sign.**
- channel → `tf_chats_access_hash` → `inputPeerChannel`
- user → `tf_users_access_hash` → `inputPeerUser`
- basic chat (`tf_chats.constructor === 'chat'`) → `inputPeerChat`, no hash needed. **KEEP the
  existing constructor gate** — `tf_chats` also carries every channel, and answering
  `inputPeerChat` for a megogroup names a DIFFERENT PEER on the wire.
- unknown → keep today's honest refusal

**Requirements:**
1. **Still accept `-1001232026269`** (Bot-API form an operator may type). Normalise to the
   positive MTProto id via a NAMED helper with a comment — not an inline expression.
2. **Never let a user id reach the channel table or vice versa** — a wrong-peer request spends
   budgeted requests and is worse than a refusal.
3. Keep `usableHash()` — a hash of `0` means "no hash" and stays refused.
4. Check `resolvePeerArgument()` (~:299-320, the array-peer path) — it duplicates this
   knowledge. Report whether they disagree; unify only if genuinely small.
5. **Read the corrected docblock at `BackfillCommand.php:36-70` FIRST** — I rewrote it to
   document a measured 80.98% history-loss defect. Do not disturb it.

=== PROOF (verbatim output each) ===
1. **RED** — a POSITIVE channel id with a row in `tf_chats_access_hash` is REFUSED today.
   Assert BOTH the refusal AND that the row exists (so it cannot pass for the wrong reason).
2. **GREEN** — resolves to `inputPeerChannel` with the hash VALUE from the DB, asserted.
3. Sign is no longer the discriminator: `peer_type=3` → channel table, `peer_type=1` → user
   table, and neither id ever reaches the other's table.
4. `-1001232026269` still resolves; a `0` hash is still refused.
5. The constructor gate survives — a `channel` ctor row is NOT answered `inputPeerChat`.
6. `timeout -k 10 900 vendor/bin/phpunit tests/Console` — green.
7. `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — `[OK] No errors`;
   `php -l`; `git diff --stat`.

=== RULES ===
- **NO live Telegram. NO `.env` reads. NO live gate.** I run live.
- Do not commit/push. Working tree only.
- Timeout syntax: `timeout -k 5 20 php -l file` — the DURATION goes right after the flags, or
  `timeout` eats the tool's own flags.
- `src/Laravel/` is regex-allowed; prefer string functions, matching the file.
- Heavy comment style — explain WHY the sign is not the discriminator.

=== RETURN ===
The change, how you resolve identity, whether the array-peer path disagreed, and all 7 proofs
with exact command + verbatim output tail.

I'll start by reading the target file and the corrected docblock.

File is dirty (residue from killed lanes). Let me read the docblock and the target method first.

Now let me establish the baseline before touching anything.

Now I'll write the RED test first.

Now the RED run — the defect reproduced offline:

RED confirmed. Now the fix:

Now the rest of the closure body:

Now update the two docblocks that still state the wrong premise:

Now the `resolvePeerArgument()` docblock — the disagreement check (requirement 4):

The defect is fixed — the RED test now falls through to the refusal's absence. Invert it into the GREEN proof:

All 5 green. Now the full Console suite:

Two of these are mine. First, the chat branch must be gated by identity, not only by constructor:

Now update the two pre-existing fixtures that encoded the sign premise:

Now the discovery-persist test whose channel now correctly resolves:

Clean on re-run — the previous output was a flaky run. Confirming stability:

Hunks exist outside my write surface — checking who wrote them:

Another lane is writing the same file concurrently (`valueClues`, not mine). Re-verifying current state:

## The change

`mirrorPeerLookup()` no longer branches on `$peerId < 0`. Two **named local helpers** inside the method, then a three-way dispatch:

- **`$mtprotoPeerId`** — normalises `-1001232026269` → `1232026269`. Safe *only because* MTProto ids are positive, so a negative int cannot be an MTProto id — it can only be the borrowed Bot API prefix. Non-`-100`/non-digit input is returned **unchanged**, so it still gets the honest refusal rather than a fabricated id that might match a real peer.
- **`$peerIdentity`** → `'user' | 'channel' | 'chat' | ''`. Primary source `tf_dialogs.peer_type` (1/2/3) — keyed `(account_id, peer_type, peer_id)`, the same triple `DialogDiscovery::entry()` builds a peer from, i.e. the database has already classified this id and the lookup **reads** it instead of re-inferring it from arithmetic. Fallback when no dialog row exists: `tf_chats.constructor` (`channel`/`channelForbidden` → channel, `chat` → group), because a group the account left long ago is still addressable without a dialog row — that is how this branch resolved before, and dropping it would have been an unasked-for regression.

Then: `channel` reads **only** `tf_chats_access_hash`; `user` reads **only** `tf_users_access_hash`; `chat` is gated **twice** (`$identity === 'chat'` *and* `constructor === 'chat'`); unknown → refusal. `usableHash()` untouched.

Two load-bearing details:

- **The user-row veto.** Inside the constructor fallback, a `tf_chats` row saying `chat` is not enough if a `tf_users_access_hash` row also claims that id: the user row is positive evidence the id is a user, and a user row with unusable hash means *unknown*, not *group*. Without it, `test_a_user_row_with_a_zero_hash_is_refused…` fell through to `inputPeerChat` — the suite caught it.
- **Identity is resolved once** into `$identity`, not re-queried per branch, so no future edit can make two branches disagree about what the peer is.

## Requirement 4 — did the array-peer path disagree?

**No code disagreement; yes, a docblock disagreement.** `resolvePeerArgument()` contains **no** sign logic — it returns arrays byte-identical and delegates identity wholesale to `$peerForId`. But its docblock (`:304`) restated the same false premise: *"negative = channel/broadcast, positive = user or basic group"* — the defect stated in a second place, where the next reader would have trusted it. Unification was therefore genuinely small and docblock-only: it now states that the method does **not** infer type, names `mirrorPeerLookup()` as the single owner, and quotes the old sentence as the false one. No code changed there.

I did **not** disturb the corrected docblock at `:36-70` — verified intact.

## Proofs

**1. RED — defect reproduced offline** (`timeout -k 10 600 vendor/bin/phpunit tests/Console/BackfillPeerIdentityTest.php`, pre-fix):
```
.\.\.\FF.. 6 / 6 (100%)

1) …::test_a_positive_channel_id_with_peer_type_three_resolves_to_input_peer_channel
Expected status code 0 but received 1.

2) …::test_peer_type_selects_the_table_and_a_peer_never_reaches_the_other_table
peer_type 3 is a channel
-'inputPeerChannel'
+'inputPeerUser'

Tests: 6, Assertions: 19, Failures: 3.
```
The `.` in slot 1 was `test_defect_a_positive_channel_id_with_a_stored_hash_is_refused_today` **passing**: it asserted the refusal *and* asserted `SELECT … tf_chats_access_hash WHERE id=1232026269` returns `-8347482207780687720`, so it could not pass for a missing hash. Note failure 2: pre-fix a `peer_type=3` channel was answered `inputPeerUser` **with the decoy row's hash** — the wrong-peer leak, caught in the act. That characterisation test was then deleted (its precondition assertion is preserved inside the GREEN test) rather than left pinning the bug.

**2. GREEN** — resolves to `inputPeerChannel`, `channel_id = 1232026269`, `access_hash = '-8347482207780687720'` read off the recorded `messages.getHistory` `peer` param — the wire, not a log line.

**3. Sign is no longer the discriminator** — both peers carry a **decoy row** in the other's table with a distinguishable hash. `peer_type=3` → `inputPeerChannel` + the channel hash (decoy `-111…`/`222…` never read); `peer_type=1` → `inputPeerUser` + the user hash. Bidirectional, and it is exactly the assertion that failed pre-fix.

**4.** `-1001232026269` resolves to the *same* peer and same hash; `access_hash = 0` in a second account still refused with `PEER_UNRESOLVED`.

**5.** Constructor gate survives: `peer_type=3` + `constructor='channel'` + **no hash row** → refusal, never `inputPeerChat`; and `peer_type=2` + `constructor='chat'` → `inputPeerChat` (a gate that refuses everything would fail).

**6.** `timeout -k 10 900 vendor/bin/phpunit tests/Console` → `OK (88 tests, 451 assertions)`, exit 0. Green on three consecutive runs. (`tests/Backfill` also green: 32 tests, 116 assertions.)

**7.**
```
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
 [OK] No errors
timeout -k 5 20 php -l src/Laravel/Console/BackfillCommand.php → No syntax errors detected
  (same for all three test files)

 src/Laravel/Console/BackfillCommand.php        | 302 +++++++++++++++++++++----
 tests/Console/BackfillCommandTest.php          |  51 +++--
 tests/Console/BackfillDiscoveryPersistTest.php |  65 +++--
 3 files changed, 343 insertions(+), 75 deletions(-)
?? tests/Console/BackfillPeerIdentityTest.php   (396 lines, new)
```

## Two things you should know

**A sibling lane is writing `BackfillCommand.php` right now.** Hunks at `:968`, `:1064`, `:1350` (`mirror value clue:` / `valueClues`) are **not** mine — `git diff` shows them alongside my hunks, and `tests/Console/ValueClueReachesOperatorOutputTest.php` appeared mid-task. Write-write collision on my file. Right now the two coexist (lints, phpstan clean, 88 green), but if that lane rewrites the file wholesale my change is at risk. I staged nothing and committed nothing.

**One flaky full-suite run** mid-task reported 36 errors / 8 risky with *"Test code or tested code did not remove its own error handlers"*, then passed identically on two reruns. That signature is cross-process handler leakage, consistent with the concurrent lane — not with my change. Reporting it rather than hiding it.

**Two pre-existing fixtures asserted the defect and had to be corrected** (test-side only): `test_a_numeric_peer_is_resolved_from_the_shipped_mirror_hash_before_the_wire` seeded a **negative** id in `tf_chats_access_hash` and nothing else — a shape no shipped write path can produce, since `DialogDiscovery` stores channels positive; it is now seeded as the mirror actually writes it (`tf_dialogs` `peer_type=3`, `tf_chats` ctor `channel`, positive id). And `test_a_channel_row_is_not_mistaken_for_a_basic_group` asserted the discovered channel stays **refused** — true only because of the dead branch. It now asserts the channel resolves *as a channel*, which makes it a real test of the constructor gate instead of a test of a bug.
