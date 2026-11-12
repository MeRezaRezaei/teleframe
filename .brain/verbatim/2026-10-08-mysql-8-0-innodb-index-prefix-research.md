READ-ONLY research. Do NOT write, edit, or create any files anywhere. Do NOT run migrations. Repo is irrelevant to you except as context. Your ONLY output is your final message text.

You are an L2 narrow research agent. You owe EXACTLY one thing: fetch and quote AUTHORITATIVE PRIMARY SOURCES (vendor documentation) for the MySQL/InnoDB index-key-prefix-limit facts below, and return them as a cited list. You must NOT recall these numbers — fetch them.

BOUND EVERY COMMAND: use `timeout -k 5 <secs> <cmd>` (webfetch calls are the tool; if you use curl use `timeout -k 5 30 curl -sL ...`). Exit 124 is a named failure to report, never a silent retry loop. Retry a failed fetch at most twice, then report it as unfetched.

FACTS TO SOURCE AND QUOTE (each needs: the URL you actually fetched, and a SHORT VERBATIM QUOTE from that page):

(A) MySQL 8.0 InnoDB maximum index key prefix length: the 767-byte figure vs the 3072-byte figure. Which row formats (COMPACT/REDUNDANT vs DYNAMIC/COMPRESSED) each applies to, and what `innodb_large_prefix` does. IMPORTANT NUANCE TO VERIFY: in MySQL 8.0 `innodb_large_prefix` was REMOVED/deprecated and the default row format became DYNAMIC — confirm the current 8.0 behaviour precisely, not the 5.7 story. Also the InnoDB page-size interaction (16KB page = 3072 for DYNAMIC/COMPRESSED; is there a table for 8KB/4KB pages?).

(B) The relationship between utf8mb4 and these limits: why 255 utf8mb4 characters = 1020 bytes; what the standard advice about varchar length for indexed utf8mb4 columns is; and confirm that MySQL's index length limit is measured in BYTES not characters.

(C) utf8 vs utf8mb3 vs utf8mb4 in MySQL: confirm that `utf8` is an ALIAS for `utf8mb3` (3 bytes max, BMP only, cannot store emoji/astral chars), that utf8mb4 is 4 bytes max and stores the full range including emoji, and that in MySQL 8.0 `utf8`/`utf8mb3` is DEPRECATED (and say in which version, and what it is deprecated in favour of). Note the silent-truncation/error behaviour when 4-byte chars go into utf8mb3.

(D) Which collation family is the DEFAULT server/database collation in MySQL 8.0 (`utf8mb4_0900_ai_ci`), what "0900" means (UCA 9.0.0), and what it is FOR. Then contrast: `utf8mb4_unicode_ci` (UCS collation, old), `utf8mb4_unicode_520_ci` (UCA 5.2.0), `utf8mb4_general_ci` (fast, less accurate), and `utf8mb4_bin` / `_0900_as_cs` (accent+case sensitive). What is MySQL's own recommendation and when is each appropriate? Also: which of these are NO PAD vs PAD SPACE, and does padding matter for index key length / comparison?

(E) Storage and index-size cost of utf8mb4 vs latin1 vs binary columns, and the ROW_FORMAT / COMPRESSED / KEY_BLOCK_SIZE facts relevant to long indexes and index compression. Cite MySQL or MariaDB docs.

SOURCES TO TRY (use webfetch; prefer dev.mysql.com and mariadb.com docs):
- https://dev.mysql.com/doc/refman/8.0/en/innodb-limits.html
- https://dev.mysql.com/doc/refman/8.0/en/innodb-parameters.html#sysvar_innodb_default_row_format
- https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-sets.html
- https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-utf8mb4.html
- https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-utf8mb3.html
- https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-collation-utf8mb4.html
- https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-utf8mb4-collation-names.html
- https://dev.mysql.com/doc/refman/8.0/en/charset-collation-names.html
- https://dev.mysql.com/doc/refman/8.0/en/innodb-row-format.html
- https://dev.mysql.com/doc/refman/8.0/en/key-block-size.html
- https://mariadb.com/kb/en/innodb-system-variables/#innodb_large_prefix (as a cross-check)
- https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-utf8mb4.html for the emoji/astral fact

