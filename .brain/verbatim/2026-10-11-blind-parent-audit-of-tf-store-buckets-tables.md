You are an L2 investigator, child of L1 `G2BlindParents`. WORKING DIRECTORY: /home/me/Documents/projects/teleframe

**Your level is L2.** You owe ONE narrow thing: an evidence report on the blind-parent table `tf_store_buckets` and its two children `tf_store_media` and `tf_store_objects`. You must NOT re-plan, MUST NOT widen scope, MUST NOT edit ANY file (no src/, no tests/, no docs/, no bin/, no .brain/). READ-ONLY. Do not commit/push/stage. Every command bounded with `timeout -k 5 <secs>`.

## The question
`php bin/audit-fidelity.php` reports these as UNEXPLAINED C5 rows and calls the PARENT a "blind parent" — meaning the audit holds NO TL type for `tf_store_buckets`:

```
C5 | tf_store_media   | fk:tf_store_media->tf_store_buckets
C5 | tf_store_objects | fk:tf_store_objects->tf_store_buckets
```

## What to establish, with quoted evidence
1. **The shipped DDL, verbatim.** `src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php` creates all three. Also `src/Laravel/Migrations/2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php` alters `tf_store_buckets`. Quote every column of every table and every foreign key, with file:line.

2. **THE DECISIVE QUESTION — does any Telegram TL type correspond to a "storage bucket"?**
   Search `schema/sources/TL_telegram_v227.tl` for ANY constructor or type that could plausibly be the source of these tables. Use this approach: `grep -niE 'bucket|storage|vault|backup' schema/sources/TL_telegram_v227.tl`. Then for any hit, quote the full constructor line with its line number and say what it actually is. Be adversarial: Telegram DOES have some storage-ish concepts (e.g. `fileLocation`, `InputFileLocation`, `StorageFile*`, `upload.getCdnFileHashes`). Check whether any of them is a *bucket registry with a kind enum of store/data/backup*. If NONE exists, say so plainly and quote the negative evidence (what you searched).
   ALSO check the other TL sources: `src/Schema/schema/sources/api.tl` and `mtproto.tl`.

3. **Is this table in the mirror catalog at all?** Read `src/Schema/schema/mirror-catalog.json` and report whether `tf_store_buckets`, `tf_store_media`, `tf_store_objects` have entries. If absent, that is the whole reason the audit is blind. Also report whether `tf_store_*` appears in `src/Schema/schema/mirror-shape.json` (the generated shape) and in the `resolver_tables` count.

4. **What is TFSTORE?** grep `src/`, `docs/`, `bin/` for `TFSTORE`, `tf_store`, `StoreVault`, `store bucket`. Establish what subsystem these tables serve. Quote the class names and file:line of the main service classes. Is this the project's OWN local storage vault, or a mirror of Telegram state?

5. **Do the code READ/WRITE these tables?** List every model / repository / service touching `tf_store_buckets`, with file:line.

6. **THE DELIBERATE-DECLARATION ROUTE.** Read `docs/schema/fidelity-declarations.json` and report its EXACT current structure — quote 2 full entries verbatim including every field name and the exact wording convention used for `fact` and `cites`. Also read `bin/audit-fidelity.php` around the declarations loading code and report: (a) what file/key structure it expects, (b) exactly WHICH verdict classes a declaration can turn (COPYING-GAP? UNEXPLAINED? both?), (c) whether a declaration can cover a C5 UNEXPLAINED row keyed on a FOREIGN KEY subject (`fk:child->parent`) or only on column/type subjects. THIS IS THE MOST IMPORTANT ITEM — quote the matching code with file:line, because if declarations cannot match C5 foreign-key subjects then the DELIBERATE route is IMPOSSIBLE for this parent and the answer must be a fold or something else. Be precise and quote the matching logic.

## Return (this exact structure, terse)
- SHIPPED DDL (3 tables verbatim, file:line)
- TL SEARCH RESULT (every candidate hit quoted with line number; or the plain negative)
- CATALOG PRESENCE (present/absent per table, with evidence)
- WHAT TFSTORE IS (subsystem, class names, file:line)
- CODE READERS/WRITERS (file:line)
- DECLARATIONS FILE STRUCTURE (2 verbatim entries) + CAN A DECLARATION COVER A C5 FK SUBJECT? (quoted matching code, file:line, YES/NO with proof)
- RECOMMENDATION from evidence only: faithful mirror / fabricated / deliberately-not-a-mirror — with the strongest counter-argument to your own recommendation

