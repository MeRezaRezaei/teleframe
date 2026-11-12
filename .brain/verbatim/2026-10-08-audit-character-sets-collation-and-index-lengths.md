READ-ONLY audit task. Repo: /home/me/Documents/projects/teleframe (branch main, dirty tree — do NOT edit, stage, or commit anything).

You are an L2 research agent. You owe EXACTLY this: a precise, evidence-backed audit of CHARACTER SET, COLLATION, and INDEX-LENGTH behaviour in this codebase, per engine, plus the engine-level constraints that govern them. You must NOT write or edit files, must NOT run migrations, must NOT propose a redesign. Another agent owns the design answer; you own only the facts and the cited constraints.

Every shell command must be bounded: `timeout -k 5 <secs> <cmd>` (10-30s for reads). Exit 124 is a named failure to report, never a silent retry loop.

Part A — what the repo actually does today:
1. Grep for `utf8mb4`, `utf8`, `charset`, `collation`, `->string(`, `->char(`, `->text(`, `->binary(`, `->blob(` across `src/Schema/Generator/`, `src/Schema/Mirror/`, and `src/Laravel/Migrations/`. Especially read `src/Schema/Generator/MigrationGenerator.php` and `src/Schema/Generator/Naming.php` and `src/Schema/Mirror/Ddl/`.
2. Where does `varchar(191)` come from and why? Find the rule and quote it with file:line. (Laravel's utf8mb4 index-length convention is relevant — confirm what the repo actually does rather than assuming.)
3. What is the actual database-level charset/collation configuration? Look at `bin/audit-fidelity.php` (lines ~380-400), `bin/prove-mysql-curated-dial.php` (~lines 55-75), any testbench config, `src/Laravel/config/teleframe.php`, and `tests/` harness for connection setup. Report the exact DSN/charset/collation strings per engine: MySQL, Postgres, SQLite.
4. Search the migration docblocks for every existing discussion of charset/collation/index-key-width. These files are extremely heavily commented — quote the substantive reasoning. Known ones: `src/Laravel/Migrations/2026_10_04_000890_add_tf_stars_subscriptions_family_foreign_keys.php` (~lines 85-150), `2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php` (~line 75), `2026_09_29_000300_create_tf_message_search_table.php` (~line 68). Find any others.
5. Telegram-specific Unicode reality in this repo: how are Telegram `string` values (message text, captions, first_name/last_name, bio, custom emoji, right-to-left text, ZWJ emoji sequences, entities) actually stored and searched? Read `src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php` fully and `src/Teleframe/Message/MessageCompiler.php` + `EntityParser.php`. Is search FTS, LIKE, or ngram? Does it work with emoji and RTL? Is there any normalisation (NFC/NFKC) anywhere? grep for `Normalizer`, `mb_`, `iconv`, `grapheme`.
6. `bytes` (binary) columns: how are they declared — `binary`, `blob`, `text`? Can they be indexed? Find the decision and quote it. `bin/audit-fidelity.php` around lines 670-720 has a STORAGE-TRANSLATION rule about this — read it.

Part B — the real engine constraints (these govern any answer; get them right and cite a source, do not recall them):
7. MySQL: the InnoDB index key prefix limit for DYNAMIC/COMPRESSED row format (the 3072-byte vs 767-byte figures and the utf8mb4 relationship), and what `innodb_large_prefix`/row_format does now. Confirm with an authoritative source (MySQL 8.0 reference manual or MariaDB docs) via webfetch — cite the URL you fetched. Also: utf8mb3 vs utf8mb4 (MySQL's `utf8` is really utf8mb3 — confirm), and which collation family (`utf8mb4_0900_ai_ci`, `utf8mb4_unicode_ci`, `utf8mb4_unicode_520_ci`) is default in MySQL 8.0 and what each is for.
8. MySQL: the cost/limits of utf8mb4 columns vs latin1/binary for storage and index size, and the `ROW_FORMAT`/`KEY_BLOCK_SIZE` facts relevant to long indexes. Cite sources.
9. Postgres: does it have a separate charset? What is actually stored per row (no charset-per-column); what does `COLLATE` do; ICU vs libc collations; and the 2712-byte btree index tuple limit with its exact modern figure. Cite the Postgres docs URL you fetched.
10. SQLite: `PRAGMA encoding` (UTF-8/UTF-16), `NOCASE` collation semantics, why SQLite's LIKE is ASCII-only by default, and the recommended `case_sensitive_like` pragma. Cite the SQLite docs URL you fetched.
11. What is the actual rule for storing Telegram message text in a column: TEXT vs VARCHAR(n) vs JSONB vs a dedicated FTS index, and the byte-width implications for indexing each on all three engines. Cite sources for the index-width facts specifically.

Return: Part A as a per-engine findings table (engine, charset/collation in use, where declared file:line, string-column widths in use, what is indexed, what is NOT indexed and why). Then Part B as a cited constraints list — each fact with the URL you actually fetched and a short quote. Any fact you could not source is labelled "UNCITED — from memory" so the reader can discount it. Do not guess at index limits; a wrong byte number here corrupts every design decision built on it.

I'll start with the repo reconnaissance and the environment probe in parallel.

Now let me run the broad greps in parallel.

Interesting — `191` appears only for `username` and `mime`. Let me trace the actual rule.

Now the key migration docblocks and the fact writer's column emission.

Rich documented reasoning. Let me read the two other key docblocks and the MirrorFactWriter string/binary handling.

Now the house rule for `string(...,255)` vs `191`, and the bytes/binary decision.

The enforced rule is `string(..., 255)`. Now the bytes/binary decision and the audit-fidelity STORAGE-TRANSLATION rule.

Now the `bytes`/hex storage decision and the audit-fidelity rules.

Now the DB connection config per engine, and the audit-fidelity 380-400 region.

Postgres tests use `'charset' => 'utf8'`. Now let me fan out Part B (web-sourced engine constraints) to parallel siblings while I do Part A myself — collision-free by topic.

Four research lanes running. Now Part A item 5 — the search table and text handling.

Now the actual tokenizer — this is the crux for emoji/RTL.

The `mb_` pattern matched `thumb_`. Let me grep precisely.

Critical: **no `Normalizer` call anywhere in `src/`**. Let me read the separator table and truncate.

Key finding on entity offsets. Now MessageCompiler and the entity offset semantics.

Now let me aggregate actual string widths in the shipped dial, and check the reader side.

No `binary`/`blob` anywhere — bytes go to TEXT. Let me pin the remaining widths and the reader side.

The `bytes` columns are `string(...,2048)` — 8192 bytes at utf8mb4, well over 3072. Let me check if they're indexed.

Let me verify what Laravel's Pg connector actually does with `'charset' => 'utf8'`, and check for row_format settings.

Confirmed: charset/collation set only at `CREATE DATABASE` (3 places), never per-column. Let me check the docs discussion while lanes run.

All three lanes progressing. Let me collect them.

Let me widen the docblock search while lanes run — hunting for any other index-width reasoning.

Found three more docblocks. Let me read the TEXT-not-indexed reasoning.

MySQL lane done — with an important nuance. Let me collect the rest.

Two down, with real corrections to my brief. Collecting the last two.

Three down. Collecting the final lane.

The last lane is fighting fetch blocks. Let me finish remaining Part A facts while it works.

`jsonb` appears **zero** times in the shipped dial — only in the uncurated generator scaffold. Waiting on the final lane.

It's producing results now — wrapping up.

All four lanes collected. Let me verify the load-bearing btree arithmetic and one potential real finding.

Independent confirmation of 2704/2712. Now let me check the curated `bytes` varchar(2048) cap — is it deliberate?

Confirmed `bin2hex()` is the sole encode. Let me verify the 2048-char consequence.

All research complete. Here is the audit.

---

# CHARACTER SET, COLLATION & INDEX-LENGTH AUDIT — teleframe

**Scope:** READ-ONLY. Nothing edited, staged, committed, or migrated. All commands bounded with `timeout -k 5`.
**Method:** Part A read directly from the repo. Part B fanned out to 4 parallel research lanes (MySQL / Postgres / SQLite / cross-engine Unicode+FTS), each instructed to fetch-and-quote or label UNCITED. I independently re-verified the single most load-bearing number (btree macro arithmetic).

---

## PART A — what the repo actually does

### A.1 Headline facts

| Fact | Evidence |
|---|---|
| **No per-column charset or collation exists anywhere in the schema.** Zero `->charset(`, `->collation(`, `COLLATE`, or `CHARSET` in `src/Laravel/Migrations/`. Charset is set **only** at `CREATE DATABASE`, in exactly 3 places. | `bin/audit-fidelity.php:389`, `bin/prove-mysql-curated-dial.php:72`, `bin/generate-mirror-shape.php:137` — all `CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci` |
| **The enforced house rule for an indexed string column is `string(..., 255)` — not 191.** | `tests/Schema/MySqlDialPortabilityTest.php:577-578` — "string PK column '{$col}' of '{$currentTable}' must be string('id', 255)" |
| **`varchar(191)` occurs exactly ONCE in the shipped dial, and is not indexed.** It is vestigial, not the convention. | `2026_09_20_000100_create_tf_store_tables.php:61` — `$table->string('mime', 191);`; that table's only keys are `primary(['account_id','bucket','msg_id'])` etc. (lines 31/45/65) — `mime` is in no index. |
| **No `binary`/`blob`/`varbinary` column exists anywhere.** Zero hits in `src/Laravel/Migrations/`. TL `bytes` → lowercase hex → TEXT/VARCHAR. | grep returned empty; `src/Schema/Mirror/MirrorFactDecomposer.php:717` — `bin2hex()` is "the ONLY encode" |
| **`jsonb` appears ZERO times in the shipped dial** — only in the uncurated generator scaffold. | `src/Schema/Generator/MigrationGenerator.php` (13 hits) vs `grep -c jsonb src/Laravel/Migrations/` = **0** |
| **Search is a PHP-tokenized inverted index, not FTS and not LIKE.** | `2026_09_29_000300_create_tf_message_search_table.php:17-39` |
| **There is NO Unicode normalisation anywhere in `src/`.** Precise grep for `Normalizer`/`intl_normalizer`/`\mb_*(`/`iconv`/`grapheme` returns only `mb_strtolower`, `mb_strcut`, `mb_substr`, `mb_strlen`, and one `mb_convert_encoding` in the entity-offset helper. | `MessageSearchIndexer.php:212`, `:491`; `EntityParser.php:397`; `BackfillWorker.php:180-181`; `NotifyService.php:422-425`; `CapabilityCheck.php:32,46` |
| **No `ROW_FORMAT` is ever set.** The schema relies entirely on the MySQL 8.0 server default. | grep `row_format|innodb_|key_block` across `src/ bin/ tests/` → only prose mentions of `innodb_ft_min_token_size` |

### A.2 Per-engine findings table

| Engine | Charset / collation in use | Where declared | String-column widths in use | What IS indexed | What is NOT indexed, and why |
|---|---|---|---|---|---|
| **MySQL 8.4** | `utf8mb4` / `utf8mb4_unicode_ci` (UCA4.0.0 — *not* the 8.0 default `0900_ai_ci`). `strict: true`, `engine: InnoDB`. Row format: **default (DYNAMIC)**. | `tests/MySql/MySqlTestCase.php:152-153`; `bin/audit-fidelity.php:389`; `bin/prove-mysql-curated-dial.php:60-61,72`; `bin/generate-mirror-shape.php:137` | `64`×49, **`255`×36**, `16`×9, `32`×4, **`2048`×3**, `191`×1, bare-default (→255)×2 | All 36 `string(255)` keys (9 are `id`, 4 `bucket`, 3 `link`, 2 `type`, 2 `token`, …). `tf_message_search` PK `(account_id, token, peer_type, peer_id, id)`. 242 `text` columns exist but **none is indexed** — enforced by MySQL-1170 rule (a). | `text` ×242 — "a TEXT column cannot be part of a MySQL index key at all (MySQL-1170)" (`…000300…:67-68`). The three `string('bytes',2048)` cols are in no index. `mime`(191) in no index. **⚠ `row_format` unset ⇒ 255 utf8mb4 (1020 B) is legal only under DYNAMIC's 3072 B; it would be rejected under COMPACT/REDUNDANT (767 B ⇒ max 191 chars).** |
| **Postgres** | No per-column charset exists. Database encoding fixed at DB creation; Laravel passes only `client_encoding='utf8'` in the DSN. Collation is per-column but never set → DB default. | `tests/Pg/SavedStarGiftsKeyRetypeOnPgTest.php:89` (`'charset' => 'utf8'`); `vendor/…/PostgresConnector.php:83-84` — `$dsn .= ";client_encoding='{$charset}'"`; also `tests/Concerns/RunsPostgresMigrations.php:183` | Same migration DDL as MySQL (one set of Blueprint files) | Same36 `string(255)` keys + the token PK | Same as MySQL. ⚠ A known operational hazard, documented but unresolved: **"Pg collation warning `2.39 vs 2.43` on dev boxes is benign; on prod run `ALTER DATABASE <db> REFRESH COLLATION VERSION`"** — `docs/scaling.md:211`. A collation-version drift means indexes built under the old version are not rebuilt. |
| **SQLite** | Database encoding UTF-8 (default, set at file creation, never configurable by this repo). `BINARY` collation is the default on every column — **no `COLLATE` clause is ever emitted**, so every comparison and every index is **case-SENSITIVE bytewise**. `VARCHAR(n)` length is **not enforced at all**. | grep `->collation(` → zero hits; `tests/Schema/MirrorFactWriterValueNotStorableDegradesTest.php` docblock at `MirrorFactWriter.php:363-366` records the measurement: *"a40-char and a 400-char value both landed in a `varchar(8)` column without raising"* (sqlite 3.46.1) | Identical DDL; **every length is decorative on this engine** | Same keys | Nothing — SQLite cannot raise3780/6125/1059/1170 at all. `2026_10_04_000890…:143-148`: *"sqlite cannot raise 3780 (signedness), 6125 (parent key not unique), 1059 (constraint name over 64 characters) or 1170 (TEXT in a PRIMARY KEY) at all, and three of those four would have shipped green here."* **⇒ MySQL is the gate; SQLite is a schema-shape gate only.** |

### A.3 The `varchar(191)` question — answered definitively

`191` is **not** the repo's convention; it appears once, on an unindexed column, and matches MySQL's *legacy* 767-byte arithmetic (`191 × 4 = 764 ≤ 767`), quoted by MySQL at `charset-unicode-conversion.html`. The repo's actual enforced rule is **255**, sized for the *modern* 3072-byte DYNAMIC limit. This is an internal inconsistency worth recording: the schema's key widths are valid only if `innodb_default_row_format` stays `DYNAMIC`, and nothing in the repo pins that.

Substantive reasoning, quoted:

> **MySQL-1170 rule (b) requires a `string` PK column to be length 255.**
> — `2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php:83`

> The composite PRIMARY KEY of 8 bytes + `varchar(255)` at utf8mb4 is 1028 bytes, inside InnoDB's 3072-byte index budget, which is why the MySQL lane rather than this file's sqlite exercise is the gate: 1170 and 1059 cannot be raised by sqlite at all.
> — `2026_10_04_000890_add_tf_stars_subscriptions_family_foreign_keys.php:87-89`

> Every one of those seventeen index entries currently holds a `varchar(255)`, which on InnoDB with utf8mb4 costs up to 1020 bytes of key length; a BIGINT costs 8. So the correction **SHRINKS** every affected index… and it moves these keys **away from** the MySQL-1170 boundary rather than toward it.
> — `2026_10_04_000600_…:75-78`

**Additional docblocks found beyond the three named in the brief** (all substantive):
- `2026_10_04_000500_add_text_column_to_tf_todo_lists_title.php:89-100` — the four MySQL anti-patterns (1101 TEXT default / 1059 name length / 1170 TEXT-in-index / 3780 signedness) and why none applies.
- `2026_10_04_000300_add_recent_repliers_to_tf_messages_replies.php:113-114`
- `2026_10_04_000400_add_star_gift_host_and_availability_columns.php:92`
- `2026_09_29_000300_create_tf_message_search_table.php:66-73` — the `255` justification.

### A.4 The `bytes` decision — the STORAGE-TRANSLATION rule, quoted

> `bytes` -> an arbitrary-length, charset-less binary string. MySQL/InnoDB cannot index a BLOB without a prefix length, and a utf8mb4 TEXT column is the only one of the two that round-trips arbitrary bytes under a character set without a truncation risk, so **lowercase-hex-into-TEXT is the standard lossless mapping**.
> — `bin/audit-fidelity.php:673-677` (and `tlScalarExpectation()` at `:709-713`)

**Consequence — hex is the load-bearing decision:** `MirrorFactDecomposer.php:702-717` — *"`bin2hex()` here is the ONLY encode, `hex2bin()` at the MTProto call"*. Hex doubles size, and hex is pure ASCII so the utf8mb4 4-byte-per-char reservation never applies to it.

**⚠ FACT, not a proposal — a capacity ceiling this creates.** The curated dial declares `string('bytes', 2048)` in three places (`2026_09_14_200020:68`, `2026_09_14_200021:36`, `2026_09_14_200023:56`). Because content is hex-ASCII, **2048 characters = a hard cap of 1024 raw bytes.** I found **no docblock justifying the 2048** — the surrounding comment block annotates `constructor`, `type`, `w`, `h`, `size` and leaves `bytes` bare. On exceeding it MySQL raises 1406/1265, and both are in `VALUE_NOT_STORABLE_MYSQL_CODES = [1265, 1364, 1366, 1406]` (`MirrorFactWriter.php:349`) — meaning such a row is **silently skipped as a per-row degradation**, not surfaced as a crash (`MirrorFactWriter.php:143-160` documents this arm killing two live ingest pages, and 1366 is precisely *"a TL `bytes` field decoded as text"*). Note also the divergence: the audit's canonical expectation for `bytes` is `family: text, width: null` (unbounded), while the curated dial bounds it at 2048 — and `MirrorFieldDecomposer::hexLengthForBytes()` returns `0` unconditionally and is **never called**.

### A.5 Telegram Unicode reality — how text is actually stored and searched

**Storage:** `tf_messages.message` is `$table->text('message')` (`2026_09_14_200010_create_tf_messages_tables.php:194`) — unbounded TEXT, never indexed. First/last names, titles, captions, bios are likewise `->text()` (`MigrationGenerator.php:108-109,135,191,316`). `username` is one of only two `string(…,191)` columns (`:110`, `:157`).

**Search path:** tokenized in PHP → `tf_message_search`, one row per token. **Not FTS, not LIKE, not n-gram.** The reasoning is documented as an engine-divergence argument:

> The three drivers this project ships do not share a full-text story, and the differences are structural, not syntactic:
> - **MySQL**: FULLTEXT is an index TYPE on a column… `innodb_ft_min_token_size=3` and the stopword list mean a short or common token silently matches nothing on one host and behaves differently on another.
> - **Postgres**: no FULLTEXT index exists. It requires a `tsvector` column, which needs either `GENERATED ALWAYS AS … STORED` (no portable Laravel Blueprint spelling) or a plpgsql trigger function. Neither can be exercised by the SQLite suite that all the logic tests run on.
> - **SQLite**: needs an FTS5 virtual table — a different KIND of object, with its own DDL dialect and its own triggers.
>
> Tokenization therefore happens in PHP … and is byte-identical on all three.
> — `2026_09_29_000300_create_tf_message_search_table.php:19-39`

**The decisive Unicode limitation is admitted in the code:**

> **TOKENIZATION IS DELIBERATELY ASCII-SEPARATOR-ONLY**
> Zero-regex is enforced over `src/Teleframe`, so the tokenizer is `strtr()` over a literal separator map plus `explode()`. The consequence is stated rather than hidden: **a non-ASCII separator (an em dash, a curly quote, CJK) is NOT a token boundary**, so "don't—stop" yields one token rather than two.
> — `MessageSearchIndexer.php:85-93`

The `SEPARATORS` map (`MessageSearchIndexer.php:106-113`) is ASCII punctuation + C0 whitespace **only**.

**Answers to the specific sub-questions:**

| Question | Answer | Evidence |
|---|---|---|
| Does search work with emoji? | **Single-codepoint emoji: yes**, as opaque token content (they are not separators, so they live inside a token). **ZWJ sequences: no** — U+200D is not in the separator map, so a family emoji stays one token and is only findable if the query contains the identical byte sequence. | `MessageSearchIndexer.php:106-113` |
| Does it work with RTL? | **Directionally yes, badly.** RTL marks (U+200F/U+061C) are not separators, so they attach to tokens and are byte-compared. Storage/retrieval is unaffected; the risk is cosmetic token contamination, not loss. | same |
| Does it work with CJK? | **Effectively no for the `token` PK path** — no CJK character is a separator, so an entire ideograph run becomes **one token**, and a query can only match that whole run. (Same failure mode SQLite FTS5 `unicode61` has.) | same; `explode(' ', $spaced)` at `:214` |
| Normalisation (NFC/NFKC)? | **None — anywhere.** | grep, Part A.1 |
| Byte-vs-char safety | Deliberate and correct: `MAX_TOKEN_BYTES = 255` **bytes**, cut with `mb_strcut()` on a character boundary, with the reason spelled out: *"a plain `substr()` is not [safe] — `substr()` on a multi-byte character yields invalid UTF-8, and the driver then stores a differently-encoded token than the one the query is built from."* Because255 bytes ≤ 255 characters, it can never exceed the `string('token',255)` column. | `MessageSearchIndexer.php:166-173`, `:481-496` |
| Entity offsets | Correctly UTF-16-based, matching Telegram's wire semantics: `getUtf16Length()` = `strlen(mb_convert_encoding($text,'UTF-16LE','UTF-8'))/2`. | `EntityParser.php:392-398` |
| Substring search? | **Deliberately dropped.** *"The old LIKE's genuine substring behaviour (matching "ell" inside "hello") is NOT preserved, and deliberately so: it is the behaviour that no index can serve, and no caller used it."* A previous draft claimed trailing-wildcard support the code never had; the claim was removed rather than left as a promise. | `MessageSearchQuery.php:44-57` |

**Undocumented side effect worth flagging:** `mb_strtolower()` (`MessageSearchIndexer.php:212`) is the only case-folding applied. It is **not** Unicode case folding, and it produces *neither* NFC nor NFD. So a canonically-decomposed `é` (`e`+U+0301) and a precomposed `é` (U+00E9) index as two different tokens and neither matches the other — the exact failure UAX #15 Design Goal 1 exists to prevent (Part B, C1). Under MySQL's `utf8mb4_unicode_ci` collation an equality test would fold them; under SQLite's default `BINARY` it would not.

---

## PART B — engine constraints, cited

### B1. MySQL — index key prefix limits

| Fact | Source + quote | Confidence |
|---|---|---|
| 3072 B for DYNAMIC/COMPRESSED | `dev.mysql.com/doc/refman/8.0/en/innodb-limits.html` — *"The index key prefix length limit is 3072 bytes for `InnoDB` tables that use `DYNAMIC` or `COMPRESSED` row format."* | Fetched-and-quoted |
| 767 B for REDUNDANT/COMPACT | same page — *"The index key prefix length limit is 767 bytes for `InnoDB` tables that use `REDUNDANT` or `COMPACT` row format."* | Fetched-and-quoted |
| **The limit applies to FULL-column keys, not just prefixes** | same page — *"The limits that apply to index key prefixes also apply to full-column index keys."* | Fetched-and-quoted |
| Page-size scaling | same page — *"the maximum index key length is 1536 bytes when the page size is 8KB, and 768 bytes when the page size is 4KB."* | Fetched-and-quoted |
| 8.0 default row format is DYNAMIC | `innodb-parameters.html#sysvar_innodb_default_row_format` — *"`DYNAMIC` … The default setting is `DYNAMIC`."* | Fetched-and-quoted |
| `innodb_large_prefix` is **gone** from 8.0 | Zero occurrences across `innodb-parameters.html` (434 KB) and `server-system-variables.html` (668 KB). | **Confirmed by exhaustive absence, not by a positive sentence.** No explicit "removed in 8.0" text was found. |
| The 191 / 255 / 768 / 1024 character table | `charset-unicode-conversion.html` — *"for `utf8mb3` or `utf8mb4` columns, you can index a maximum of 255 or 191 characters, respectively"* (767 B), and *"index a maximum of 1024 or 768 characters for `utf8mb3` or `utf8mb4`"*, respectively (3072 B). | Fetched-and-quoted |
| Limits are **bytes**, not characters | every limit on `innodb-limits.html` is stated in bytes; char counts appear only as derived products. | Fetched-and-quoted |
| **BLOB/TEXT index keys REQUIRE a prefix length** | `create-index.html` — *"Prefixes must be specified for `BLOB` and `TEXT` key parts… prefix lengths … are interpreted as **number of characters** for nonbinary string types … and number of bytes for binary string types."* | Fetched-and-quoted (via web.archive.org) |
| utf8mb4 = 4 bytes/char max; utf8mb3 = 3, BMP only | `charset-unicode-utf8mb4.html` — *"Requires a maximum of four bytes per multibyte character… `utf8mb3` … supports only BMP characters and uses a maximum of three bytes per character … `utf8mb3` cannot store the character at all."* | Fetched-and-quoted |
| `utf8` IS a deprecated alias for `utf8mb3` | `charset-unicode-utf8.html` — *"The utf8 Character Set (Deprecated alias for utf8mb3) … `utf8` has been used by MySQL in the past as an alias for the `utf8mb3` character set, but this usage is now deprecated; in MySQL 8.0, `SHOW` statements … display `utf8mb3`."* | Fetched-and-quoted |
| utf8mb3 deprecated; use utf8mb4 | `charset-unicode-utf8mb3.html` — *"The recommended character set for MySQL is `utf8mb4`. … The `utf8mb3` character set is deprecated … Expect `utf8mb3` to be removed in a future major release."* | Fetched-and-quoted |
| Default 8.0 collation is `utf8mb4_0900_ai_ci` | `server-system-variables.html` — *"`collation_server` … Default Value `utf8mb4_0900_ai_ci` … The server's default collation."* | Fetched-and-quoted |
| `0900` = UCA 9.0.0 + CLDR v30 | `charset-unicode-sets.html` — *"based on UCA 9.0.0 and CLDR v30, is accent-insensitive and case-insensitive."* | Fetched-and-quoted |
| UCA 9.0.0 collations are **faster** than pre-9.0.0 | `charset-unicode-sets.html` — *"Collations based on UCA 9.0.0 and higher are faster than collations based on UCA versions prior to 9.0.0."* | Fetched-and-quoted |
| The repo's `utf8mb4_unicode_ci` is the **UCA 4.0.0** collation, explicitly partial | `charset-unicode-sets.html` — *"The collation uses the version-4.0.0 UCA weight keys … The `_xxx_unicode_ci` collations have only **partial** support for the Unicode Collation Algorithm."* | Fetched-and-quoted |
| PAD SPACE vs NO PAD | `charset-unicode-sets.html` — *"`utf8mb4_general_ci` \| PAD SPACE … `utf8mb4_bin` \| PAD SPACE … `utf8mb4_unicode_ci` \| PAD SPACE … `utf8mb4_0900_ai_ci` \| NO PAD … `utf8mb4_0900_bin` \| NO PAD"*; and *"'a' and 'a ' compare as different strings, not the same string."* | Fetched-and-quoted |
| utf8mb4 vs latin1 storage ratio | `storage-requirements.html` — latin1 is *"one byte per character"*; utf8mb4 *"can require up to four bytes per character."* Also `VARCHAR(M)` length prefix: *"L + 1 bytes if column values require 0−255 bytes, L + 2 bytes if values may require more than 255 bytes"* — so a `varchar(255)` utf8mb4 needs a **2-byte** prefix where latin1 needs 1. | Fetched-and-quoted |
| utf8mb4 `VARCHAR` max is 16383 chars (65 535-byte row budget) | `storage-requirements.html` — *"a `VARCHAR` column that uses the `utf8mb4` character set can be declared to be a maximum of 16,383 characters."* | Fetched-and-quoted |
| `KEY_BLOCK_SIZE` is bounded BY your key lengths | `innodb-compression-background.html` — *"There is a hard limit on how small `KEY_BLOCK_SIZE` can be for a table, based on the lengths of the key columns for each of its indexes. Specify a value that is too small, and the `CREATE TABLE` or `ALTER TABLE` statement fails."* | Fetched-and-quoted |

> **⚠ CORRECTION TO A NUMBER IN THE REPO'S OWN COMMENT.** MySQL's docs never state "255 utf8mb4 chars = 1020 bytes" as a rule. They give **191** chars for the 767 B limit and **768** chars for the 3072 B limit. 1020 is a true byte count you would hit, but the documented DYNAMIC ceiling is **768 characters**. The repo's `2026_09_29_000300…:68-70` arithmetic is *correct and conservative* (255 ≪ 768) — but its phrasing "255 chars × utf8mb4 = 1020 bytes … inside InnoDB's 3072-byte limit" describes a byte count the docs do not present as a threshold.

**UNCITED — from memory (do not rely on):** the exact error/truncation behaviour when a 4-byte char is written to a `utf8mb3` column (no `Error 1300` text found in any fetched page); any numeric InnoDB compression ratio (the commonly cited "2.5:1" appears in nothing fetched); the explicit deprecation-version sentence for `innodb_large_prefix`. The entire MariaDB cross-check failed — every `mariadb.com/kb/en/…` page is client-side rendered with no article body.

### B2. Postgres — no charset, collation, and the btree limit

| Fact | Source + quote | Confidence |
|---|---|---|
| Encoding is **per-database**, stored in `pg_database`; a column cannot differ | `postgresql.org/docs/current/multibyte.html` — *"The default character set is selected while initializing your PostgreSQL database cluster using initdb. It can be overridden when you create a database… The encoding for a database is stored in the system catalog pg_database."* | Fetched-and-quoted. **The prohibition on a differing column encoding is an inference** — no doc sentence states it literally. |
| What IS per-column is collation | `collation.html` — *"The collation feature allows specifying the sort order and character classification behavior of data per-column, or even per-operation."* | Fetched-and-quoted |
| `COLLATE` changes ORDER, not stored bytes | `collation.html` — *"When the database system has to perform an ordering or a character classification, it uses the collation of the input expression. This happens, for example, with `ORDER BY` clauses and function or operator calls such as `<`."* | Fetched-and-quoted |
| An index supports only ONE collation per column | `doc/src/sgml/indices.sgml` (REL_18_STABLE) — *"An index can support only one collation per index column. If multiple collations are of interest, multiple indexes may be needed."* | Fetched-and-quoted |
| **⚠ The indexability rule is DETERMINISM, not immutability** | `sql-createindex.html` states immutability for index **expressions/functions**. The actual collation rule is `collisdeterministic`: `catalog/index.c` rejects *"nondeterministic collations are not supported for operator class \"%s\""*. `collation.html`: *"All standard and predefined collations are deterministic, all user-defined collations are deterministic by default."* | **Corrected.** The common claim "non-default collations must be IMMUTABLE to be indexable" is **UNCITED and probably wrong.** |
| ICU vs libc | `collation.html` — *"One standard provider name is libc, which uses the locales provided by the operating system C library… Another provider is icu… ICU collations are independent of the encoding… `und-x-icu` … ICU \"root\" collation. Use this to get a reasonable language-agnostic sort order."* | Fetched-and-quoted |
| Variable-length, **not** 4-bytes-per-char padding | `datatype-character.html` — *"The storage requirement for a short string (up to 126 bytes) is 1 byte plus the actual string… Longer strings have 4 bytes of overhead instead of 1."* | Fetched-and-quoted. **My brief's "24-byte varlena header" is wrong**;18 bytes is the *TOAST pointer*, not a header. |
| TOAST threshold ~2 kB | `storage-toast.html` — *"The TOAST management code is triggered only when a row value … is wider than TOAST_TUPLE_THRESHOLD bytes (normally 2 kB)."* | Fetched-and-quoted |
| **Btree entry limit ≈ 1/3 of a page** | `btree.html` — *"The only limitation is that an index entry cannot exceed approximately one-third of a page (after TOAST compression, if applicable)."* | Fetched-and-quoted |
| **The exact figures: 2704 / 2712** | `src/include/access/nbtree.h` (REL_18_STABLE): *"We actually need to be able to fit three items on every page, so restrict any one item to 1/3 the per-page available space"*, `#define BTMaxItemSize (MAXALIGN_DOWN((BLCKSZ - MAXALIGN(SizeOfPageHeaderData + 3*sizeof(ItemIdData)) - MAXALIGN(sizeof(BTPageOpaqueData))) / 3) - MAXALIGN(sizeof(ItemPointerData))` | **Fetched-and-computed.** I re-derived it independently: with BLCKSZ 8192, header 24, ItemIdData 4, opaque 16 → MAXALIGN(36)=40 → (8192−40−16)/3 = 2712 → **2704** with heap TID, **2712** without. Neither number is printed in any doc page. |
| **The 2704/2712 split is NOT a raise** | `postgresql.org/docs/12/release-12.html` — *"In new btree indexes, the maximum index entry length is **reduced by eight bytes**, to improve handling of duplicate entries."* | Fetched-and-quoted. **My brief's premise "the modern 2712 figure" is backwards** — 2712 is the pre-12 value; 2704 is modern. |
| Oversized entries **error, they do not truncate** | `nbtinsert.c` — *"/* Check 1/3 of a page restriction */"* → `_bt_check_third_page(...)`; `nbtutils.c` — `errmsg("index row size %zu exceeds btree version %u maximum %zu for index \"%s\"")`, `errhint("Values larger than 1/3 of a buffer page cannot be indexed…")` | Fetched-and-quoted (C source, not docs) |
| The limit is on the **stored value**, not the declared `n` | `varchar(5000)` holding 10 chars indexes at ~14 bytes. | Fetched-and-quoted (`varchar(n)` = *"up to n characters (not bytes)"*) |
| 1 GB field size; long text costs 18 B in the heap | `limits.html` — field size 1 GB; *"Only an 18-byte pointer must remain inside the tuple in the table's heap."* | Fetched-and-quoted |
| JSONB: **GIN, not btree** | `datatype-json.html` — *"**A `jsonb_path_ops` index is usually much smaller than a `jsonb_ops` index**… the former creates independent index items for each key and value in the data, while the latter creates index items only for each value."* and *"jsonb also supports btree and hash indexes. These are usually useful only if it's important to check equality of complete JSON documents."* | Fetched-and-quoted |

**UNCITED — from memory:** Postgres's list of FTS configurations (server-local, `\dF`); any statement that unknown languages fall back to `simple` (no such sentence found either way); the user-facing `_bt_check_third_page` error string.

### B3. SQLite

| Fact | Source + quote | Confidence |
|---|---|---|
| `PRAGMA encoding` values | `sqlite.org/pragma.html#pragma_encoding` — *"one of 'UTF-8', 'UTF-16le' … or 'UTF-16be'"* | Fetched-and-quoted |
| **Encoding is unchangeable after creation** | same — *"It is not possible to change the text encoding of a database after it has been created and any attempt to do so will be silently ignored."* / *"Once an encoding has been set for a database, it cannot be changed."* | Fetched-and-quoted. (The exact sentence in my brief is **not** on the page; the semantic equivalent is.) |
| Default is UTF-8 | `c3ref/open.html` — *"The default encoding will be UTF-8 for databases created using sqlite3_open() or sqlite3_open_v2()."* | Fetched-and-quoted |
| TEXT stored in the DB encoding; declared type gives only **affinity** | `datatype3.html` §2, §3.1 — *"If the declared type of the column contains any of the strings 'CHAR', 'CLOB', or 'TEXT' then that column has TEXT affinity."* | Fetched-and-quoted |
| **`VARCHAR(n)` length is NOT enforced** | `datatype3.html` §3.1.1 — *"numeric arguments in parentheses that following the type name (ex: 'VARCHAR(255)') are ignored by SQLite — SQLite does not impose any length restrictions."* Corroborated by `faq.html` Q9 and `quirks.html` §3. | Fetched-and-quoted (3 pages) |
| **`NOCASE` folds ASCII only** | `datatype3.html` §7 — *"the 26 upper case characters of ASCII are folded to their lower case equivalents… **Note that only ASCII characters are case folded. SQLite does not attempt to do full UTF case folding** due to the size of the tables required."* | Fetched-and-quoted. (My brief's phrasing "does not work for characters outside the ASCII range" is **not** a literal doc string.) |
| `BINARY` is the default collation | `datatype3.html` §7.1 — *"If no collating function is explicitly defined, then the collating function defaults to BINARY."* | Fetched-and-quoted |
| **LIKE is ASCII-case-insensitive by default, and CASE-SENSITIVE beyond ASCII** | `lang_expr.html` §5 — *"Important Note: SQLite only understands upper/lower case for ASCII characters by default. The LIKE operator is case sensitive by default for unicode characters that are beyond the ASCII range. For example, the expression 'a' LIKE 'A' is TRUE but 'æ' LIKE 'Æ' is FALSE."* | Fetched-and-quoted |
| `case_sensitive_like` **makes LIKE case-SENSITIVE** (opposite of default) — and is deprecated | `pragma.html#pragma_case_sensitive_like` — *"When `case_sensitive_like` is enabled, case becomes significant… `'a' LIKE 'A'` is false"*; and *"This pragma is deprecated and exists for backwards compatibility only. New applications should avoid using this pragma."* | Fetched-and-quoted. **Note the opposite direction from the common advice**, and the corruption caveat on the same page. |
| Documented answer for non-ASCII case-insensitivity | `faq.html` Q18 — *"The default configuration of SQLite only supports case-insensitive comparisons of ASCII characters… The application can overload the built-in NOCASE collating sequence… The SQLite source code includes an 'ICU' extension that does these overloads."* | Fetched-and-quoted |
| **FTS5 `unicode61` treats emoji as SEPARATORS** | `fts5.html` §4.3.1 — *"all unicode characters assigned to a general category beginning with 'L' or 'N' … or to category 'Co' … are considered tokens. **All other characters are separators.**"* | Fetched-and-quoted. Emoji are `So` ⇒ **no token**. |
| FTS5 trigram: substring matching, **3-char floor** | `fts5.html` §4.3.4 — *"Substrings consisting of fewer than 3 unicode characters do not match any rows when used with a full-text query."* | Fetched-and-quoted |
| **No MySQL-style index byte cap** | `fileformat2.html` §1.6 — *"Each entry in an index b-tree consists of an arbitrary key of up to 2147483647 bytes… Large keys on index b-trees are split up into overflow pages."* | Fetched-and-quoted. `limits.html` contains no per-index-key byte limit. |
| Governing limit is `SQLITE_MAX_LENGTH` = 1e9 | `limits.html` — *"The maximum number of bytes in a string or BLOB in SQLite is defined by the preprocessor macro SQLITE_MAX_LENGTH. The default value … is 1 billion."* | Fetched-and-quoted |

**UNCITED — from memory:** "UTF-16 takes 2× space for ASCII / UTF-8 faster for ASCII" (absent from every fetched page); the SQLite version that first added `ext/icu` (only 3.48 *build-integration* is sourced); "CJK is a single token" under `unicode61` — the *mechanism* is sourced, the CJK conclusion is inference.

### B4. Storing/searching message text — the cross-engine rule

| Fact | Source + quote | Confidence |
|---|---|---|
| MySQL FULLTEXT can only index CHAR/VARCHAR/TEXT, and **ignores prefix lengths** | `create-index.html` — *"Indexing always happens over the entire column; column prefix indexing is not supported and any prefix length is ignored if specified."* | Fetched-and-quoted (archive-mediated) |
| MySQL `innodb_ft_min_token_size` default **3**, range 0–16; **CJK needs 1** | `innodb-parameters.html` — *"Default Value 3 \| Minimum Value 0 \| Maximum Value 16 … **For content using a CJK … character set, specify a value of 1.**"* | Fetched-and-quoted |
| MySQL **ngram parser** exists precisely for CJK; token size default 2 | `fulltext-search-ngram.html` — *"MySQL provides an ngram full-text parser that supports Chinese, Japanese, and Korean (CJK)…"*; *"The ngram parser has a default ngram token size of 2 (bigram)."* | Fetched-and-quoted |
| Postgres btree cannot serve unanchored `LIKE` | `indexes-types.html` — btree optimizes LIKE/``~`` *"only if the pattern is constant and anchored at the start — for example, `col LIKE 'foo%'` or `col ~ '^foo'`, but not `col LIKE '%bar'`."* | Fetched-and-quoted. **A message-text substring search is exactly the unanchored case.** |
| `pg_trgm` **does** need no left anchor, and serves LIKE/ILIKE | `pgtrgm.html` — *"**Unlike B-tree based searches, the search string need not be left-anchored.**"*; *"a pattern with no extractable trigrams will degenerate to a full-index scan."* | Fetched-and-quoted |
| `pg_trgm` **discards non-alphanumerics** ⇒ emoji-only queries extract no trigrams | `pgtrgm.html` — *"**`pg_trgm` ignores non-word characters (non-alphanumerics) when extracting trigrams from a string.**"* | Fetched-and-quoted |
| `pg_trgm` GiST signature is fixed-width | `pgtrgm.html` — *"the default length is 12 bytes. Valid values … between 1 and 2024 bytes."* | Fetched-and-quoted |
| Postgres FTS: "letter" is locale-driven; token types are letters/digits | `textsearch-parsers.html` — *"The parser's notion of a 'letter' is determined by the database's locale setting, specifically `lc_ctype`."* | Fetched-and-quoted; the emoji consequence is inference |
| **No default tokenizer on any engine treats emoji as word characters** | SQLite: **proved** (category rule, quoted above — `So` is excluded). Postgres: mechanism sourced (letter/digit classes). MySQL: word-char definition **UNFETCHED**; its parser is documented as *"uses the white space between words as a delimiter"*. | **The negative result is the finding.** |
| Normalisation: **NFC is required on both sides for equality to mean anything** | `unicode.org/reports/tr15/` — *"**Two equivalent strings will have precisely the same normalized form.** More explicitly, If two strings x and y are canonical equivalents, then `toNFC(x) = toNFC(y)`"*; and *"**A binary comparison of the transformed strings will then determine equivalence.**"* | Fetched-and-quoted |
| **NFKC must not be applied blindly to stored text** | `tr15/` — *"**Normalization Forms KC and KD must not be blindly applied to arbitrary text.** Because they erase many formatting distinctions, they will prevent round-trip conversion… It is best to think of these Normalization Forms as being like uppercase or lowercase mappings."* | Fetched-and-quoted |
| Normalisation applies at STORAGE too, not only at query time | `php.net/manual/en/class.normalizer.php` — *"This process is most important when text needs to be compared for sorting and searching, but it is also used **when storing text** to ensure that the text is stored in a consistent representation."* | Fetched-and-quoted |
| One user-perceived character is routinely many codepoints | `unicode.org/reports/tr29/` — *"A single Unicode code point is often, but not always the same as … what a typical user might think of as a 'character'. There are many cases where such a basic unit is made up of **multiple Unicode code points**."* | Fetched-and-quoted |
| Flags = 2 codepoints; ZWJ sequences never split | `tr29/` GB9c/GB11 — *"Do not break within emoji modifier sequences or emoji zwj sequences."* GB12/GB13 — *"do not break between regional indicator (RI) symbols if there is an odd number of RI characters before the break point."* | Fetched-and-quoted |
| **A grapheme-count limit is NOT a data-size limit — bound bytes separately** | `tr29/` — *"**Note: A text size limit based on a count of grapheme clusters is a user-perceived limit, just like a word count; it is not a data size limit. There is no limit on the size of a grapheme cluster** as defined in this section. When limits on data size are desirable, they should be used together with word or character count limits."* | Fetched-and-quoted. **This is the most directly load-bearing Unicode citation for any `varchar(n)` sizing decision.** |
| Normalisation forms are not closed under concatenation | `tr15/` — *"**none of the Normalization Forms are closed under string concatenation.**"* | Fetched-and-quoted |
| Grapheme segmentation is defined on NFD; derivable in NFC | `tr29/` — *"the boundaries within non-NFD text can be derived from corresponding boundaries in the NFD form of that text."* | Fetched-and-quoted |

**UNCITED — from memory:** MySQL's full-text word-character definition (`innodb-fulltext-search.html` → "Parser Tokenization" 404s on all six archive timestamps tried); any authoritative statement that `varchar(n)` counts codepoints in MySQL/SQLite specifically (the UAX #29 guidance is fully sourced; the per-engine implementation is not); any numeric btree-entry byte figure printed in a *documentation page* (it exists only as macro arithmetic).

---

## Findings that bear on any design answer (facts only — no recommendation)

1. **`191` is not this repo's rule; `255` is, and it is valid only under DYNAMIC.** Nothing pins `innodb_default_row_format`. Under COMPACT/REDUNDANT all 36 `string(255)` keys exceed the 767 B limit (max 191 utf8mb4 chars) and would be **rejected at migration time**. The MySQL lane is the only thing that would catch this.
2. **The repo runs `utf8mb4_unicode_ci` — the UCA4.0.0 collation MySQL calls only *partially* Unicode Collation Algorithm** — not the 8.0 default `utf8mb4_0900_ai_ci` (UCA 9.0.0, which MySQL documents as *faster*).
3. **The three engines' search primitives do not agree, and the repo's own comment says so.** Tokenizing in PHP is the only path byte-identical across all three. Anything engine-native (FULLTEXT, `tsvector`, FTS5) reintroduces exactly the three-way divergence the migration docblock argues against — and each has an independent emoji/CJK/min-token failure (Min 3, ≥2 KB lexeme, ≥3 chars).
4. **Emoji are not indexable as tokens by any engine's default tokenizer.** SQLite is *proved* to classify them as separators. A ZWJ sequence is a run of separate codepoints joined by U+200D — no tokenizer treats it as one unit. Character-level (n-gram/trigram) indexing is the only sourced workaround, and it is indifferent to symbol classification.
5. **No Unicode normalisation exists anywhere in the repo**, and the search path depends on byte-identical agreement between the writer's tokenizer and the reader's tokenizer (`MessageSearchIndexer:175-181` — *"so the two can never drift into indexing a different token set than the one that is searched for"*). Canonical equivalence breaks that guarantee silently, in the direction that produces **false negatives** (misses), which is the same class of defect the token-cap bug was.
6. **`bytes` is hex-into-`varchar(2048)` in the curated dial ⇒ a silent 1024-raw-byte ceiling**, with no justifying docblock, contradicted by the audit's own unbounded-`text` expectation, and whose overflow path (`1406`) is classified as a per-row degradation. Three columns affected.
7. **`row_format`, per-column charset, and per-column collation are all unset** — so MySQL column semantics are entirely inherited from the `CREATE DATABASE` statement, which lives in three *test/bin* files rather than in the package config. `src/Laravel/config/teleframe.php` contains no charset or collation setting at all.

**Nothing was edited, staged, or committed. `git status` is unchanged from the pre-existing dirty tree I found on arrival (main; 3 staged deletions, ~8 modified, ~10 untracked) — all pre-existing, none mine.**
