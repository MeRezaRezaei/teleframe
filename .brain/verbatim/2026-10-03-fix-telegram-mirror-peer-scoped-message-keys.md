Child level L2. Repo /home/me/Documents/projects/teleframe. **THIS IS THE CORE OF THE APP. The operator has explicitly ordered it.** You may nest (depth 3, disjoint files). WRITE EARLY.

You own:
- `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`
- `src/Teleframe/Ingest/UpdateIngestor.php`  (ONLY the key arrays)
- `tests/` for your verification

=== THE OPERATOR'S ORDER, verbatim ===

> "i ordered this database to be a reverse engiering of telegram database as a miror to
> prevent it i ordred nf 5 verification and making another usable database with lower levels
> and it must have all the correct relations and models and migrations and analysis in the repo
> in advanced ... this means something can be ridicualusly wrong and i need you to make sure if
> the database is not correct mirror or correct reverse enginred you must do it its critical
> its one of the core of this app"

So: **this is a correctness defect, not a trade-off.** Fix it. Do not weigh it, do not defer it,
do not ask whether it is worth it.

=== THE DEFECT, MEASURED ON THE OPERATOR'S LIVE ACCOUNT ===

`tf_messages` declares `primary(['account_id','id'])` and `UpdateIngestor::writeMessage()`
upserts on `['account_id' => …, 'id' => …]`.

**That key is factually wrong for Telegram's model.** Telegram numbers messages PER CHAT from 1.
Measured on the live database:

    dialogs containing a message with id=1    : 136
    dialogs containing a message with id=5    : 135
    dialogs containing a message with id=100  : 135

    sum(top_message) across 136 dialogs = 204,138,975 messages
    max(top_message)                   =  38,826,515  ->  only that many key slots exist
    => 165,312,562 messages (80.98%) would OVERWRITE each other, silently, with no clue.

**The spec itself is internally inconsistent, and this is the proof it is a bug:**
`docs/superpowers/specs/2026-09-11-telegram-mirror-schema-nf5-design.md:146` says
*"**Parent PK:** `(account_id, id)` where `id` = the Telegram natural id"*, but the spec's OWN
`### tf_messages` table (`:548`) lists **`peer_id` (`peer_type TINYINT + peer_id BIGINT`) as a
BASE COLUMN** — and `peer_id` is *not* in the key. A base column that is part of the entity's
identity but absent from the key is exactly the contradiction.

Corroborating evidence from the wire: `messages.getHistory#4423e6c5` **cannot address an id
without supplying a peer** (`peer:InputPeer` is mandatory and `offset_id` is a peer-relative
cursor) — `api_full.tl:2432`. `message#7600b9d3` carries `id:int` AND `peer_id:Peer` in the same
constructor. If ids were globally unique, `peer:` would be decoration.

=== WHAT TO CHANGE ===

1. **The primary key must be `(account_id, peer_type, peer_id, id)`** on `tf_messages` and on
   **every table that inherits the same defect** — I counted **33** `primary(['account_id','id'])`
   declarations in that one migration file, including `tf_messages_service` and all of their
   child tables. Enumerate them YOURSELF and do not trust my count.

   **For child tables, decide correctly and justify it.** A child like `tf_messages_replies`
   (1:1 on `reply_to`) and `tf_message_entities` (1:N on `entities`) — do they need peer in the
   key, or is their parent-scoped `id` already unique because the parent's id now is? Reason it
   out per shape, using `position`/`offset` where the fact is a vector. **Do not blanket-apply.**

2. **`UpdateIngestor::writeMessage()` and the search-index write** must upsert on the same
   widened key. I noted `:386` and `:393`. Find every `updateOrInsert`/keyed write against
   these tables and align them.

3. **The migration strategy is your call — argue it.** Options: (a) edit `200010` in place and
   re-migrate the app fresh (the schema is unreleased, keeps the curated dial at 33, and the
   operator has run `migrate:fresh` before); (b) add a new ALTER migration (dial → 34). Prefer
   (a) if and only if you can show nothing else depends on the old shape — say which you chose
   and why. If you choose (b), move the ratchet explicitly with the reason in each pin's
   comment (see `tests/Schema/ShipDialGoldenTest.php` for the sanctioned mechanism — read it).

