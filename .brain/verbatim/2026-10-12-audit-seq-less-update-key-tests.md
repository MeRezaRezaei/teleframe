READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe (branch main, shared tree, ~20 other agents). DO NOT EDIT, CREATE, OR WRITE ANY FILE. DO NOT run git add/commit/stash/checkout/restore. You only read and report.

GOAL: Find EVERY test in tests/ that would BREAK if `UpdateIngestor::writeUpdate()` stopped using the literal `(account_id, seq=0, position=0)` key for a seq-less (frameless) update, and would instead derive a NEGATIVE seq from the payload content.

BACKGROUND — the exact code being changed (src/Teleframe/Ingest/UpdateIngestor.php, writeUpdate(), around line 1116):
    if ($seq === null) {
        $key = $frameId === null || $frameId === ''
            ? ['account_id' => $accountId, 'seq' => 0, 'position' => 0]
            : self::frameKey($accountId, $frameId, $ctor);
    } else {
        $key = ['account_id' => $accountId, 'seq' => $seq, 'position' => $position];
    }
So: a call that passes NO $frameId and goes through the seq-less branch currently lands on seq=0, position=0 and will now land on a derived negative seq / non-negative position.

A test breaks ONLY IF it (a) ingests a bare `update*` payload through ingest()/ingestBatch()/Teleclient::ingest()/Teleframe::ingest()/ingestResponse() with NO frame id, AND (b) asserts on seq/position being 0, or asserts a row count / child values that depend on two such updates sharing one key.

KNOWN ALREADY (do not re-derive, but do confirm and give exact line numbers):
- tests/Ingest/DeleteUpdateRemovesTheMessageTest.php lines ~249-250 and ~263-269 (where('seq',0)->where('position',0))
- tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php lines ~289-297 (where('seq',0)->where('position',0))
- tests/Ingest/UpdateIngestorContractTest.php lines ~147,148,165 (getAttribute('seq'))
- tests/Ingest/NestedIngestTest.php lines ~93,94 and ~204-216
- tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php — a test named test_negative_control_the_direct_path_does_collide_and_purge
- tests/Ingest/SeqLessUpdateKeyCollisionTest.php test_the_direct_path_without_a_frame_keeps_the_historical_zero_key

SEARCH STRATEGY — the obvious grep MISSES most of these, so use MANY forms. At minimum:
  - `grep -rn "getAttribute('seq')" tests/`
  - `grep -rn "where('seq', 0)\|where('seq',0)\|where(\"seq\", 0)" tests/`
  - `grep -rn "where('position', 0)\|where('position',0)" tests/`
  - `grep -rn "->seq\b\|->position\b" tests/`
  - `grep -rn "'seq' => 0" tests/`
  - `grep -rln "tf_updates" tests/` then inspect each for key-shaped assertions
  - `grep -rn "assertSame(0, (int) \$" tests/Ingest tests/MySql tests/Pg tests/Handler tests/Daemon tests/Console tests/Laravel`
  - Any test that asserts a tf_updates ROW COUNT after two+ frameless ingest() calls.

DELIVERABLE — a table, one row per affected assertion:
  1. exact file path + exact line number(s)
  2. the verbatim assertion source line(s)
  3. the enclosing test method name
  4. VERDICT: does it actually break? (yes / no / only-if-a-precondition-holds — say which)
  5. its INTENT in one sentence: is it pinning (i) a literal implementation constant 0, (ii) a real behavioural invariant like "exactly one fact row exists" or "re-ingest is idempotent", or (iii) merely USING seq/position as a locator to find "the one row"?
  6. whether the test reaches the seq-less branch at all, or takes a container path (delivering seq) that is UNAFFECTED by this change.

Also report explicitly: any test that uses seq/position as a LOCATOR (assertion (iii)) — those are safe to make key-shape-independent. And any test that would newly FAIL only because it asserts two frameless updates COLLAPSE (those are the important ones — quote them in full).

Bound every command with `timeout -k 5 <secs>`. Use 10-60s.

Return ONLY the table plus a short list of "tests I am confident do NOT break and why". Do not propose edits; just report facts with line numbers.

I'll start with the broad greps, then inspect each hit.

Now let me read the known-hit files in detail.

Audit complete. All findings below are read-only; no files were modified.

## The change under audit
`src/Teleframe/Ingest/UpdateIngestor.php:1116-1121` — the `$seq === null && ($frameId === null || $frameId === '')` branch currently hard-codes `['seq' => 0, 'position' => 0]`.

## Affected assertions