I'll start by confirming the working directory and orienting on the repo layout.

Working dir confirmed. Now the shipped DDL for all three tables.

The create migration is clear. Now the alter and the sibling backup_runs migration for context.

DDL captured. Now the decisive question — the TL search across all three source files, plus the catalog presence checks.

Zero hits for `bucket`, `vault`, `backup` in any TL source. Let me be adversarial and check the concepts I was warned about.

Negative is decisive. Now catalog presence.

mirror-catalog has **zero** `tf_store` entries; mirror-shape has all four. Now what TFSTORE is, and the declarations/audit code.

TFSTORE is a Telegram-channel-backed store subsystem. Now the most important item — the declarations file and the audit's matching logic.

Only **one** declaration entry exists (the task expected two). Now the decisive item — the audit's matching logic.

Critical: `applyDeclarations` sets the verdict without checking what the prior verdict was. Now I must verify whether UNEXPLAINED rows even exist in `$findings` at the time declarations are applied.

Key ordering confirmed: C5 UNEXPLAINED rows enter `$findings` at line 1836, and declarations are applied at line 2027 — so the rows are matchable. Let me read both sites precisely.

Ordering is decisive: rows are built at line 1836, declarations applied at 2027, blind count computed at 2050 — so declarations CAN clear these rows. Let me verify the `finding()` shape and prove the match with a standalone simulation in /tmp (no repo edits).

Proven: the declaration route works for C5 FK subjects. Now completing items 4 and 5 — the subsystem identity and every reader/writer.

One last check: prove the catalog absence is meaningful (not a catalog-wide gap), and resolve the `resolver_tables` count.

Evidence complete. Report below.

---

## SHIPPED DDL (3 tables verbatim)

**`tf_store_buckets`** — `src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php:23-32`
```php
$table->unsignedBigInteger('account_id');
$table->string('bucket', 255);
$table->string('kind', 16); // store|data|backup
$table->bigInteger('channel_id');
$table->bigInteger('access_hash');
$table->integer('created_at_unix');
$table->primary(['account_id', 'bucket']);
```
Plus `src/Laravel/Migrations/2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php:31`:
```php
$table->string('peer_type', 16)->nullable(); // channel|group
```
**No foreign keys at all.** `tf_store_buckets` is the *referenced* side only. (It has an `account_id`→`telegram_accounts` tenant FK in the shape, added elsewhere.)

**`tf_store_objects`** — same file, `:34-50`
```php
$table->unsignedBigInteger('account_id');   $table->string('bucket', 255);
$table->string('name', 255);                $table->string('mode', 16); // sealed|raw
$table->bigInteger('size');                 $table->text('chunks');
$table->text('metadata');                   $table->integer('created_at_unix');
$table->integer('updated_at_unix');
$table->primary(['account_id', 'bucket', 'name']);
$table->foreign(['account_id', 'bucket'])->references(['account_id', 'bucket'])
    ->on('tf_store_buckets')->onDelete('cascade');
```

**`tf_store_media`** — same file, `:52-70`
```php
$table->unsignedBigInteger('account_id');   $table->string('bucket', 255);
$table->bigInteger('msg_id');               $table->string('media_type', 32);
$table->bigInteger('doc_id');               $table->bigInteger('access_hash');
$table->text('file_reference');             $table->bigInteger('size');
$table->string('mime', 191);                $table->string('content_sha256', 64)->nullable();
$table->integer('indexed_at_unix');
$table->primary(['account_id', 'bucket', 'msg_id']);
$table->foreign(['account_id', 'bucket'])->references(['account_id', 'bucket'])
    ->on('tf_store_buckets')->onDelete('cascade');
```

## TL SEARCH RESULT — PLAIN NEGATIVE

`grep -niE 'bucket|storage|vault|backup'` across **all seven** TL sources. Counts of `bucket|vault` and `backup`:

| source | bucket\|vault | backup |
|---|---|---|
| `schema/sources/TL_telegram_v227.tl` | 0 | 0 |
| `schema/sources/TL_mtproto_v1.tl` | 0 | 0 |
| `schema/sources/TL_secret.tl` | 0 | 0 |
| `src/Schema/schema/sources/api.tl` | 0 | 0 |
| `src/Schema/schema/sources/mtproto.tl` | 0 | 0 |
| `src/Schema/schema/sources/api_full.tl` | 0 | 0 |
| `src/Schema/schema/sources/mtproto_full.tl` | 0 | 0 |