If a page 403s or is unavailable, say so explicitly for that fact and label it UNFETCHED. Do NOT fill in a number from memory — an unsourced number is worse than a gap, because these numbers govern design decisions.

OUTPUT FORMAT: a numbered list. For each fact: the fact stated precisely, the URL fetched, a short verbatim quote in quotation marks, and a confidence note (Fetched-and-quoted / Partially-quoted-paraphrased / UNFETCHED-UNCITED-FROM-MEMORY). End with a short list of anything you could NOT source.

I'll fetch these sources now, in parallel batches.

dev.mysql.com 403s the fetcher. Trying curl with a browser UA.

MariaDB reachable. Trying firecrawl as a proxy for dev.mysql.com (Akamai blocks direct curl).

Local firecrawl proxy works — dev.mysql.com is fetchable through it.

All pages fetched. Now extracting the exact quotes.

All fetches complete. Note: `webfetch` and plain `curl` both return **HTTP 403** from dev.mysql.com (Akamai "Technical Difficulties" page); everything below was fetched through the local firecrawl proxy at `127.0.0.1:3002`. Every MariaDB KB page is client-side rendered (JS shell only, 621,909 bytes of navigation, no article body) — the MariaDB cross-check is therefore **UNFETCHED**.

---

## (A) InnoDB index key prefix limits

**A1. 3072 bytes for DYNAMIC / COMPRESSED**
URL: https://dev.mysql.com/doc/refman/8.0/en/innodb-limits.html
Quote: "The index key prefix length limit is 3072 bytes for `InnoDB` tables that use `DYNAMIC` or `COMPRESSED` row format."
Confidence: **Fetched-and-quoted**

**A2. 767 bytes for REDUNDANT / COMPACT**
URL: https://dev.mysql.com/doc/refman/8.0/en/innodb-limits.html
Quote: "The index key prefix length limit is 767 bytes for `InnoDB` tables that use `REDUNDANT` or `COMPACT` row format."
Confidence: **Fetched-and-quoted**

**A3. Over-limit prefix returns an error**
URL: https://dev.mysql.com/doc/refman/8.0/en/innodb-limits.html
Quote: "Attempting to use an index key prefix length that exceeds the limit returns an error."
Confidence: **Fetched-and-quoted**

**A4. Page-size interaction — the 8KB / 4KB table you asked about IS present**
URL: https://dev.mysql.com/doc/refman/8.0/en/innodb-limits.html
Quote: "If you reduce the `InnoDB` page size to 8KB or 4KB by specifying the `innodb_page_size` option when creating the MySQL instance, the maximum length of the index key is lowered proportionally, based on the limit of 3072 bytes for a 16KB page size. That is, the maximum index key length is 1536 bytes when the page size is 8KB, and 768 bytes when the page size is 4KB."
Confidence: **Fetched-and-quoted**

**A5. Row-format recap + replication divergence**
URL: https://dev.mysql.com/doc/refman/8.0/en/innodb-row-format.html
Quote: "The `REDUNDANT` and `COMPACT` row formats support a maximum index key prefix length of 767 bytes whereas `DYNAMIC` and `COMPRESSED` row formats support an index key prefix length of 3072 bytes. In a replication environment, if the `innodb_default_row_format` variable is set to `DYNAMIC` on the source, and set to `COMPACT` on the replica, the following DDL statement, which does not explicitly define a row format, succeeds on the source but fails on the replica"
Confidence: **Fetched-and-quoted**

**A6. Default row format in MySQL 8.0 is DYNAMIC**
URL: https://dev.mysql.com/doc/refman/8.0/en/innodb-parameters.html#sysvar_innodb_default_row_format
Quote: "| Default Value | `DYNAMIC` |" and "The `innodb_default_row_format` option defines the default row format for `InnoDB` tables and user-created temporary tables. The default setting is `DYNAMIC`. Other permitted values are `COMPACT` and `REDUNDANT`."
Confidence: **Fetched-and-quoted**