| # | File : line | Verbatim assertion | Enclosing method | Breaks? | Intent | Reaches seq-less branch? |
|---|---|---|---|---|---|---|
| 1 | `tests/Ingest/UpdateIngestorContractTest.php:147` | `self::assertSame(0, (int) $update->seq);` | `test_update_ctor_writes_updates_row_with_children_and_sibling_message` (L132) | **YES** | (i) literal implementation constant 0 | YES — bare `updateNewMessage` payload, `ingest($payload, self::ACCOUNT)`, 2 args, no frame (L135) |
| 2 | `tests/Ingest/UpdateIngestorContractTest.php:148` | `self::assertSame(0, (int) $update->position);` | same | **YES** | (i) literal constant 0 | YES (same call) |
| 3 | `tests/Ingest/UpdateIngestorContractTest.php:165` | `self::assertSame(0, (int) $captured[0]->model->getAttribute('seq'));` | same | **YES** | (i) literal constant 0 — reads the *hydrated* model off `UpdateStored` | YES (same call) |
| 4 | `tests/Ingest/NestedIngestTest.php:93` | `self::assertSame(0, (int) $root->getAttribute('seq'));` | `test_ingests_full_update_new_message_tree` (L84) | **YES** | (i) literal constant 0 | YES — `ingestTree()` L68-78 calls `ingest(..., $accountId)` 3× with no 3rd arg |
| 5 | `tests/Ingest/NestedIngestTest.php:94` | `self::assertSame(0, (int) $root->getAttribute('position'));` | same | **YES** | (i) literal constant 0 | YES |
| 6 | `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:249-250` | `self::assertSame(1, $db->table('tf_updates')`<br>`->where('account_id', self::ACCOUNT)->where('seq', 0)->where('position', 0)->count());` | `test_a_channel_delete_removes_the_message_too` (L227) | **YES** | **(iii) LOCATOR** — locating the one row just written; the real claim is "exactly one update fact row exists" | YES — bare `updateDeleteChannelMessages` payload at L237-243, no frame |
| 7 | `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:263-269` | `self::assertSame(777, (int) $db->table('tf_updates')->where('account_id', self::ACCOUNT)->where('seq', 0)->where('position', 0)->value('channel_id'), 'the channel id the delete named was not folded onto the surviving update fact row as a real value')` | same | **YES** | **(iii) LOCATOR** — the payload-derived value `777` is the claim; `seq/position` only find the row | YES |
| 8 | `tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php:289-297` | `self::assertSame('updateNewMessage', (string) $db->table('tf_updates')->where('account_id', $accountId)->where('seq', 0)->where('position', 0)->value('constructor'), 'the discriminator must be the constructor the wire actually sent')` | `test_the_worked_example_endpoint_round_trips_its_message_text_on_mysql` (L252) | **YES** | **(iii) LOCATOR** — asserts the constructor string, uses key as locator | YES — L279 `(new UpdateIngestor)->ingest($payload, $accountId)`, 2 args |
| 9 | `tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php:230-234` | `self::assertSame(1, DB::table('tf_updates')->where('account_id', self::ACCOUNT)->count(), 'control: the frameless direct path still collapses two updates onto one key');` | `test_negative_control_the_direct_path_does_collide_and_purge` (L223) | **YES — and this is the important one** | (ii) *deliberately pins the COLLAPSE as the known defect* | YES — `Teleclient::ingest()` ×2 different payloads (L227-228) |
| 10 | `tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php:236-239` | `$row = DB::table('tf_updates')->where('account_id', self::ACCOUNT)->first();`<br>`self::assertNotNull($row);`<br>`self::assertSame(0, (int) $row->seq);`<br>`self::assertSame(0, (int) $row->position);` | same | **YES** | (i) literal constant 0 — names the `(0,0)` key explicitly | YES |
| 11 | `tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php:241-246` | `self::assertSame([9001], DB::table('tf_updates_pts')->where('account_id', self::ACCOUNT)->pluck('pts')->all(), 'control: the second update purged the first update children — the loss the other tests prove is unreachable from the mirror and provider paths');` | same | **YES** | (ii) pins the **child purge** — the destructive behaviour, by value not count | YES |
| 12 | `tests/Ingest/SeqLessUpdateKeyCollisionTest.php:229-233` | `self::assertSame([['seq' => 0, 'position' => 0]], $this->keys(self::ACCOUNT), 'a direct ingest with no frame identity keeps the (0, 0) key it has always had');` | `test_the_direct_path_without_a_frame_keeps_the_historical_zero_key` (L223) | **YES — important** | (i)+(ii): pins BOTH the literal key AND, by being the designated gate, the direct path's whole known-limit contract | YES — `ingest($this->update(9501,1), self::ACCOUNT)` (L227) |
| 13 | `tests/Ingest/SeqLessUpdateKeyCollisionTest.php:243-250` | `$ingestor->ingest($this->update(9502, 2), self::ACCOUNT);`<br>`self::assertSame(1, DB::table('tf_updates')->where('account_id', self::ACCOUNT)->count());`<br>`self::assertSame([9502], $this->ptsValues(self::ACCOUNT), 'KNOWN LIMIT, asserted on purpose: two different DIRECT seq-less updates share (0, 0), so the second supersedes the first. Pass a frame identity to ingest() to keep them apart.');` | same | **YES — important** | (ii) *explicitly asserts the COLLAPSE* of two different frameless updates onto one key, and the first's child destruction | YES |
| 14 | `tests/Ingest/NestedIngestTest.php:216, 221, 222` | `self::assertSame(1, TfUpdate::acrossAccounts()->count(), 'update row upsert-stable on (account_id, seq, position)');` | `test_full_re_ingest_keeps_counts_stable` (L199) | **only-if-a-precondition-holds** — safe *iff* the derivation is a pure function of payload content (same payload ⇒ same key ⇒ upsert). If the derived seq carries any counter/randomness, this goes red. | (ii) re-ingest idempotency | YES — `ingestTree()` × 3, no frame |
| 15 | `tests/Ingest/IngestResponseTest.php:206` | `self::assertSame(1, TfUpdate::acrossAccounts()->count(), 'update row upsert-stable on (account_id, seq, position)');` | `test_update_kind_payloads_always_become_instances` (L180) | **only-if-a-precondition-holds** — same condition as #14 (identical payload twice) | (ii) idempotency | YES — `ingestResponse(...)` × 2 with the same `$payload`, no frame |
| 16 | `tests/Pg/FullMirrorPgTest.php:203` | `self::assertSame(1, TfUpdate::forAccount(self::FIXTURE_ACCOUNT)->count());` | `test_re_ingest_is_idempotent_on_postgres` (L193) | **only-if-a-precondition-holds** (same reason) | (ii) idempotency | YES — `ingest()` × 2, identical fixture, no frame |
| 17 | `tests/Ingest/ServiceMessageHasNoTextColumnTest.php:308, 313` | `1, $db->table('tf_updates')->where('account_id', self::ACCOUNT)->count(), ...` / `1, $db->table('tf_updates_pts')->where('account_id', self::ACCOUNT)->count(), ...` | `test_a_nested_service_message_rolls_the_whole_enclosing_update_back` (~L290) | **NO** — exactly one frameless update ingested; a content-derived key still yields exactly 1 row + 1 pts child | (ii) "exactly one fact row exists" | YES, but single-payload |

