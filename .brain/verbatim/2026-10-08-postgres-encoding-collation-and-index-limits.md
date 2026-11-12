READ-ONLY research. Do NOT write, edit, or create any files anywhere. Do NOT run any database commands or migrations. Repo is irrelevant to you except as context. Your ONLY output is your final message text.

You are an L2 narrow research agent. You owe EXACTLY one thing: fetch and quote AUTHORITATIVE PRIMARY SOURCES (PostgreSQL official docs) for the Postgres collation/encoding/index-tuple-limit facts below. You must NOT recall these numbers — fetch them.

BOUND EVERY COMMAND: `timeout -k 5 <secs> <cmd>` for any curl/shell. If you use webfetch, prefer it. Exit 124 is a named failure to report, never a silent retry loop. Retry a failed fetch at most twice, then report it as unfetched.

FACTS TO SOURCE AND QUOTE (each needs: the URL you actually fetched, and a SHORT VERBATIM QUOTE):

(A) ENCODING: Does Postgres have a per-column "charset" like MySQL? No — confirm that the database encoding is fixed at CREATE DATABASE time and that a column cannot have a different encoding from its database. Explain precisely what IS per-column: the COLLATION. Quote the docs on character set support (encoding) and on collation. Also note the important consequence: since there is no per-column charset, `text`/`varchar` columns all cost the same per character regardless of script — contrast this with MySQL where utf8mb4 reserves up to 4 bytes per character.

(B) WHAT IS ACTUALLY STORED PER CHARACTER: Postgres stores text internally as variable-length, NOT fixed 4-bytes-per-char padding. Confirm this (it matters for size calculations). Also: the size of a `text` value = 24-byte varlena header + 1 byte length + the characters in the DATABASE ENCODING (so a 4-byte-per-char encoding costs 4 bytes per char). Find the authoritative statement about varlena header size and how long strings are handled (TOAST, out-of-line storage past ~2KB). Confirm the ~2KB TOAST threshold and cite it.

(C) COLLATE: what `COLLATE` actually does — it sets comparison/sort ORDER and equality, it does not change the stored bytes. Confirm from docs. Also: non-default collations must be IMMUTABLE to be indexable — confirm this constraint precisely (this is the crucial fact: a non-default collation on an indexed column must be IMMUTABLE).

(D) ICU vs LIBC collations: what libcollations (libc) are vs ICU collations, when each is used, which collations are IMMUTABLE vs which are NOT (e.g. `und-x-icu` provider, `locale`/`provider` columns in pg_collation), and the practical rule that only some collations can be used in an index. Cite the docs page on collation creation / ICU collations and the pg_collation catalogue description.

(E) BTREE INDEX TUPLE LIMIT: the maximum size of an index entry in a btree. Find the EXACT modern figure — the historical 2704-byte figure and the modern 2712-byte figure. Confirm the current documented number for your sourced version and say which Postgres version that page documents. Explain why it is ~1/3 of a page (8KB / 3). Also find whether the limit is expressed in BYTES and whether a `varchar(n)` index consumes `n` bytes or the actual value length (i.e. is the limit on the declared length or the stored length?). Cite the btree docs page and/or the datatype docs page for character/varchar index limits. If the docs mention the 2704 → 2712 change, cite where.

(F) Whether Postgres can index a BLOB-like value, and the rule about index row size for TOAST-able long values (do long varchars get truncated at index time, error, or compressed?). There is a documented behaviour where a value too large to index raises "index row size exceeds btree version 4 maximum 2704 for index". Confirm the current error message text if you can find it in docs or release notes.

SOURCES TO TRY (use webfetch; prefer www.postgresql.org/docs/current/):
- https://www.postgresql.org/docs/current/character-set.html
- https://www.postgresql.org/docs/current/collation.html
- https://www.postgresql.org/docs/current/icu.html
- https://www.postgresql.org/docs/current/limits.html
- https://www.postgresql.org/docs/current/datatype-character.html
- https://www.postgresql.org/docs/current/datatype-binary.html
- https://www.postgresql.org/docs/current/storage.html
- https://www.postgresql.org/docs/current/catalog-pg-collation.html
- https://www.postgresql.org/docs/current/indexes-types.html (btree)
- https://www.postgresql.org/docs/current/unsupported-features-sql-standard.html (for "index row size exceeds")
- https://www.postgresql.org/docs/current/sql-createindex.html
- https://www.postgresql.org/docs/current/btree.html

If a page 403s or is unavailable, say so explicitly for that fact and label it UNFETCHED. Do NOT fill in a number from memory — an unsourced number is worse than a gap, because these numbers govern design decisions.

