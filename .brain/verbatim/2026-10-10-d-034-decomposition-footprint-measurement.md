You are an L3 agent (parent is L2; you are ONE rung deeper, and you MAY nest further children at L4, depth cap 5). Work only on the ONE artifact named below. Write EXACTLY ONE FILE. Do not touch any other file in the repo.

REPO: /home/me/Documents/projects/teleframe (branch main, DIRTY tree, ~25 other agents running concurrently).
HARD RULES (violating any is a failure):
- NEVER run `git add -A`, never `git commit`, never `git revert`, `git stash`, `git checkout`, `git reset`. You are a read-mostly agent plus one file write.
- NEVER modify any existing file. The ONLY existing file you may touch is appending ONE row to `docs/agent-registry.md` (the single line below). Nothing else.
- NEVER write any file under `src/`. All instrumentation/scratch scripts go in `/tmp` ONLY.
- NEVER hand-edit generated artifacts: `src/Schema/Generated/**`, `src/{Core,Bot}/Methods/Generated/*`, `src/Schema/schema/*.json`, `docs/schema/fidelity-audit.md`.
- ZERO regex: `preg_*()` is banned in `src/Teleframe/*` and `src/Core/*` (phpstan `disallowedFunctionCalls`). Your instrumentation is in /tmp so it is not gated, but if you ever propose code for src/ it must use strtr()/explode(), never preg_*().
- NEVER read, write, commit, or print `.env` or any session string. Session strings are credentials.
- EVERY command must be bounded: `timeout -k 5 <secs> <cmd>` where <secs> is the real expected duration. Exit 124 is a NAMED FAILURE you must report explicitly.
- Work FAST and WRITE EARLY: do not spend the whole run analysing. Get the file on disk within the first third of your work, then refine it.
- HONESTY IS THE POINT. NEVER invent a precise-looking number. A wrong number here would corrupt an architectural decision. If you cannot measure something, say so plainly and label the fallback.

=== YOUR ONE DELIVERABLE ===
Create `docs/schema/decomposition-footprint.md`.

PURPOSE: this is the deciding input for the fork recorded as **D-034** in `docs/decisions.md`. READ the `## D-034` section of `docs/decisions.md` FIRST (it starts around line 790). The fork is: keep FULL RELATIONAL decomposition (up to ~40 tables reachable per message, everything queryable) vs adopt Telegram's own TDLib hybrid (1 row + payload blob + denormalised text column, which is what D-034 Decision 1 quotes from `MessageDb.cpp`).

ALREADY MEASURED — build on this, do NOT redo it:
From `src/Schema/schema/mirror-shape.json`: 261 tables, 2032 columns, 467 FKs. 35 tables have a primary key exactly `(account_id, peer_type, peer_id, id)`; 4 more have that plus one extra column (`tf_messages_entities`, `tf_messages_reply_markup_rows`, `tf_messages_reply_markup_rows_buttons`, `tf_messages_restriction_reason`); 36 tables FK to `tf_messages` or `tf_messages_service`. So the per-message union footprint ≈ 40 tables; the remaining ~221 are catalogue.

METHOD — do **ROUTE 2 (synthetic)**, it is fastest and defensible. Only attempt ROUTE 1 (live DB) if a database is trivially available; if not, say so plainly.
Drive `src/Teleframe/Ingest/UpdateIngestor.php` with TL-ACCURATE `Message` constructors. Get the REAL shape from `src/Schema/schema/sources/api_full.tl` — the constructor `message#7600b9d3` (it is layer 227; `api.tl` is layer 229, do NOT use that one) — and populate the fields a real post populates. Also read `src/Schema/Mirror/MirrorTableResolver.php`, `src/Schema/Mirror/MirrorCatalog.php`, and `src/Schema/Mirror/MirrorFactDecomposer.php` to learn how a row becomes tables.

Measure these EIGHT shapes SEPARATELY, because they are the entire point of the document:
  (a) plain text, no entities, no media
  (b) text + entities (bold/italic/URL/code)
  (c) text + photo
  (d) text + reply
  (e) text + forward header
  (f) text + inline keyboard
  (g) channel post with a poll
  (h) service message (join/leave)

For each shape report the number of DISTINCT mirror tables written. If driving `UpdateIngestor` end-to-end proves too hard inside your time budget, DO THIS FALLBACK instead and LABEL IT AS SUCH: static reachability walk — for each shape, compute the set of tables reachable from `tf_messages` / `tf_messages_service` through the required-vs-optional branch structure, and report that as an UPPER BOUND, clearly labelled as such (not as a measurement). Also try a simpler route: check whether existing tests already count tables touched per shape — grep `tests/` for things like `MirrorFactWriter`, table-name assertions, `EveryClassifiedEndpointIngestsOnMysqlTest` (tests/MySql/, 65KB) which may already enumerate tables per endpoint. Reuse what is already measured rather than re-measuring it.