### Important: tests that newly fail *because they assert two frameless updates COLLAPSE*
Quoted in full, per request:

**`tests/Ingest/SeqLessUpdateKeyCollisionTest.php:241-250`**
```php
        // A DIFFERENT update on that path shares the key and supersedes it.
        // Asserted, not hidden: this is the known limit of the direct path.
        $ingestor->ingest($this->update(9502, 2), self::ACCOUNT);
        self::assertSame(1, DB::table('tf_updates')->where('account_id', self::ACCOUNT)->count());
        self::assertSame(
            [9502],
            $this->ptsValues(self::ACCOUNT),
            'KNOWN LIMIT, asserted on purpose: two different DIRECT seq-less updates share (0, 0), so the '
            .'second supersedes the first. Pass a frame identity to ingest() to keep them apart.',
        );
```

**`tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php:225-247`** (whole method)
```php
    public function test_negative_control_the_direct_path_does_collide_and_purge(): void
    {
        $direct = $this->app->make(Teleclient::class);

        $direct->ingest($this->update(8001), self::ACCOUNT);
        $direct->ingest($this->update(9001), self::ACCOUNT);

        self::assertSame(
            1,
            DB::table('tf_updates')->where('account_id', self::ACCOUNT)->count(),
            'control: the frameless direct path still collapses two updates onto one key',
        );

        $row = DB::table('tf_updates')->where('account_id', self::ACCOUNT)->first();
        self::assertNotNull($row);
        self::assertSame(0, (int) $row->seq);
        self::assertSame(0, (int) $row->position);

        self::assertSame(
            [9001],
            DB::table('tf_updates_pts')->where('account_id', self::ACCOUNT)->pluck('pts')->all(),
            'control: the second update purged the first update children — the loss the other '
            .'tests prove is unreachable from the mirror and provider paths',
        );
    }
```

Both of these are *negative controls / documented known-limit gates*. They will not merely fail — they will fail as the direct evidence that the fix worked, and their docblocks (lines 48-53 and 59-67 respectively) become factually wrong.

### Locator-only assertions (safe to make key-shape-independent)
- `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:249-250` and `:263-269`
- `tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php:289-297`

Their real claims are `count() == 1` and `value('channel_id') == 777` / `value('constructor') == 'updateNewMessage'`; `seq`/`position` merely identify the row.

---

## Confirmed NOT breaking, and why