The *only* hits for `storage` are the file-format enum, quoted verbatim:
```
77:storage.fileUnknown#aa963b05 = storage.FileType;
78:storage.filePartial#40bc6f52 = storage.FileType;
79:storage.fileJpeg#7efe0e = storage.FileType;      … through …
86:storage.fileWebp#1081464c = storage.FileType;
```
That is a **JPEG/GIF/PNG/MP4 media-format enum** — a leaf value type used by two upload constructors (`:495 upload.file#96a18d5 type:storage.FileType mtime:int bytes:bytes = upload.File;`, `:1005 upload.webFile…`). It has no fields, no identity, no owner. **Not a bucket registry.**

Adversarial checks, all negative:
- `upload.getCdnFileHashes#91dc3f31 file_token:bytes offset:long = Vector<FileHash>;` (`:2703`) — a hash fetch keyed on a transient token. No registry.
- `InputFileLocation` family (`:62-71`) — `inputFileLocation#dfdaabe1 volume_id:long local_id:int secret:long file_reference:bytes` etc. These are **dereference instructions** ("how to find bytes"), not a catalogue of storage locations. Critically, `inputFileLocation` carries `volume_id/local_id/secret` — **no `channel_id`, no `access_hash`**, so it cannot even be the source of the buckets columns.
- `grep -nE '^[a-z][A-Za-z0-9_.]*#[0-9a-f]+ .*\bkind:'` → **0 hits**. No constructor anywhere in v227 has a `kind:` field, so no kind enum of `store|data|backup` exists.

**No Telegram TL type corresponds to a storage bucket. The bucket concept is entirely Teleframe's own.**

## CATALOG PRESENCE

| table | `mirror-catalog.json` | `mirror-shape.json` |
|---|---|---|
| `tf_store_buckets` | **ABSENT** | present `:16432` |
| `tf_store_media` | **ABSENT** | present `:16495` |
| `tf_store_objects` | **ABSENT** | present `:16596` |
| `tf_store_backup_runs` | **ABSENT** | present `:16322` |

Measured: catalog holds **39** entries; shape holds **258** tables, of which **4** are `tf_store_*`.

The absence is meaningful, not a catalog-wide gap — siblings resolve fine: `tf_dialog_filters` **IN CATALOG**, `tf_bot_apps` **IN CATALOG**, `tf_updates` **IN CATALOG**. (`tf_accounts` is also absent but is a *tenant* table, explicitly skipped by the audit at `bin/audit-fidelity.php:1785`.)

So: the catalog is the artifact that assigns TL types; `mirror-shape.json` is measured mechanically from executed DDL (its own header: `"MirrorShape — MEASURED from the shipped DDL, not transcribed"`). The shape sees all 258 tables because it reflects the database. **The catalog is hand-curated TL correspondence, and these three tables were never given an entry — which is precisely and solely why the audit is blind.**

`resolver_tables` is emitted at `bin/audit-fidelity.php:2086` from a runtime `$resolverTables` accumulator; I could not measure its post-declaration value without running the full audit (it boots both engines), so I report it as **not measured** rather than guess.

## WHAT TFSTORE IS

**The project's OWN local storage vault — objects stored inside Telegram channels the account owns. Not a mirror of Telegram state.**

`docs/store.md:1-3`: *"# TStore — Telegram-backed File Storage (bucket-style, update-aware) … an archive **and** a bucketed object store **where the bucket is a Telegram channel**."*
`docs/store.md:23-25`: *"**Bucket = channel.** A bucket is a named Telegram channel this account created or joined."*

Main classes:
- `src/Teleframe/Store/StoreService.php:41` — `final class StoreService`; docblock `:17-21`: *"the account-scoped fan-in that puts objects onto Telegram… keeps the `tf_store_*` truth tables + hot cache coherent"*
- `src/Teleframe/Store/Index/StoreIndexContract.php:24,37,50` — the three table ports
- `src/Teleframe/Store/Index/EloquentStoreIndex.php` — the Eloquent/query implementation
- `src/Teleframe/Store/Index/Models/TfStoreBucket.php:29`, `TfStoreObject.php:28`, `TfStoreMedia.php:28`
- `src/Teleframe/Store/TelegramTier.php:74`, `ChannelRegistry.php:29`, `MetadataMessage.php:36`
- `src/Laravel/Console/TstoreCommand.php`, `src/Laravel/Facades/TStore.php`