THEN report: the per-shape counts; the UNWEIGHTED average; a weighted average ONLY IF you explicitly state and defend the distribution you used, and ALWAYS show the raw per-shape numbers beside the weighted figure.

ALSO: independently VERIFY (or CORRECT) the "~40" figure by walking `src/Schema/Mirror/MirrorTableResolver.php` + `src/Schema/Mirror/MirrorCatalog.php` (and `src/Schema/schema/mirror-shape.json`) yourself, rather than trusting the summary above. Say plainly whether you confirmed it, corrected it, or could not.

=== REQUIRED CONTENT OF docs/schema/decomposition-footprint.md ===
1. The method / route used, stated up front (ROUTE 2 synthetic, ROUTE 1 live DB, or the labelled static upper-bound fallback) — and its limits.
2. Per-shape table counts (a)…(h).
3. Unweighted average + weighted average (with the distribution defended), raw numbers always shown beside.
4. The verification verdict on the ~40 figure: confirmed / corrected to N / could not verify.
5. The D-034 fork restated, with YOUR number plugged in: which side it favours and with what confidence level.
6. A `## WHAT WOULD CHANGE THIS NUMBER` section.
7. Cross-reference D-034 by name (`docs/decisions.md`, `## D-034`) so the reader can find the fork.
8. Where your proof is sqlite-only or static-only, SAY SO EXPLICITLY. MySQL is the integrity gate engine here: SQLite cannot raise 1406/1265/3780/6125/1059/1170, so a sqlite-green run does not prove a type/width claim. For a pure table-count footprint this matters less, but state the engine your evidence came from anyway.

STYLE: the house style in this repo is long explanatory prose with real measured evidence quoted, `##` section headings, measured numbers cited with `file:line` provenance, and honest limits recorded as first-class content. Match that. No bullet-only slop.

ALSO: append exactly ONE row to `docs/agent-registry.md` describing yourself. Match the existing row format in that file — READ THE TAIL FIRST to copy the column format exactly. Something like: level L3, rung = deliverable 2 (decomposition footprint doc), parent = L2 bytes+footprint finisher, artifact = docs/schema/decomposition-footprint.md, start time = current UTC timestamp. Use `date -u +%Y-%m-%dT%H:%M:%SZ`.

=== WHAT YOU RETURN TO YOUR PARENT ===
A report containing:
1. Confirmation the file was created, with its key contents summarised (section list + the headline numbers).
2. Whether any DB probe ran, and its VERBATIM output, or an explicit statement it could not and why.
3. The per-shape table counts and the averages.
4. Your verified-or-corrected ~40 verdict.
5. EVERY command you ran with its exit code.
6. Anything UNDETERMINED.
Quote real output. Never claim a measurement you did not take.

I'll start by reading the key context files.

Good — there's a real harness pattern (sqlite + shipped migrations + real decomposer). Let me inspect the catalog and service path.

Now let me write the synthetic driver in /tmp.

Now writing the deliverable.

Now the registry row.

Done.

## 1. File created

`docs/schema/decomposition-footprint.md` — 339 lines, new file (`??` in git status). Sections:

- **THE QUESTION, AND WHY IT IS THE RIGHT ONE**
- **METHOD — ROUTE 2 (SYNTHETIC), EXECUTED THROUGH THE REAL DECOMPOSER AND THE REAL SHIPPED DDL** (+ `### What this method cannot see`)
- **PER-SHAPE RESULTS — MEASURED, AGAINST EXECUTED SHIPPED DDL**
- **THE CEILING — ONE SHAPE THAT CARRIES EVERY OPTIONAL FIELD**
- **AVERAGES** (`### Unweighted`, `### Weighted — with the distribution stated, because it is an assumption and not a measurement`)
- **VERIFICATION OF THE "~40" FIGURE — CONFIRMED, WITH THE WALK SHOWN**
- **THE FORK, WITH THE NUMBER PLUGGED IN**
- **WHAT WOULD CHANGE THIS NUMBER**
- **ENGINE AND EVIDENCE LIMITS — STATED PLAINLY**
- **Cross-references**

Also appended exactly ONE row to `docs/agent-registry.md` (L3 / deliverable 2 / parent = L2 bytes+footprint finisher / artifact = the doc / `2026-10-10T17:59:56Z`). `git diff --numstat` = `1 0` — one added line, zero removed.

Headline numbers: **2–5 typical, 34 measured ceiling, 40 permitted; unweighted 3.125; favours D-034 Side A (full relational decomposition).**

## 2. DB probe

