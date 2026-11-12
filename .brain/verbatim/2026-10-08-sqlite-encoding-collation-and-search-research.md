READ-ONLY research. Do NOT write, edit, or create any files anywhere. Do NOT create or open any database files. Repo is irrelevant to you except as context. Your ONLY output is your final message text.

You are an L2 narrow research agent. You owe EXACTLY one thing: fetch and quote AUTHORITATIVE PRIMARY SOURCES (sqlite.org official docs) for the SQLite encoding/collation/LIKE facts below. You must NOT recall these — fetch them.

BOUND EVERY COMMAND: `timeout -k 5 <secs> <cmd>` for any curl/shell. Prefer webfetch. Exit 124 is a named failure to report, never a silent retry loop. Retry a failed fetch at most twice, then report it as unfetched.

FACTS TO SOURCE AND QUOTE (each needs: the URL you actually fetched, and a SHORT VERBATIM QUOTE):

(A) PRAGMA encoding: SQLite stores text as UTF-8, UTF-16le or UTF-16be. Confirm the exact `PRAGMA encoding` values and the DEFAULT (UTF-8). Confirm the crucial constraint: "The encoding can only be changed before the database is created" (i.e. once the first table is created the encoding is fixed). Also confirm the note about UTF-16 taking 2x space for ASCII and that UTF-8 is faster for ASCII. Cite the pragma docs.

(B) There is NO per-column charset in SQLite (a declared column type like VARCHAR(n) carries no encoding) — confirm what SQLite actually stores for TEXT vs VARCHAR(n) types (SQLite uses dynamic typing / type affinity; the declared type only drives affinity). Confirm that VARCHAR(n) length is NOT enforced (SQLite famously does not enforce it). Cite the datatype3/datatype docs.

(C) COLLATION NOCASE: exact semantics of the built-in NOCASE collation. CRITICAL PRECISION: NOCASE in SQLite folds ONLY ASCII A-Z — it is ASCII-only and does NOT fold non-ASCII letters. Quote the docs saying NOCASE "does not work for characters outside the ASCII range" / folds ASCII only. Then confirm BINARY is the default collation.

(D) LIKE IS ASCII-ONLY BY DEFAULT: confirm that the SQLite LIKE operator is case-insensitive for ASCII characters ONLY by default, and that this default can be overridden. Confirm the `case_sensitive_like` pragma and what turning it ON does (it makes LIKE case-SENSITIVE for ASCII — i.e. the opposite of the default). Also cite the `sqlite3_create_function` / ICU extension and the docs stating LIKE can be overridden to be case-insensitive for Unicode characters outside ASCII via a user-defined function or the ICU extension. Cite which SQLite version added the ICU extension if the docs state it.

(E) Case-insensitive search for non-ASCII: cite what the SQLite docs actually recommend for case-insensitive matching of non-ASCII characters (the documented answer is: LIKE does not work for non-ASCII, you need a custom function or ICU). Also confirm whether there is any built-in full-text-search (FTS5) Unicode support relevant here: FTS5 `unicode61` tokenizer and how it tokenizes non-ASCII text (are CJK characters treated as a single token? Is there a trigram tokenizer for substring search?). Quote the FTS5 tokenizer docs for unicode61 and trigram — this matters a lot for indexing non-Latin scripts and emoji.

(F) Index size limits: confirm SQLite has NO practical index key length limit comparable to MySQL's 3072 bytes (there is a max index depth/entry but no fixed byte cap for b-tree entries). Confirm from the limits docs what limits exist (SQLITE_MAX_COLUMN, page size, SQLITE_MAX_LENGTH default 1000000000). Also confirm whether a BLOB/TEXT value can be an index key and what happens if it is too long (SQLITE_TOOBIG / "string or blob too big").

SOURCES TO TRY (use webfetch; prefer www.sqlite.org):
- https://www.sqlite.org/pragma.html#pragma_encoding
- https://www.sqlite.org/pragma.html#pragma_case_sensitive_like
- https://www.sqlite.org/datatype3.html
- https://www.sqlite.org/collation.html
- https://www.sqlite.org/lang_expr.html (the LIKE section)
- https://www.sqlite.org/fts5.html (tokenizers: unicode61, trigram)
- https://www.sqlite.org/limits.html
- https://www.sqlite.org/fts3.html (if fts5 page lacks the trigram section)
- https://www.sqlite.org/icu.html
- https://www.sqlite.org/lang_expr.html#the_like_operator

