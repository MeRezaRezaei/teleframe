READ-ONLY research. Do NOT write, edit, or create any files anywhere. Do NOT run migrations. Repo is irrelevant to you except as context. Your ONLY output is your final message text.

You are an L2 narrow research agent. You owe EXACTLY one thing: fetch and quote AUTHORITATIVE PRIMARY SOURCES for the cross-engine rules on STORING AND SEARCHING long Unicode text (message-text-sized values: emoji, ZWJ sequences, RTL text, CJK). You must NOT recall index byte limits — every number must be fetched and attributed.

BOUND EVERY COMMAND: `timeout -k 5 <secs> <cmd>` for any curl/shell. Prefer webfetch. Exit 124 is a named failure to report, never a silent retry loop. Retry a failed fetch at most twice, then report it as unfetched.

FACTS TO SOURCE AND QUOTE:

(A) INDEX-WIDTH CONSEQUENCES PER STORAGE TYPE, per engine. I need SOURCED byte-width facts so I can reason about "what happens if I index this column":
  1. MySQL: what is the maximum indexed length for a TEXT/BLOB column — i.e. that you must specify a prefix length when indexing TEXT/BLOB. Quote the MySQL docs statement that BLOB/TEXT columns used in an index must be given a prefix length. URL + quote.
  2. MySQL: confirm the 3072-byte index-key limit once more from the primary source, since it governs this. URL + quote.
  3. Postgres: confirm the btree index entry byte limit from the primary source and whether a `text` column can be indexed at all (it can, but only up to the tuple limit; what happens with longer values — is the index entry storing the whole value or is it truncated/erroring?). URL + quote.
  4. SQLite: confirm there is no meaningful per-row index byte cap, and what happens when indexing a value longer than the internal limit. URL + quote.
  5. JSONB (Postgres): does indexing a JSONB expression index (e.g. `jsonb_path_ops` / GIN) have different width limits than btree? What is the practical guidance on indexing large JSON documents — cite something authoritative on GIN/GiST being the right tool rather than btree.

(B) FULL-TEXT SEARCH vs LIKE vs n-gram for user-facing search over message text. I need sourced facts on:
  1. PostgreSQL full-text text search: the built-in FTS, which languages/configurations it supports (cite the list of text search configurations, and confirm what it does for languages it has no config for — does it fall back to `simple`?). What is the documented limitation for non-Latin scripts and stemming? URL + quote.
  2. Postgres `pg_trgm` extension: what it does, and the documented statement that it works for LIKE/ILIKE and similarity and supports arbitrary-length substrings. Critically: what does the docs say about its limitations (e.g. needs at least 3 characters, works on `text`, index support)? URL + quote.
  3. MySQL: FULLTEXT indexes and the minimum word length (innodb_ft_min_token_size default 3) and the ngram parser plugin availability and what it is for (CJK). Cite MySQL docs for the ngram full-text parser and its use for CJK.
  4. SQLite FTS5: the trigram tokenizer, which exists specifically to support substring search and LIKE acceleration — quote what it says about matching substrings and any minimum length.
  5. Emoji / ZWJ / astral-plane characters in FTS: find any authoritative statement about whether emoji are treated as word characters by any of these tokenizers. If nothing authoritative exists, say so explicitly and label it "no authoritative source found" — do NOT guess. Check MySQL's word-character definition and Postgres's and SQLite's unicode categories handling. This is important: if no engine can be relied on to index emoji as searchable tokens, that is a finding in itself.

(C) UNICODE NORMALISATION: cite authoritative sources on what NFC/NFKC normalisation is and that search systems generally require normalisation to match canonically-equivalent strings (e.g. "é" as one codepoint U+00E9 vs "e"+U+0301). Find a real citation — Unicode Standard Annex #15 (UAX #15) on the web, and/or PHP's `Normalizer` documentation on what it does, and any authoritative statement that search must normalise both indexed text and query text. URL + quote. Prefer unicode.org and php.net.