OUTPUT FORMAT: a numbered list. For each fact: the fact stated precisely, the URL fetched, a short verbatim quote in quotation marks, and a confidence note (Fetched-and-quoted / Partially-quoted-paraphrased / UNFETCHED-UNCITED-FROM-MEMORY). End with a short list of anything you could NOT source.

I'll fetch the PostgreSQL docs now.

character-set.html 404s — the real page is `charset.html`. Fetching the rest.

Need the exact byte figures. Fetching CREATE COLLATION docs and searching for 2704/2712 in release notes and source.

Enough sourcing. Compiling the report.

## Sourced findings — PostgreSQL docs (all `current` = **PostgreSQL 18**, "Documentation → PostgreSQL 18")

**1. Database encoding is fixed per-database, not per-column; the encoding cannot differ from the database's.**
URL: https://www.postgresql.org/docs/current/multibyte.html (23.3 Character Set Support)
Quote: *"The default character set is selected while initializing your PostgreSQL database cluster using initdb. It can be overridden when you create a database, so you can have multiple databases each with a different character set."* and *"The encoding for a database is stored in the system catalog pg_database."*
Also: *"When copying any other database, the encoding and locale settings cannot be changed from those of the source database."*
Corollary for `varchar(n)`: https://www.postgresql.org/docs/current/datatype-character.html — *"Both of these types can store strings up to n characters (not bytes) in length."*
Confidence: **Fetched-and-quoted.** Note: there is no doc sentence literally saying "a column cannot have a different encoding from its database"; it is an inference from encoding being a per-database catalog property. There is also no PostgreSQL doc contrasting with MySQL's per-column charset or utf8mb4's 4-bytes-per-char reservation — that contrast is UNFETCHED from primary sources.

**2. What IS per-column is the COLLATION.**
URL: https://www.postgresql.org/docs/current/collation.html (23.2 Collation Support)
Quote: *"The collation feature allows specifying the sort order and character classification behavior of data per-column, or even per-operation."* and *"Conceptually, every expression of a collatable data type has a collation. (The built-in collatable data types are text, varchar, and char."*
Confidence: **Fetched-and-quoted.**

**3. Bytes-per-character is a property of the database encoding (UTF8 = 1–4), not of the column.**
URL: https://www.postgresql.org/docs/current/multibyte.html, Table 23.3 "PostgreSQL Character Sets" columns *Bytes/Char*: UTF8 → `1–4`; LATIN1 → `1`; EUC_KR → `1–3`; GB18030 → `1–4`.
Implication (a UTF8 database costs up to 4 bytes per character, a LATIN1 database 1 byte, for the same text) is arithmetic from the table, not a quoted sentence.
Confidence: **Fetched-and-quoted (table values); Partially-quoted-paraphrased (the cost inference).**

**4. `COLLATE` sets comparison/sort order, not stored bytes.**
URL: https://www.postgresql.org/docs/current/collation.html
Quote: *"When the database system has to perform an ordering or a character classification, it uses the collation of the input expression. This happens, for example, with ORDER BY clauses and function or operator calls such as <."* and *"A collation is a SQL schema object that maps an SQL name to locales provided by libraries installed in the operating system."*
URL: https://www.postgresql.org/docs/current/indextypes.html is about index types; the collation-per-index rule is at https://www.postgresql.org/docs/current/indexes.html → "Indexes and Collations", whose source (doc/src/sgml/indices.sgml) reads: *"An index can support only one collation per index column. If multiple collations are of interest, multiple indexes may be needed."*
Confidence: **Fetched-and-quoted** (the rendered page section was read from the SGML source at REL_18_STABLE; the rendered anchor text matched).

**5. The immutability rule is documented — but as a rule about index expressions/functions, not phrased as "a non-default collation must be IMMUTABLE".**
URL: https://www.postgresql.org/docs/current/sql-createindex.html
Quote: *"All functions and operators used in an index definition must be "immutable", that is, their results must depend only on their arguments and never on any outside influence (such as the contents of another table or the current time)."*
Source of the actual error: `src/backend/commands/indexcmds.c` (REL_18_STABLE), lines 2034–2038: `errmsg("functions in index expression must be marked IMMUTABLE")`.
Confidence: **Fetched-and-quoted, with a correction.** The precise constraint on *collation* in an index is **determinism, not immutability**: `src/backend/catalog/index.c` lines 835–848 reject a nondeterministic collation for pattern opclasses — `"nondeterministic collations are not supported for operator class \"%s\""`. There is no doc or source sentence stating "non-default collations must be IMMUTABLE to be indexable". Treat that phrasing as **UNFETCHED-UNCITED-FROM-MEMORY / likely wrong**.

