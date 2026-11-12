READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe. You own NO files. Do NOT edit, commit, or push. Any scratch work goes in /tmp only. Do not touch the database. Do not print .env contents. No live Telegram, no live gates.

Child level L3 (depth 3). You owe ONE narrow thing: an honest, evidence-backed inventory of the DOCUMENTATION / ANALYSIS that currently exists in this repo about the Telegram mirror's RELATIONSHIPS (foreign keys, cardinality, peer polymorphism, table relations) and its data models — and a specific list of what is MISSING. You must NOT audit primary keys, must NOT audit schema/method catalog coverage, and must NOT hunt general code defects outside documentation. Do not re-plan. Do not spawn subagents.

THE OPERATOR'S ORDER (verbatim, this is what you are judging against):
> "it must have all the correct relations and models and migrations and analysis in the repo in advanced"
> and:
> "what the fuck is this i ordered this database to be a reverse engiering of telegram database as a miror ... and it must have all the correct relations and models and migrations and analysis in the repo in advanced i am wondering why you are saying it and this means something can be ridicualusly wrong and i need you to make sure if the database is not correct mirror or correct reverse enginred you must do it its critical its one of the core of this app"

WHAT TO DO:
1. Inventory, with real paths and line numbers, EVERY place in the repo that documents or analyses the mirror's relations. Look at minimum:
   - docs/superpowers/specs/ (list files, read the relevant ones)
   - docs/superpowers/plans/
   - docs/ top level (list it)
   - AGENTS.md, CLAUDE.md if present
   - .brain/ if present (it is described as a symlink surface over docs/)
   - any generated model metadata, schema docs, ERD, mermaid diagrams, or data-dictionary files (search for: "erdiagram", "mermaid", "foreign", "cardinality", "data dictionary", "schema.md", "relationships")
   - README.md
   Run e.g. `ls` on those dirs, and grep for terms like "foreign key", "cardinality", "peer_type", "relationship", "one-to-many", "1:N".
   Use timeouts: `timeout -k 5 20 <cmd>`.
2. Read the most relevant 2-4 documents IN FULL (not just skim titles) and quote from them.
3. JUDGE HONESTLY, answering this question directly and bluntly: if a competent senior engineer joined this repo today and had to audit the mirror's relation graph, would they get a COMPLETE and ACCURATE picture from the repo alone? Name the SPECIFIC gaps — not vague "could be better". For each gap, say what document is missing or what section is absent, and what it should contain.
4. Specifically check: is there ONE place that states, in the repo, the full relation graph (which table references which, with what cardinality and why)? Is there anything documenting the DELIBERATE non-FK decisions (the polymorphic peer pairs on tf_messages/tf_dialogs, the soft routing links in tf_updates_message)? Is the "peer correctness is enforced in app code instead" claim documented anywhere a reader would find it?

RULES: Zero-regex rule is irrelevant to you (docs only). Mark EVERY claim MEASURED (you read it / grepped it) or INFERRED.

RETURN (be specific, cite file:line, quote key lines):
A. The inventory table of existing relation-analysis documentation (path -> what it covers -> date/last-touched if determinable).
B. Your honest verdict on completeness, in 3-5 sentences.
C. The SPECIFIC named gaps, each with: what is missing, where it should live, and what it must contain. Ranked by how badly an auditor would be misled without it.
D. Any doc that CONTRADICTS the code (stale doc) — quote both sides.

I'll start by mapping the documentation surface, then read the relevant docs in full.

## A. Inventory — every doc in the repo that documents/analyzes mirror relations

All rows MEASURED (read or grepped). "Last touched" = git commit date on the file.

