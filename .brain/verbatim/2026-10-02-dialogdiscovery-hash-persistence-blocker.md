Child level L2. Repo /home/me/Documents/projects/teleframe.

DO NOT NEST. Work solo. You are READ-HEAVY: produce a REPORT with a fix plan.
Touch NOTHING. Do not edit, commit, or push. Probes under /tmp only.

=== WHAT I MEASURED LIVE, and why it matters ===

With the operator's real account, `php artisan teleframe:backfill --discover` now WORKS —
it prints real peers:

    discovered channel:1915503741 {3:1915503741, top_message:12424}
    discovered channel:1313670200 {3:1313670200, top_message:114095}
    flood_wait 26s on messages.getDialogs — sleeping
    discovered user:8329480050 {1:8329480050, top_message:103356}
    ...

**But it persists NOTHING.** After the run:

    tf_channels             = 0
    tf_users_access_hash    = 0
    tf_chats                = 0
    tf_messages             = 0
    tf_dialogs              = 0

That is the whole remaining blocker on the operator's acceptance criterion
(`SELECT COUNT(*) FROM tf_messages` non-zero). The wire works; the data does not land.

=== THE QUESTION TO ANSWER ===

**Why does `DialogDiscovery` compute the `access_hash` for every discovered peer and then
throw it away?**

Start at `src/Teleframe/Backfill/DialogDiscovery.php` — `accessHashIndex()` (~:126-143)
builds `[userId => access_hash]` and `[chatId => access_hash]` from the dialogs response's
companion `users`/`chats` vectors, and `entry()` (~:165-178) emits the correct
`inputPeerChannel` / `inputPeerUser` / `inputPeerChat` shapes with the hash inline.

Determine:

1. **Where do those hashes GO?** Trace every consumer of `DialogDiscovery`'s output.
   `BackfillCommand::fetchDialogsPage()` (~:140-150) feeds it — what does it do with the
   result? Print and discard? Read the real code path to the end.

2. **Does the mirror have a home for them?** The shipped DDL HAS the columns —
   `tf_channels.access_hash` (2026_09_14_200003:63), `tf_chats.access_hash`
   (2026_09_14_200002:89), `tf_users_access_hash.access_hash` (2026_09_14_200001:104) — and
   the account is already a catalogued writer for `tf_chats` and `tf_users`
   (`src/Schema/schema/mirror-catalog.json`, entries `tf_chats`, `tf_users`, plus declared
   `sources` edges like `users.getUsers`, `messages.getDialogs`). So **why are they zero?**
   Is it (a) discovery never routes the page into the ingester, (b) the catalog lacks a
   `sources` edge for the dialogs page, (c) the decomposer drops the peer half, or (d)
   something else? Name the EXACT line where a discovered hash fails to become a row.
   This is the crux — an earlier extraction lane established that `tf_messages` itself has
   NO `sources` edge and therefore can never be produced by an RPC result, only by the
   `UpdateIngestor` envelope path. Establish whether the same is true for these three tables.

3. **What is the MINIMAL correct fix?** Options to weigh, with evidence for each:
   - route the dialogs page through the existing `MirrorResultIngester` /
     `TeleframeServiceProvider` envelope writer that `BackfillCommand` already uses for
     `messages.messages`;
   - declare the missing `sources` edges in `mirror-catalog.json` so the walker can reach
     the tables;
   - write the discovered hashes directly.
   Prefer whatever reuses an existing seam over a new one. Note that
   `tests/Console/BackfillCollectionArgsTest.php:219` already proves `tf_saved_dialogs`
   places, so the result-ingester seam demonstrably works — establish why the dialogs page
   does not use it.

4. **Would fixing this unblock `tf_messages`, or only the hash tables?** Be honest and
   specific. Getting hashes into the DB unblocks `--peer` (my `resolvePeerArgument`), but
   `tf_messages` needs the history pages themselves to be ingested. Determine whether
   `--full` would then land `tf_messages` rows, or whether a second defect blocks that.
   **These are two separate gates; say which one your fix closes.**

5. **Rank the remaining work** to get `SELECT COUNT(*) FROM tf_messages` non-zero, as an
   ordered list of minimal changes with file:line.

=== HARD CONSTRAINTS ===
- **DO NOT touch live Telegram. DO NOT read `.env`. DO NOT run any live gate.** The live
  evidence is what I give you above; work from it. `vendor/bin/phpunit` is fine.