**Container path — delivers a real seq, takes the `else` branch at L1122, entirely unaffected:**
- `tests/Ingest/RpcResultsPlaceNoFakeUpdateRowTest.php:168-170` (`771`, positions 0/1) — `test_a_two_member_payload_places_both_under_their_own_constructors`
- `tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php:703-708` — `test_a_two_member_carrier_places_both_under_their_own_constructors_on_mysql`
- `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:174-176, 185-186, 193-194` (seq 900/pos 1), `:218-219` (seq 901), `:472-473, 487-488` (seq 903/904), `:525, 527-530` (seq 950), `:637-638` (the `ingestDelete()` helper locator)
- `tests/Ingest/SeqLessUpdateKeyCollisionTest.php:177` (seq 900), `:204` (`assertNotSame` on two accounts' derived keys — value-agnostic)

**Frame-keyed path — `$frameId` supplied, never touches the literal-0 branch:**
- `tests/Ingest/SeqLessFrameKeyedUpdateTest.php:96-105, 129-147, 308` (bus entries; already asserts `seq < 0`)
- `tests/Ingest/SeqLessUpdateKeyCollisionTest.php:88-125, 192-204` (frames `1724852400000-N`)

**No ingest at all — direct model/DB construction, keys chosen by the test:**
- `tests/Mirror/UpdatesMirrorTest.php:158-160, 176, 222, 235, 280, 288, 329, 385, 390, 412, 417`
- `tests/Pg/DeferredFkTest.php:245-262`
- `tests/Ingest/IngestFkEnforcementIsOnTest.php:119-135, 157-176`
- `tests/Schema/AnUpdateIsReadableBackThroughItsRelationsTest.php:321-325, 385-402`
- `tests/Handler/UpdateDispatcherEventIdentityTest.php:76-77, 211-212, 242-243`, `tests/Handler/EchoEliminatorEventPathTest.php:112-113`
- `tests/Ingest/UpdateIngestorContractTest.php:151-157, 159-160` — sibling assertions that use no key at all (`.where('account_id',…)->value('pts')`)

**Unrelated `seq` — MTProto `updates.state` envelope, never touches `tf_updates`:**
- `tests/Ingest/IngestQueryCoverageTest.php:56, 63, 72`; `tests/Laravel/UpdateStateMachineTest.php:151, 279, 327, 372`; `tests/Laravel/UpdatePollerTest.php:223, 366`; `tests/Laravel/SessionRevocationTest.php:306`; `tests/Ingest/MirrorChunkSyncTest.php:148, 159`; `tests/Daemon/AccountWorkerTest.php:64, 72`; `tests/Console/IngestGateCommandClueAccountingTest.php:320, 345, 375`; `tests/Ingest/Concerns/EndpointFixtures/GroupS2.php:264` (`updates.differenceEmpty`)

**`position` in other tables (documents, media, entities, dialog filters, usernames) — unrelated to `tf_updates`:**
- `tests/Mirror/MediaMirrorTest.php:216-218`; `tests/Mirror/RelationIntegrityTest.php:543, 750`; `tests/Mirror/IdentityMirrorTest.php:158, 214`; `tests/Mirror/MiscMirrorTest.php:169, 241, 362`; `tests/MySql/TfBytesColumnsAreUnboundedOnMysqlTest.php:242, 281, 611`; `tests/MySql/TfChannelParticipantsFamilyFkOnMysqlTest.php:317`; `tests/Schema/Mirror/**` (all `->position() => 0` relation fixtures)

**Multi-account / multi-endpoint sweeps — one payload per reset DB, so the key shape never interacts:**
- `tests/Ingest/LiveUpdatesLandWithoutFkLossTest.php:376, 517, 881` (each inside `resetDatabase()` + `seedTenant()`)
- `tests/Ingest/EveryClassifiedEndpointIngestsTest.php:128-129, 249-250, 356, 398, 432, 440` and `tests/Concerns/AssertsEndpointInsertObligations.php:356, 388, 398, 405, 432, 440` — all `hasRow('tf_updates', ['account_id'=>…, 'constructor'=>…])`, no seq/position
- `tests/Ingest/NestedIngestTest.php:187, 189-191` and `tests/Pg/FullMirrorPgTest.php:217` — 2 rows across 2 accounts; account leads the derivation either way
- `tests/Ingest/TeleclientTest.php:112` — `assertSame((string) $first->getKey(), (string) $second->getKey())`; `TfUpdate::$primaryKey = 'account_id'` (`src/Teleframe/Mirror/Models/TfUpdate.php:32`), so `getKey()` never reads seq

**Not found anywhere:** any test calling `ingestBatch()` with frameless payloads, any `Teleclient::ingest()`/`Teleframe::ingest()` beyond `MirrorAndBackfillAvoidTheUpdateKeyspaceTest`, and any assertion of the form `assertSame(0, (int) $row->seq)` on `tf_updates` outside rows #3/#4/#10 above.