If a page 403s or is unavailable, say so explicitly and label it UNFETCHED. Do NOT fill in from memory — an unsourced claim here is worse than a gap.

OUTPUT FORMAT: a numbered list. For each fact: the fact stated precisely, the URL fetched, a short verbatim quote in quotation marks, and a confidence note (Fetched-and-quoted / Partially-quoted-paraphrased / UNFETCHED-UNCITED-FROM-MEMORY). End with a short list of anything you could NOT source.

I'll fetch each primary source now, in parallel batches.

All fetches complete. Findings below.

## (A) PRAGMA encoding

**1. `PRAGMA encoding` accepts exactly UTF-8 / UTF-16 / UTF-16le / UTF-16be**
URL: https://www.sqlite.org/pragma.html#pragma_encoding
> "PRAGMA encoding = 'UTF-8'; PRAGMA encoding = 'UTF-16'; PRAGMA encoding = 'UTF-16le'; PRAGMA encoding = 'UTF-16be';"

> "this pragma returns the text encoding used by the main database, one of 'UTF-8', 'UTF-16le' (little-endian UTF-16 encoding) or 'UTF-16be' (big-endian UTF-16 encoding)."
Confidence: **Fetched-and-quoted**

**2. Encoding cannot be changed after creation (the crucial constraint)**
URL: https://www.sqlite.org/pragma.html#pragma_encoding
> "It is not possible to change the text encoding of a database after it has been created and any attempt to do so will be silently ignored."
> "Once an encoding has been set for a database, it cannot be changed."
> "Databases created by the ATTACH command always use the same encoding as the main database. An attempt to ATTACH a database with a different text encoding from the 'main' database will fail."
Confidence: **Fetched-and-quoted** — but note the *exact* sentence you supplied ("The encoding can only be changed before the database is created") is **not** present on the current page. The semantic equivalent the current page gives is "after it has been created… silently ignored" / "cannot be changed". Also on the same page the encoding is returned before creation as the value "that will be used to create the main database, if it is created by this session", which implies the set-before-create window.
Confidence note on the literal string: **UNFETCHED-UNCITED-FROM-MEMORY** (exact wording).

Analogous "must be set before the first table exists" language does appear on the same page, but for a *different* pragma (auto_vacuum) — cited here only to show the mechanism, not to source the encoding claim:
> "Therefore, auto-vacuuming must be turned on before any tables are created. It is not possible to enable or disable auto-vacuum after a table has been created."

**3. Default is UTF-8**
URL: https://www.sqlite.org/pragma.html#pragma_encoding
> "If no encoding is first set with this pragma, then the encoding with which the main database will be created defaults to one determined by the API used to open the connection."
URL: https://www.sqlite.org/c3ref/open.html (makes UTF-8 the effective default explicit)
> "The default encoding will be UTF-8 for databases created using sqlite3_open() or sqlite3_open_v2(). The default encoding for databases created using sqlite3_open16() will be UTF-16 in the native byte order."
Confidence: **Fetched-and-quoted**

**4. On-disk encoding codes (1/2/3 only)**
URL: https://www.sqlite.org/fileformat2.html §1.3.13 "Text encoding"
> "The 4-byte big-endian integer at offset 56 determines the encoding used for all text strings stored in the database. A value of 1 means UTF-8. A value of 2 means UTF-16le. A value of 3 means UTF-16be. No other values are allowed."
Confidence: **Fetched-and-quoted**

**5. TEXT storage class is stored in the database encoding**
URL: https://www.sqlite.org/datatype3.html §2
> "TEXT. The value is a text string, stored using the database encoding (UTF-8, UTF-16BE or UTF-16LE)."
Confidence: **Fetched-and-quoted**