- Do not edit, commit, or push. `/tmp` probes only.
- Every command carries a timeout: `timeout -k 5 <secs> <cmd>`.
- Zero-regex rule: `src/Core/*` and `src/Teleframe/*` are strictly zero-`preg_*`;
  `src/Laravel/`, `src/Schema/`, `src/Bot/` are allowed. Flag any recommended fix that
  would violate this.

=== RETURN ===
Answers to 1-5 with `file:line` evidence, each claim marked MEASURED (read from code) or
INFERRED. Then the single change that should be made first, and — plainly — whether the
operator's acceptance criterion is one fix away or several. Do not claim the live run will
work; you cannot prove that.

I'll start by reading the core files in the chain.

Key structure is clear. Now the ingester seam and the mirror catalog.

Now the mirror catalog — the crux question 2.

Now the envelope path: `UpdateIngestor` + decomposer.

Now let me empirically prove the walker cannot reach these tables. Probe in /tmp.

Major finding: `channel` → `tf_chats`, and `tf_channels` is **not a catalog table at all**. Let me verify the children wiring.

Let me confirm the current test baseline is green, so I can separate "second defect" from "already broken".

Baseline green. Now checking two more things: the `tf_messages` key claim vs DDL, and `getDialogsPage`.

Now let me test whether a `sources` edge fix would actually work — patched catalog in /tmp, repo untouched.

Critical: channel's `access_hash` produced **no row** even with edges. Let me pin down why.

Let me check for a second defect on the tf_messages path.

Now let me trace the `--full` write path end-to-end to see whether tf_messages would land.

Now the decisive question: does *any* code path write `tf_users`/`tf_channels`?

I have everything. Let me verify the one remaining claim — that the dialogs page never reaches any writer.

Investigation complete. Report below.

---

# Report: why the discovered `access_hash` never lands

## 1. Where the hashes go

**MEASURED.** They are consumed *as request parameters* and then dropped. The full chain:

- `BackfillCommand.php:186` — the discovery `$fetch` closure calls `fetchDialogsPage()`, which returns the **raw `messages.getDialogs` response** (`:916` → `UserAccountScope::getDialogsPage()`, `src/Core/Services/UserAccountScope.php:261-270`).
- `DialogDiscovery.php:82` — `accessHashIndex($response)` folds the response's `users`/`chats` vectors into `[id => hash]` maps (`:126-143`).
- `DialogDiscovery.php:165-174` — `entry()` inlines the hash into `inputPeerUser` / `inputPeerChannel`. **This is the only purpose the hash ever serves.**
- `BackfillCommand.php:198-201` — the sole consumer: `$inputPeers[$entry['key']] = $entry['peer']; $keys[] = $entry['key'];`
- `BackfillCommand.php:199` → `:484` → `fetchPage()` (`:889-897`) — the hash is spent on the **wire** as `getHistory`'s `peer` argument.

**The raw response dies at `DialogDiscovery::discover()`'s return.** `discover()` returns only `list<array{key, peer, peer_type, peer_id, top_message, date}>` (`:54`, `:116`) — the `users`/`chats` vectors are function-local. `BackfillCommand` is the **only** caller in `src/` (verified by grep), and at `:198-201` it iterates `$discovered` and never touches the page.

There is **no write of any kind** on the discovery path. `--discover` returns `SUCCESS` at `:205-207` *before* `runQueue()`. The hashes are never persisted, and that is not a bug in the discovery code — the page was **never handed to a writer**.

## 2. Does the mirror have a home? — the exact failure line

The DDL columns exist as you described (verified: `tf_channels.access_hash` at `2026_09_14_200003:63`, `tf_users_access_hash.access_hash` at `200001:107`, `tf_chats_migrated_to.access_hash` at `200002:89`). But **the catalog is the gate, and the catalog is empty here.**

**MEASURED — the crux answer is (a) AND (b), and (c) is also true. Three independent gaps:**

**(a) The dialogs page never reaches an ingester.** The result-mirror route exists and is proven (`MirrorIngesterFactory::buildResultMirror():235`, `MirrorResultIngester::ingest():79`). But its only callers are `mirrorAccountProfile():679` and `mirrorAccountCollections():765`, driven by the **constant list** `ACCOUNT_COLLECTION_METHODS` (`:86-91`) — four names, `messages.getDialogs` **not among them**. `fetchDialogsPage()` returns the page to `DialogDiscovery` and stops. There is no `$mirror('messages.getDialogs', $page, $accountId)` call anywhere.

**(b) The catalog declares no `sources` edge that the walker could follow.** Only **14 of 36** catalog tables declare `sources` (`mirror-catalog.json`), and **none** is `users.getUsers` or `messages.getDialogs`. I probed the real catalog against the real layer-227 scheme:

