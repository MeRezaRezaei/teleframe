READ-ONLY investigation in /home/me/Documents/projects/teleframe. Do NOT write, edit, or create any file. Do NOT run mutating git commands. Answer questions only.

CHILD LEVEL: L2. You owe ONE narrow thing: a scoping report. You MUST NOT propose or implement a refactor beyond describing what exists.

CONTEXT: PHP Telegram MTProto mirror pipeline. The table `tf_channel_participants` ships PRIMARY KEY (account_id, channel_id, user_id) in src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php:72-80, but the resolver (src/Schema/Mirror/MirrorTableResolver.php) derives key columns ['user_id'] and the write path therefore never supplies `channel_id`. The `channel_id` exists only in the ENCLOSING context: TL constructor `channels.channelParticipants#9ab0feaf count:int participants:Vector<ChannelParticipant> chats:Vector<Chat> users:Vector<User>` at schema/sources/TL_telegram_v227.tl:782.

I need an honest SCOPE estimate for the context-propagation fix, so I can decide whether it is in scope or a documented deferral.

ANSWER THESE, each with exact `file:line` evidence:

1. The FULL call chain that decomposes a vector of `ChannelParticipant` values, from the outermost entry point down to `MirrorFactDecomposer::decomposeChildren()` and `MirrorFactWriter::write()`. Name every file and the exact method. Start from: who calls `MirrorFactDecomposer::decompose()`? (grep for `->decompose(` in src/ and tests/). Then: is a `channels.channelParticipants` payload ever decomposed into per-participant `decompose()` calls anywhere in src/ or tests/? If yes, where — and is the sibling `chats` vector available at that point? If no, say NO plainly.

2. How does `MirrorChunkDecomposer` (src/Schema/Mirror/MirrorChunkDecomposer.php) handle a result payload that has several parallel vectors (`participants` + `chats` + `users`)? Does it zip parallel vectors together, or iterate each independently and lose the association? Quote the loop(s).

3. Count the places that would have to change to thread one extra `context` argument: list every call site of `MirrorFactDecomposer::decompose()` and `decomposeChildren()` in src/ AND tests/ (file:line each, with the count total). Be exhaustive — this number is the scope estimate.

4. Does `MirrorUpdateIngester::ingest()` or `MirrorIngesterFactory` ever pass anything besides `(tfName, accountId, payload)` into the decomposer? Quote the signature. Is there any existing extension point for extra context?

Every command must be wrapped: `timeout -k 5 30 <cmd>`. Exit 124 is a reportable failure, never a retry loop.

REPORT BACK (tight, no preamble): the four answers with file:line evidence and short quoted lines, ending with one line: "SCOPE: N call sites across M files; mechanism needed: <one sentence>". Nothing else.

I'll investigate read-only.

**1. Call chain.** `decompose()` has exactly two production callers, neither of which ever routes a `channels.channelParticipants` payload:
- `src/Schema/Mirror/MirrorChunkDecomposer.php:105` and `:115` — `decomposeByCtor()`, reached only from `decomposeChunk(int $accountId, array $chunk)` which loops **only** `new_messages` (:46), `users` (:58), `chats` (:70). No `participants` loop exists.
- `src/Teleframe/Ingest/MirrorUpdateIngester.php:61` — `ingest()`, whose payload comes from `MirrorIngesterFactory::build()`'s closure `src/Laravel/MirrorIngesterFactory.php:63-95`, which does `self::unwrapUpdate($update)` then `$catalog->tableForCtor($ctor)` (:67) and returns early at :68-70 if the constructor has no mirror table. `tableForCtor` matches catalog ctors; `channels.channelParticipants` is **not a catalog ctor** — `grep -c "ChannelParticipants" src/Schema/schema/mirror-catalog.json` = `0`. So that payload returns at :69 and is never decomposed.

**Is a `channels.channelParticipants` payload ever decomposed into per-participant `decompose()` calls anywhere in src/ or tests? NO.** The only `participants` vectors in the tree are unrelated `channels.getParticipants` response fixtures in `tests/Store/PeerTargetRoutingTest.php:215,260,329,458` and `tests/Store/Backup/PeerMembershipTest.php:239`, consumed by `src/Teleframe/Store/Backup/PeerMembership.php:298` (`$result['participants'] ?? null`) — a totally separate code path that never touches the mirror. The sibling `chats` vector is therefore **not** available at any decomposition point, because no such point exists.

**2. `MirrorChunkDecomposer` loses the association.** Three independent `foreach` loops, no zip, no shared index — e.g. `MirrorChunkDecomposer.php:70-79`:
```php
foreach ($chunk['chats'] ?? [] as $chat) {
    if (! is_array($chat) || ! isset($chat['_'])) { $clues[] = 'chats: entry without a constructor…'; continue; }
    $result = $this->decomposeByCtor('tf_chats', $accountId, $chat);
```
Each element is decomposed in isolation against a single hardcoded `$tfName`; there is no `$i` correlation between `participants[$i]` and `chats[0]`. The `count` field (`src/Schema/schema/sources/TL_telegram_v227.tl:782`) is never read.

**3. Call sites to thread one extra `context` argument — 4 total across 4 files.**
- `decompose()` declarations: `src/Schema/Mirror/MirrorFactDecomposer.php:45`
- `decompose()` callers: `src/Schema/Mirror/MirrorChunkDecomposer.php:105`, `src/Schema/Mirror/MirrorChunkDecomposer.php:115`, `src/Teleframe/Ingest/MirrorUpdateIngester.php:61`, `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:150`
- `decomposeChildren()` declarations: `MirrorFactDecomposer.php:121`; sole caller: `MirrorFactDecomposer.php:102` (from `decompose()` itself)
- Transitive second-order: `MirrorUpdateIngester::ingest()` at `MirrorUpdateIngester.php:54` called from `src/Laravel/MirrorIngesterFactory.php:75` and `tests/Ingest/MirrorUpdateIngesterTest.php:159`

**4. No extension point.** `MirrorUpdateIngester::ingest()` signature (`src/Teleframe/Ingest/MirrorUpdateIngester.php:54-60`):
```php
public function ingest(
    ConnectionInterface $db,
    int $accountId,
    array $payload,
    string $table,
    callable $hydrate,
): array {
```
Five params, none optional, no context/varargs slot. `MirrorIngesterFactory::build(..., callable $hydrate)` (`src/Laravel/MirrorIngesterFactory.php:43-47`) is the only construction seam and threads nothing extra. The decomposer's own signature `decompose(string $tfName, int $accountId, array $payload)` (`MirrorFactDecomposer.php:45`) has exactly 3 params, and `MirrorChunkDecomposer::decomposeChunk(int $accountId, array $chunk)` (:40) likewise. The nearest thing to an extension point is `decomposeChildren()`'s existing optional `array $carriedClues = []` (:121), a pattern that could be copied — but it carries clues, not column values.

SCOPE: 4 call sites across 4 files (plus 2 second-order `ingest()` sites); mechanism needed: add an optional `array $context = []` to `decompose()`/`decomposeChildren()`/`ingest()` that `childRow()` consults when a key column is absent from the item, plus a new `channels.channelParticipants`-aware routing path in `MirrorIngesterFactory` (ctor currently not in the catalog) that supplies `channel_id` — and with no `chats`-correlation existing, that path must itself decide how to recover `channel_id` from a payload that does not carry it.