| Path | What it actually covers re: relations | Last touched |
|---|---|---|
| `docs/schema/model-relation-gap.md` (472 lines) | **The only true relation analysis.** §1 enumerates "40 foreign keys" as a child→parent table with on-delete + `file:line` (`:31-50`); §1a states the polymorphic-peer and media→document non-FK rationale (`:52-70`); §1b inbound-FK count per key entity (`:72-84`); §1d key tables with no FK (`:102-115`); §3 **THE JOIN-FAILURE TABLE**, 17 wire-implied relations with verdicts (`:223-253`); §4 dependency DAG + write ordering (`:257-322`); §5a/5b/5c model gaps (`:326-412`); §6 four defects (`:416-450`); §7 what it does not establish (`:454-472`) | `a8921418` **2026-10-02 07:03** |
| `docs/schema/model-build-order.md` (593 lines) | §3 **"THE RELATION GRAPH THAT MUST EVENTUALLY EXIST"** (`:337-363`) — but only the **eight** relations the operator named, not the graph. §4(a)-(e) blocking decisions incl. "how to express a polymorphic `(type,id)` pair" (`:372-392`) and the `AccountScope` cross-account leak (`:393-423`). §1 reproducible one-line model-gap command (`:32-43`) | `a8921418` 2026-10-02 |
| `docs/schema/mtproto-data-shape-map.md` | method → shape → **which entities are referenced**, at TL-constructor level. Not table-level; no FK, no cardinality | `ea613a63` 2026-10-01 |
| `docs/schema/ingest-stage-1-record.md` | Verification record for the map above (7 facts, REPRODUCES/DRIFTED verdicts, re-verify commands `:423-478`). Relation-adjacent: Fact 3 (36 `tf_messages…` creates / 35 companions), Fact 4 (`tf_dialogs` keys on the peer triple) | 2026-10-01 |
| `docs/schema/capability-method-matrix.md` | method → capability; references the map's §3 reference surface | 2026-10-01 |
| `docs/superpowers/specs/2026-09-11-telegram-mirror-schema-nf5-design.md` (1017 lines) | The **design** contract: §5 child-table anatomy with an FK template (`:107-121`), §6 `peer_type TINYINT + peer_id BIGINT` mapping (`:134`), §7 keying strategy + cascade policy (`:143-149`), §9 insert-order dependency (`:188`), §11 model layer (`:202-215`), §12 what is deliberately absent (`:216-224`), §14 per-table field catalog for ~36 tables (`:240-1017`) | `…` 2026-09-26 (file mtime) |
| `docs/superpowers/plans/2026-09-09-telegram-id-mirror-and-relations.md` (573 lines) | Task 2 = the **designed** relation contract: `belongsTo` generation (`:352-386`), peer resolver via `PeerResolution::resolvePeerModel` (`:388-438`), reverse `hasMany` on anchors (`:440-465`), `AccountScoped` (`:467-505`). All boxes `[x]` |2026-09-13 |
| `docs/identity.md:18-22` | The **only** user-facing doc that states a deliberate non-FK decision — for `tl_user_bindings`, not the mirror: "The morph carries no foreign key on purpose" | 2026-09-13 |
| `src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php:13-57` | In-code rationale block: 4 declared FKs, then `Deliberately NOT declared here:` — the peer polymorphism, media→document/photo, and "deliberate soft routing links … never FK'd" | `bae3ffff` 2026-10-02 09:47 |