**A7. Per-row-format statement of the 3072/767 split**
URL: https://dev.mysql.com/doc/refman/8.0/en/innodb-row-format.html
Quote: "The `DYNAMIC` row format supports index key prefixes up to 3072 bytes." / "The `COMPRESSED` row format supports index key prefixes up to 3072 bytes."
Confidence: **Fetched-and-quoted**

**A8. `innodb_large_prefix` in MySQL 8.0 — the nuance you flagged is CONFIRMED by absence**
URLs checked: https://dev.mysql.com/doc/refman/8.0/en/innodb-parameters.html (434,323 bytes) and https://dev.mysql.com/doc/refman/8.0/en/server-system-variables.html (667,795 bytes)
Quote: none — **zero occurrences** of the string `innodb_large_prefix` in either the InnoDB system-variable index or the complete 8.0 server system-variable list. The 8.0 row-format and limits pages likewise contain no reference to it. The variable is gone from the 8.0 documentation surface; the row format alone governs the limit.
Confidence: **Fetched-and-quoted (by exhaustive absence over the two authoritative variable indexes — not a positive sentence)**. An explicit "removed in 8.0" sentence was **NOT** located; the 5.7 pages I attempted also failed to yield the deprecation text (see gaps).

---

## (B) utf8mb4 and the byte-based limits

**B1. utf8mb4 needs at most 4 bytes per character**
URL: https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-utf8mb4.html
Quote: "The `utf8mb4` character set has these characteristics: Supports BMP and supplementary characters. Requires a maximum of four bytes per multibyte character."
Confidence: **Fetched-and-quoted**

**B2. utf8mb3 is 3 bytes max and cannot store supplementary characters at all**
URL: https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-utf8mb4.html
Quote: "`utf8mb4` contrasts with the `utf8mb3` character set, which supports only BMP characters and uses a maximum of three bytes per character … For a supplementary character, `utf8mb4` requires four bytes to store it, whereas `utf8mb3` cannot store the character at all."
Confidence: **Fetched-and-quoted**

**B3. **The 255 / 191 rule, straight from MySQL — 255 = 3-byte, 191 = 4-byte, both derived from 767**
URL: https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-conversion.html
Quote: "`InnoDB` has a maximum index length of 767 bytes for tables that use `COMPACT` or `REDUNDANT` row format, so for `utf8mb3` or `utf8mb4` columns, you can index a maximum of 255 or 191 characters, respectively."
Confidence: **Fetched-and-quoted**

**B4. **The DYNAMIC/COMPRESSED counterpart — 1024 or 768 characters**
URL: https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-conversion.html
Quote: "For `InnoDB` tables that use `COMPRESSED` or `DYNAMIC` row format, index key prefixes longer than 767 bytes (up to 3072 bytes) are permitted. Tables created with these row formats enable you to index a maximum of 1024 or 768 characters for `utf8mb3` or `utf8mb4` columns, respectively."
Confidence: **Fetched-and-quoted**

**B5. **The 1020-byte figure is MySQL's own arithmetic, stated implicitly**
URL: https://dev.mysql.com/doc/refman/8.0/en/innodb-limits.html
Quote: "For example, you might hit this limit with a column prefix index of more than 191 characters on a `TEXT` or `VARCHAR` column, assuming a `utf8mb4` character set and the maximum of 4 bytes for each character."
Confidence: **Fetched-and-quoted** — the docs state the 4-bytes-per-char premise and the 191/255/768/1024 character ceilings; **"255 × 4 = 1020 bytes" is my arithmetic from those quotes, not a literal string in the doc.** Note the docs imply 768 utf8mb4 chars is the practical DYNAMIC ceiling, not 1020 — 1020 is a *byte count* you would hit, not the recommended cap.

**B6. Limits are measured in BYTES, not characters**
URL: https://dev.mysql.com/doc/refman/8.0/en/innodb-limits.html (with B1/B2 above)
Quote: "The index key prefix length limit is 3072 bytes … lowered proportionally, based on the limit of 3072 bytes for a 16KB page size."
Confidence: **Fetched-and-quoted** — every limit in the source is expressed in bytes; the char-counts appear only as *derived products*.