**6. UTF-16 taking 2x space for ASCII / UTF-8 being faster for ASCII**
**UNFETCHED-UNCITED-FROM-MEMORY.** I searched pragma.html (full text), datatype3.html, fileformat2.html, faq.html, quirks.html, lang_expr.html and changes.html. No sentence about UTF-16 space cost for ASCII or UTF-8 being faster appears in any of them. Do not cite this as an SQLite doc statement. (It is trivially derivable arithmetic — UTF-16 is a 2-byte code unit per the encoding codes in (4) above — but the docs do not make the "faster" claim anywhere I could reach.)

## (B) No per-column charset; declared type drives only affinity; VARCHAR(n) not enforced

**7. Dynamic typing — datatype belongs to the value, not the container**
URL: https://www.sqlite.org/datatype3.html §1
> "SQLite uses a more general dynamic type system. In SQLite, the datatype of a value is associated with the value itself, not with its container."
> "The important idea here is that the type is recommended, not required. Any column can still store any type of data."
Confidence: **Fetched-and-quoted**

**8. There is no per-column encoding concept; the only affinity relevant to text is the column's affinity**
URL: https://www.sqlite.org/datatype3.html §3
> "Each column in an SQLite 3 database is assigned one of the following type affinities: TEXT, NUMERIC, INTEGER, REAL, BLOB"
URL: https://www.sqlite.org/datatype3.html §3.1
> "If the declared type of the column contains any of the strings 'CHAR', 'CLOB', or 'TEXT' then that column has TEXT affinity. Notice that the type VARCHAR contains the string 'CHAR' and is thus assigned TEXT affinity."
Confidence: **Fetched-and-quoted** — this is the affirmative evidence that a declared `VARCHAR(n)` carries *affinity*, not an encoding. The docs contain no per-column charset/charset-encoding concept at all; the encoding is one database-wide header field (see A4).

**9. VARCHAR(n) length is NOT enforced**
URL: https://www.sqlite.org/datatype3.html §3.1.1
> "Note that numeric arguments in parentheses that following the type name (ex: 'VARCHAR(255)') are ignored by SQLite - SQLite does not impose any length restrictions (other than the large global SQLITE_MAX_LENGTH limit) on the length of strings, BLOBs or numeric values."
URL: https://www.sqlite.org/faq.html Q9
> "SQLite does not enforce the length of a VARCHAR. You can declare a VARCHAR(10) and SQLite will be happy to store a 500-million character string there. And it will keep all 500-million characters intact. Your content is never truncated. SQLite understands the column type of 'VARCHAR(N)' to be the same as 'TEXT', regardless of the value of N."
URL: https://www.sqlite.org/quirks.html §3
> "SQLite allows you to store a 2000-character string into a column of type VARCHAR(50). Other SQL implementations would either throw an error or truncate the string. SQLite stores the entire 2000-character string with no loss of information and without complaint."
Confidence: **Fetched-and-quoted** (three independent official pages)

**10. TEXT vs VARCHAR(n) on disk: identical storage class, encoding comes from the DB header**
URL: https://www.sqlite.org/datatype3.html §2
> "Each value stored in an SQLite database (or manipulated by the database engine) has one of the following storage classes: NULL. … INTEGER. … REAL. … TEXT. … BLOB."
URL: https://www.sqlite.org/fileformat2.html §2.1 (record serial types)
> "N≥13 and odd … Value is a string in the text encoding and (N-13)/2 bytes in length."
("the text encoding" = the single database-wide value from A4.)
Confidence: **Fetched-and-quoted**

## (C) NOCASE semantics — ASCII-only folding; BINARY is the default

**11. NOCASE folds ASCII A–Z only, explicitly not full UTF**
URL: https://www.sqlite.org/datatype3.html §7 "Collating Sequences"
> "NOCASE - Similar to binary, except that it uses sqlite3_strnicmp() for the comparison. Hence the 26 upper case characters of ASCII are folded to their lower case equivalents before the comparison is performed. Note that only ASCII characters are case folded. SQLite does not attempt to do full UTF case folding due to the size of the tables required."
> "BINARY - Compares string data using memcmp(), regardless of text encoding."
Confidence: **Fetched-and-quoted**

**12. Corroborating statement in the file-format doc**
URL: https://www.sqlite.org/fileformat2.html §2.2 "Record Sort Order"
> "NOCASE … The NOCASE collation is like BINARY except that uppercase ASCII characters ('A' through 'Z') are folded into their lowercase equivalents prior to running the comparison. Only ASCII characters are case-folded. NOCASE does not implement a general purpose unicode caseless comparison."
Confidence: **Fetched-and-quoted**