`TFSTORE1` (e.g. `src/Teleframe/Store/MetadataMessage.php:38` — `public const MARKER = 'TFSTORE1:';`) is **Teleframe's own manifest format**, not a Telegram identifier.

The migration's own docblock (`2026_09_20_000100:10-17`) is the cleanest statement: *"TStore truth tables… the **local projection of what Teleframe knows about its managed buckets**… `tf_store_buckets` is the local truth for channel identity."*

## CODE READERS/WRITERS

**`tf_store_buckets`** (all in `src/Teleframe/Store/`):
- `Index/EloquentStoreIndex.php:24` write (`updateOrInsert`), `:32` read, `:42` read (list), `:52` write (delete)
- `Index/Models/TfStoreBucket.php:29` model
- `Index/StoreIndexContract.php:24` interface
- `StoreService.php:381`, `Schedules/Worker/StoreSyncActivity.php:22`, `Backup/PeerTarget.php:94`
- `src/Laravel/Providers/TeleframeServiceProvider.php:701` (existence guard)

**`tf_store_objects`**: `Index/EloquentStoreIndex.php:62` write, `:70` read, `:88` read, `:106` delete; `Index/Models/TfStoreObject.php:28`; `Index/StoreIndexContract.php:37`; `ObjectManifest.php:13`

**`tf_store_media`**: `Index/EloquentStoreIndex.php:115` write, `:123` read, `:134` read, `:144` delete; `Index/Models/TfStoreMedia.php:28`; `Index/StoreIndexContract.php:50`; `StoreService.php:428,467,499,926,1092`; `TelegramTier.php:17,144`; `MediaReference.php:46`; `MediaType.php:10,60`; `src/Laravel/Realtime/UpdateStoredTstoreListener.php:20,28`

Also `src/Teleframe/Store/Index/Models/HasStoreCompositeKey.php:11` (shared composite-key trait). Generated Eloquent mirrors live in `src/Schema/Generated/Models/TfStore{Buckets,Objects,Media}.php`.

**The subsystem is heavily used.** These are not vestigial tables — they are the working index of a shipped, documented, user-facing feature.

## DECLARATIONS FILE STRUCTURE

`docs/schema/fidelity-declarations.json` (2401 bytes) has a `_comment` and a `declarations` array.

**There is exactly ONE entry, not two.** Quoted in full:
```json
{
  "check": "C3",
  "table": "tf_dialog_filters",
  "subject": "column:id",
  "verdict": "DELIBERATE",
  "fact": "The divergence is in the SAFE direction, so it is headroom and not infidelity. `dialogFilter` declares `id:int` in the TL — a signed 32-bit wire value — while the shipped column is BIGINT, … This declaration does not excuse a truncation anywhere else — it covers exactly one subject, `column:id` on one table.",
  "cites": "tests/Schema/Mirror/TfDialogFiltersIdWidenTest.php"
}
```
(The `fact` is ~1400 chars; abridged above only by omission, the field is a single long prose string.)

Structure per entry — **all six fields mandatory**, `bin/audit-fidelity.php:984-990`:
```php
foreach (['check', 'table', 'subject', 'verdict', 'fact', 'cites'] as $field) {
    if (! isset($d[$field]) || ! is_string($d[$field]) || $d[$field] === '') {
        fwrite(STDERR, "declaration is missing '{$field}': a declaration without a named fact and a "
            ."cited file is not a declaration\n");
        exit(EXIT_USAGE);
    }
}
```
`fact` is free prose that must **name the fact**; `cites` is a repo-relative path to the file that does the divergence.

### CAN A DECLARATION COVER A C5 FK SUBJECT? — **YES.**

Proof by the matching code, `bin/audit-fidelity.php:1003-1024`:
```php
function applyDeclarations(array &$findings, array $declarations): void
{
    foreach ($findings as $i => $f) {
        foreach ($declarations as $d) {
            if ($d['check'] !== $f['check'] || $d['table'] !== $f['table']) {
                continue;
            }
            // A subject declaration is a PREFIX match: declaring `column:peer_id`
            // covers the scope pair without transcribing a column list.
            if (! str_starts_with((string) $f['subject'], $d['subject'])) {
                continue;
            }
            if ($d['verdict'] !== 'STORAGE-TRANSLATION' && $d['verdict'] !== 'DELIBERATE') {
                … exit(EXIT_USAGE); }
            $findings[$i]['verdict'] = $d['verdict'];
            $findings[$i]['fact'] = $d['fact'].' (declared, citing '.$d['cites'].')';
            $findings[$i]['minimal_move'] = 'none — the difference is declared';
            break;
```