```
walker facts for messages.dialogs page: 0
walker facts for users.getUsers  page: 0
tableForCtor(user)   = tf_users      ← the table IS registered
tableForCtor(channel)= tf_chats      ← note: tf_chats, NOT tf_channels
tableForCtor(dialog) = tf_dialogs
```

**The tables are registered; only the EDGES are missing.** `MirrorNestedSourceWalker::walk()` (`src/Schema/Mirror/MirrorNestedSourceWalker.php:74`) iterates **only** `$this->catalog->nestedSourcesFor($ctor)` — "it never guesses an edge" (`:15-17`). With no edge, a dialogs page yields zero facts and `inserted: 0`. This is also a **third** gate: `MirrorResultPolicy::DEFAULT_METHODS` (`MirrorResultPolicy.php:76-84`) does not admit `messages.getDialogs`, so even a wired call would return `mirrored: false` (`buildResultMirror():241-246`).

**Answering your prior-lane question directly: `tf_messages` has no `sources` edge and neither do these three.** That is why the message write path is a *hand-authored envelope route*, not a catalog walk.

**(c) The decomposer drops the peer half — and here is the surprise.** With `sources` edges patched in a `/tmp` catalog copy, the walker then works:

```
walker facts: 4
ROW tf_users:            {"id":8329480050}
ROW tf_users_access_hash:{"id":8329480050,"access_hash":"11111111111111"}   ← user hash LANDS
ROW tf_chats:            {"id":1915503741}                                   ← channel hash ABSENT
ROW tf_dialogs:          {"peer_id":1915503741,"top_message":12424}
```

**The user's hash lands. The channel's does not.** Reason: `Naming::CTOR_DOMAIN_OVERRIDES` maps `channel` → `channels` (`Naming.php:129-132`) for the *generator*, but the committed catalog routes the `channel` ctor to **`tf_chats`**, whose children are only `migrated_to`, `admin_rights`, `default_banned_rights` (**no `access_hash`**). `tf_channels` is **not a catalog table at all** — grep finds it only in migrations, models, `TgController`, and `BackfillCommand`'s own lookup. So the channel hash has **no column to land in on the curated surface**.

**This is the deepest finding, and it is a genuine second defect.** `mirrorPeerLookup()` (`BackfillCommand.php:322-334`) reads `tf_channels` for negative ids — **a table that no code path in `src/` ever writes.** The lookup is structurally unfillable for channels today.

Also note `tf_chats.access_hash` at `200002:89` is on the **`tf_chats_migrated_to` child table**, not on `tf_chats` itself — the parent table has no such column (`200002:48-64`).

## 3. Minimal correct fix

**Reuse the existing seam: route the dialogs page through `buildResultMirror()`.** All three options weighed:

| Option | Verdict |
|---|---|
| Route through `MirrorResultIngester` | **Best.** Seam exists, proven, one write path, no new code. |
| Declare `sources` edges in catalog | **Necessary too** — a route with no edge writes nothing. Not sufficient alone. |
| Write hashes directly | **Rejected.** New write path, duplicates the decomposer, drifts. |

But this requires **three** coordinated changes, not one:

1. **Catalog edges** — add `{"ctor":"messages.dialogs","field":"users"}` → `tf_users`; `{"ctor":"messages.dialogs","field":"chats"}` → `tf_chats`; `{"ctor":"messages.dialogs","field":"dialogs"}` → `tf_dialogs`. *Verified working* — my patched `/tmp` copy passed `assertNestedSources` and produced correct rows.
2. **Policy admission** — add `'messages.getDialogs'` to `MirrorResultPolicy::DEFAULT_METHODS` (`:76-84`).
3. **Call site** — one line in `BackfillCommand`, e.g. inside `fetchDialogsPage()` (`:910-927`) or a new `mirrorDialogsPage()` mirroring `:695`. **A caller inside the discovery loop is required** — hooking only `fetchDialogsPage` would also mirror retried-after-flood pages (harmless, idempotent upserts, but worth noting).

**This reuses the exact seam `BackfillCollectionArgsTest.php:219` proves works.** The dialogs page does not use it for a documented reason at `MirrorIngesterFactory.php:224-227` — *"BackfillCommand was rejected for fetching a message-history page"* — that decision was about the **history page** (correctly, it carries no declared nested source). The **dialogs page is a different payload entirely**, and that rejection was never revisited for it.

**Zero-regex:** all proposed edits are in `src/Laravel/` and `src/Schema/` — both **allow-listed**. No violation. `DialogDiscovery.php` needs no change.