**13. BINARY is the default collation**
URL: https://www.sqlite.org/datatype3.html §7.1
> "Every column of every table has an associated collating function. If no collating function is explicitly defined, then the collating function defaults to BINARY."
URL: https://www.sqlite.org/fileformat2.html §2.2
> "The default collating function for all strings is BINARY."
Confidence: **Fetched-and-quoted**

**14. The exact phrase "does not work for characters outside the ASCII range"**
**UNFETCHED-UNCITED-FROM-MEMORY.** That literal wording is not on sqlite.org. The sourced equivalents are 11 and 12 above ("only ASCII characters are case folded" / "does not implement a general purpose unicode caseless comparison").

**15. `https://www.sqlite.org/collation.html`**
**UNFETCHED — page does not exist.** Returns HTTP 404 (tried both `www.sqlite.org` and `sqlite.org`, and the Fossil mirror). There is no standalone collation.html in the current documentation set; the collation reference is §7 of datatype3.html plus §2.2 of fileformat2.html. `https://www.sqlite.org/c3ref/collation.html` is also 404.

**16. Index collation is inherited from the column**
URL: https://www.sqlite.org/fileformat2.html §2.2
> "When a column is indexed, the same collating function specified in the CREATE TABLE statement is used for the column in the index, by default, though this can be overridden using a COLLATE clause in the CREATE INDEX statement."
Confidence: **Fetched-and-quoted**

## (D) LIKE is ASCII-only case-insensitive by default; overridable

**17. LIKE default: ASCII case-insensitive, case-SENSITIVE beyond ASCII (with the æ/Æ counter-example)**
URL: https://www.sqlite.org/lang_expr.html §5 "The LIKE, GLOB, REGEXP, MATCH, and extract operators"
> "Any other character matches itself or its lower/upper case equivalent (i.e. case-insensitive matching)."
> "Important Note: SQLite only understands upper/lower case for ASCII characters by default. The LIKE operator is case sensitive by default for unicode characters that are beyond the ASCII range. For example, the expression 'a' LIKE 'A' is TRUE but 'æ' LIKE 'Æ' is FALSE."
Confidence: **Fetched-and-quoted** — this is the single best quote in the whole set; it states the asymmetry explicitly.

**18. The default is overridable — it is an application-defined function**
URL: https://www.sqlite.org/lang_expr.html §5
> "The infix LIKE operator is implemented by calling the application-defined SQL functions like(Y,X) or like(Y,X,Z)."
> "The LIKE operator can be made case sensitive using the case_sensitive_like pragma."
> "The ICU extension to SQLite includes an enhanced version of the LIKE operator that does case folding across all unicode characters."
Confidence: **Fetched-and-quoted**

**19. `case_sensitive_like` semantics: turning it ON makes LIKE case-SENSITIVE (the opposite of the default)**
URL: https://www.sqlite.org/pragma.html#pragma_case_sensitive_like
> "The default behavior of the LIKE operator is to ignore case for ASCII characters. Hence, by default 'a' LIKE 'A' is true."
> "When case_sensitive_like is disabled, the default LIKE behavior is expressed. When case_sensitive_like is enabled, case becomes significant. So, for example, 'a' LIKE 'A' is false but 'a' LIKE 'a' is still true."
> "This pragma uses sqlite3_create_function() to overload the LIKE and GLOB functions, which may override previous implementations of LIKE and GLOB registered by the application. This pragma only changes the behavior of the SQL LIKE operator."
And a caveat you should know about before recommending it:
> "This pragma is deprecated and exists for backwards compatibility only. New applications should avoid using this pragma." … "If a database uses the LIKE operator anywhere in the schema … then changing the definition of the LIKE operator using this PRAGMA can cause the database to appear to be corrupt."
Confidence: **Fetched-and-quoted**