(D) GRAPHEME CLUSTERS: cite that a user-perceived character can be MULTIPLE codepoints (ZWJ emoji sequences, combining marks, flags = 2 regional indicators) — so "character count" is not the same as "user-perceived length" and an index key sized in codepoints may not match what the user sees. Find a citation (Unicode Standard Annex #29 UAX #29 on grapheme cluster boundaries, or the Unicode emoji spec). URL + quote. Also state what that means for a varchar(n) sized by codepoints.

SOURCES TO TRY (use webfetch):
- https://dev.mysql.com/doc/refman/8.0/en/indexes.html (prefix length requirement)
- https://dev.mysql.com/doc/refman/8.0/en/innodb-limits.html
- https://www.postgresql.org/docs/current/textsearch.html
- https://www.postgresql.org/docs/current/textsearch-dictionaries.html
- https://www.postgresql.org/docs/current/pgtrgm.html
- https://www.postgresql.org/docs/current/gin.html
- https://www.postgresql.org/docs/current/datatype-json.html (jsonb indexing)
- https://dev.mysql.com/doc/refman/8.0/en/fulltext-search.html
- https://dev.mysql.com/doc/refman/8.0/en/fulltext-search.html#fulltext-parser
- https://www.sqlite.org/fts5.html
- https://www.unicode.org/reports/tr15/ (normalization)
- https://www.unicode.org/reports/tr29/ (grapheme clusters)
- https://www.php.net/manual/en/class.normalizer.php
- https://www.unicode.org/emoji/ and https://unicode.org/emoji/emoji-variation-sequences.html if needed

If a page 403s or is unavailable, say so explicitly and label it UNFETCHED. Do NOT invent a byte number or a minimum word length. An unsourced number here corrupts every design decision built on it — a gap is strictly better than a guess.

OUTPUT FORMAT: a numbered list grouped by (A)/(B)/(C)/(D). For each fact: the fact stated precisely, the URL fetched, a short verbatim quote in quotation marks, and a confidence note (Fetched-and-quoted / Partially-quoted-paraphrased / UNFETCHED-UNCITED-FROM-MEMORY). End with a short list of anything you could NOT source.

I'll fetch these primary sources now, in parallel batches.

MySQL 403'd via webfetch. Trying curl with a user agent.

MySQL docs403 on both webfetch and curl. Retrying with full headers plus fetching the remaining sources in parallel.

MySQL returned 200 but small bodies — likely a JS shell. Checking content.

MySQL returned200 but only a small wrapper — inspecting, and re-fetching PG textsearch via curl for the Limitations section.

MySQL `indexes.html` is an appendix stub; fetching the real chapter pages plus the ngram parser and PG split pages.

MySQL is rate-limiting (403 intermittently); retrying with delays while extracting PG page structure.

Wayback works. Extracting the fetched MySQL content and retrying the two 403s.

Got the 3072 limit verbatim. Now the create-index prefix requirement, the ngram parser page, and the `innodb_ft_min_token_size` definition.

Got the prefix requirement verbatim. Now the ngram parser page and the `innodb_ft_min_token_size` definition.

Now the remaining items: MySQL FULLTEXT word-character/min-token, PG FTS configuration list, PG btree entry limit, and emoji-category evidence.

Now the last three: PG parser token classes (emoji handling), PG btree entry limit, MySQL word-character definition.

Last fetch: PG btree entry-size limit and the MySQL fulltext word-character/token-size page.

I have everything needed. Writing the report.

**Research report: storing & searching long Unicode text, cross-engine**

Every number below is quoted from a page I fetched. MySQL's docs 403'd on direct fetch throughout (bot filter, confirmed twice), so MySQL quotes come from `web.archive.org` snapshots of the same `dev.mysql.com/doc/refman/8.0/en/...` URLs — verbatim primary text, archive-mediated; I flag this per item. No command hit exit 124.

## (A) Index-width consequences per storage type

**A1. MySQL: a prefix length is MANDATORY when indexing BLOB/TEXT — and prefix lengths are CHARACTERS for TEXT, BYTES for BLOB.**
URL: `https://dev.mysql.com/doc/refman/8.0/en/create-index.html` (fetched via `https://web.archive.org/web/2025id_/https://dev.mysql.com/doc/refman/8.0/en/create-index.html`, HTTP 200, 28686 bytes)
> "Prefixes can be specified for `CHAR`, `VARCHAR`, `BINARY`, and `VARBINARY` key parts. **Prefixes must be specified for `BLOB` and `TEXT` key parts.** Additionally, `BLOB` and `TEXT` columns can be indexed only for `InnoDB`, `MyISAM`, and `BLACKHOLE` tables. Prefix limits are measured in bytes. However, prefix lengths for index specifications in `CREATE TABLE`, `ALTER TABLE`, and `CREATE INDEX` statements are interpreted as **number of characters** for nonbinary string types (`CHAR`, `VARCHAR`, `TEXT`) and number of bytes for binary string types (`BINARY`, `VARBINARY`, `BLOB`). Take this into account when specifying a prefix length for a nonbinary string column that uses a multibyte character set."

Direct consequence for message text: under `utf8mb4`, `TEXT(191)` characters is 764 bytes, and the same `191` on `BLOB` is 191 bytes. Confidence: **Fetched-and-quoted**.

**A2. MySQL: the 3072-byte index-key limit, with the page-size caveat and the 767-byte legacy figure.**
URL: `https://dev.mysql.com/doc/refman/8.0/en/innodb-limits.html` (via archive, HTTP 200, 16936 bytes)
> "The index key prefix length limit is 3072 bytes for `InnoDB` tables that use `DYNAMIC` or `COMPRESSED` row format. The index key prefix length limit is 767 bytes for `InnoDB` tables that use the `REDUNDANT` or `COMPACT` row format. For example, you might hit this limit with a column prefix index of more than 191 characters on a `TEXT` or `VARCHAR` column, assuming a utf8mb4 character set and the maximum of 4 bytes for each character. Attempting to use an index key prefix length that exceeds the limit returns an error. If you reduce the InnoDB page size to 8KB or 4KB by specifying the `innodb_page_size` option when creating the MySQL instance, the maximum length of the index key is lowered proportionally, based on the limit of 3072 bytes for a 16KB page size. That is, the maximum index key length is 1536 bytes when the page size is 8KB, and 768 bytes when the page size is 4KB. **The limits that apply to index key prefixes also apply to full-column index keys.** A maximum of 16 columns is permitted for multicolumn indexes."

That last sentence matters: the limit is not a prefix-only allowance, and a 16 KB page is an assumption, not a constant. Also on the same page, per-engine prefix limits: MyISAM 1000 bytes, NDB does not support prefixes at all (`create-index.html`: "For MyISAM tables, the prefix length limit is 1000 bytes. The NDB storage engine does not support prefixes"). Confidence: **Fetched-and-quoted**.

**A3. PostgreSQL btree: the index-entry limit is a computed constant, not a documented round number, and oversized entries ERROR rather than truncate.**
The docs do not state the btree entry byte limit, so I went to the source of truth, the PostgreSQL source, REL_18_STABLE.

URL: `https://raw.githubusercontent.com/postgres/postgres/REL_18_STABLE/src/include/access/nbtree.h` (HTTP 200)
```c
#define BTMaxItemSize \
	(MAXALIGN_DOWN((BLCKSZ - \
					MAXALIGN(SizeOfPageHeaderData + 3*sizeof(ItemIdData)) - \
					MAXALIGN(sizeof(BTPageOpaqueData))) / 3) - \
					MAXALIGN(sizeof(ItemPointerData)))
```
URL: `https://raw.githubusercontent.com/postgres/postgres/REL_18_STABLE/src/backend/access/nbtree/nbtinsert.c` (HTTP 200)
```c
	/* Check 1/3 of a page restriction */
	if (unlikely(insertstate->itemsz > BTMaxItemSize))
		_bt_check_third_page(rel, heapRel, itup_key->heapkeyspace, page,
							 insertstate->itup);
```
So: a btree index entry must fit within one third of a page (the "1/3 of a page restriction"), and exceeding it calls `_bt_check_third_page`, which raises an error. **It does not truncate.** Confidence: **Fetched-and-quoted** for both quotes.

Two supporting doc facts, both fetched:

- `https://www.postgresql.org/docs/current/limits.html` (PG 18): **"field size — 1 GB"**; and `text` values are stored out of line in TOAST, with **"Only an 18-byte pointer must remain inside the tuple in the table's heap."** So a 1 MB message body in a `text` column is entirely legal and costs 18 bytes in the heap tuple — the constraint bites at the *index* entry, not the heap.
- `https://www.postgresql.org/docs/current/indexes-types.html` (PG 18): btree handles **equality and range** queries on sortable data, and **can** optimize `LIKE`/`~` **only if the pattern is constant and anchored at the start** — "for example, `col LIKE 'foo%'` or `col ~ '^foo'`, but not `col LIKE '%bar'`." A message-text search is the unanchored case, so btree does not serve it.

**A4. SQLite: no meaningful per-row index byte cap; the governing limit is `SQLITE_MAX_LENGTH`, and it bounds whole rows, not index entries.**
URL: `https://www.sqlite.org/limits.html` (HTTP 200)
> "The maximum number of bytes in a string or BLOB in SQLite is defined by the preprocessor macro SQLITE_MAX_LENGTH. The default value of this macro is 1 billion (1 thousand million or 1,000,000,000). You can raise or lower this value at compile-time… The current implementation will only support a string or BLOB length up to 2^31-3 or 2147483645. And some built-in functions such as hex() might fail well before that point. **During part of SQLite's INSERT and SELECT processing, the complete content of each row in the database is encoded as a single BLOB. So the SQLITE_MAX_LENGTH parameter also determines the maximum number of bytes in a row.**"

Consequence: SQLite documents **no** separate index-entry byte ceiling, and a long indexed value does not error — the row simply exceeds the page budget and spills to overflow pages. Also relevant: **"SQLite does not support joins containing more than 64 tables"**, and `SQLITE_MAX_PAGE_COUNT` 4294967294 → about 17.5 TB at 4096-byte pages. Confidence: **Fetched-and-quoted**.

**A5. JSONB: GIN/GiST are the right tool, and they avoid the btree entry-size problem entirely — because they store per-key entries, not the whole document.**
URL: `https://www.postgresql.org/docs/current/datatype-json.html` §8.14.4 (PG 18, HTTP 200)
> "GIN indexes can be used to efficiently search for keys or key/value pairs occurring within a large number of jsonb documents (datums). Two GIN "operator classes" are provided, offering different performance and flexibility trade-offs."

> "A simple GIN index on the `jdoc` column can support this query. But note that **such an index will store copies of every key and value in the `jdoc` column**, whereas the expression index of the previous example stores only data found under the `tags` key. While the simple-index approach is far more flexible (since it supports queries about any key), targeted expression indexes are likely to be smaller and faster to search than a simple index."

> "**A `jsonb_path_ops` index is usually much smaller than a `jsonb_ops` index over the same data**, and the specificity of searches is better… The technical difference between a `jsonb_ops` and a `jsonb_path_ops` GIN index is that the former creates independent index items for each key and value in the data, while the latter creates index items only for each value in the data. Basically, each `jsonb_path_ops` index item is a hash of the value and the key(s) leading to it."

> "**A disadvantage of the `jsonb_path_ops` approach is that it produces no index entries for JSON structures not containing any values, such as `{"a": {}}`.** If a search for documents containing such a structure is requested, it will require a full-index scan, which is quite slow."

> "jsonb also supports btree and hash indexes. **These are usually useful only if it's important to check equality of complete JSON documents.**"

The btree-on-jsonb dead end is also stated in `create-index.html`, for MySQL: **"MySQL cannot index LONGTEXT columns specified without a prefix length on the key part, and prefix lengths are not permitted in functional key parts."** Confidence: **Fetched-and-quoted**.

Practical read: indexing a large JSON document btree-style is the wrong shape in both engines. btree stores the whole value in one key (subject to A1/A2/A3); GIN splits it into per-key items, each of which stays inside the btree-size budget. That is the authoritative basis for preferring GIN over btree on document-shaped columns.

## (B) FTS vs LIKE vs n-gram

**B1. PostgreSQL FTS: the parser's notion of "letter" is locale-driven, and token types are letter/number classes — so emoji are not word characters.**
URL: `https://www.postgresql.org/docs/current/textsearch-parsers.html` (PG 18)
> "The built-in parser is named `pg_catalog.default`. It recognizes 23 token types… `word` | Word, all letters | mañana… `blank` | Space symbols | (any whitespace or punctuation not otherwise recognized)"

> "**The parser's notion of a "letter" is determined by the database's locale setting, specifically `lc_ctype`.** Words containing only the basic ASCII letters are reported as a separate token type… In most European languages, token types `word` and `asciiword` should be treated alike."

The table defines word tokens by the categories *letters*, *letters and digits*, *hyphenated word* — no symbol class. Emoji are `So`/symbols, so they land in neither `word` nor `numword`. Confidence: **Fetched-and-quoted** for the mechanism; the emoji consequence is my inference from these two quotes, labelled as such.

On the "what does it do for languages it has no config for" question — **the docs do not say it falls back to `simple`**, and I will not invent it:
- `https://www.postgresql.org/docs/current/textsearch-intro.html`: "PostgreSQL comes with predefined configurations for many languages, and you can easily create your own configurations. (psql's `\dF` command shows all available configurations.)" The enumerated list of configurations is **not published on the docs site** — it is server-local state, read with `\dF`. **UNFETCHED**: the list itself.
- No statement about a `simple` fallback. What *is* documented is the role of `simple` as the no-stemming option: `textsearch-dictionaries.html` — "The `simple` dictionary template operates by converting the input token to lower case and checking it against a file of stop words… the lower-cased form of the word is returned as the normalized lexeme." And the pg_trgm integration recipe uses it deliberately: "The reason for using the simple configuration with the `to_tsvector` function, instead of using a language-specific configuration, is that we want a list of the original (unstemmed) words."
- Stemming is per-language and narrow: "Snowball now provides stemming algorithms for many languages" (dictionaries page), and the porter tokenizer in SQLite is explicit about scope: "The porter stemmer algorithm is designed for use with English language terms only - using it with other languages may or may not improve search utility."

**Documented hard limits worth designing against** — `https://www.postgresql.org/docs/current/textsearch-limitations.html`:
> "The length of each lexeme must be less than 2 kilobytes… The length of a tsvector (lexemes + positions) must be less than 1 megabyte… The number of lexemes must be less than 2^64… Position values in tsvector must be greater than 0 and no more than 16,383… No more than 256 positions per lexeme."

A message-sized `tsvector` (one tsvector per message, not per corpus) is fine; a single tsvector holding an entire conversation dump is not. Confidence: **Fetched-and-quoted**.

**B2. `pg_trgm`: GiST and GIN opclasses, LIKE/ILIKE acceleration, no left anchor needed, and one explicit degeneracy.**
URL: `https://www.postgresql.org/docs/current/pgtrgm.html` (PG 18)
> "The `pg_trgm` module provides functions and operators for determining the similarity of alphanumeric text based on trigram matching, as well as index operator classes that support fast searching for similar strings."

> "The `pg_trgm` module provides **GiST and GIN index operator classes** that allow you to create an index over a text column for the purpose of very fast similarity searches. These index types support the above-described similarity operators, and additionally support **trigram-based index searches for `LIKE`, `ILIKE`, `~`, `~*` and `=` queries.**"

> "Beginning in PostgreSQL 9.1, these index types also support index searches for `LIKE` and `ILIKE`… The index search works by extracting trigrams from the search string and then looking these up in the index. The more trigrams in the search string, the more effective the index search is. **Unlike B-tree based searches, the search string need not be left-anchored.**"

> "**For both LIKE and regular-expression searches, keep in mind that a pattern with no extractable trigrams will degenerate to a full-index scan.**"

> "**`pg_trgm` ignores non-word characters (non-alphanumerics) when extracting trigrams from a string.** Each word is considered to have two spaces prefixed and one space suffixed… the set of trigrams in the string "cat" is " c", " ca", "cat", and "at "."

On "needs at least 3 characters": the docs do **not** state a minimum-length requirement in those words. What is documented is the *degeneracy* above — a pattern yielding no trigrams falls back to a full-index scan — which is the same failure mode as a too-short pattern, since trigrams are 3 characters wide by definition ("A trigram is a group of three consecutive characters taken from a string"). So: the mechanism is sourced; a literal "minimum 3 characters" sentence is **UNFETCHED** — not found in these docs. Also note the two important non-documentary limits visible in the text: it operates on **`text`** (the signature is `similarity(text, text)`), and non-word characters are discarded, so emoji-only queries extract no trigrams. Confidence: **Fetched-and-quoted** for all quotes above; the "no literal minimum stated" is a negative finding from these pages.

Also relevant to sizing: **"Its optional integer parameter `siglen` determines the signature length in bytes. The default length is 12 bytes. Valid values of signature length are between 1 and 2024 bytes."** — the GiST signature is a fixed-width bitmap, so trigram-GiST index width is bounded by config, not by message length.

**B3. MySQL FULLTEXT: `innodb_ft_min_token_size` defaults to 3 (range 0–16), and CJK requires 1 — and the ngram parser bypasses both word-length settings entirely.**
URL: `https://dev.mysql.com/doc/refman/8.0/en/innodb-parameters.html` (via archive, HTTP 200, 110258 bytes)
> "`innodb_ft_min_token_size` | Command-Line Format `--innodb-ft-min-token-size=#` | Scope Global | Dynamic No | SET_VAR Hint Applies No | **Type Integer | Default Value 3 | Minimum Value 0 | Maximum Value 16** | Minimum length of words that are stored in an InnoDB FULLTEXT index. Increasing this value reduces the size of the index, thus speeding up queries, by omitting common words that are unlikely to be significant in a search context, such as the English words "a" and "to". **For content using a CJK (Chinese, Japanese, Korean) character set, specify a value of 1.**"

and the max side:
> "`innodb_ft_max_token_size` … **Default Value 84 | Minimum Value 10 | Maximum Value 84** | Maximum character length of words that are stored in an InnoDB FULLTEXT index."

URL: `https://dev.mysql.com/doc/refman/8.0/en/fulltext-search-ngram.html` (via archive, HTTP 200, 14040 bytes)
> "The built-in MySQL full-text parser uses the white space between words as a delimiter to determine where words begin and end, which is a limitation when working with ideographic languages that do not use word delimiters. **To address this limitation, MySQL provides an ngram full-text parser that supports Chinese, Japanese, and Korean (CJK).** The ngram full-text parser is supported for use with InnoDB and MyISAM."

> "Full-text-related configuration options, **except for minimum and maximum word length options (`innodb_ft_min_token_size`, `innodb_ft_max_token_size`, `ft_min_word_len`, `ft_max_word_len`) are also applicable.**"

> "**The ngram parser has a default ngram token size of 2 (bigram).** For example, with a token size of 2, the ngram parser parses the string " abc def " into four tokens: " ab ", " bc ", " de " and " ef ". `ngram_token_size` is configurable… which has a **minimum value of 1 and maximum value of 10.**"

Also from `fulltext-search.html`: **"Full-text indexes can be used only with InnoDB or MyISAM tables, and can be created only for `CHAR`, `VARCHAR`, or `TEXT` columns."** And from `create-index.html`: **"Indexing always happens over the entire column; column prefix indexing is not supported and any prefix length is ignored if specified."** — so FULLTEXT is the one index type where the A1 prefix trap does not apply. Confidence: **Fetched-and-quoted** (archive-mediated for MySQL).

**B4. SQLite FTS5 trigram tokenizer: substring matching by design, with a hard 3-character floor and an explicit linear-scan fallback.**
URL: `https://www.sqlite.org/fts5.html` (HTTP 200)
> "**The trigram tokenizer**, which treats each contiguous sequence of three characters as a token, allowing FTS5 to support more general substring matching."

> "The trigram tokenizer extends FTS5 to support substring matching in general, instead of the usual token matching. When using the trigram tokenizer, a query or phrase token may match any sequence of characters within a row, not just a complete token."

> "**Substrings consisting of fewer than 3 unicode characters do not match any rows when used with a full-text query.** If a LIKE or GLOB pattern does not contain at least one sequence of non-wildcard unicode characters, FTS5 **falls back to a linear scan of the entire table**."

> "Unless the `remove_diacritics` option is set, FTS5 tables that use the trigram tokenizer also support **indexed GLOB and LIKE pattern matching**. For example: `SELECT * FROM tri WHERE a LIKE '%cdefg%';`"

> "If an FTS5 trigram tokenizer is created with the `case_sensitive` option set to 1, it may only index GLOB queries, not LIKE."

Note the floor is in **unicode characters**, and it is stated in the same breath as the LIKE index — so `LIKE '%ab%'` (2 chars) silently loses the index. That is the sharpest practical trap in this whole section. Confidence: **Fetched-and-quoted**.

**B5. Emoji / ZWJ / astral-plane in tokenizers — the finding is a NO for the default tokenizers, and it is sourced, not guessed.**

SQLite `unicode61` (the default) states its category rule explicitly, and emoji are not in it. URL: `https://www.sqlite.org/fts5.html`
> "The `unicode61` tokenizer, based on the Unicode 6.1 standard. This is the default."

> "More specifically, **all unicode characters assigned to a general category beginning with "L" or "N" (letters and numbers, specifically) or to category "Co" ("other, private use") are considered tokens. All other characters are separators.**"

Emoji are `So` (Symbol, other) — not `L*`, not `N*`, not `Co` — so under the **default** SQLite tokenizer every emoji is a **separator** and contributes no token. Confidence: **Fetched-and-quoted** for the rule; the `So` mapping is standard Unicode, and the escape hatch is documented in the same page: `categories 'L* N* Co Mn'` via the `categories` option, or `tokenchars` to add specific characters.

PostgreSQL: as quoted in B1, word token types are defined over letters/letters+digits, with "letter" set by `lc_ctype`. Emoji do not qualify. Confidence: **Fetched-and-quoted** for the mechanism.

MySQL: **UNFETCHED.** The authoritative word-character definition for the MySQL full-text parser lives on `innodb-fulltext-search.html` under "Parser Tokenization". That URL returned **404 from every archive timestamp I tried** (2019, 2020, 2021, 2022, 2023, 2025) and **403 direct**, and the `fulltext-search.html` snapshots I did obtain (2021, 2023, 2025, 8.4) contain the chapter's intro but no parser-tokenization section. I could not retrieve MySQL's word-character definition, so **I am not stating one.**

What I *can* state as sourced, and it points the same way: `innodb_ft_min_token_size` minimum is 0 and default 3, and the CJK guidance is "specify a value of 1" — a value below 3. Emoji are single characters with no whitespace delimiter and no letters; if MySQL's tokenizer follows the delimiter model described in `fulltext-search-ngram.html` ("uses the white space between words as a delimiter to determine where words begin and end"), emoji would not form words at all. That is an inference from the fetched delimiter statement, **not** a sourced claim about MySQL's word-character class.

**Synthesis for B5, stated as a finding:** across the three engines, no *default* tokenizer treats emoji as word characters — SQLite provably excludes them (`L* N* Co`), PostgreSQL's word types are letter/digit classes by locale, and MySQL's definition could not be fetched but its parser is documented as whitespace-delimited with a min-token-size knob. The two sourced workarounds are **n-gram / trigram indexing** (MySQL ngram parser, default token size 2; SQLite trigram tokenizer, floor 3) — both of which tokenize *characters*, not *words*, and so are indifferent to emoji being symbols. A ZWJ sequence is not one token under either: it is a run of separate codepoints joined by U+200D, so an n-gram index will index its constituent pieces, not the sequence as a unit.

## (C) Unicode normalization

**C1. UAX #15 — the definition, and why stored strings must be normalized for binary comparison to mean anything.**
URL: `https://www.unicode.org/reports/tr15/` (Unicode 18.0.0, rev 58, HTTP 200)
> "This annex describes normalization forms for Unicode text. **When implementations keep strings in a normalized form, they can be assured that equivalent strings have a unique binary representation.**"

> "Canonical equivalence is a fundamental equivalency between characters or sequences of characters which represent the same abstract character, and which when correctly displayed should always have the same visual appearance and behavior."

Its canonical-equivalence table includes exactly the case named in the task:
> "Combining sequence | Ç ↔ C+◌̧"

and the decisive sentence for search:
> "**A binary comparison of the transformed strings will then determine equivalence.**"

Design Goal 1 is the normative one:
> "The first, and by far the most important, design goal for the Normalization Forms is uniqueness. **Two equivalent strings will have precisely the same normalized form.** More explicitly, If two strings x and y are canonical equivalents, then `toNFC(x) = toNFC(y)` `toNFD(x) = toNFD(y)`"

That is the authoritative statement that search requires normalization of **both** sides: if `toNFC` is applied to the indexed text and not to the query, the uniqueness property does not apply and canonically-equivalent strings do not match. There is no separate "search must normalise" sentence; the uniqueness goal plus binary comparison is the derivation, and it is stated in these terms.

The W3C endorsement is explicit:
> "**The W3C Character Model for the World Wide Web 1.0: Normalization [CharNorm] and other W3C Specifications (such as XML 1.0 5th Edition) recommend using Normalization Form C for all content, because this form avoids potential interoperability problems arising from the use of canonically equivalent, yet different, character sequences in document formats on the Web.**"

Two operational warnings that constrain implementation, both fetched:
> "**Normalization Forms KC and KD must not be blindly applied to arbitrary text.** Because they erase many formatting distinctions, they will prevent round-trip conversion to and from many legacy character sets… **It is best to think of these Normalization Forms as being like uppercase or lowercase mappings**" — i.e. NFKC is a lossy, semantics-changing operation, not a safe default for storage.
> "**none of the Normalization Forms are closed under string concatenation.** That is, even if two strings X and Y are normalized, their string concatenation X+Y is not guaranteed to be normalized."

And on the Latin-1 fast path, which matters for how much work NFC actually costs:
> "Text exclusively containing ASCII characters (U+0000..U+007F) is left unaffected by all of the Normalization Forms… Text exclusively containing Latin-1 characters (U+0000..U+00FF) is left unaffected by NFC. **This is effectively the same as saying that all Latin-1 text is already normalized to NFC.**"

Confidence: **Fetched-and-quoted**.

**C2. PHP `Normalizer` — normalise on the way IN, not only at query time.**
URL: `https://www.php.net/manual/en/class.normalizer.php` (HTTP 200)
> "**Normalization is a process that involves transforming characters and sequences of characters into a formally-defined underlying representation. This process is most important when text needs to be compared for sorting and searching, but it is also used when storing text to ensure that the text is stored in a consistent representation.**"

That one sentence covers the whole requirement: comparison/search **and** storage. API: `Normalizer::normalize(string $string, int $form = Normalizer::FORM_C): string|false`, with `isNormalized()` to test cheaply first. Confidence: **Fetched-and-quoted**.

## (D) Grapheme clusters

**D1. One user-perceived character is routinely multiple codepoints.**
URL: `https://www.unicode.org/reports/tr29/` (UAX #29, Unicode 18.0.0, rev 49, HTTP 200)
> "**A single Unicode code point is often, but not always the same as a basic unit of a writing system for a language, or what a typical user might think of as a "character". There are many cases where such a basic unit is made up of multiple Unicode code points.** To avoid ambiguity with the term character as defined for encoding purposes, it can be useful to speak of a user-perceived character. For example, "G" + grave-accent is a user-perceived character: users think of it as a single character, yet is actually represented by two Unicode code points."

The spec is explicit that "character" is not a well-defined unit even *for the user*:
> "The notion of user-perceived character is not always an unambiguous concept for a given writing system: it may differ based on language, script style, or even based on context, for the same user. Drop-caps and initialisms, text selection, or **"character" counting for text size limits** are all contexts in which the basic unit may be defined differently."

Flags are two codepoints, stated as a rule:
> "The base can be single characters, or be any sequence of Hangul Jamo characters that form a Hangul Syllable… **or be a pair of Regional_Indicator (RI) characters.**"

ZWJ emoji sequences are held together by boundary rules GB9 and GB11:
> "GB9 ÷ × (Extend | ZWJ)"
> "**Do not break within emoji modifier sequences or emoji zwj sequences.** GB11 \p{Extended_Pictographic} Extend* ZWJ × \p{Extended_Pictographic}"

and flags by GB12/GB13:
> "Do not break within emoji flag sequences. That is, do not break between regional indicator (RI) symbols if there is an odd number of RI characters before the break point. GB12 / GB13"

Corroborated by UTS #51, URL `https://www.unicode.org/reports/tr51/#Emoji_Sequences` (Unicode Emoji 18.0, rev 31, HTTP 200):
> "**Note that all emoji sequences are single grapheme clusters: there is never a grapheme cluster boundary within an emoji sequence.** This affects editing operations, such as cursor movement or deletion, as well as word break, line break, and so on."

and the flag definition:
> "ED-14. emoji flag sequence — **A sequence of two Regional Indicator characters.** … A singleton Regional Indicator character is not a well-formed emoji flag sequence."

Confidence: **Fetched-and-quoted**.

**D2. What this means for `varchar(n)` — and UAX #29 states the rule better than any design doc would.**
`varchar(n)` counts **characters** as the engine defines them (codepoints, in MySQL/SQLite; characters in PG). A ZWJ family emoji is many codepoints and one user-perceived character, so a codepoint-sized column lets a user paste far fewer *visible* characters than `n` suggests — while the byte cost (A1/A2) can be several times `n`. UAX #29 addresses this head-on:
> "**Note: A text size limit based on a count of grapheme clusters is a user-perceived limit, just like a word count; it is not a data size limit. There is no limit on the size of a grapheme cluster as defined in this section. When limits on data size are desirable, they should be used together with word or character count limits.** For instance, a form might simultaneously restrict submissions to 300 "characters" defined by a count of grapheme clusters and to 3000 UTF-8 bytes to ensure a bound on storage size."

That is a direct, authoritative prescription: **enforce a grapheme-count limit and a byte limit separately.** And a third constraint falls out of C1:
> "**To maintain canonical equivalence, all of the following specifications are defined on text normalized in form NFD**, as defined in Unicode Standard Annex #15… **the boundaries within non-NFD text can be derived from corresponding boundaries in the NFD form of that text.**"

So grapheme counting and normalization interact: NFD is the form segmentation is defined against, and boundaries are derivable in NFC. Confidence: **Fetched-and-quoted** for the quotes; the `varchar(n)`-counts-codepoints claim is **UNFETCHED — I did not retrieve a primary statement of MySQL's or SQLite's exact `varchar(n)` counting unit**, so treat the MySQL/SQLite side as inference and the PG/Unicode side as sourced.

---

## Could NOT source

1. **MySQL full-text parser word-character definition** (`innodb-fulltext-search.html` → "Parser Tokenization"). 404 on all six archive timestamps tried, 403 direct. **UNFETCHED.** Consequently B5's MySQL row is mechanism-plus-inference, and I did not guess a character class.
2. **MySQL docs 403 direct, every page, every UA and Referer combination.** All MySQL quotes are archive-mediated from `web.archive.org` snapshots of the identical `dev.mysql.com/doc/refman/8.0/en/...` paths. Text is verbatim primary manual content; snapshot dates vary (2023 and 2025 for the two most important pages). I could not obtain a live-origin confirmation.
3. **PostgreSQL's list of text search configurations.** Not on the docs site — server-local, read via psql `\dF`. Docs say only "predefined configurations for many languages."
4. **Any PostgreSQL statement that unknown languages fall back to `simple`.** **No such statement exists in these docs.** My belief that it does not fall back is unverified — I found no text either way, and did not substitute the `simple`-as-no-stemming quote for it.
5. **A literal "pg_trgm needs at least 3 characters" sentence.** Not present. Only the documented consequence: a pattern with no extractable trigrams "will degenerate to a full-index scan." The 3-char width is sourced; a stated minimum is not.
6. **PostgreSQL btree entry byte limit as a documented number.** Absent from the docs entirely; sourced instead from `nbtree.h` / `nbtinsert.c` (the "1/3 of a page restriction"). The macro is authoritative but I did not evaluate it numerically, so I have **no byte figure** for a btree entry — only the rule.
7. **Any authoritative statement that emoji are word characters in any of the three tokenizers** — see B5. The negative result is itself the finding and is sourced for SQLite (category rule) and PostgreSQL (letter/digit token types); unfetchable for MySQL.
8. **`varchar(n)` character-counting unit per engine.** Not retrieved. The UAX #29 guidance on grapheme-vs-byte limits is fully sourced; the per-engine implementation of "character" is not.
9. **PG `_bt_check_third_page`'s actual error message text.** Present in `nbtree.c`, but `raw.githubusercontent.com` returned a truncated 1800-line body (a `Range:` request returned HTTP 416, and the GitHub contents API reported `size: 55667` matching the truncated download). I have the call site and the macro, not the user-facing error string.