**B7. Effective max characters for a utf8mb4 VARCHAR (the65,535-byte row budget)**
URL: https://dev.mysql.com/doc/refman/8.0/en/storage-requirements.html
Quote: "The effective maximum number of *bytes* that can be stored in a `VARCHAR` column is subject to the maximum row size of 65,535 bytes, which is shared among all columns. For a `VARCHAR` column that stores multibyte characters, the effective maximum number of *characters* is less. For example, `utf8mb4` characters can require up to four bytes per character, so a `VARCHAR` column that uses the `utf8mb4` character set can be declared to be a maximum of 16,383 characters."
Confidence: **Fetched-and-quoted**

**B8. utf8mb4 columns also trip the 768-byte off-page threshold**
URL: https://dev.mysql.com/doc/refman/8.0/en/storage-requirements.html
Quote: "`InnoDB` encodes fixed-length fields greater than or equal to 768 bytes in length as variable-length fields, which can be stored off-page. For example, a `CHAR(255)` column can exceed 768 bytes if the maximum byte length of the character set is greater than 3, as it is with `utf8mb4`."
Confidence: **Fetched-and-quoted** — this is the 768 = 192×4 crossing point, stated by MySQL.

---

## (C) utf8 vs utf8mb3 vs utf8mb4

**C1. `utf8` is a deprecated ALIAS for utf8mb3**
URL: https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-utf8.html
Quote: "### 12.9.3 The utf8 Character Set (Deprecated alias for utf8mb3) … `utf8` has been used by MySQL in the past as an alias for the `utf8mb3` character set, but this usage is now deprecated; in MySQL 8.0, `SHOW` statements and columns of `INFORMATION_SCHEMA` tables display `utf8mb3` instead."
Confidence: **Fetched-and-quoted**

**C2. utf8mb3 = BMP only, 3 bytes max**
URL: https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-utf8mb3.html
Quote: "The `utf8mb3` character set has these characteristics: Supports BMP characters only (no support for supplementary characters) Requires a maximum of three bytes per multibyte character."
Confidence: **Fetched-and-quoted**

**C3. Deprecated in the 8.0 series; MySQL's own recommendation is utf8mb4**
URL: https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-utf8mb3.html
Quote: "The recommended character set for MySQL is `utf8mb4`. All new applications should use `utf8mb4`. The `utf8mb3` character set is deprecated. `utf8mb3` remains supported for the lifetimes of the MySQL 8.0.x and following LTS release series … Expect `utf8mb3` to be removed in a future major release of MySQL."
Confidence: **Fetched-and-quoted**

**C4. The exact version boundary MySQL documents**
URL: https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-utf8mb3.html
Quote: "Prior to MySQL 8.0.29, instances of `utf8mb3` in statements were converted to `utf8`. In MySQL 8.0.30 and later, the reverse is true, so that in statements such as `SHOW CREATE TABLE` or `SELECT CHARACTER_SET_NAME FROM INFORMATION_SCHEMA.COLUMNS` … users see the character set or collation name prefixed with `utf8mb3` or `utf8mb3_`."
Confidence: **Fetched-and-quoted** — this pins the *display-name* change at 8.0.29→8.0.30. The fetched page says utf8mb3 is deprecated **without naming the exact version at which deprecation was introduced**; treat "deprecated as of 8.0.30" as UNQUOTED.

**C5. utf8mb4 covers the full range including astral/emoji characters**
URL: https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-utf8mb4.html
Quote: "Supports BMP and supplementary characters." — supplementary characters are by definition the astral plane (U+10000+), i.e. the range emoji live in. `utf8mb3` "cannot store the character at all."
Confidence: **Fetched-and-quoted** — the word "emoji" does not appear on either charset page; I found **no literal "emoji" string** in the 8.0 utf8mb4 or utf8mb3 reference pages. The astral-plane inference is mine from "supplementary characters".