**20. `sqlite3_create_function` as the override mechanism**
URL: https://www.sqlite.org/c3ref/create_function.html
> "These functions (collectively known as 'function creation routines') are used to add SQL functions or aggregates or to redefine the behavior of existing SQL functions or aggregates."
> "Built-in functions may be overloaded by new application-defined functions."
URL: https://www.sqlite.org/lang_expr.html §15
> "Applications can add new functions, written in C/C++, using the sqlite3_create_function() interface."
Confidence: **Fetched-and-quoted**

**21. ICU extension — what it actually provides**
`https://www.sqlite.org/icu.html` → **UNFETCHED, HTTP 404** (the page no longer exists on the live site). Sourced instead from the official SQLite source tree mirror, `ext/icu/README.txt`:
URL: https://raw.githubusercontent.com/sqlite/sqlite/master/ext/icu/README.txt
> "This directory contains source code for the SQLite 'ICU' extension, an integration of the 'International Components for Unicode' library with SQLite."
> "Similarly to the upper() and lower() functions, the built-in SQLite LIKE operator understands case equivalence for the 26 letters of the English language alphabet. The implementation of LIKE included in this extension uses the ICU function u_foldCase() to provide case independent comparisons for the full range of unicode characters."
> "A special SQL scalar function, icu_load_collation() is provided that may be used to register ICU collation sequences with SQLite."
> "This extension does not work well with the 'case_sensitive_like' pragma. … The ICU extension LIKE operator is always case insensitive."
Confidence: **Fetched-and-quoted**, but from the **official GitHub mirror** (`github.com/sqlite/sqlite`, maintained by SQLite), not from a www.sqlite.org doc page. Note `ext/icu/README.fossil` no longer exists; the file is now `README.txt`.

**22. SQLite version that added the ICU extension**
**UNFETCHED — NOT SOURCED.** I grepped the full text of https://www.sqlite.org/changes.html for "icu" and found only: 3.4.0 (2007-06-18) "Added support for International Components for Unicode (ICU) to the full-text search extensions."; an FTS2-era "Add pluggable tokenizers and ICU tokenization support to FTS2"; and 3.39.4 (2022-09-29) "Fix a misuse of the sqlite3_set_auxdata() interface in the ICU Extension." Nothing states the version in which the *ext/icu* extension was first added. The only version statement I could source concerns *build integration*:
URL: https://raw.githubusercontent.com/sqlite/sqlite/master/ext/icu/README.txt
> "As of version 3.48, it can be enabled in the canonical build process by passing one of --with-icu-config or --with-icu-ldflags to the configure script, optionally together with --enable-icu-collations."
And the legacy compile flag, from https://www.sqlite.org/fts3.html §2:
> "If the C version of the ICU library is available, then FTS may also be compiled with the SQLITE_ENABLE_ICU pre-processor macro defined." … "In the canonical build tree version 3.48 or higher ICU can be enabled using configure script flags."
Confidence: **Fetched-and-quoted for the 3.48 build-integration fact; the "which version added the extension" question is UNSOURCED.**

**23. `https://www.sqlite.org/lang_expr.html#the_like_operator`**
Fetched as part of https://www.sqlite.org/lang_expr.html (section 5). Confidence: **Fetched-and-quoted** (anchor form not separately fetched; same page body).

## (E) Non-ASCII case-insensitive search, and FTS5 tokenizers

**24. Documented answer for non-ASCII case-insensitive matching: use an overload, or ICU**
URL: https://www.sqlite.org/faq.html Q18 "Case-insensitive matching of Unicode characters does not work."
> "The default configuration of SQLite only supports case-insensitive comparisons of ASCII characters."
> "Instead of providing full Unicode case support by default, SQLite provides the ability to link against external Unicode comparison and conversion routines. The application can overload the built-in NOCASE collating sequence (using sqlite3_create_collation()) and the built-in like(), upper(), and lower() functions (using sqlite3_create_function()). The SQLite source code includes an 'ICU' extension that does these overloads. Or, developers can write their own overloads based on their own Unicode-aware comparison routines already contained within their project."
Confidence: **Fetched-and-quoted** — this is the authoritative statement of the documented answer.