**6. ICU vs libc collations, and which are usable in indexes.**
URL: https://www.postgresql.org/docs/current/collation.html
Quotes: *"One standard provider name is libc, which uses the locales provided by the operating system C library... Another provider is icu, which uses the external ICU library."* · *"Also, a libc collation is tied to a character set encoding... The same collation name may exist for different encodings."* · *"ICU collations are independent of the encoding, so there is always only one ICU collation of a given name in a database."* · *"initdb uses the ICU APIs to extract a set of distinct locales... named in BCP 47 language tag format, with a "private use" extension -x-icu appended"* · `und-x-icu` — *"ICU "root" collation. Use this to get a reasonable language-agnostic sort order."* · *"All standard and predefined collations are deterministic, all user-defined collations are deterministic by default."* · *"B-tree cannot use deduplication with indexes that use a nondeterministic collation. Also, certain operations are not possible with nondeterministic collations, such as some pattern matching operations."*
Practical indexability rule, from https://www.postgresql.org/docs/current/collation.html + source: **deterministic** collations (all libc, all predefined, ICU with `deterministic = true`) are indexable; **nondeterministic** ICU collations are rejected for pattern-matching operator classes (`*_pattern_ops`) and lose btree deduplication.
URL: https://www.postgresql.org/docs/current/sql-createcollation.html — *"Nondeterministic collations are only supported with the ICU provider."*
Catalog, https://www.postgresql.org/docs/current/catalog-pg-collation.html: `collprovider char` — *"Provider of the collation: d = database default, b = builtin, c = libc, i = icu"*; `collisdeterministic bool`; `colllocale text` — *"Collation provider locale name... If the provider is libc, colllocale is NULL; collcollate and collctype are used instead."*
Confidence: **Fetched-and-quoted.**

**7. Text is variable-length; per-value cost is 1-byte or 4-byte header plus the encoded characters — NOT a fixed 4-bytes-per-char padding.**
URL: https://www.postgresql.org/docs/current/datatype-character.html
Quote: *"The storage requirement for a short string (up to 126 bytes) is 1 byte plus the actual string, which includes the space padding in the case of character. Longer strings have 4 bytes of overhead instead of 1. Long strings are compressed by the system automatically, so the physical requirement on disk might be less."*
**Correction to the task premise:** the header is **1 byte (≤126 bytes) or 4 bytes (longer)**, not 24. The *18*-byte figure is the TOAST pointer, not a varlena header.
URL: https://www.postgresql.org/docs/current/storage-toast.html (66.2 TOAST): *"a data type must have a variable-length (varlena) representation, in which, ordinarily, the first four-byte word of any stored value contains the total length of the value in bytes (including itself)"* · *"the value has only a single-byte header instead of the normal four-byte header"* · *"the total size of an on-disk TOAST pointer datum is therefore 18 bytes regardless of the actual size of the represented value."*
Confidence: **Fetched-and-quoted.** The "24-byte varlena header" in the task brief is **wrong** and is refuted by the quote above.

**8. TOAST threshold ~2KB, out-of-line storage.**
URL: https://www.postgresql.org/docs/current/storage-toast.html
Quote: *"The TOAST management code is triggered only when a row value to be stored in a table is wider than TOAST_TUPLE_THRESHOLD bytes (normally 2 kB). The TOAST code will compress and/or move field values out-of-line until the row value is shorter than TOAST_TUPLE_TARGET bytes (also normally 2 kB, adjustable)."* · *"Out-of-line values are divided (after compression if used) into chunks of at most TOAST_MAX_CHUNK_SIZE bytes (by default this value is chosen so that four chunk rows will fit on a page, making it about 2000 bytes)."*
Confidence: **Fetched-and-quoted.**

**9. Btree index tuple limit is ~1/3 of a page — the docs state it only qualitatively; the exact byte figures are in the source, not the docs.**
URL: https://www.postgresql.org/docs/current/btree.html (65.1 B-Tree Indexes)
Quote: *"Any data type that can be sorted into a well-defined linear order can be indexed by a btree index. The only limitation is that an index entry cannot exceed approximately one-third of a page (after TOAST compression, if applicable)."*
Why 1/3: `src/include/access/nbtree.h` (REL_18_STABLE) lines 158–173 — *"We actually need to be able to fit three items on every page, so restrict any one item to 1/3 the per-page available space."* and
```
#define BTMaxItemSize \
(MAXALIGN_DOWN((BLCKSZ - MAXALIGN(SizeOfPageHeaderData + 3*sizeof(ItemIdData)) \
	 - MAXALIGN(sizeof(BTPageOpaqueData))) / 3) - MAXALIGN(sizeof(ItemPointerData)))
```
With BLCKSZ=8192, page header 24, ItemIdData 4, BTPageOpaqueData 16, ItemPointerData 6: inner = (8192−40−16)/3 = **2712**; minus MAXALIGN(6)=8 → **BTMaxItemSize = 2704** and **BTMaxItemSizeNoHeapTid = 2712**.
So: **2704 is the modern leaf-entry limit (btree v4, with heap TID); 2712 is the no-heap-TID variant (btree v3/root/internal).** The historical PG ≤11 figure was also 2712 (`REL_11_STABLE` nbtree.h: `BTMaxItemSize(page) = MAXALIGN_DOWN((PageGetPageSize(page) − ...) / 3)` — no ItemPointerData subtraction). The 2704/2712 split is **not** a "2704→2712 raise"; PG 12 release notes state the opposite direction — https://www.postgresql.org/docs/12/release-12.html: *"In new btree indexes, the maximum index entry length is reduced by eight bytes, to improve handling of duplicate entries (Peter Geoghegan)"*.
Confidence: **Fetched-and-quoted** for "approximately one-third of a page" and the macro; **Fetched-and-computed** for 2704/2712 (arithmetic on the quoted macro — I did not find either number printed in any documentation page). Version documented by the docs pages: **PostgreSQL 18**.

