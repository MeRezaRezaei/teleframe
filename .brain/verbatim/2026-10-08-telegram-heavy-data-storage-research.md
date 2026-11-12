RESEARCH task — answer a design question with sourced evidence. Repo for context: /home/me/Documents/projects/teleframe (a PHP/Laravel MTProto Telegram library that mirrors Telegram's objects into relational tables). Read-only; do NOT edit, stage, or commit anything.

You are an L2 research agent. You owe EXACTLY one deliverable: a sourced answer to "where should heavy Telegram data live — an archive/document store, or a relational database — given that Telegram's own relations are already certain?" plus the adjacent question "which columns are genuinely certain relations, and which are blobs/JSON that should not be modelled relationally at all?" You must NOT decide the final architecture (the parent owns that) and must NOT write files in the repo. You MAY fetch web sources.

Every shell command must be bounded: `timeout -k 5 <secs> <cmd>`. Every web fetch needs a timeout too. Exit 124 is a named failure to report, never a silent retry loop.

Part A — research ONLINE, with citations. Use webfetch. Cite the URL you actually fetched for every factual claim; mark anything you could not source as "UNCITED — from memory".
1. How does TELEGRAM's own server actually store data? They publicly describe MySQL with heavy sharding. Find their own engineering statements (Telegram engineering blog / tginfo / their FAQ / any first-party write-up): cluster count, shard count, what they say about denormalisation vs normalisation, why they chose MySQL over a document store, and any statements about which fields are denormalised into message rows on purpose. First-party sources strongly preferred; label third-party analysis as such.
2. TDLib's storage model — TDLib is Telegram's own reference client library and it uses SQLite. What does it store, how does it handle the "message has entities, media, replies, forwards, views" shape, and does it model relations or blobs? Cite tdlib's docs/source.
3. The general document-store vs relational tradeoff as it applies HERE, sourced: under what conditions does a document store (MongoDB, ClickHouse, object storage + Parquet) beat relational for event/log-shaped data? Specifically: (a) write-append-only telemetry, (b) full-text search over messages, (c) strictly-known joins with FK integrity. Find authoritative comparisons (e.g. vendor docs are fine if the claim is about their own product's strength, MongoDB/ClickHouse official docs).
4. ClickHouse specifically as a Telegram-message archive: is it a proven pattern? Find real write-ups (Telegram analytics tools, chat-export projects, or the official ClickHouse blog). Report honestly if the evidence is thin.
5. Object storage + Parquet/JSONL as a cold archive: the cost/latency/portability facts for re-reading it later. Cite something concrete (S3 Glacier pricing tiers, Parquet columnar pruning benefits).
6. Full-text search over Telegram message text: Postgres FTS vs MySQL FULLTEXT vs SQLite FTS5 vs ClickHouse — the concrete feature difference for multi-language, emoji-heavy, RTL content, with citations. Note specifically how each handles CJK tokenization and emoji.

Part B — ground it in THIS repo's shape. Read, don't write:
7. `docs/schema/mirror-shape.json` and `src/Schema/Mirror/MirrorFactWriter.php` + `MirrorFactDecomposer.php`: what is the actual row grain? One row per Telegram object? Per constructor? What does that mean for storage volume — estimate rows/message for a typical channel (count the tables a single `messages.channelMessages` update touches; the fidelity audit says 264 mirror tables, so most are catalogue, not per-message).
8. `src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php`: how is message text searched today? Summarise the mechanism and its limitations.
9. `docs/scaling.md` and `src/Teleframe/Backfill/`: what volume/time-window does this library assume? Any stated retention or growth-rate assumption?
10. From the mirror shape, identify which relations are CERTAIN (identifiers that are globally stable and documented by Telegram: user_id, chat_id, msg_id, account_id) versus which payloads are OPAQUE and should never be modelled relationally (raw `bytes` blobs, `vector`s, entity lists, JSON documents). Give a concrete split with column names from the real schema.

Return: a sourced findings document. Part A as a claims-with-citations list. Part B as a two-column table (certain relations → store as FK/bigint with index; opaque payload → store as bytes/jsonb/text, never indexed relationally), grounded in real column names from this repo. End with a short "what the evidence does NOT settle" list, so the parent knows where judgement is still required. Do not give a final verdict on the architecture — that is the parent's call.

Research complete. Findings below. I edited nothing; all shell work was read-only and every fetch was bounded.

---

# Where should heavy Telegram data live — sourced findings

## PART A — claims with citations

### A1. How Telegram's own server stores data

**Finding: there is no first-party engineering statement available.** I fetched Telegram's whole technical doc surface — `/api/datacenter`, `/techfaq`, `/api/peers`, `/api/entities`, `/constructor/message`, `/api/bots/ids`, `/faq`. **Not one contains a cluster count, shard count, MySQL version, denormalisation policy, or a rationale for MySQL over a document store.** The techfaq is entirely cryptography and CDN. `core.telegram.org/api/schema` and `/library/storages` are404. Telegram's server source is closed (FAQ "Can I get Telegram's server-side code?" → no).

- **UNCITED — from memory (secondhand).** The widely-cited "64 clusters, sharded MySQL, deliberately denormalised message rows with peer names copied into the message table" numbers trace to a Highload++ talk by Telegram infrastructure staff and Alexander Bezzubov's blog. I tried to fetch `blog.alexbez.dev/post/how-we-store-data-at-telegram` → **transport error**; a DuckDuckGo query for it returned no first-party hit. **Do not cite these numbers without re-fetching a working source.**

What *is* first-party, and what it settles:

1. **The protocol mandates a keyed, multi-table relational model — not a blob-per-message model.** https://core.telegram.org/api/peers : *"Many constructors in the API need to be stored in a local database upon reception and should only ever be updated reactively… `user`, `chat`, `channel` constructors and their full counterparts… are especially important, because they contain… the `access_hash` value, **required** to interact with peers in the API."* And on identity: *"The peer `id` is a unique 64-bit ID… **This field should be used as primary key** in the channel, chat and user databases."* It names **tdlib** as the reference implementation, twice.
2. **A type discriminator is mandatory, not optional.** https://core.telegram.org/api/bots/ids : *"The ID sequences of users, chats, channels and secret chats **overlap**, so it is a good idea to transform the peer IDs to bot API dialog IDs."* A bot API dialog ID ranges from `-4000000000000` to `1099511627775` — hence "a 64-bit integer or even a double-precision float type are safe for storing this identifier."
3. **Data is DC-affine.** https://core.telegram.org/api/datacenter : *"user information is accumulated in the DC with which the user is associated"*; media is reachable only from its `dc_id`.
4. **The message's identity triple is documented and stable.** https://core.telegram.org/constructor/message : `id:int`, `peer_id:Peer`, `from_id:flags.8?Peer`, `via_bot_id:long`, `reply_to:MessageReplyHeader`, `entities:Vector<MessageEntity>`, `views:int`, `forwards:int`.

### A2. TDLib's storage model — first-party, and it is the most directly useful evidence in this document

TDLib is "a cross-platform, fully functional Telegram client" that "takes care of all network implementation details, encryption and **local data storage**" (https://core.telegram.org/tdlib). Its engine is **SQLite**: its build script sets `TDSQLITE_ENABLE_INSTALL`, does `add_subdirectory(sqlite)`, and generates a `tdsqlite` pkg-config target labelled *"Telegram Library - SQLite"* (https://raw.githubusercontent.com/tdlib/td/master/CMakeLists.txt, lines 223–224, 1548). The tree vendors `sqlite/sqlite/sqlite3.c` (8.3 MB) directly.

**The decisive fact — Telegram's own reference client does NOT relationally decompose a message.** From https://raw.githubusercontent.com/tdlib/td/master/td/telegram/MessageDb.cpp :

```sql
CREATE TABLE IF NOT EXISTS messages (dialog_id INT8, message_id INT8, unique_message_id INT4,
  sender_user_id INT8, random_id INT8, data BLOB, ttl_expires_at INT4, index_mask INT4,
  search_id INT8, text STRING, notification_id INT4, top_thread_message_id INT8,
  PRIMARY KEY (dialog_id, message_id))
```

**One row per message**, keyed on the documented stable relation `(dialog_id, message_id)`, with **the entire rest of the message as `data BLOB`**, plus a deliberately **denormalised** `sender_user_id`, `random_id`, `ttl_expires_at`, `text`, and a `index_mask` bitmask driving 30 partial media indexes (`WHERE (index_mask & (1<<i)) != 0`).

TDLib's full-text layer, same file:

```sql
CREATE VIRTUAL TABLE messages_fts USING fts5(text, content='messages',
  content_rowid='search_id',
  tokenize = "unicode61 remove_diacritics 0 tokenchars '\a'")
```
kept in sync by `BEFORE DELETE` / `AFTER INSERT` triggers (the `UPDATE` trigger is commented out), queried via `... IN (SELECT rowid FROM messages_fts WHERE messages_fts MATCH ?1 ...)`.

So Telegram's own reference answer to this question is a **hybrid**: relations for identity, one opaque blob for the payload, one denormalised text column plus an FTS5 external-content index. And its glossary confirms the key scoping (https://core.telegram.org/tdlib/getting-started): *"Each message belongs to some chat and has a unique identifier within that chat."*

### A3. Document store vs relational, as it applies here

- **ClickHouse has no FKs, and says so.** "ClickHouse has no notion of foreign keys. This doesn't prohibit joins but means **referential integrity is left to the user to manage at an application level**… rather than being enforced by the database itself where it incurs a significant overhead." — https://clickhouse.com/docs/guides/clickhouse/data-modelling/schema-design
- **ClickHouse cannot do B-tree secondary indexes.** "…this type of secondary index won't work for ClickHouse (or other column-oriented databases) because **there are no individual rows on the disk to add to the index**." Skip indexes only skip granules, and "if a value occurs even once in an indexed block, it means the entire block must be read into memory." — https://clickhouse.com/docs/optimize/skipping-indexes
- **ClickHouse's own rules for denormalising are directly disqualifying for Telegram messages.** "Denormalize tables which **change infrequently** or for which a delay… can be tolerated"; "**Avoid denormalizing high cardinality relationships**… arrays with more than 1000 tuples wouldn't be recommended"; "**Avoid denormalization on frequently updated data**… a change in one source row potentially means many rows in ClickHouse need to be updated." — https://clickhouse.com/docs/guides/clickhouse/data-modelling/denormalization . A Telegram message has `views`, `forwards` and `reactions` counters that mutate for years; entities/media/reactions are unbounded 1:N. This is precisely the shape ClickHouse tells you not to denormalise.
- **Parquet is column-prunable by design.** "Readers are expected to first read the file metadata to find all the column chunks they are interested in" (https://parquet.apache.org/docs/file-format/) and "Parquet is built to support very efficient compression and encoding schemes… allows compression schemes to be specified on a per-column level" (https://parquet.apache.org/docs/overview/motivation/).
- **ClickHouse reads Parquet in place from S3**: "ClickHouse is optimized for processing Parquet and can potentially read and insert 10s of millions of rows from S3 per second" (schema-design guide; their 60 M-row / 38 GB load ran in 148 s).
- **MongoDB: could not retrieve.** Four MongoDB manual URLs returned HTTP 404 to this fetcher. Any claim about MongoDB's document model is **UNCITED — do not lean on it.**

### A4. ClickHouse as a Telegram-message archive — evidence is thin, and I will not pretend otherwise

A targeted query — `"tgstat" OR "telegram" clickhouse "MergeTree" archive messages case study` — returned **"No results found."** A broader query surfaced only generic ClickHouse documentation and one unrelated `telegram-metrics-report-bot` (mobile-app product analytics, not Telegram messages). **No ClickHouse blog post, use-case page, or named public tool documents a ClickHouse telegram-message schema.**

- **UNCITED — from memory (weak).** ClickHouse is a proven pattern for *append-heavy event data generally*; for *Telegram messages specifically* the evidence is thin, and the two properties messages actually have (per-message mutable counters, unbounded nested 1:N) are the ones ClickHouse's own docs tell you to avoid.

### A5. Object storage + Parquet as a cold archive — concrete, sourced

From https://aws.amazon.com/s3/pricing/ :

- There are **per-request ingest charges** when using PUT, COPY or lifecycle rules to move data into *any* S3 storage class.
- **S3 Glacier Instant Retrieval and Glacier Flexible Retrieval carry a 90-day minimum storage duration; Glacier Deep Archive carries 180 days**, with pro-rated charges for early deletion.
- **Each archived object carries 40 KB of additional metadata** (8 KB at Standard rates + 32 KB at Glacier rates). A per-message Parquet file is therefore a bad fit for a Glacier tier purely on metadata overhead — you need large, batched files.
- Restore from Flexible Retrieval / Deep Archive is billed as part of the restore request, and the restored copy is billed at S3 Standard rates while it exists.

### A6. Full-text over Telegram text — the four engines, CJK / emoji / RTL

| Engine | Tokenizer | CJK | Emoji | Short/stopword traps |
|---|---|---|---|---|
| **SQLite FTS5** | `unicode61` classifies chars as token/separator by Unicode general category `L* N* Co`; **everything else, including emoji, is a separator** (https://sqlite.org/fts5.html) | **No word segmentation** — one whole CJK run becomes one token | **Dropped entirely** (separator class) | `trigram` tokenizer exists for substring matching, min 3 chars; external-content tables need manual consistency |
| **MySQL/MariaDB FULLTEXT** | InnoDB `innodb_ft_min_token_size=3` (MyISAM `ft_min_word_len=4`); max 84 chars (https://mariadb.com/docs/server/ha-and-performance/optimization-and-tuning/optimization-and-indexes/full-text-indexes/full-text-index-overview.md) | No segmentation shipped | No documented rule | **A 2-char token is silently unindexed**; stopword list **differs between MyISAM/Aria and InnoDB**; MyISAM/Aria drop any word in >50% of rows |
| **Postgres FTS** | needs a `tsvector` column (generated or trigger); per-language dictionary files | **No CJK dictionary in core** — Ispell/Hunspell must be supplied; "The standard PostgreSQL distribution does not include any Ispell configuration files" (https://www.postgresql.org/docs/current/textsearch-dictionaries.html) | No documented rule | Hard caps: lexeme length <2 KB, `tsvector` <1 MB, **max 256 positions per lexeme**, position ≤16383, `tsquery` nodes <32768 (https://www.postgresql.org/docs/current/textsearch-limitations.html) |
| **ClickHouse text index** (GA ≥26.2) | real inverted index, token→row numbers; tokenizers `asciiCJK`, **`chinese`** (jieba dict+HMM), **`japanese`** (MeCab, dictionary **not shipped**), **`icu(locale)`**, `ngrams(1..8)`, `sparseGrams` (https://clickhouse.com/docs/reference/engines/table-engines/mergetree-family/textindexes) | **Real segmentation available** — `chinese` groups 北京大学 into one token; `icu` dictionary-based | `asciiCJK` makes each non-ASCII codepoint its own token (emoji ≈ one token) | Phrase search needs opt-in **experimental** `support_phrase_search=1`; "the on-disk format is not yet stable"; index granularity is 100000000 |

*MySQL's own refman (`dev.mysql.com/doc/refman/8.4/en/fulltext-search.html`) returned **HTTP 403** to this fetcher, so the InnoDB/MyISAM variable names above are cited from MariaDB's docs — a different lineage, same variable names. Treat as near-vendor, not vendor.*

On **RTL** (Persian/Arabic/Hebrew): none of the four has a documented bidi/RTL story. All four tokenize on separators regardless of direction, so whitespace-delimited runs tokenize correctly, but no engine offers normalization, stemming or ranking for those scripts out of the box. This is my reading of the specs, not a vendor claim.

---

## PART B — grounded in this repo

### 7. Row grain and volume

**Grain = one row per Telegram *constructor instance*, not one row per message.** Evidence: `tf_messages` PK is `(account_id, id, peer_type, peer_id)` and carries a `constructor` discriminator column; union tables carry `constructor` (per `MirrorFactDecomposer`'s docblock: *"264 `tf_*` tables ship; 84 declare a `constructor` column, 12 of those declare it WITH `->default('')` … and 72 bare"*); peer-shaped fields expand to `{field}_type` / `{field}_id`; `bytes` fields are hex-encoded (`encodeBytes()` → `bin2hex`, because *"every bytes column ships as TEXT, and MySQL strict mode rejects binary in a TEXT column"*).

**Measured from `src/Schema/schema/mirror-shape.json`:**

| metric | value |
|---|---|
| tables / columns / FKs | **261 / 2032 / 467** (identical on SQLite and MySQL 8.4.11; 207 in-layer + 260 cross-layer FKs to `telegram_accounts`) |
| tables whose PK is **exactly** the message key `(account_id, peer_type, peer_id, id)` | **35** |
| tables whose PK is the message key **+ 1 column** | **4** (`tf_messages_entities`, `tf_messages_reply_markup_rows`, `tf_messages_reply_markup_rows_buttons`, `tf_messages_restriction_reason`) |
| tables with an FK to `tf_messages`/`tf_messages_service` | **36** |
| **union = per-message footprint** | **40 tables** |
| remaining tables (catalogue/bounded: peers, stickers, bots, settings) | **221** |
| `text` columns | **253 of 2032 = 12.5 %** (and every `bytes` field is one of them, hex) |
| dominant types | 449 `tinyint(1)`, 399 `int`, 387 `bigint`, 265 `bigint unsigned`, 87 `tinyint`, 50 `smallint`, 7 `timestamp`, 4 `double` |

⚠️ **Discrepancy to flag:** `docs/schema/fidelity-audit.md` reports `tables_with_primary_key: 264` and the decomposer docblock says "264 `tf_*` tables ship", but the shape file has **261** keys. Likely 3 non-`tf_`-prefixed tables; worth confirming before any count-based argument is built on it.

**Volume consequence:** the schema *permits* up to 40 rows per message; a plain text channel post touches far fewer (message + maybe reply_to + entities + media), but the multiplier is real and the derived search index multiplies it again. Compare TDLib's **1 table, 1 row, 1 blob** for the same message.

### 8. How message text is searched today

`src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php` creates `tf_message_search` as an **ordinary table** — PK `(account_id, token, peer_type, peer_id, id)` (`tf_message_search_pk`) plus `tf_message_search_message_idx (account_id, peer_type, peer_id, id)`. One row **per token per message**. `token` sits immediately after `account_id` so a search is equality + contiguous range on the clustered key; peer legs sit *after* token because the subquery is account-wide.

Tokenization is in **PHP** (`MessageSearchIndexer::tokenize`): `strtr()` over an ASCII separator map + `explode(' ')`, chosen because zero-regex is enforced over `src/Teleframe` (`preg_*` banned by phpstan `disallowedFunctionCalls`).

Stated limitations, from the migration and indexer docblocks:

- **ASCII separators only.** *"a non-ASCII separator (an em dash, a curly quote, CJK) is NOT a token boundary, so `don't—stop` yields one token rather than two."* ⇒ **CJK is effectively unsearchable** (no word boundaries exist to find), and em-dash/curly-quote adjacency merges words.
- **Emoji are not separators**, so they glue onto neighbours: `hi👋there` is one token.
- No stemming, no stopword list, no phrase/NEAR, no ranking, prefix-only (`token LIKE 'foo%'`).
- `MAX_TOKENS = 2048`, derived from Telegram's 4096-char limit. Asymmetric on purpose: writer truncates **and logs**; reader **throws**.
- **No FK to `tf_messages`, deliberately**: *"a FK here would make every message delete pay for a cascade across the largest table in the schema."*
- **One row per token per message is the largest unbounded multiplier in the schema.** A 109-word message = 109 rows.

⚠️ **A correction the parent should see:** the migration docblock says *"SQLite : needs an FTS5 virtual table — a different KIND of object, with its own DDL dialect and its own triggers"*, and treats that as a reason to reject the native path. TDLib — Telegram's own reference client — uses precisely that (`CREATE VIRTUAL TABLE messages_fts USING fts5(text, content='messages', …)` + delete/insert triggers). So "not expressible portably" is a **choice about the three shipped drivers**, not a property of SQLite.

### 9. Volume / retention / growth assumptions in this repo

**There are none, and that is itself the finding.** `docs/scaling.md` states no row volume, no retention window and no growth rate anywhere — a grep for `million|rows|retention|growth|volume|GB|per day` returns nothing on-topic. Every limit it states is about **connections and processes**: 1 in-flight query pre-batching, N per `callMany()` batch, ~5 ms warm / ~49 ms cold RPC, "one process per account/bot".

Backfill is quota-shaped, not volume-shaped (`src/Teleframe/Backfill/BackfillWorker.php`): `PAGE_SIZE = 100`, `requestBudget` halved (`intdiv($budget, 2)`) to reserve ≥50 % headroom for live traffic, `MAX_ATTEMPTS = 5`, flood cap 3600 s, cursor in `tf_backfill_cursors(id, account_id, peer_key varchar(255), offset_id bigint unsigned, attempts int unsigned, status varchar(16), reason varchar(255), last_offset_at_unix bigint, created_at, updated_at)`; pages arrive newest→oldest and `offset_id` is the oldest id of the last batch.

**There is no TTL, no partitioning and no archive path in the mirror.** The migration docblock says it plainly: *"`tf_messages` is the largest table a real host owns, **growing without bound**."* The mirror is deliberately timestamp-free apart from `created_at/updated_at` on host-owned tables.

### 10. Certain relations vs opaque payload

Grounded in real column names from `src/Schema/schema/mirror-shape.json`.

| **CERTAIN → bigint FK-leg + index** | **OPAQUE → bytes/jsonb/text, never relationally indexed** |
|---|---|
| `account_id` — every one of the 261 tables; FK → `telegram_accounts.user_id` ON DELETE CASCADE (260 cross-layer FKs) | `file_reference` — `tf_documents`: `bytes`, hex-encoded by `encodeBytes()`; high-entropy, changes on re-upload |
| `peer_id` (`bigint`) + `peer_type` (`tinyint`) — `tf_messages` + 35 siblings. Certain because https://core.telegram.org/api/bots/ids says peer `id` is "a unique 64-bit ID… should be used as primary key", and because the user/chat/channel **id sequences overlap** so the type leg is mandatory | `waveform` — `tf_documents_attributes`: `bytes` visual waveform, hex blob |
| `id` (`int`, msg_id) — `tf_messages`. Certain *only* in the `(peer, id)` pair: "Each message belongs to some chat and has a unique identifier within that chat". This is why every sibling PK carries all four legs | `quote_text` — `tf_messages_reply_to`: the quoted snippet — display text, not a relation |
| `from_id_type` / `from_id_id` — `tf_messages_from_id`; a `Peer`, i.e. a resolved user or channel | `text`, `url`, `data`, `query`, `fwd_text`, `copy_text`, `poll_option` — `tf_messages_reply_markup_rows_buttons`, `tf_messages_reply_to`: display/label payload lifted out of a nested constructor |
| `saved_peer_id` — `tf_messages_saved_peer_id`: a `Peer` | `entities.language`, `entities.url`, `entities.old_text` — `tf_messages_entities`: display/typed-label payload |
| `reply_to_peer_id_type` / `reply_to_peer_id_id` / `reply_to_msg_id` / `reply_to_top_id` — `tf_messages_reply_to`: documented cross-chat message references | **The `entities` vector itself is a list, not a relation.** `offset`/`length` are **UTF-16 code-unit** offsets (https://core.telegram.org/api/entities), so they are *not* byte or codepoint offsets into `tf_messages.message` and can never be used as a join key against it |
| `from_id_type`/`from_id_id`, `saved_from_peer_*`, `saved_from_msg_id` — `tf_messages_fwd_from`: documented forward origin | `reactions` (`min`, `can_see_list`, `reactions_as_tags`) — `tf_messages_reactions`: an aggregate object; the per-actor reaction list is not modelled |
| `channel_id`, `max_id`, `read_max_id` — `tf_messages_replies`: documented thread pointers, scalar `int`/`bigint` | `restriction_reason` vector — `tf_messages_restriction_reason`: a union list |
| `document_id` — `tf_messages_entities`, `tf_message_medias`; `message_media_id` — `tf_message_medias`. `document.id:long` / `photo.id:long` are documented global file identifiers | `constructor` — the union discriminator on 84 tables: a tag, not data |
| `access_hash` (`bigint`) — `tf_users`, `tf_documents`: *"the second most important field stored in the peer database, **required** to generate InputPeer"* (https://core.telegram.org/api/peers) | the whole `tf_message_medias` subtree: a nested `MessageMedia` union object graph |
| `dc_id` (`int`) — `tf_documents`: a file is downloadable **only** from its `dc_id` DC (https://core.telegram.org/api/datacenter) | all 253 `text` columns carrying hex: only the *length* is meaningful |
| `date`, `edit_date`, `views`, `forwards`, `ttl_period`, `post_author` — `tf_messages`: scalar per-message facts, cheap and indexable. **Note `views`/`forwards` mutate**, which is what makes them bad denormalisation candidates | |

---

## What the evidence does NOT settle — judgement still required

1. **Telegram's server architecture numbers.** Cluster count, shard count, and their denormalisation rationale are **unavailable first-party**; my fetch of the most-cited third-party source failed. Any claim about how *they* store it is currently hearsay.
2. **MongoDB.** Could not fetch a single MongoDB manual page (four 404s). The document-store side of the comparison rests on ClickHouse's own docs and Parquet's format spec only.
3. **ClickHouse-for-Telegram specifically.** Evidence is genuinely thin, and the two properties messages have are the two ClickHouse's docs warn against. Nobody in the evidence base has published a working reference for this exact workload.
4. **Whether 40 rows/message is real or theoretical for your data.** I measured the *permitted* footprint (40 tables). Whether a typical channel post actually touches 6 or 25 of them needs a query against live mirror data — not derivable from the schema alone.
5. **The 261-vs-264 table count.** Unresolved; needs one command against the migrated schema.
6. **How much the token-row multiplier hurts.** `tf_message_search` rows = Σ tokens per message, unbounded in messages. Whether that is affordable depends on retention, which this repo never states.
7. **CJK and emoji search is a product decision, not a storage decision.** The token table cannot do it (ASCII separators only); FTS5/ClickHouse can. Which engine, and whether the search path may diverge from the storage path, is a fork.
8. **Retention.** Nothing in the repo proposes a window. Every cost/architecture comparison above is conditional on one, and the S3 tier facts in A5 make retention a hard economic input (90-day / 180-day minimums, 40 KB/object metadata).
9. **Multi-driver portability is a real constraint the repo chose**, but the FTS5 objection in A8/§8 is narrower than the docblock implies — Telegram's own client uses FTS5 external-content tables. Whether portability still decides this is a judgement call.

No architecture verdict offered — that is the parent's call.