**25. Rationale (and the ASCII-only limit of upper()/lower())**
URL: https://www.sqlite.org/quirks.html §7 "SQLite Does Not Do Full Unicode Case Folding By Default"
> "SQL functions like upper() and lower() only work on ASCII characters." … "The tables necessary to do full and proper unicode case folding are larger than the whole SQLite library."
> "Full unicode case folding is supported in SQLite if it is compiled with the -DSQLITE_ENABLE_ICU option and linked against the International Components for Unicode library."
Confidence: **Fetched-and-quoted**

**26. FTS5 `unicode61` tokenizer — token/separator classification**
URL: https://www.sqlite.org/fts5.html §4.3.1 "Unicode61 Tokenizer"
> "The unicode tokenizer classifies all unicode characters as either 'separator' or 'token' characters. By default all space and punctuation characters, as defined by Unicode 6.1, are considered separators, and all other characters as token characters. More specifically, all unicode characters assigned to a general category beginning with 'L' or 'N' (letters and numbers, specifically) or to category 'Co' ('other, private use') are considered tokens. All other characters are separators."
> "Each contiguous run of one or more token characters is considered to be a token. The tokenizer is case-insensitive according to the rules defined by Unicode 6.1."
> "By default, diacritics are removed from all Latin script characters. This means, for example, that 'A', 'a', 'À', 'à', 'Â' and 'â' are all considered to be equivalent."
Confidence: **Fetched-and-quoted**

**27. unicode61 options (relevant for non-Latin scripts)**
URL: https://www.sqlite.org/fts5.html §4.3.1
> "categories … The default value is 'L* N* Co'."
> "tokenchars — This option is used to specify additional unicode characters that should be considered token characters, even if they are white-space or punctuation characters according to Unicode 6.1."
> "separators — This option is used to specify additional unicode characters that should be considered as separator characters…"
> "remove_diacritics — This option should be set to '0', '1' or '2'. The default value is '1'."
Confidence: **Fetched-and-quoted**

**28. Are CJK characters a single token?**
**NOT STATED IN THE DOCS — INFERENCE ONLY.** The FTS5 page never mentions CJK/Han/Kana by name. The inference from quote 26 is: CJK ideographs are Unicode general category **Lo** (Letter, other), which matches `L*`, so they are *token characters*; and because CJK text has no inter-word separators, an entire run of ideographs becomes **one single token**. That is exactly the failure mode for indexing Chinese/Japanese. Mark it as inference, not as a doc quote.
Confidence: **UNFETCHED-UNCITED (mechanism sourced, CJK conclusion is inference)**

**29. FTS5 `trigram` tokenizer — substring matching exists, 3-char floor**
URL: https://www.sqlite.org/fts5.html §4.3.4 "The Trigram Tokenizer"
> "The trigram tokenizer extends FTS5 to support substring matching in general, instead of the usual token matching. When using the trigram tokenizer, a query or phrase token may match any sequence of characters within a row, not just a complete token."
> "Substrings consisting of fewer than 3 unicode characters do not match any rows when used with a full-text query. If a LIKE or GLOB pattern does not contain at least one sequence of non-wildcard unicode characters, FTS5 falls back to a linear scan of the entire table."
> "case_sensitive — This value may be set to 1 or 0 (the default). If it is set to 1, then matching is case sensitive. Otherwise, if this option is set to 0, matching is case insensitive."
> "remove_diacritics … If this option is set, then diacritics are removed from the text before matching (e.g. so that 'á' matches 'a')."
> "Unless the remove_diacritics option is set, FTS5 tables that use the trigram tokenizer also support indexed GLOB and LIKE pattern matching."
> "If an FTS5 trigram tokenizer is created with the case_sensitive option set to 1, it may only index GLOB queries, not LIKE."
> "The index cannot be used to optimize LIKE patterns if the LIKE operator has an ESCAPE clause."
Also, the four built-in tokenizers:
> "The unicode61 tokenizer, based on the Unicode 6.1 standard. This is the default. … The trigram tokenizer, which treats each contiguous sequence of three characters as a token, allowing FTS5 to support more general substring matching."
Confidence: **Fetched-and-quoted**

