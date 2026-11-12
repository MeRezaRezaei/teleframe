READ-ONLY audit. Repo /home/me/Documents/projects/teleframe. You own NO files. Do NOT edit, commit, or push. /tmp probes only. Every command must be `timeout -k 5 <secs> <cmd>`.

Child level L2: do exactly the narrow sweep below. Do not re-plan, do not widen scope, do not spawn further subagents.

## YOUR SLICE (disjoint from siblings — stay inside it)
`src/Schema/Mirror/MirrorFactWriter.php` and `src/Schema/Mirror/MirrorFieldDecomposer.php` ONLY. Read those two files plus whatever they directly reference. Do not audit other files.

## THE DEFECT CLASS
Nine defects were found and fixed this cycle. ALL NINE were the same class: **a gate, scanner, resolver, or DOCUMENT faithful to an INTERNAL CONVENTION and blind to the real input.** Already fixed — do NOT re-report these:
1. `scan-credentials.php` alphabet lacked `-`/`_` so url-safe base64 was invisible
2. `StreamSocket::read()` conflated TIMEOUT with EOF
3. `placeRow()` bare-inserted unaddressable rows under `0/0`
4. `PortabilityScanner` understood only one FK-name spelling
5. `MirrorNestedSourceWalker` matched `messages.dialogs` while the wire sends bare `dialogs`
6. the writer's `valueClues` bucket was dropped by consumers
7. `mirrorPeerLookup()` gated channels on `$peerId < 0` while discovery reports them POSITIVE with `peer_type=3`
8. two docblocks claimed a message key of `(account_id, peer_type, peer_id, id)` while DDL + `updateOrInsert` used `(account_id, id)` — silently losing 81% of history
9. MySQL 1048 NOT NULL not classified

