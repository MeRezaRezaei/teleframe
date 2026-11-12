READ-ONLY investigation in the Laravel PHP package at /home/me/Documents/projects/teleframe.

ABSOLUTE RULES: never edit/create/stage/commit/revert/stash/checkout any file in that repo. Read + static reasoning only. Throwaway probe scripts may go to /tmp ONLY. NEVER run migrations, NEVER run `php artisan teleframe:*`, NEVER write to a DB, NEVER open a network socket. Do NOT composer install, do NOT run the full phpunit suite. Wrap EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40s.

CONTEXT: `src/Schema/Mirror/MirrorFactDecomposer.php:621-623` has, in the private method `castValue()`:
    if (is_int($value) || is_float($value)) {
        return (int) $value;
    }
This truncates every TL `double` value to an int, silently losing the fraction.

YOUR TASK: enumerate the DOUBLE columns that this mirror path can actually write. This is the blast-radius question.

Steps, each with verbatim quoted `file:line` evidence:

1. Find `class MirrorColumn` (src/Schema/Mirror/Ddl/MirrorColumn.php) and the column type mapping. Quote the constructor/properties and the `MirrorColumnType` enum cases verbatim.

2. Find where MirrorColumn objects are DEFINED/LOADED. Search for `new MirrorColumn`, `MirrorColumnType::Double`, and how the TL type -> MirrorColumnType mapping is built. Look at src/Schema/Mirror/MirrorTableResolver.php, src/Schema/Mirror/MirrorShape.php, src/Schema/Mirror/MirrorCatalog.php, and any DDL parser. Quote exactly how a TL `double` type becomes a MirrorColumn, and whether any flag (e.g. `hex`, `peer`, `length`) is set for doubles.

3. Enumerate: which shipped mirror tables have DOUBLE columns, and what are the column names? Sources to use:
   - the committed artifact src/Schema/schema/mirror-shape.json (if it exists) — parse it with jq/php to list every column whose type is "double", grouped by table
   - the shipped migrations in src/Laravel/Migrations/ — grep for `->double(` / `->float(` and list the column names + table
   - the TL scheme (src/Schema/schema/sources/TL_telegram_v227.tl or TL_RELATIVE path) for `double` fields
   Report BOTH the DDL-declared doubles AND the resolver/catalog ones, and note any disagreement.

4. CRUCIAL SUB-QUESTION: are these fields actually DECOMPOSED AND STORED by the mirror path, or excluded/not-mirrored?
   Specifically grep the mirror catalog / column config / shape artifact / resolver for these exact field names and report whether each is present and mirrored:
   - geo coordinates: `geoPoint`, `latitude`, `longitude`, `GeoPoint`, `GeoArea`, `Point`, `location`
   - zoom / mask: `zoom`, `mask` (e.g. the mask zoom of a video mask), `PhotoSize`, `PhotoStrippedSize`, `VideoSize`
   - video offsets: `videoStartTimestamp`, `video_offset_start_seconds`, `videoStartTimestamp`, `start_timestamp`, `document`, `DocumentAttributeVideo` duration
   - any other genuine TL `double` field you find in the scheme
   Quote the evidence either way (present in mirror-shape.json / in the catalog / in a migration = mirrored; absent everywhere = not mirrored).

DELIVERABLE (structured markdown):
- A table: TABLE NAME | COLUMN NAME(s) | declared where (file:line) | is it decomposed+stored by MirrorFactDecomposer? (with quoted evidence)
- A precise, honest split: WHICH columns are genuinely affected, and WHICH tables they belong to.
- Explicitly state whether the headline fields (geo lat/long, zoom, video offset seconds) are mirrored at all. If they are NOT mirrored, say so plainly and quote the proof of absence.
- Anything you could not establish — name it. Do not speculate.

I'll start by reading the key files.

Now let me find how MirrorColumn objects are defined/loaded and the TL type → MirrorColumnType mapping.

Now let me enumerate the doubles in the committed artifacts.

Key lead: the media migration documents GeoPoint being dropped. Let me read that.

Let me run a read-only probe in /tmp that resolves the full graph and lists every Double column.

Now let me write a probe in /tmp that resolves the whole graph and enumerates Double columns.