**30. `https://www.sqlite.org/fts3.html` (fetched as a fallback/secondary)**
Fetched successfully. Relevant if you need FTS3/4-era Unicode behavior:
> "If the C version of the ICU library is available, then FTS may also be compiled with the SQLITE_ENABLE_ICU pre-processor macro defined. Compiling with this macro enables an FTS tokenizer that uses the ICU library to split a document into terms (words) using the conventions for a specified language and locale."
> "Normally, full-text queries are case-insensitive. However, this is dependent on the specific tokenizer used by the FTS table being queried."
It also documents the UTF-16 BOM failure mode (§10.1, "UTF-16 byte-order-mark problem"), which is a genuine gotcha for UTF-16 databases.
Confidence: **Fetched-and-quoted**

**31. FTS5 default case behaviour**
URL: https://www.sqlite.org/fts5.html §1
> "By default, FTS5 full-text searches are case-independent."
(Contrast with `ascii` tokenizer, which is ASCII-only folding: "Case-folding is only performed for ASCII characters. So while 'A' and 'a' are considered to be equivalent, 'Ã' and 'ã' are distinct.")
Confidence: **Fetched-and-quoted**

## (F) Index size limits — no MySQL-style 3072-byte cap

**32. `SQLITE_MAX_LENGTH` default 1,000,000,000**
URL: https://www.sqlite.org/limits.html §"Maximum length of a string or BLOB"
> "The maximum number of bytes in a string or BLOB in SQLite is defined by the preprocessor macro SQLITE_MAX_LENGTH. The default value of this macro is 1 billion (1 thousand million or 1,000,000,000)."
> "The current implementation will only support a string or BLOB length up to 231-3 or 2147483645."
Confidence: **Fetched-and-quoted**

**33. `SQLITE_MAX_COLUMN` default 2000, max 32767 — and it covers index column count**
URL: https://www.sqlite.org/limits.html §"Maximum Number Of Columns"
> "The SQLITE_MAX_COLUMN compile-time parameter is used to set an upper bound on: The number of columns in a table / The number of columns in an index / The number of columns in a view / …"
> "The default setting for SQLITE_MAX_COLUMN is 2000. You can change it at compile time to values as large as 32767."
Confidence: **Fetched-and-quoted**

**34. There is NO fixed byte cap on an index key; keys spill to overflow pages instead**
URL: https://www.sqlite.org/limits.html — the entire "Limits In SQLite" document was fetched and contains **no** per-index-key byte limit, no `SQLITE_MAX_INDEX_KEY`, and no 3072-byte-equivalent constant. The document's own framing of its scope:
> "'Limits' in the context of this article means sizes or quantities that can not be exceeded. We are concerned with things like the maximum number of bytes in a BLOB or the maximum number of columns in a table."
URL: https://www.sqlite.org/fileformat2.html §1.6 (the actual bound, and it is a *count*, not a byte cap)
> "Each entry in an index b-tree consists of an arbitrary key of up to 2147483647 bytes in length and no data."
> "Large keys on index b-trees are split up into overflow pages so that no single key uses more than one fourth of the available storage space on the page and hence every internal page is able to store at least 4 keys."
Confidence: **Fetched-and-quoted** (absence in limits.html verified against the full fetched page; the operative limit is 2147483647 bytes per key with overflow chaining)

**35. Page size and file size**
URL: https://www.sqlite.org/fileformat2.html §1.2
> "The size of a page is a power of two between 512 and 65536 inclusive."
URL: https://www.sqlite.org/limits.html §"Maximum Number Of Pages In A Database File"
> "Since version 3.45.0 (2024-01-15), 4294967294 is also the default value for SQLITE_MAX_PAGE_COUNT. When used with the default page size of 4096 bytes, this gives a maximum database size of about 17.5 terabytes. If the page size is increased to the maximum of 65536 bytes, then the database file can grow to be as large as about 281 terabytes."
Confidence: **Fetched-and-quoted**

**36. TEXT and BLOB values can both be index keys; the key is a record of the indexed columns + the row key**
URL: https://www.sqlite.org/fileformat2.html §2.5 "Representation Of SQL Indices"
> "The key to an index b-tree is a record composed of the columns that are being indexed followed by the key of the corresponding table row. For ordinary tables, the row key is the rowid, and for WITHOUT ROWID tables the row key is the PRIMARY KEY."
Both TEXT and BLOB appear as index-key content per §2.1's serial-type table (`N≥12 and even` = BLOB, `N≥13 and odd` = string). And BLOBs are first-class key material:
URL: https://www.sqlite.org/faq.html Q10
> "SQLite allows you to store BLOB data in any column, even columns that are declared to hold some other type. BLOBs can even be used as PRIMARY KEYs."
Confidence: **Fetched-and-quoted**

