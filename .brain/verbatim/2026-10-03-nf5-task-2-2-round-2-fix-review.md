You are a SCOPED RE-REVIEWER for FIX ROUND 2/5 on Task 2.2 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe. Verdict each finding ADDRESSED or NOT ADDRESSED, and flag NEW breakage introduced by THIS diff only. Do not wander into untouched code.

Your three inputs:
1. Brief: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.2-brief.md
2. Implementer report — the "Round 2 fix" section at the end: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.2-report.md
3. The fix diff ONLY (1 commit, e8ed1875..65825ece): /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/review-e8ed1875..65825ece.diff

## The five open findings

1. **C1's cross-dialog-survival test did not exist**, so the C1 code fix was unpinned. Round 1 correctly removed `tf_messages_media` from `MESSAGE_CHILD_TABLES` and corrected the false comment, but nothing proved it: every `tf_messages_media` seed in the repo left the payload peer at 0, and the delete tests seeded one dialog per test so the wrong-column and right-column deletes hit the same row. **Putting `tf_messages_media` back into `MESSAGE_CHILD_TABLES` left the suite green.** Required: seed message 5 in dialog X and dialog Y with Y's media payload peer set to X's peer, delete from X, assert Y's media SURVIVES — and prove it goes RED with the entry restored.
2. **A docblock claimed a guard that did not exist**: `RelationIntegrityTest.php:118-120` said the test "additionally asserts BOTH are real attributes of the child before they are read, so a misspelling fails loudly instead of quietly becoming `null`", but `grep` for `assertArrayHasKey`/`getAttributes()`/`hasAttribute` returned 0. Required: write the guard.
3. **The dead assignment at `:253`** (`[$typeAttr, $idAttr] = self::BELONGS_TO_PEER_SOURCE[$childClass];`, never read) was the fossil of that never-written guard. Required: the guard consumes them, or delete the line — not leave a dead assignment.
4. **I3 residue**: two stale key shapes in files the diff already edited — `TfMessageSearch.php:65` and `SafeDelete.php:49` both still said "(account_id, token, id)". The real PK is `(account_id, token, peer_type, peer_id, id)`.
5. **I4**: the report omitted a live assertion inversion at `MirrorIngesterSeamTest.php:202-232` (previously asserted the row STORES at 0/0, now asserts it does NOT).

## What to verify specifically