**C6. Silent-truncation / error behaviour on 4-byte chars into utf8mb3 — NOT SOURCED**
URL: https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-conversion.html
Quote: no error-code string found. The page only gives a connection-level warning: "`SET NAMES 'utf8mb4'` causes use of the 4-byte character set for connection character sets. As long as no 4-byte characters are sent from the server, there should be no problems. Otherwise, applications that expect to receive a maximum of three bytes per character may have problems."
Confidence: **UNFETCHED — I could not source the "silent truncation vs. Error 1300" behaviour from any fetched page.** I did not find `Error 1300` in the utf8mb3, conversion, or utf8 pages. Do not rely on my memory for this; it needs either `SHOW WARNINGS` on an actual server or a page I did not fetch (the error-message reference).

---

## (D) Collations

**D1. `utf8mb4_0900_ai_ci` is the default server and database collation in MySQL 8.0**
URL: https://dev.mysql.com/doc/refman/8.0/en/server-system-variables.html
Quote: "| System Variable | `collation_server` | … | Default Value | `utf8mb4_0900_ai_ci` | The server's default collation."
Also: `collation_database` → "| Default Value | `utf8mb4_0900_ai_ci` |" and `character_set_server` → "| Default Value | `utf8mb4` |"
Confidence: **Fetched-and-quoted**

**D2. What "0900" means — UCA 9.0.0, plus CLDR v30, accent- and case-insensitive**
URL: https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-sets.html
Quote: "The collation is based on UCA 9.0.0 and CLDR v30, is accent-insensitive and case-insensitive. These characteristics are indicated by `_0900`, `_ai`, and `_ci` in the collation name."
URL: https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-sets.html
Quote: "`utf8mb4_0900_ai_ci` is based on UCA 9.0.0 weight keys"
Confidence: **Fetched-and-quoted**

**D3. `utf8mb4_unicode_520_ci` = UCA 5.2.0; `utf8mb4_unicode_ci` = UCA 4.0.0**
URL: https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-sets.html
Quote: "`utf8mb4_unicode_520_ci` is based on UCA 5.2.0 weight keys" and "The collation uses the version-4.0.0 UCA weight keys … The `_xxx_unicode_ci` collations have only partial support for the Unicode Collation Algorithm."
Confidence: **Fetched-and-quoted**

**D4. UCA 9.0.0 collations are FASTER than pre-9.0.0 ones (a real, citable recommendation)**
URL: https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-sets.html
Quote: "Collations based on UCA 9.0.0 and higher are faster than collations based on UCA versions prior to 9.0.0."
Confidence: **Fetched-and-quoted**

**D5. `utf8mb4_general_ci` — fast but less correct; when MySQL says to use it**
URL: https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-sets.html
Quote: "comparisons for the `utf8mb4_general_ci` collation are faster, but slightly less correct, than comparisons for `utf8mb4_unicode_ci` … `utf8mb4_general_ci` is a legacy collation that does not support expansions, contractions, or ignorable characters. It can make only one-to-one comparisons between characters."
And the recommendation: "If this is acceptable for your application, you should use `utf8mb4_general_ci` because it is faster. If this is not acceptable (for example, if you require German dictionary order), use `utf8mb4_unicode_ci` because it is more accurate."
Confidence: **Fetched-and-quoted**

**D6. `utf8mb4_bin` and the two binary collations; PAD SPACE vs NO PAD**
URL: https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-sets.html
Quote: "Most character sets have a single binary collation. `utf8mb4` is an exception that has two: `utf8mb4_bin` and (as of MySQL 8.0.17) `utf8mb4_0900_bin`. These two binary collations have the same sort order but are distinguished by their pad attribute and collating weight characteristics."
Confidence: **Fetched-and-quoted**

**D7. The NO PAD / PAD SPACE table (exact rows)**
URL: https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-sets.html
Quote: "| utf8mb4_general_ci | PAD SPACE | | utf8mb4_bin | PAD SPACE | | utf8mb4_unicode_ci | PAD SPACE | | utf8mb4_0900_ai_ci | NO PAD | … | utf8mb4_0900_as_ci | NO PAD | … | utf8mb4_0900_bin | NO PAD |"
Confidence: **Fetched-and-quoted**