**37. Oversized value → `SQLITE_TOOBIG`**
URL: https://www.sqlite.org/rescode.html (18)
> "The SQLITE_TOOBIG error code indicates that a string or BLOB was too large. The default maximum length of a string or BLOB in SQLite is 1,000,000,000 bytes. This maximum length can be changed at compile-time using the SQLITE_MAX_LENGTH compile-time option, or at run-time using the sqlite3_limit(db,SQLITE_LIMIT_LENGTH,...) interface. The SQLITE_TOOBIG error results when SQLite encounters a string or BLOB that exceeds the compile-time or run-time limit."
Confidence: **Fetched-and-quoted**

**38. The literal message string "string or blob too big"**
**UNFETCHED-UNCITED-FROM-MEMORY.** rescode.html documents the code `SQLITE_TOOBIG` (18) but does not print that message text; the doc page does not contain the phrase.
**Specific claim I could not source and am flagging as inference:** that an over-long value used specifically *as an index key* surfaces as `SQLITE_TOOBIG`. The docs source `SQLITE_TOOBIG` to exceeding SQLITE_MAX_LENGTH generally, and source the index-key spill mechanism (F34) as ordinary overflow pages with a 2147483647-byte ceiling. Nothing I fetched states the two joined together. Do not present that pairing as quoted.

Note: `https://www.sqlite.org/c3ref/c_limit.html` → **UNFETCHED, HTTP 404.** I substituted limits.html (compile-time defaults) + rescode.html (`SQLITE_LIMIT_LENGTH` behaviour), both of which name the `sqlite3_limit(db,SQLITE_LIMIT_*,size)` interface and `SQLITE_MAX_LENGTH`.

---

## Could NOT source (explicit gap list)

1. **"The encoding can only be changed before the database is created"** — exact sentence not on sqlite.org. Sourced equivalent: "not possible to change… after it has been created… silently ignored" (pragma.html#pragma_encoding).
2. **"UTF-16 takes 2x space for ASCII" / "UTF-8 is faster for ASCII"** — absent from every page I fetched. Not a citable SQLite doc statement.
3. **NOCASE "does not work for characters outside the ASCII range"** — that literal phrase is not on sqlite.org. Sourced: "only ASCII characters are case folded" (datatype3 §7).
4. **`https://www.sqlite.org/collation.html` — page does not exist (HTTP 404).** Collation reference lives in datatype3.html §7 + fileformat2.html §2.2.
5. **`https://www.sqlite.org/icu.html` — page does not exist (HTTP 404).** ICU extension sourced instead from `ext/icu/README.txt` on the official GitHub mirror.
6. **SQLite version that first added the ext/icu extension** — not stated in changes.html. Only "As of version 3.48, it can be enabled in the canonical build process by … configure script flags" is sourced.
7. **"CJK characters are treated as a single token"** — never stated in FTS5 docs. Mechanism sourced (category `L*` = token chars + contiguous-run rule); CJK conclusion is my inference.
8. **"string or blob too big"** message text — not in rescode.html.
9. **`SQLITE_TOOBIG` specifically for an over-long index key** — not stated; inference from two separate quotes.
10. **`https://www.sqlite.org/c3ref/c_limit.html` — HTTP 404** (substituted limits.html + rescode.html).
11. **`https://sqlite.org/lang_createfunc.html` — HTTP 404** (substituted c3ref/create_function.html, fetched successfully).
12. `https://sqlite.org/documentation.html` — 404; the working index is `https://sqlite.org/docs.html`.

Pages successfully fetched and quoted from: pragma.html (encoding + case_sensitive_like), datatype3.html, lang_expr.html, limits.html, rescode.html, fileformat2.html, fts5.html, fts3.html, faq.html, quirks.html, c3ref/open.html, c3ref/create_function.html, docs.html, index.html, changes.html, plus `ext/icu/README.txt` from the official GitHub mirror. No files were written; no database files were created or opened.