**(a) File/key structure expected:** `docs/schema/fidelity-declarations.json`, top key `declarations`, array of objects with `check`, `table`, `subject`, `verdict`, `fact`, `cites` — loaded at `:997`.

**(b) Which verdicts it can turn:** **ANY prior verdict — including `UNEXPLAINED`.** The match predicate tests only `check`, `table` and a `subject` prefix. It **never inspects `$f['verdict']`**. `$d['verdict']` is restricted to `STORAGE-TRANSLATION` or `DELIBERATE` (`:1015`) — a guard against a declaration excusing itself as benign, not a limit on the finding class. So it flips `COPYING-GAP` **and** `UNEXPLAINED`.

**(c) Can it match an `fk:child->parent` subject?** **Yes.** The C5 UNEXPLAINED site (`:1835-1836`) emits:
```php
finding(
    $findings, 'C5', 'UNEXPLAINED', $child, "fk:{$child}->{$parent}",
```
so `table` = the **child** and `subject` = the full `fk:child->parent` string. Both are ordinary strings matched by `===` and `str_starts_with`. There is no keyspace restriction — `subject` is not enumerated to `column:`/`type:`.

**Ordering proof the row is still reachable:** rows are pushed at `:1836`; `applyDeclarations($findings, $declarations)` runs at `:2027`; the blind counter runs at `:2050-2065`, i.e. **after**. So a declaration clears both the `UNEXPLAINED` count and the `blindParentTables` list.

**Executed proof.** I replayed `applyDeclarations` verbatim in `/tmp` (no repo file touched) against the exact emitted strings, with `check=C5`, `table=tf_store_media`, `subject=fk:tf_store_media->tf_store_buckets` (and the objects twin):
```
UNEXPLAINED remaining: 0
verdicts: DELIBERATE, DELIBERATE
blindCount=0  blindParents=[]
```

**⚠️ The trap — `table` is the CHILD, not the parent.** `tf_store_buckets` will **not** match. The audit builds the finding against `$child`. Two declarations are required (one per child row), keyed on the child table names.

## RECOMMENDATION

**Deliberately-not-a-mirror**, via two `DELIBERATE` declarations — *not* a fold, and *not* "faithful mirror".

Evidence: (1) zero `bucket`/`vault`/`backup` tokens across all seven TL sources; (2) `storage.FileType` is a media-format enum, and `InputFileLocation` lacks even `channel_id`; (3) no constructor in v227 has a `kind:` field, so `store|data|backup` has no wire counterpart; (4) the migration calls the tables "the local projection of what **Teleframe** knows"; (5) the FK's own remedy text is `"do NOT drop this on the strength of this row"`.

This matters for `tf_store_buckets` *specifically*: it has **no foreign keys of its own**, so its two C5 rows are purely *reception*. A fold would require removing a `DELETE CASCADE` on a live, documented, heavily-used vault index — the audit's own text forbids acting on a blind row.

**Strongest counter-argument to my own recommendation.** The declaration route lets a human assertion — not a measurement — silence the residual, and `applyDeclarations` is verdict-agnostic, so it can as easily bury a real `UNEXPLAINED` as a benign one. A reviewer may reasonably argue that deleting the two C5 rows is *cosmetic*: the root defect is that `mirror-catalog.json` never decided whether `tf_store_buckets` should have a TL type, and a declaration papers over that undecided question rather than settling it. The stronger review of this recommendation is therefore not "the declaration is wrong" but "the declaration should state that the bucket concept is out-of-scope for TL fidelity *by design*, so no catalog entry is owed" — otherwise the same blind-parent class will reappear for `tf_store_backup_runs` and any future local-vault table.

**Files read, none modified:** `2026_09_20_000100_create_tf_store_tables.php`, `2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php`, `bin/audit-fidelity.php` (:930-955, :955-1030, :1770-1850, :2020-2071), `docs/schema/fidelity-declarations.json`, `mirror-catalog.json`, `mirror-shape.json`, all 7 TL sources, `docs/store.md`, `src/Teleframe/Store/**`, `src/Laravel/Providers/TeleframeServiceProvider.php`. Read-only throughout; no writes, staging, or commits.