**And the channel gap is separate.** Even fully fixed above, `tf_channels` stays empty and `mirrorPeerLookup():324` stays unfillable for negative ids. Closing it needs a catalog decision (route `channel` → a `tf_channels` entry, or give `tf_chats` an `access_hash` child) — **a fourth change, larger than the other three.**

## 4. Would this unblock `tf_messages`? — **NO. Two separate gates.**

**Be precise: `--full` and `tf_messages` are independent of all of the above.**

`tf_messages` is written by a **completely different route** — the hand-authored envelope path, not the catalog walk:

`TeleframeServiceProvider.php:331-337` binds the ingester to `$ingestor->ingest(['_' => 'messages.messages', 'messages' => $batch, 'chats' => [], 'users' => []], $accountId)` → `UpdateIngestor::ingestImpl():322-325` → `writeEnvelope():700-725` → `writeMessage():350-404` → `DB::table('tf_messages')->updateOrInsert(...)` at **`:386`**.

**That route needs no catalog edge and no hash.** It is proven live-shape by `tests/Console/BackfillCommandTest.php:156-186` (`test_full_discovers_every_dialog_and_backfills_each`): 2 dialogs → 2 `tf_messages` rows, green.

**Your fix closes the `--peer` gate, not the `tf_messages` gate.** `mirrorPeerLookup()` only runs for `--peer=<numeric-id>` (`:151-158`), **before** discovery (`:148`). `--full` seeds peers from discovery's in-memory hashes and never consults the DB.

**So why did your run show `tf_messages = 0`?** Because you ran `--discover`, which returns at `:205-207` **before `runQueue()`** — by design ("no crawl, no writes", `:106`; asserted by `test_discover_only_enumerates_dialogs_without_writing:53`). **`--discover` can never write messages.** That is not evidence of a second defect; it is the flag's contract.

**INFERRED (cannot prove without a live run): `--full` should land `tf_messages` rows today**, since the envelope path is proven and independent. **One real risk I did find:** the docblock at `BackfillCommand.php:36-38` claims the write is keyed `(account_id, peer_type, peer_id, id)`, but the shipped DDL is `primary(['account_id','id'])` (`2026_09_14_200010:112`) and `writeMessage():386` upserts on exactly that. **Same message id in two different chats will overwrite.** Across a full multi-peer crawl of100+ dialogs this collides heavily — rows land, but the total will be **far lower than the true message count**. That is a correctness defect for `--full`, not a blocker for `COUNT(*) > 0`.

## 5. Ranked remaining work

Ordered by blast radius × likelihood × cheapness.

1. **`mirror-catalog.json`** — add `messages.dialogs` `sources` edges for `tf_users`, `tf_chats`, `tf_dialogs`. *Verified sufficient to produce correct rows.* Unblocks nothing alone.
2. **`MirrorResultPolicy.php:76-84`** — admit `'messages.getDialogs'`.
3. **`BackfillCommand.php`** — call `buildResultMirror()` on each dialogs page, near `:910-927`. **With1+2, this makes hashes land.**
4. **`--full` verification** — run it; expect `tf_messages` non-zero. *If zero, a defect exists beyond this report's reach and is not the hash problem.*
5. **`tf_channels` has no writer** — `mirrorPeerLookup():324` reads a table nothing fills, so `--peer=-100…` stays refused for channels. Needs a catalog/DDL decision. **Largest item.**
6. **`tf_messages` PK collision** — `:386` + DDL `:112` key on `(account_id, id)`, contradicting the docblock at `:36-38`. Silent overwrite across peers.
7. **`--peer` for basic groups / users** — unblocked by 1-3.

## The single change to make first

**Items 1+2+3 together** — they are one atomic unit; none works alone. If forced to name one *file*: **`src/Schema/schema/mirror-catalog.json`** (item 1), because it is the gate that makes the other two no-ops.

## Plainly: one fix away, or several?

**Several — and the acceptance criterion is closer than the hash tables are.**

- **`SELECT COUNT(*) FROM tf_messages` non-zero: plausibly ZERO further code changes.** Your `--discover` run returned at `BackfillCommand.php:205-207` before any crawl. `--full` uses a different, proven write path. **Run `--full` before changing anything** — if it lands rows, your acceptance criterion was never blocked by the hash defect.
- **The hash tables are genuinely broken** — three coordinated changes minimum, plus a fourth (`tf_channels`) for channels specifically.

**And I cannot claim `--full` will work.** I did not touch live Telegram and did not run it. The message path is green in tests against a scripted scope (`BackfillCommandTest.php:156-186`), which is evidence, not proof against real flood-waits and real message shapes.