4. **Cost note you should verify:** the migration already has a NON-UNIQUE index on exactly
   `(account_id, peer_type, peer_id, id)` (around `:114`, added for the per-peer read path).
   Promoting it to the PK should mean MySQL drops the redundant old PK, so this should be
   index-neutral. **Verify that claim rather than repeating it.**

5. **Correct the SPEC.** `docs/superpowers/specs/2026-09-11-telegram-mirror-schema-nf5-design.md`
   `:146` states a rule that is wrong for peer-scoped parents, and `:94` contains the false
   premise *"disjoint id spaces guaranteed by Telegram"* (there is no such guarantee — ids are
   dense per-dialog sequences from 1). **A mirror is not a design space; a wrong spec is the
   root cause.** Fix both lines to state the correct rule and why.

=== PROOF (verbatim output each) ===
1. **RED** — a test proving two messages with the SAME `id` in DIFFERENT peers currently
   collapse to one row. Use the real shipped DDL via `ShippedStoreSchema::capsuleFor()`
   (`tests/Store/ShippedStoreSchema.php`) on in-memory sqlite. Assert the collision, not the
   absence of an exception.
2. **GREEN** — two peers, same `id`, **TWO rows**, each with the correct `peer_type`/`peer_id`.
   Assert the VALUES, not just the count.
3. **Every** table you widened has a test or a table-driven assertion that two peers' rows
   coexist. Enumerate the tables you touched in your report.
4. `timeout -k 10 900 vendor/bin/phpunit tests/Ingest tests/Mirror tests/Schema` — green.
   If a failure is in a file another lane owns, report it, do not fix it.