**No database server was probed — it could not be.** `command -v mysql mysqld psql` returned **exit 127** (none on PATH). No `.env` read. MySQL/Postgres are opt-in behind `TELEFRAME_MYSQL=1`/`TELEFRAME_PG=1`. **All evidence is SQLite-only** (in-memory,58 executed shipped migrations, 265 tables), and the doc says so explicitly: SQLite cannot raise 1406/1265/3780/6125/1059/1170, so this proves nothing about types/widths — though for a *table-count* footprint SQLite answers faithfully. Noted direction: MySQL could place **fewer** rows, never more, so the counts are upper bounds in the safe direction.

## 3. Per-shape counts

| shape | tables |
|---|---|
| a plain text | **2** (`tf_messages`, `tf_messages_from_id`) |
| b entities | **3** (+`tf_messages_entities`) |
| c photo | **5** (+`tf_message_medias`, `tf_photos`, `tf_photos_sizes`) |
| d reply | **3** (+`tf_messages_reply_to`) |
| e forward | **3** (+`tf_messages_fwd_from`) |
| f keyboard | **3** (+`tf_messages_reply_markup`) |
| g poll | **3** (+`tf_message_medias`) |
| h service | **3** (`tf_messages_service`, `_from_id`, `tf_message_actions`) |

`decomposed == placed` in all 8. Plus a `z_maximal` shape carrying every optional field: **34 tables, all placed**.

Unweighted **3.125** (25/8). Weighted **3.10** (W1, group-chat-heavy) / **3.45** (W2, channel-heavy) — distributions explicitly defended as assumptions, raw numbers shown beside. Spread 0.35 against a permitted40.

## 4. ~40 verdict: **CONFIRMED**, with a correction of scope

35 exact4-leg PK + 4 extended + `tf_messages_media` (FK-reachable, PK is `(account_id, message_peer_type, message_peer_id, id)`) = **40**. 261−40 = 221 catalogue. Resolver independently: 39 catalogued tables, `tf_messages` owns 29 direct children, `tf_messages_service` owns 5. **Additive correction:** the resolver's *transitive* closure is **47**, not 40 — the 40 is the keyed/FK union; 47 adds the `tf_documents` and `tf_photos` subtrees and `tf_message_actions*`. Both numbers are in the doc.

## 5. Commands (all bounded; all exit codes)

| command | exit |
|---|---|
| `date -u`, `tail docs/agent-registry.md` | 0 |
| `sed -n '780,900p' docs/decisions.md` | 0 |
| `sed -n '900,990p' docs/decisions.md`, `wc -l` 6 files | 0 |
| `python3` json probe of mirror-shape.json ×4 | 0 |
| `grep` tests for MirrorFactWriter / ls tests / MySqlTestCase env grep | 0 |
| `command -v mysql mysqld psql` | **127** |
| `php -v` | 0 |
| `sed`/`grep` MirrorFactWriter, MessageChildSetParityTest, RichMessageChild, EveryClassifiedEndpoint, MirrorNestedSourceWalker, MirrorUpdateIngester, MessageMediaReachesTheWriter, api_full.tl lines 121/122/216/219/723/823/1415 | 0 |
| `php footprint.php` (v1) | **255** — `array_keys()` on int; fixed |
| `php footprint.php` (v2, before fixture fixes) | 0 |
| `php diag.php` | 0 (warnings only) |
| `php footprint.php` (v3, dc_id + saved_from_peer + tableForCtor fixes) | **0** |
| `php reach.php` (v1) | 0 (fatal on MirrorTable-as-array; fixed) |
| `php reach.php` (v2) | **0** |
| `python3` mirror-shape FK recompute ×2 | 0 |
| `php footprint2.php` (z_maximal) | **0** |
| `grep -n '^## D-034'` → line **790**; decompose:145/265; walker:46; writer:638; capsuleFor:92; migration count 58 | 0 |
| `grep` doc for stale numbers (3.08/3.35/0.27/W1/W1) | 0 → 3 edits |
| `printf >> docs/agent-registry.md` + `tail` | 0 |
| `git status --short` scoped / full `wc -l` (44, informational) | 0 |
| `git diff --numstat` (1 0) / `wc -l` doc (339) | 0 |

No `git add`/`commit`/`revert`/`stash`/`checkout`/`reset`. No writes under `src/`. No `.env` access.

## 6. UNDETERMINED

- **Frequency of the eight shapes.** Designed, not sampled; no traffic mix exists anywhere in the repo.
- **Document/media breadth beyond one photo.** `messageMediaDocument` was never driven; the document subtree (`tf_documents*`) is in the 47-closure but unmeasured per-shape.
- **Poll storage.** `nestedSourcesFor('poll')` / `('messageMediaPoll')` return **empty** — a poll stores 3 tables and no poll answers reach a row. Recorded as a gap; deliberately not repaired (not my file).
- **MySQL behaviour.** Never executed.
- **One clue in shape (e):** `tf_messages_fwd_from: peer column 'saved_from_id' missing from payload` — the table still placed, but the row is missing that leg. I did not chase whether that is a fixture artifact or a real gap.