**10. The limit is in BYTES of the actual stored value, and TOAST compression applies before the check — a `varchar(n)` does not consume n bytes.**
Quote (btree.html): *"an index entry cannot exceed approximately one-third of a page (after TOAST compression, if applicable)."*
Combined with the datatype page: a `varchar(5000)` holding10 characters indexes as ~14 bytes. The declared `n` never enters the index size.
Confidence: **Fetched-and-quoted.**

**11. Error text for an oversized index entry, current (REL_18_STABLE).**
File: `src/backend/access/nbtree/nbtutils.c` lines 4231–4242
```c
errmsg("index row size %zu exceeds btree version %u maximum %zu for index \"%s\"",
       itemsz, needheaptidspace ? BTREE_VERSION : BTREE_NOVAC_VERSION,
       needheaptidspace ? BTMaxItemSize : BTMaxItemSizeNoHeapTid, ...),
errdetail("Index row references tuple (%u,%u) in relation \"%s\".", ...),
errhint("Values larger than 1/3 of a buffer page cannot be indexed.\n"
        "Consider a function index of an MD5 hash of the value, or use full text indexing.")
```
PG ≤11 (`nbtinsert.c`) used a different text: `"index row size %zu exceeds maximum %zu for index \"%s\""` — **no "btree version 4" clause**. So the message in the brief ("exceeds btree version 4 maximum 2704") is the *modern* form; on a btree v4 leaf index the limit printed is 2704.
Confidence: **Fetched-and-quoted** from upstream source. Not present in the HTML docs; https://www.postgresql.org/docs/current/unsupported-features-sql-standard.html (404 as `unsupported-features-sql-standard`; the current filename is `unsupported-features-sql-standard.html` → 404) — **no doc page states it**.

**12. Oversized values error — they are not truncated, and compression may rescue them.**
`btree.html`: the check applies *"after TOAST compression"*, so a compressible value above the raw limit can still index; an incompressible one raises the error above. `nbtutils.c` `ereport(ERROR, ...)` with `ERRCODE_PROGRAM_LIMIT_EXCEEDED`.
Confidence: **Fetched-and-quoted.**

**13. BLOB-like values are `bytea`, variable-length, TOAST-able, and indexable within the same limit.**
URL: https://www.postgresql.org/docs/current/datatype-binary.html
Quote: Table 8.6, `bytea` — storage *"1 or 4 bytes plus the actual binary string"*; *"The SQL standard defines a different binary string type, called BLOB or BINARY LARGE OBJECT."*
Confidence: **Fetched-and-quoted** for the storage figure and BLOB equivalence; the index limit for bytea follows from the same btree rule (**Partially-sourced / inferred**).

## Could NOT source (do not fill these from memory)
- Any PostgreSQL doc statement that a column "cannot have a different encoding from its database" — only the per-database encoding facts are documented; the prohibition is inferred.
- Any PostgreSQL doc contrasting with MySQL per-column charset or utf8mb4's fixed 4-byte-per-character reservation. Not in these pages.
- Any doc statement that "a non-default collation on an indexed column must be IMMUTABLE". The documented rule is immutability of index **expressions/functions**; the collation-specific rule is **determinism** (`collisdeterministic`).
- The numbers **2704** and **2712** printed in any documentation page — they exist only as a macro arithmetic in `src/include/access/nbtree.h` (REL_18_STABLE) and the PG 12 release note's "reduced by eight bytes".
- The exact error string in documentation or release notes (fetched from upstream C source instead).
- `character-set.html`, `icu.html`, `unsupported-features-sql-standard.html` — all 404; the real pages are `charset.html` (chapter), `multibyte.html` (23.3), `collation.html` (23.2, contains ICU), and `charset.sgml` (source of both).