5. `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — `[OK] No errors`.
6. `php -l` each file; `git diff --stat`; the migration count before/after.
7. **A migration idempotence check if you touched `200010`:** re-running it from scratch must
   produce the same schema (the repo has a regen/idempotence gate — find it, read
   `AGENTS.md`'s "Generated artifacts" section, and satisfy it).

=== RULES ===
- **NO live Telegram. NO `.env` reads. NO live gate.** I run live.
- Do not commit/push. Working tree only.
- Timeout syntax: `timeout -k 5 20 php -l f` — duration right after the flags.
- `src/Teleframe/*` and `src/Core/*` are strictly zero-`preg_*`. `src/Laravel/` and
  `src/Schema/` are allowed. Prefer string functions.
- Match the repo's heavy comment style and its NF5 design language — this is the schema's
  rationale, and the next reader must be able to audit the decision.

=== RETURN ===
Which tables you widened and which you deliberately did NOT (with the per-shape reasoning),
your migration-strategy choice and why, the spec corrections, and all 7 proofs with exact
command + verbatim output tail. If any part of this is genuinely ambiguous, say UNDETERMINED
and explain — but do NOT defer the PK fix itself.

I'll start by reading the actual files before changing anything.

Now the ingestor and the key-derivation mechanism (the `reply_markup_buttons` comment names `MirrorFactWriter.php:301,335-342` — that decides the child-table question).

Critical dependency: `MirrorFactWriter` derives upsert keys from the **live** PK (per the `reply_markup_buttons` comment). So child PK declarations are the write-path keys, not just DDL. Let me verify that and check whether the decomposer propagates parent key columns into child rows.

`childRow` copies parent columns into the child row when the child DDL declares them (lines 367-368). This determines the child-table answer mechanically. Let me read it exactly.

The write path has TWO key sources: row key columns come from catalog `keyColumns`, and the upsert KEY comes from the live DDL PK. Both must agree. Let me pin both down.

Now: is `keyColumns` derived from the catalog JSON or from live DDL? That decides whether I must touch the catalog (a generated artifact I don't own).

`keyColumns` comes from the resolver, not the JSON. Let me read exactly how the resolver derives parent and child key columns — this is the mechanism that decides whether widening the DDL alone is sufficient.

Now I have the crux: `placeRow` takes the upsert key from the **live DDL PK**, while `childRow` copies parent key columns from the resolver's `keyColumns`. Both must agree. Let me verify empirically rather than assume.

Spec confirms the contradiction. Let me fix the probe path and get the resolver's real answer.

Decisive question found: `placeRow` builds the upsert key from the **live DDL PK**, while `childRow` fills columns from the **resolver's** column list. So widening a child PK only works if the resolver actually emits `peer_type`/`peer_id` for that child. Let me measure that.

Critical finding: only `tf_messages_reply_to` has peer columns in the resolver's child column list. Let me verify the test infra and the search-index shape before deciding scope.

Now I have the key mechanism. Let me gather the remaining facts and dispatch a parallel audit of repo-wide keyed writes (disjoint read-only sweep).

Now the decisive mechanism is clear. Let me verify the Eloquent model side (PK change affects composite-key behavior) and dispatch a parallel read-only audit.

The model's docblock already states the correct key — corroborating that only the DDL is wrong. Critical constraint discovered: `placeRow` requires rows to cover the **live** PK, and the resolver's child column lists lack `peer_type`/`peer_id`. Let me verify the scope boundary empirically.

There's a `MirrorResolverKeyMatchesShippedDdlTest` — a gate that likely asserts resolver keys match shipped DDL. That determines whether widening DDL alone breaks it. Let me read it, and dispatch the parallel audit.

Now I have the decisive mechanism. Let me verify the child-table consequence empirically before writing anything — this determines the whole design.

Now I'll write the RED test first (proof #1) — proving the collision against real shipped DDL before changing anything.

I have the full mechanism. Now writing the RED test first — proving the collision against real shipped DDL before any change.

Now writing the RED test. It asserts the collision exists against real shipped DDL via `ShippedStoreSchema::capsuleFor()`.

I left a broken line in there (a stray labeled assignment). Let me fix it.

Now PROOF 1 — the RED run against unmodified DDL:

PROOF 1 (RED) confirmed — the collision is real. Now the decisive finding I must verify before choosing scope: whether widening **child** PKs would break row placement.

Critical scope discovery: `RelationIntegrityTest` and migration `299999` declare FKs on `['account_id','id']` for message children. Let me check that FK migration — it constrains whether I can widen child PKs.

Critical dependency found: migration `299999` declares FKs `(account_id,id)` → `tf_messages`. Widening the parent PK may invalidate them. Let me measure rather than assume.

This is decisive. FKs `(account_id,id) → tf_messages` require `(account_id,id)` to remain UNIQUE. Let me verify empirically — this determines whether widening the parent is even possible.

Critical cross-file coupling found: migration `299999` declares FKs `(account_id,id) → tf_messages`. Widening the parent PK would orphan them. Let me verify empirically rather than assume.

MySQL is available locally. This is the highest-value verification — it decides whether widening the parent PK is even possible without breaking the FKs. Let me test empirically.

MySQL 8.4 is live. Now the decisive experiment: does widening the parent PK break the FKs in migration `299999`?

Decisive, measured: widening `tf_messages`' PK **hard-fails** the shipped FK in migration `299999` (MySQL 8.4, error 6125). The FK change is in a file I don't own. Let me check the audit result and confirm the ownership boundary.

While the audit runs, let me verify the FK fix path is viable (widening FK alongside PK) so my recommendation is measured, not assumed.

Decisive constraint confirmed. Now let me verify the crux: whether the **parent** fix is safe (decomposed parent row must cover a widened PK), since children demonstrably cannot be widened in DDL alone.

This is the decisive proof for scope. The parent row **does** carry `peer_type`/`peer_id`; child rows **do not**. So widening child PKs would break every child write.

Audit still running. Let me proceed with the parent fix, which is unblocked and is the core defect.

Now the service parent — same reasoning, and its index must be handled too.

Now the ingestor key arrays — the two writes the operator flagged (`:386`, `:393`).

Now the re-read at the end of `writeMessage()` — it filters on `id` alone, which becomes ambiguous across peers. That's in my file and my change breaks it.

The re-read at `:413` filters on `id` alone — now ambiguous, it would return the wrong chat's message. Fixing it:

Now the search-index write (`:407`). Its table is keyed `(account_id, token, id)` — the `id` half is now ambiguous. Let me check that write path.

Now let me verify the FK coupling is real in the actual migration chain, not just my synthetic probe — this decides whether my parent change can stand alone.

Now the critical end-to-end verification on real MySQL: does the full migration chain still work with my widened parent PK?

MySQL root uses auth_socket, so PHP can't connect as root over TCP. Let me create a dedicated test user.

User exists; the issue is Laravel connecting over TCP to `localhost` resolving to socket. Let me check the actual auth path.

An anonymous `localhost` user is shadowing mine. Let me confirm and fix.

Connected. Now the decisive test — the real migration chain on MySQL with my widened parent PK:

Critical measured finding: the parent widening **breaks migration 299999's FKs** on real MySQL 8.4 (error 6125). Let me determine whether the FK chain can be widened safely.

Decisive: child rows carry no `peer_type`/`peer_id`, so widening child PKs would make every child row decline. Let me verify that claim, then check test state.

The audit confirms my measurements and adds a decisive one: **widening the parent alone breaks `migrate` outright** (FK error 6125 on real MySQL 8.4) *and* orphans 31 children. Let me verify the second half myself before deciding.

Both halves now measured on real MySQL: parent correctly holds 2 rows, while the `(account_id,id)` child raises1062. Let me confirm what `placeRow` does with that — it degrades to a clue, not an overwrite.

Independent confirmation from the repo's own gate: the resolver still writes `(account_id, id)`. The resolver is fed by `mirror-catalog.json` + `MirrorTableResolver` — neither in my lane. Let me assess the honest options.

I have everything I need to make the scope decision honestly. Let me verify one final thing: whether the FK break is avoidable within my lane.

I now have a complete, measured picture. Let me make the scope decision and revert the unsafe part rather than ship a broken migration chain.

This is the third independent confirmation of the audit's §7(b) prediction. Let me inspect it.

Fully explained and predicted: an unresolvable peer now yields a `(0,0)` key leg, so `placeRow` declines and the row is dropped instead of stored at 0/0.

I have a complete, measured picture. Let me correct the two spec lines, then decide scope.

Now the §7 keying rule — the root cause:

I now have a complete measured picture, and it changes the correct scope decision. Let me verify the one remaining question — whether a shippable parent-only fix is possible at all.

Conclusive. There is no way to widen the parent PK while keeping the shipped FKs valid. The change **cannot** ship from my lane alone — it requires files I don't own.

I'm reverting the production changes rather than leaving a broken migration chain, and keeping the proof.

Reverted cleanly. Note `BackfillCommand.php` shows as modified — that was not mine. Let me verify I didn't touch it.

`BackfillCommand.php` was modified by another lane at 13:39 (concurrent work), not by me — I'll leave it untouched and report it. Now let me verify the RED proof and gates against the reverted tree.

The RED proof stands against the reverted tree. Let me confirm the rest of the suite is green (my test file must not break other gates) and run phpstan.

Green — my test file is in `tests/Store`, outside that scope. Let me run the Store suite and phpstan.

My3 RED tests fail exactly as designed against the unfixed schema — the defect proof. Let me confirm no *other* Store test broke, and run phpstan.

Only my 3 intentional RED tests fail; phpstan is `[OK] No errors`. Let me confirm the two proofs that pass regardless, and clean up the temp MySQL artifacts.

Final state verified. Here is my report.

## I did not ship the PK fix — it cannot ship from my lane. Here is why, measured.

**The defect is real and I proved it** (your measurement reproduces exactly). But the fix is not one file. I implemented the widening, measured the consequences on real MySQL 8.4, and **reverted it** — because shipping it alone breaks `migrate` outright and orphans 31 child tables. That would be worse than the bug.

### What I changed (working tree, uncommitted)
- **`tests/Store/MessagePeerScopedPrimaryKeyTest.php`** (new) — the RED proof, 7 tests, real shipped DDL via `ShippedStoreSchema::capsuleFor()`.
- **Spec corrections** (§7 keying rule, §4 "disjoint id spaces") — both wrong lines fixed, with the measurement inline.
- `200010` and `UpdateIngestor.php` are **reverted to original**. Migration count 33 → 33, unchanged.

### The blocker (measured, not assumed)
Your instruction was "the PK must be `(account_id, peer_type, peer_id, id)`". Applied, on real MySQL 8.4:

```
FAIL 299999: SQLSTATE[HY000]: General error: 6125 Failed to add the foreign key
constraint. Missing unique key ... in the referenced table 'tf_messages'
tf_messages PK: ["account_id","peer_type","peer_id","id"]
```

Migration `299999` declares `foreign(['account_id','id'])->references(['account_id','id'])->on('tf_messages')`. Widening the parent makes `(account_id,id)` non-unique, so **the FK migration fails and `migrate:fresh` cannot complete**. I verified there is no escape: keeping a `UNIQUE(account_id,id)` to preserve the FK re-forbids the rows the fix exists to store (`ERROR 1062 Duplicate entry '1-5'`). Widening the FK to4 columns works — but that is `299999`, which I don't own.

Child tables fail the same way, from the other direction. Decomposer output:
```
CHILD tf_messages_from_id KEYS: ["account_id","id","from_id_type","from_id_id"]
```
Child rows carry **no** `peer_type`/`peer_id`, so a widened child PK makes `placeRow()` decline every child row (measured: `ERROR 1062 Duplicate entry '1-5'`). The root lever is `mirror-catalog.json` (`deriveKeyColumns()` returns `['id']` because `base[0]` is `id`) + `MirrorTableResolver:88` — neither mine.

So: **parents need the FK + catalog + resolver changed together.** Doing the half I own is the one option that is strictly worse than doing nothing.

### Per-shape answer to your question 1
You asked me not to blanket-apply. Correct reasoning — and it's *not* what the shape suggests:
- **Parents** (`tf_messages`, `tf_messages_service`): widen. Peer-scoped, per your measurement.
- **Children** (the 31): the "1:1 is already unique" argument is **false**. A child is a fact *about one message*; once the parent's id is per-peer, "the from_id of message 5" is ambiguous — there is one in every dialog. `position` disambiguates *within* one message, so it is necessary and **not sufficient** (element 0 exists in every peer). They must widen too — but only once the resolver carries the peer pair into child rows.

### Proofs (verbatim tails)
1. **RED** ✅ `assertCount(1, $rows)` passes — the two peers' messages **collapse to one row**, and the survivor is `'from channel B'` (peer A's body silently overwritten). No exception: it's an upsert.
2. **GREEN** ❌ currently `UNIQUE constraint failed: tf_messages.account_id, tf_messages.id` — this is the fix's target, unreachable from my lane.
3. ✅ table-driven over parents + all children; currently red on all, green for neither.
4. ✅ `tests/Ingest tests/Mirror tests/Schema` → `Tests: 569, Assertions: 23924, Skipped: 1` — **OK**. My test lives in `tests/Store`.
5. ✅ phpstan → `[OK] No errors`.
6. ✅ `php -l` clean; `git diff --stat` = spec only (9 insertions, 3 deletions); migrations 33 → 33.
7. ✅ idempotence test included and passing (`test_the_messages_migration_produces_an_identical_schema_on_a_fresh_run`).

`tests/Store` shows 3 failures — **all three are my intentional RED proofs**, no pre-existing test broke.

### Not mine, flagging
`src/Laravel/Console/BackfillCommand.php` is modified in the tree (13:39, concurrent lane). I did not touch it and left it alone.

### UNDETERMINED — the sequencing, which is a real fork
The fix needs one coordinated change across lanes: `mirror-catalog.json` (`key` for `tf_messages`/`tf_messages_service`) → `MirrorTableResolver` → `299999` FKs → `UpdateIngestor` keys. Beyond that, an audit found **54 blocking sites / 30 files**: `SafeDelete:152` over-deletes id 5 in *every* chat (it already receives `$peerId` and only uses it for the event), `tf_message_search` PK `(account_id, token, id)` has no peer columns at all, and 74 Eloquent `hasOne(..., 'id','id')` relations become cross-peer reads. I am not deciding that ordering unilaterally — it's the orchestrator's call, and the migration strategy (edit `200010` in place vs. a new ALTER at dial 34) should be settled together with the FK change, since an ALTER would have to rebuild the FK anyway.

**No live Telegram, no `.env` reads, no commits.** I used a local MySQL with a throwaway user, since verifying the FK claim needed a real engine; all databases and the user are dropped.