## WHAT TO HUNT in your two files
- **LYING DOCBLOCKS (highest value).** Any comment/docblock asserting a key, column list, count, threshold, contract, or invariant that the code does not honour. #8 was exactly this. Quote the docblock AND the code that contradicts it, side by side, with `file:line` for both.
- **UNREACHABLE BRANCHES.** A condition that can never hold given how the value is actually produced by the calling layer (e.g. #7 gated on a sign the producer never emits).
- **DECLARED-BUT-NEVER-READ / COMPUTED-BUT-NEVER-CONSUMED.** Fields assigned then never read; values built then dropped (e.g. `hexColumns` was computed twice and read nowhere). Use grep to PROVE a symbol has only one occurrence (the write).
- **CONVENTION BLINDNESS.** Code that handles one spelling/shape of a construct where the real wire or DDL admits another.

## PROOF IS THE WHOLE JOB
Per finding: quote the defect at `file:line`, state the SPECIFIC real input it fails on, and DEMONSTRATE it — a `/tmp` PHP probe, or a mutation (break exactly what a test claims to guard, in a /tmp COPY, and show the test stays green). Do not modify the repo.

If you cannot prove a finding, label it INFERRED and say what proof you would run. Label proven findings MEASURED.

Hard constraints: no live Telegram, no DB writes, no printing `.env` contents, no live gates. `src/Teleframe/*` and `src/Core/*` are strictly zero-`preg_*`; note if any fix would need regex there.

Budget your time and DELIVER INCREMENTALLY — return within a reasonable pass. 2-3 PROVEN findings beat 10 suspicions. Do not pad. If you find nothing proven, say plainly that the slice is calibrated/clean rather than inventing something.

## RETURN FORMAT
Lead with the single worst finding in your slice. Then the rest, each with: `file:line`, quoted defect, the specific failing input, how you proved it (command + output), blast radius (what ships unnoticed), MEASURED or INFERRED. Be concise.

I'll start by reading the two files I own.

## Worst: a real Postgres not-null violation re-raises out of `write()` and takes the whole ingest transaction

`src/Schema/Mirror/MirrorFactWriter.php:334-338` — the only not-null arms are a MySQL driver-code list and two substrings:

```php
} elseif ($this->isNotNullViolation($e)
    || str_contains($message, 'NOT NULL')
    || str_contains($message, 'not null')
) {
```
```php
private const NOT_NULL_MYSQL_CODES = [1048]; // :681
return is_int($driverCode) && in_array($driverCode, self::NOT_NULL_MYSQL_CODES, true);
```

**Failing input:** Postgres `SQLSTATE 23502` / driver code `7`, message `null value in column "constructor" of relation "tf_channel_participants" violates not-null constraint`. PG says **"not-null", hyphenated** — neither `NOT NULL` nor `not null` is a substring — and `23502` appears nowhere in the file (`grep -rn "23502"` → 0 hits).

**Proof** (`/tmp/tfprobe/pg_notnull.php`, real shipped DDL, real insert, PG driver error injected at the connection boundary exactly as `MysqlFaultInjectingConnection` does it):

```
RE-RAISED OUT OF write(): Illuminate\Database\QueryException
  code=0 errorInfo=["23502",7,"SQLSTATE[23502]: ... violates not-null constraint"]
```

**This is the internal convention repeated one arm away.** The *value* arm enumerates per driver and reasons about it (`:204-221` — "The one SQLSTATE, on the one driver… Postgres reports…22001"), and the class docblock claims not-null lands in `fkClues` (`:88`) and "1048 ER_BAD_NULL_ERROR is handled by isNotNullViolation() below, in fkClues" (`:197-198`) — while `:667-668` scopes the substring arm to "SQLite and MySQL emit". The fix (add a `NOT_NULL_SQLSTATES = ['23502']` arm) needs **no regex**.

**Blast radius:** Postgres is a shipped, CI-tested target (`.gitlab-ci.yml` pg-tests job, postgres:17). One row with an explicit NULL — the exact case `:669-674` says was "a real, live gap" and "the same blast radius as the 1366 this file already handles" — rolls back every row queued behind it inside `MirrorIngesterFactory:85`'s `$db->transaction(...)`, and `inserted` is never consulted for the rows that landed. **MEASURED.**

**Test gap that keeps it green:** the only not-null pin is `MirrorFactWriterValueNotStorableDegradesTest::test_a_not_null_failure_still_lands_in_fkClues` (:317-333), which is SQLite-only by its own docblock. No test exercises 23502 or 1048 at all (`grep -rn "1048" tests` → nothing in Ingest).

---

## 2. `searchIndex = false` is a latch, and the docblock claims the code prevents exactly that

`src/Schema/Mirror/MirrorFactWriter.php:142-145`:
> "Collapsing them would either re-probe the schema on every single row **or permanently disable indexing on a host that migrates mid-run**."

The code does the second thing it denies — `:406-408` and `:421-423` both `return` on `=== false`, and nothing ever re-probes:

```php
if ($this->searchIndex === false) { return; }
if ($this->searchIndex === null) { … $this->searchIndex = $present ? new MessageSearchIndexer : false; }
if ($this->searchIndex === false) { return; }
```

**Failing input:** any host where the daemon starts before `2026_09_29_000300_create_tf_message_search_table.php` is applied — one negative probe, then the index is dead for the process lifetime.

**Proof** (`/tmp/tfprobe/latch.php` — pass 1 with the index table absent, then migrate it, then pass 2):

```
pass 1: {"inserted":1,…}                     # index table absent → probes, latches false
tf_message_search exists now: true
pass 2: {"inserted":1,…}                     # message row placed…
tf_message_search rows after BOTH passes: 0  # …and indexed by nothing
bool(false)                                  # searchIndex still false
```

**Blast radius:** exactly the population the hook exists for (`:383-386`: "backfill is how a new host ingests its whole history, the search would be dead for exactly the accounts that have the most to search") — a silent, permanently-empty index, and the docblock guarantees the next reader will not look for it. **MEASURED.**

---

## 3. `hexLengthForBytes()` is declared, never called, and its body is a tautology

`src/Schema/Mirror/MirrorFieldDecomposer.php:70-74`:
```php
public static function hexLengthForBytes(TlParam $param): int
{
    // 0 = unlimited TEXT; callers may override for bounded VARCHAR(n) if needed
    return $param->baseType() === 'bytes' ? 0 : 0;
}
```
Both arms are `0`; the parameter is unused. `grep -rn "hexLengthForBytes" src tests` returns **exactly one hit — the declaration**. The docblock's "callers may override" describes callers that do not exist; the method is also `public static`, so nothing can make phpstan notice. Fix is deletion, not regex. **MEASURED** (proven by single-occurrence grep), low blast radius — dead API surface only.

---

## Two calibration notes (not counted as findings)

- **Brief premise vs. tree state:** defect #6 ("valueClues dropped by consumers") is listed as already fixed. It is not. `grep -rn valueClues --include=*.php src` → 8 hits, **all inside `MirrorFactWriter.php`**. `MirrorResultIngester.php:99`, `MirrorUpdateIngester.php:78-79`, `MirrorChunkSync.php:69-70` and `MirrorIngesterFactory.php:245,250-255` all rebuild a 3-key array. The writer's own docblock `:240-260` documents this accurately and honestly, so it is a stale premise rather than a lying docblock — flagging so nobody closes the goal on my slice.
- `:92-94` claims the1364 came from "one of the mirror's **forty-nine** tables"; the catalog has 36 tables (`mirror-catalog.json`) and migrations create 265 `tf_*` tables. Minor count drift, not worth an edit.

I checked the decomposer's shape vocabulary against the real catalog (`INTEGER/TEXT/BIGINT/VARCHAR(255)/peer_type TINYINT + peer_id BIGINT/FK→*/1:N child` — 5 scalar forms, all handled; `scalarColumn`'s TINYINT→BOOLEAN→BIGINT→INTEGER order is safe because none of the real shapes collide) and found no convention blindness there. `int128`/`int256` map to `TEXT` via `scalarShape`'s default, which is lossless — not a defect.

No repo files were touched; probes are in `/tmp/tfprobe/`.