**D8. What padding actually changes (comparison semantics)**
URL: https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-sets.html
Quote: "Comparison of nonbinary string values (`CHAR`, `VARCHAR`, and `TEXT`) that have a `NO PAD` collation differ from other collations with respect to trailing spaces. For example, `'a'` and `'a '` compare as different strings, not the same string. … The pad attribute for `utf8mb4_bin` is `PAD SPACE`, whereas for `utf8mb4_0900_bin` it is `NO PAD`."
Confidence: **Fetched-and-quoted**

**D9. Does padding matter for index key length? — NOT SOURCED**
Quote: none. Every page fetched states pad semantics for **comparison only**. I found no MySQL statement that PAD SPACE saves bytes in an index key or that NO PAD inflates key length. Treat any "PAD SPACE indexes are shorter" claim as unsourced.
Confidence: **UNFETCHED**

**D10. `utf8mb4_0900_as_cs` — accent + case sensitive (and the kana-sensitive variant)**
URL: https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-sets.html
Quote: "For Japanese, the `utf8mb4` character set includes `utf8mb4_ja_0900_as_cs` and `utf8mb4_ja_0900_as_cs_ks` collations. Both collations are accent-sensitive and case-sensitive. `utf8mb4_ja_0900_as_cs_ks` is also kana-sensitive and distinguishes Katakana characters from Hiragana characters … Applications that require a Japanese collation but not kana sensitivity may use `utf8mb4_ja_0900_as_cs` for better sort performance."
Confidence: **Fetched-and-quoted** — note the specific `_as_cs` example I could quote is the Japanese one; the generic name-suffix rule ("`_ci` in the name implies `_ai`") is at https://dev.mysql.com/doc/refman/8.0/en/charset-collation-names.html: "For nonbinary collation names that do not specify accent sensitivity, it is determined by case sensitivity. If a collation name does not contain `_ai` or `_as`, `_ci` in the name implies `_ai` and `_cs` in the name implies `_as`."

**D11. Replica default-collation compatibility caveat (utf8mb4_general_ci in 5.7 vs 0900_ai_ci in 8.0)**
URL: https://dev.mysql.com/doc/refman/8.0/en/server-system-variables.html
Quote: "The default collation for `utf8mb4` in MySQL 5.7 is `utf8mb4_general_ci`, but `utf8mb4_0900_ai_ci` in MySQL 8.0."
Confidence: **Fetched-and-quoted**

---

## (E) Storage / index size / compression

**E1. latin1 is one byte per character; ucs2 doubles it**
URL: https://dev.mysql.com/doc/refman/8.0/en/storage-requirements.html
Quote: "Assuming that the column uses the `latin1` character set (one byte per character), the actual storage required is the length of the string (`L`), plus one byte to record the length of the string … If the same column is instead declared to use the `ucs2` double-byte character set, the storage requirement is 10 bytes: The length of `'abcd'` is eight bytes and the column requires two bytes to store lengths because the maximum length is greater than 255 (up to 510 bytes)."
Confidence: **Fetched-and-quoted** — combined with B1 (utf8mb4 = 4 bytes max), this is the 1× → 4× storage ratio, all from MySQL's own text.

**E2. VARCHAR length-prefix overhead grows with the byte length**
URL: https://dev.mysql.com/doc/refman/8.0/en/storage-requirements.html
Quote: "| `VARCHAR(M)`, `VARBINARY(M)` | `L` + 1 bytes if column values require 0 − 255 bytes, `L` + 2 bytes if values may require more than 255 bytes |"
Confidence: **Fetched-and-quoted** — a `VARCHAR(255)` utf8mb4 column can require >255 bytes and therefore a 2-byte length prefix, whereas the same column in latin1 cannot.

**E3. The tradeoff MySQL states for utf8mb4: more space**
URL: https://dev.mysql.com/doc/refman/8.0/en/charset-unicode-conversion.html
Quote: "One advantage of converting from `utf8mb3` to `utf8mb4` is that this enables applications to use supplementary characters. One tradeoff is that this may increase data storage space requirements."
Confidence: **Fetched-and-quoted**