- **The C1 test must be a real gate.** The implementer claims it proved RED by re-inserting `'tf_messages_media'` as the first entry of `MESSAGE_CHILD_TABLES` and re-running: 1 failure of 9 in the file, widening to exactly 1 failure of 928 across `tests/Ingest tests/Mirror tests/Store` — i.e. before it existed, zero. Judge whether that is a convincing demonstration or whether the test could pass for an unrelated reason. It also asserts `PRAGMA foreign_key_list(tf_messages_media)` is empty so no FK cascade can be credited for the survival — check that reasoning is sound.
- **The guard (item 2) must make the assertion STRONGER, not just present.** The implementer claims measured proof: the same typo yields `'peer_id' => null` array-mismatch on HEAD, but with the guard it yields an "array has the key" failure naming the model's real attributes. Confirm.
- **Item 4**: the implementer says it found a THIRD stale copy of the key shape beyond the two named, at `DeleteUpdateRemovesTheMessageTest.php:57-60`, and corrected all three. Verify all three now state the real key, and that the claimed ordering fact is true — that `token` sits immediately after `account_id` so the message's peer-scoped key is not a prefix of it.
- **Item 5**: confirm the report now carries the inversion with its reason, and that the inversion itself is still defensible (it follows from `peerFlagColumns()` now flagging `peer_id`, so an unresolvable `inputPeerUser` emits a clue instead of inventing a peer — i.e. loud rather than silent).
- Also confirm `seedEveryChildTable`'s comment (`:650-664`) no longer claims the C1 test was meaningful before it existed.
- Constraints: zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/` — `src/Teleframe/**` is strictly zero-regex and this diff touches it. No weakened assertions. No credential/session/`access_hash`/DB password. Dial pins still 34 with 34 migration files on disk.

## PARKED — do not re-raise
`MessageSearchIndexer::index()/forget()` defaulting `$peerType`/`$peerId` to 0 against NOT NULL columns (disclosed, every caller passes the pair, signature change is out of scope). The `80.98%` / "136 dialogs" figures have no in-tree artifact — inherited from the brief. `StreamSocketReadTimeoutTest.php:148`'s wall-clock bound — confirmed unrelated, its own task.

YOU MUST NOT DISPATCH ANY SUBAGENT and you must NOT edit anything.

If something lives in unchanged code and you cannot verify it from the diff, say "⚠️ Cannot verify from diff" and name it.

OUTPUT FORMAT:
A table: finding | ADDRESSED / NOT ADDRESSED / PARTIAL | evidence with file:line.
Then NEW BREAKAGE IN THIS FIX DIFF: each labelled Critical / Important / Minor, or "none".
Be concise and specific. No praise padding.

I'll start by reading the three inputs.

## Verdicts

| # | Finding | Verdict | Evidence |
|---|---|---|---|
| 1 | C1 cross-dialog-survival test missing | **ADDRESSED** | Test at `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:325` (+`rowCountIn():762`, `mediaRows():777`, `ingestDelete(?array $peer):582`). I ran it: `OK (9 tests, 97 assertions)`. **It is a real gate, not an incidental pass** — see below. |
| 2 | Docblock promised a guard that did not exist | **ADDRESSED**, and strictly stronger | Guard `tests/Mirror/RelationIntegrityTest.php:286-301`, placed after `new $childClass(...)` (`:277`) and before `$child->{$method}()` (`:304`). Docblock `:118-131` now names the guard's location and records it was false until round 2. |
| 3 | Dead `[$typeAttr,$idAttr]` assignment at `:253` | **ADDRESSED** | `:276` destructure is now consumed twice — guard (`:287`) and the expectation (`:330`); the redundant `$source` re-read is deleted, so no duplicate pair of names and no dead assignment. |
| 4 | Two stale I3 key shapes (+ claimed third) | **ADDRESSED** for the three named; residue remains elsewhere (below) | `src/Teleframe/Ingest/SafeDelete.php:49`, `src/Teleframe/Mirror/Models/TfMessageSearch.php:68`, `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:58` all now state `(account_id, token, peer_type, peer_id, id)`. **Ordering claim is true**: `2026_09_29_000300_...php:123` is `$table->primary(['account_id','token','peer_type','peer_id','id'], 'tf_message_search_pk')`, and `:110-118` records *why* `token` sits immediately after `account_id` (contiguous prefix range scan). |
| 5 | I4: report omitted the live assertion inversion | **ADDRESSED** (documentation), with one bad citation (see Minor) | Report `:448-474` carries it verbatim with reason. The inversion itself is intact and defensible: `tests/Ingest/MirrorIngesterSeamTest.php:222-232` asserts the row is **not** stored and that no `0/0` row exists; the real mechanism is `src/Schema/Mirror/MirrorFactDecomposer.php:458-470` — `$type === 0 || $id === 0` emits a clue and **returns without writing**. Loud, not silent. |
| — | `seedEveryChildTable` comment no longer pre-claims the C1 test | **ADDRESSED** | `:657-660` now reads "…a claim this comment made for a full round BEFORE that test existed (Task 2.2 fix round 2); it does now." |

### Item 1 — is the demonstration convincing?
Yes, structurally, and I could not disprove it without mutating `src/` (which I did not do):

- The fixture is forced by assertion, not by hope: `assertSame(1, $updated)` at `:360` proves Y's media row exists on `message_peer_*` **and** now carries `peer_type=$xType, peer_id=$xId`. Re-adding `'tf_messages_media'` to `MESSAGE_CHILD_TABLES` makes `$scope` (`SafeDelete.php:195-200`) match exactly that row; the survivor read at `:404-408` addresses `message_peer_*` only, so it goes null → RED on the survivor assertion, not on a count.
- The **passing** result is itself evidence the peer is scoped: if `SafeDelete` had fallen into its account-wide fallback, Y's media would have died too. X's media going to 0 (`:392`) plus Y's surviving pins the branch.
- I verified the distinctness precondition is real, not decorative: `assertNotSame([1,2],[1,2])` **fails** in PHPUnit 12 (empirically probed), so `:341-346` would catch a degenerate single-dialog fixture.
- ⚠️ I did **not** re-run the mutation myself (would require editing `src/`), so the *measured* "1 failure of 9 → 1 of 928" numbers are the implementer's, unverified. The mechanism above makes the direction certain; the exact counts I take on report.
- The `PRAGMA foreign_key_list(tf_messages_media) === []` reasoning (`:365-371`) is **sound and load-bearing**, and stronger than needed: even a declared cascade could not delete Y's media when X's message is the row deleted (peer-scoped FK), so no cascade can credit the survival regardless of the pragma. The parenthetical about `ShippedStoreSchema` leaving `PRAGMA foreign_keys` OFF checks out by absence — `tests/Store/ShippedStoreSchema.php:92-100` never sets it and the only repo-wide setter is `tests/Store/StoreModelPrimaryKeyTest.php:55` (different test).

### Guard — stronger, confirmed independently
I instantiated both models outside the suite: `getAttributes()` keys are exactly `account_id,id,peer_type,peer_id,message_peer_type,message_peer_id`; a typo name is absent (`array_key_exists` = 0) and reads `NULL`. So with the guard a typo fails at the attribute check naming the real attributes; without it the old path compared `null` against the leg value. Confirmed: no assertion weakened, one made un-fakeable.

## NEW BREAKAGE IN THIS FIX DIFF

- **Critical:** none.
- **Important:** none in `src/`. Every changed `src/` line is a docblock line (`git diff … | grep '^[+-]' | grep -v '^\s*[+-]\s*\*'` → empty), so runtime behaviour is byte-identical to `e8ed1875`. No cross-test pollution risk: `ShippedStoreSchema::capsuleFor()` builds a fresh `:memory:` capsule per call (`:98-100`). No `preg_*` added under `src/Teleframe/**` (zero-regex holds). No credential, session, `access_hash`, or DB password in the diff — only fixture ints (`ACCOUNT=3`, user ids 55/77). Dial pin unmoved: `CURATED_DIAL_COUNT = 34` (`tests/Schema/MySqlDialPortabilityTest.php:134`), 34 migration files on disk, pin test green.
- **Minor (prose only, no code impact):**
  1. Report `:460` justifies the I4 inversion with **`peerFlagColumns()` flagging `peer_id`** — that symbol exists nowhere in the repo (`grep -rn peerFlagColumns` hits only that report line). The described *effect* is real (`MirrorFactDecomposer.php:458-470`), but the cited mechanism is invented — the same "prose asserts something the code does not do" class this round exists to kill.
  2. **I3 residue the round-2 sweep missed** (both untouched by this diff, so not new breakage): `src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:43` still reads "The primary key is (account_id, token, id)", and `src/Teleframe/Ingest/Queries/MessageSearchQuery.php:29` still says "(account_id, token, id) primary key". The migration header is the authoritative DDL doc and is now self-contradicting with its own line 123.

**Bottom line:** all five findings addressed; the C1 gate is real and I could not construct an unrelated pass. Two follow-ups (a fabricated citation in the report; two stale key shapes in files this diff did not touch) should ride into round 3.