**MEASURED negatives (these do not exist):** zero `erDiagram`, zero `graph TD/LR`, zero ` ```mermaid ` blocks anywhere in `docs/`, `README.md`, `AGENTS.md`, `HANDOFF.md`. No `CLAUDE.md`. No `docs/schema/README.md` or index. No file whose name suggests a data dictionary / ERD (searched `*relation* *erd* *diagram* *schema* *model* *data-dict* *mirror* *graph*` across the repo excluding vendor/tgweb). `.brain/` holds only verbatim symlinks + `ENTRYPOINT.md` — no relation surface.

---

## B. Verdict

**No — a senior engineer would not get a complete and accurate picture, and would be actively misled in two places.** The repo has exactly **one** real relation analysis (`docs/schema/model-relation-gap.md`) and it is genuinely excellent — file:line-cited, self-correcting, honest about its own limits — but it covers only **6 domains plus a FK-count-only footnote for the rest** (`:471`: "`tf_store`, `tf_misc`, `tf_bots`, stars/business … are enumerated for the FK count only. Their internal shape was not analysed"), i.e. roughly **80 of 265 `tf_*` tables**. There is **no single relation graph** for the whole mirror, and there are **zero diagrams** of any kind, so cardinality is conveyed only by prose. Worse, the two documents an engineer would reach for first — the **design spec** (`2026-09-11-…-nf5-design.md`) and the **README/AGENTS/docs index** — either **contradict** the code (§7's "FK constraints: on, enforced — the mirror must never allow orphan facts") or **never mention the analysis exists at all**. And the analysis is **one day stale in ways that flip a verdict**: it says the reply-markup buttons have no FK and a colliding PK; the code, changed 2h44m after the doc, gives them both.

---

## C. Named gaps, ranked by how badly an auditor is misled without each

**1. No authoritative relation graph for the mirror — and no ERD.**
*Missing:* one document enumerating, for **every** `tf_*` table: parent table, exact join columns, cardinality (1:1 / 1:N / N:M), whether an FK enforces it, and whether the link is a polymorphic `(type,id)` pair or a soft link.
*Where:* a new `docs/schema/mirror-relation-graph.md`, linked from `docs/index.md`.
*Must contain:* a mermaid `erDiagram` (currently zero diagrams exist) plus a machine-checkable table generated from the migrations; a completeness assertion of the form "N tables declared, N rows in this table" so it cannot rot silently. Today `model-relation-gap.md` §3 covers 17 relations across 6 domains and explicitly excludes the rest.

**2. The deliberate non-FK decisions live only in a migration docblock.**
*Missing:* the polymorphic `peer_type`/`peer_id` pairs on `tf_messages`/`tf_dialogs`, the `tf_messages_media → tf_documents/tf_photos` omission, and the "soft routing links" (`tf_updates_message.message_id`, `tf_stars_transactions_msg_id`) documented anywhere a reader looks.
*Measured:* the rationale exists **only** at `2026_09_14_299999_…php:43-57` and is quoted second-hand at `model-relation-gap.md:57-70` and `:214-219`. Grep for "peer correctness" / "soft routing" across `docs/` returns **only** `model-relation-gap.md` (`:62`, `:462`) — nothing in `README.md`, `AGENTS.md`, `llms.txt`, `docs/index.md`, `docs/ingest.md`.
*Where:* a "Schema decisions" section in `docs/schema/` + one link line each in `docs/index.md` and `docs/ingest.md`.
*Also:* `model-relation-gap.md:57` cites the rationale at `299999:25-38`; the block is actually at **`:43-57`** today (the file grew). Citation drift inside the one document an auditor would trust most.

**3. The "peer correctness is enforced in app code" claim is self-declared UNVERIFIED and is load-bearing for every missing FK.**
*Missing:* proof. The claim is the sole justification for *all* the cross-entity non-FKs.
*Measured quote,* `model-relation-gap.md:461-465`: "**`MirrorFactWriter fkClues` and `PeerShapeTool` — cited by `299999:29-30` as the app-code enforcement for peer correctness. Not read.** … This is the single most load-bearing unverified claim in the document and it should be checked before acting on §5c."
*Measured:* both symbols exist (`src/Schema/Mirror/MirrorFactWriter.php:88` defines the `fkClues` bucket; `src/Schema/Eloquent/PeerShapeTool.php` exists). I did **not** verify that either *enforces* anything — that is a code audit, out of my scope, and nobody has done it in the repo.
*Where:* the same doc; it must either cite the enforcing call path **and its test**, or be retracted.

**4. Zero discoverability — a newcomer will never find any of this.**
*Measured:* `docs/index.md` (read in full) has a12-row doc table and **no** `docs/schema/*` entry. `README.md` contains **0** occurrences of `tf_`, `mirror`, `relation`, or `foreign` outside the schema-pipeline row (`:63`). `llms.txt`'s "Docs" section lists 5 paths, none of them `docs/schema/`. `AGENTS.md` mentions `Mirror` once, as "(mirror models)" (`:109`). The only inbound links to `docs/schema/model-relation-gap.md` are from its **siblings in the same directory**.
*Must contain:* a `docs/index.md` row, an `llms.txt` Docs bullet, and an `AGENTS.md` line naming `docs/schema/model-relation-gap.md` as the relation authority.

**5. No data dictionary.**
*Missing:* table → columns → types → PK → parent. The nearest thing is `nf5-design.md` §14, which is a *design-time* catalog of **~36 tables** against **265 tables created today** (MEASURED: `grep -rhoE "Schema::create\('(tf_[a-z0-9_]+)'" src/Laravel/Migrations/ | sort -u | wc -l` → 265), and it is a spec, not a dictionary.
*Where:* `docs/schema/data-dictionary.md`, generated.

**6. The analysis is one day stale and two of its verdicts are now false.**
*Measured, same-day ordering:* `model-relation-gap.md` = `a8921418` **2026-10-02 07:03:55**; the migration fix = `bae3ffff` **2026-10-02 09:47:40**.
*Where:* a "measured at commit `<sha>`" header on every doc in `docs/schema/`, plus a re-measure command. `model-build-order.md:32-43` already ships a correct reproducible command — reuse it verbatim.

**7. Cross-account join safety is documented only as a buried defect.**
*Measured:* `model-relation-gap.md:426-438` — every relation joins on `id` **alone** while every PK is composite `(account_id, id)`, safe only because `AccountScope` filters — and that scope is a **no-op when no account context is active** (`src/Schema/Eloquent/AccountScope.php`, quoted at `:432-434`). No user-facing doc (`docs/ingest.md`, `docs/usage/integration.md`) mentions this landmine; `docs/ingest.md` contains **0** occurrences of `tf_`.
*Where:* `docs/ingest.md` or a new `docs/schema/querying.md`.

**8. The operator's own eight named relations are tracked in one place only, inside a build-order doc.**
*Measured:* `model-build-order.md:337-363` is the single status table for the eight. If an auditor reads only `model-relation-gap.md` they get the join-failure table but not the *target* graph or the blocking decisions. One doc should own the eight, not a build list.

**9. Two tables in the code are in no relation doc at all.**
*Measured:* `tf_chats_access_hash` (migration `2026_09_29_000400`, added in HEAD-adjacent commit `511b4621`) appears **only** in `docs/verbatim-goals.md`; grep across `docs/schema/*` → 0 hits. `tf_message_search` appears in `model-build-order.md` but not in `model-relation-gap.md`.

---

## D. Docs that contradict the code (with both sides quoted)

**D1 — The design spec promises enforced FKs; the schema has 41 FKs across 265 tables.**
> `docs/superpowers/specs/2026-09-11-telegram-mirror-schema-nf5-design.md:149` — "**`FOREIGN KEY` constraints: on, enforced — the mirror must never allow orphan facts.** Cascades: `ON DELETE CASCADE` on children … `RESTRICT` on peer references"
> `:147` — "A child row cannot exist without its parent row — **enforced by `FOREIGN KEY`**."

vs **MEASURED**: `grep -rn -- "->foreign(" src/Laravel/Migrations/` excluding comment lines → **41 real declarations**, across 10 files. And `model-relation-gap.md:112-115`: "`tf_messages` (22 columns) — 36 companions, only 2 FK-linked … The other **34** are unconstrained … the largest block of unconstrained tables in the schema". `:83-84`: "Three of the six key entities have no foreign key pointing at them anywhere in the repository". **This is the most misleading doc in the repo for a new auditor: the spec's §7 describes an integrity guarantee the schema does not provide.**

**D2 — The reply-markup buttons verdict is stale in the analysis doc.**
> `model-relation-gap.md:245` — "`tf_messages_reply_markup_rows_buttons` PK `(account_id, id, position)` (`:412`) with `parent_position` as a plain column (`:398`) — **outside the PK and with no FK**. Two buttons in the same row sharing a `position` … **collide** on the PK."
> `:420-424` (§6 defect 1) — "`parent_position` outside the PK … No FK connects buttons to their row."

vs **MEASURED code**, committed 2h44m *after* the doc:
`299999:88` — `$table->foreign(['account_id', 'id', 'parent_position'], 'tf_reply_markup_buttons_row_fk')`
`200010:432-434` — `$table->primary(['account_id','id','position','parent_position'], 'tf_reply_markup_buttons_pkey')`, with a comment at `:420-427` describing exactly the silent-overwrite failure the doc reports as unfixed.
Consequence: the doc's §3 tally (`:247-249`) and §1b inbound count for `tf_messages` (2, should be 3) are both wrong, and the FK total is **41, not "40 foreign keys"** (`:27`).

**D3 — The design spec's table catalog omits `tf_channels` entirely and mis-attributes it to `tf_chats`.**
> `nf5-design.md:56` — "| 2 | `Chat` (5 ctors: chat, channel, ...) | `tf_chats` |"
> `:51` — "## 4. The 36 mirror tables"

vs **MEASURED**: `grep -c "tf_channels" …-nf5-design.md` → **0**. The code has a dedicated `tf_channels` with 34 columns and 18 companions (`2026_09_14_200003_create_tf_channels_tables.php`), FK'd from `tf_channel_participants` (`299999:95`). The spec collapses Telegram's *chat* vs *channel* split — the single most consequential modelling distinction in the whole mirror, and the operator's order is explicitly about being "a correct reverse engineering of telegram database as a mirror". Also `:51`'s "36 mirror tables" vs 265 created.

**D4 — The build list is stale by 35 of 47 items.**
> `model-relation-gap.md:350` — "declared tables with NO model | **47**"; `model-build-order.md:26-33` — same 47, with the reproducible command.

vs **MEASURED today**, running the doc's own command correctly (`LC_ALL=C`, written to `/tmp/gap.sh`): `declared=265 bound=253` → **gap = 12**: `tf_accounts, tf_chats_access_hash, tf_message_actions, tf_message_actions_users, tf_message_entities, tf_message_medias, tf_message_medias_ttl_seconds, tf_store_backup_runs, tf_store_buckets, tf_store_media, tf_store_objects, tf_wallpapers`. (Note `tf_message_entities`/`tf_message_medias` appear because the code binds the *singular* `tf_messages_entities`/`tf_messages_media` — a naming divergence the doc itself flags at `model-relation-gap.md:60` but never reconciles against the migration names.) 36 models were added in the ~30 h since the doc was written.

---

**Not audited, per my brief:** primary keys, method/schema catalog coverage, code defects outside documentation. **Not verified:** whether `MirrorFactWriter::fkClues` / `PeerShapeTool` actually enforce peer correctness (gap C3) — I confirmed the symbols exist, not their behaviour. **No files created, edited, or committed**; scratch confined to `/tmp/tf_gap.txt`, `/tmp/gap.sh`, `/tmp/decl.txt`, `/tmp/bound.txt`. No database touched, no `.env` read, no live gate run.