**E4. Compression compresses index data too — amplified benefit**
URL: https://dev.mysql.com/doc/refman/8.0/en/innodb-compression.html
Quote: "The benefits are amplified for tables with secondary indexes, because index data is compressed also. Compression can be especially important for `SSD` storage devices, because they tend to have lower capacity than `HDD` devices."
Confidence: **Fetched-and-quoted**

**E5. `KEY_BLOCK_SIZE` is constrained BY your index key lengths — directly relevant to long indexes**
URL: https://dev.mysql.com/doc/refman/8.0/en/innodb-compression-background.html
Quote: "There is a hard limit on how small `KEY_BLOCK_SIZE` can be for a table, based on the lengths of the key columns for each of its indexes. Specify a value that is too small, and the `CREATE TABLE` or `ALTER TABLE` statement fails."
Also: "The level of compression is the same regardless of the `KEY_BLOCK_SIZE` value. As you specify smaller values for `KEY_BLOCK_SIZE`, you get the I/O benefits of increasingly smaller pages."
Confidence: **Fetched-and-quoted**

**E6. COMPRESSED row format's `KEY_BLOCK_SIZE` and off-page placement**
URL: https://dev.mysql.com/doc/refman/8.0/en/innodb-row-format.html
Quote: "With the `COMPRESSED` row format, the `KEY_BLOCK_SIZE` option controls how much column data is stored in the clustered index, and how much is placed on overflow pages."
Confidence: **Fetched-and-quoted**

**E7. Compressed tables cannot live in the system tablespace**
URL: https://dev.mysql.com/doc/refman/8.0/en/innodb-compression-background.html
Quote: "The different page size requires that the table be placed in a file-per-table tablespace or general tablespace rather than in the system tablespace, as the system tablespace cannot store compressed tables."
Confidence: **Fetched-and-quoted**

**E8. A specific numeric compression ratio — UNSOURCED**
No compression-ratio figure (the commonly cited "2.5:1") appears in any page I fetched. The fetched `innodb-compression-background.html` discusses compression qualitatively only. **Do not cite a ratio from me.**
Confidence: **UNFETCHED**

---

## Could not source

1. **The explicit error/truncation behaviour when a 4-byte char is written to a utf8mb3 column** (C6). No `Error 1300` or equivalent in any fetched page. Needs the error-message reference or a live-server `SHOW WARNINGS`.
2. **`innodb_large_prefix`'s deprecation-in-5.7 / removal-in-8.0 sentence** (A8). Established only by exhaustive absence from the 8.0 variable indexes; no positive statement found. My two attempts at the 5.7 pages returned content without the string.
3. **Whether PAD SPACE vs NO PAD affects index key length** (D9). Only comparison semantics are documented on the pages fetched.
4. **The exact version in which utf8mb3 was deprecated** (C4). Docs state deprecation; the 8.0.29→8.0.30 boundary is documented for *name display*, which is adjacent but not the same fact.
5. **Any numeric InnoDB compression ratio** (E8).
6. **The literal word "emoji"** in the 8.0 utf8mb4/utf8mb3 charset pages — the astral-plane coverage is stated as "supplementary characters".
7. **The whole MariaDB cross-check.** Every `mariadb.com/kb/en/...` page returns a client-side-rendered shell with zero article text; only navigation chrome is retrievable. No MariaDB statement is quoted anywhere above.
8. **`innodb-defaults.html`, `innodb-compressed-tables.html`, `charset-latin1.html`, `charset-server-configuration.html`, `key-block-size.html`** all returned nav-only or hard-failed (5.2 KB, ~177 lines, no body) after two attempts each. Per your retry limit I stopped rather than looping. Their content is covered above via the pages that did load, except for any `key-block-size`-specific text.

**One correction to a number you carried in the brief:** the 8.0 docs never give "255 utf8mb4 chars = 1020 bytes" as a rule. They give **191** utf8mb4 chars for the 767-byte limit and **768** utf8mb4 chars for the 3072-byte limit. 1020 is a true byte count you would hit, but it is not a documented threshold, and the documented DYNAMIC ceiling is 768 characters, not 255.
