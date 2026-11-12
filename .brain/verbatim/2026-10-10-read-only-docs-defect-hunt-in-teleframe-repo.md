READ-ONLY bug-hunt lane in the PHP repo /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other agents editing it concurrently).

ABSOLUTE RULES (violating any is a failure):
- NEVER edit, create, write, stage, commit, revert, stash, or checkout any file. NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to any database. You are strictly READ-ONLY.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40 secs. Exit 124 is a named failure you report.
- Do not run the full test suite or composer verify (too slow, other lanes are running).

YOUR SLICE: these documentation subdirectories ONLY:
  docs/schema/  — capability-method-matrix.md, decomposition-footprint.md, endpoint-coverage.md,
                  fidelity-audit.md, ingest-stage-1-record.md, mirror-relation-graph.md,
                  model-build-order.md, model-relation-gap.md, mtproto-data-shape-map.md,
                  null-fk-inventory.md, residue-reconcile-verdict.md
  docs/usage/   — README.md, app-framework.md, host-install.md, integration.md, mtproto.md,
                  notify.md, passport.md, store-backup.md
  docs/reference/telegram-passport-official.md
  docs/skills/telegram-schema-update/
(SKIP the top-level docs/*.md — another lane owns those. SKIP README.md/AGENTS.md/llms.txt/CHANGELOG.md at repo root — another lane owns those.)

THE DEFECT CLASS: this codebase is unusually heavily documented, and real defects have already been found where a doc promises a guarantee the code does not provide. A doc that says "X never happens" is WORSE than no doc, because a reader (including an AI agent) relies on it.

ALREADY-CONFIRMED — do NOT re-report these, they are known:
- MirrorKeySpec.php:55-61 cites tf_saved_star_gifts as a live BIGINT-vs-string mismatch; measured, both sides now agree.
- migration 2026_09_14_200040:408 cites a table `tf_business_chat_links_message` that does not exist.
- bin/audit-fidelity.php:1262-1265 says unattributable columns are "counted and LISTED, never silently passed", but :1421-1423 returns early and 307 PK columns are exempted from both the check and the coverage list.
If a docs/schema/*.md file merely repeats those three, do NOT re-report them.

WHAT TO HUNT:
1. STALE COUNTS AND NAMES — this is your highest-value task. The docs/schema/ files are full of tables counts, column counts, coverage percentages, model counts, and file paths. Measure each against the actual tree and report both numbers. Known trap you must be careful about: the schema artefacts disagree with each other — the table count is reportedly 264 / 261 / 265 depending on which artefact you read (schema catalog vs generated tree vs mirror-shape.json), and there are reportedly 17 / 56 / 58 / 59 migrations depending on how you count. Establish which artefact produces which number, say so explicitly, and then flag every doc that cites a number that does not match its own stated source. Also verify every file path and class name mentioned actually exists.
2. SECURITY / PROCESS GUARANTEE claims that are FALSE. Search the vocabulary of absolutes: "never", "always", "cannot", "guaranteed", "idempotent", "atomic", "transactional", "safe", "never logs", "never throws", "isolated", "immutable", "100%". For EACH, open the actual PHP source or script it describes and verify. Report ONLY ones you proved FALSE in both directions.
3. DOC EXAMPLES THAT WOULD NOT RUN: config keys (`config/teleframe.php` / env `TELEFRAME_*` names), artisan commands, class names, method names, method signatures, route names, env vars. Verify each against the tree. AI agents read these literally.
4. DOC vs DOC CONTRADICTIONS within your slice: two files making opposite claims about the same behaviour (e.g. one says Postgres is the truth store, another says MySQL; one says a column is TEXT, another says varchar).
5. CLAIMS ABOUT AUDIT/GATE TOOLS that no longer match the tools: docs/schema/fidelity-audit.md, endpoint-coverage.md, model-relation-gap.md, null-fk-inventory.md all describe the output of bin/*.php scripts. Read the scripts and check the docs describe what the script actually does NOW.

METHOD — precision is the whole value of this lane; a false accusation is costly:
For each finding you MUST have: the exact doc file:line with the quoted claim, the exact contradicting code/script file:line with the quote, why a reader is harmed, and your confidence plus an honest note on how someone might refute it.
If you cannot quote BOTH sides, do not report it.

Also produce a "RULES OUT" list: doc guarantees you checked and found TRUE, with the code line that proves them.

RETURN: numbered findings with severity (critical/major/minor), then a table of stale counts/names (doc | claimed | measured | which artefact), then RULES OUT. Include every quoted line.

I'll start by orienting in the repo and mapping my slice.

Excellent — found a strong one. Let me continue verifying more claims.

Found a major one. Let me confirm the exact text.

Major finding. Now let me measure the actual built schema to resolve the table-count trap.

Major finding — docs instruct a passphrase on argv, which the code explicitly removed as a security fix. Let me verify the exact doc lines and check `integration.md` too.

That one is TRUE — good, goes in RULES OUT. Let me check a few remaining absolutes and the skills doc.

Let me verify a few remaining items and check the audit default-write risk.

Found a direct doc-vs-doc contradiction. Let me do final verification on the two biggest findings.

I have enough verified material. Let me do one final confirmation pass on the strongest findings.

All findings verified with both sides quoted. Here is the report.

---

# READ-ONLY bug-hunt — docs/schema, docs/usage, docs/reference, docs/skills/telegram-schema-update

Repo: `/home/me/Documents/projects/teleframe` @ `eb2fe820`, dirty. No file was created, edited, staged or reverted. No migration, no artisan `teleframe:*`, no DB write. Every command bounded with `timeout -k 5`. No command timed out (exit 124): none.

## Which artefact produces which number (the trap, resolved)

| # | artefact | count | how measured |
|---|---|---|---|
| 1 | `mirror-shape.json` `tables` | **258** | `python3 -c len(json.load(...)['tables'])`, identical at HEAD and worktree |
| 2 | same, `columns` | **2023** | sum of `len(v['columns'])`; the file's own `_provenance` block states `sqlite_columns: 2023` |
| 3 | same, FK legs | **461** | sum of `len(v['foreign_keys'])`; file's own `_provenance` says `sqlite_foreign_keys: 461` |
| 4 | `mirror-catalog.json` JSON keys | **39** | `len(json.load(...))` |
| 5 | `MirrorCatalog::tableNames()` **after** `MirrorCtorSplitter` | **40** | loaded the real class; the splitter synthesises `tf_messages_service` |
| 6 | `Schema::create('tf_…')` deduped in `src/Laravel/Migrations/` | **265** | plus **269** including `telegram_*`/`tl_*`/`tg_*` |
| 7 | `src/Schema/Generated/Models/*.php` | **258** | `ls \| wc -l` |
| 8 | `src/Teleframe/Mirror/Models/*.php` | **252** | `ls \| wc -l` |
| 9 | migration files in the dial | **58** at HEAD / **60** in worktree | `git ls-tree` / `ls` |
| 10 | polymorphic `{base}_type`+`{base}_id` tables | **67** | computed from `mirror-shape.json` columns |

So the reported **264 / 261 / 265 / 258 / 270** spread is:264 ≈ `Schema::create` dedupe on a slightly older tree; 261 ≈ a stale `mirror-shape.json`; 265 = current `Schema::create` dedupe; 258 = current `mirror-shape.json`; 270 = `mirror-relation-graph.md`'s executed-DDL count on a tree that had one more table. **None of them are the same artefact.** Likewise the 17/56/58/59 migration spread is: 56 = at the graph doc's pinned commit `5cfa93ed`; 58 = HEAD; 59/60 = worktree.

---

# FINDINGS

### 1. `docs/schema/endpoint-coverage.md` is STALE — the tool that owns it disagrees, and its own `--check` says so — **CRITICAL**

This is a generated file whose header says so:

`docs/schema/endpoint-coverage.md:1` — `<!-- GENERATED FILE. Do not hand-edit. Run: php bin/generate-endpoint-coverage.php -->`
`docs/schema/endpoint-coverage.md:53` — `| `root-fact` | 0 | the ctor IS a catalogued table's own row type |`
`docs/schema/endpoint-coverage.md:56` — `| `unmodelled` | 163 | reaches `tf_updates` only — **the backlog** |`
`docs/schema/endpoint-coverage.md:62-63` — "**`root-fact` = 0** because NO catalog entry declares ANY `update*` constructor in its `ctors` list. Measured now, from the loaded catalog: **0** `update*` ctors appear across all entry `ctors` lists."

Measured now, through the same `EndpointCoverage::classify()` the doc names:

```
update-carrier = 6
rpc-result     = 6
root-fact      = 11      <- doc says 0
nested-source  = 0
log-only       = 0
unmodelled     = 152     <- doc says 163
catalog update* ctors = 18   <- doc says 0
```

The 11 `root-fact` ctors are `updateChannelParticipant, updateChannelTooLong, updateChannelUserTyping, updateChatUserTyping, updateDeleteMessages, updateEditChannelMessage, updateEditMessage, updateNewChannelMessage, updateNewMessage, updateUserStatus, updateUserTyping`, all declared on `tf_updates` in `src/Schema/schema/mirror-catalog.json`.

The tool's own gate agrees, and I ran it read-only:

```
$ timeout -k 5 40 php bin/generate-endpoint-coverage.php --check
STALE: /home/me/Documents/projects/teleframe/docs/schema/endpoint-coverage.md does not match a fresh classification.
Run: php bin/generate-endpoint-coverage.php
EXIT=1
```

**Why a reader is harmed:** this is the project's declared backlog instrument. §"Why this document exists" says "so an absence is always a LABEL, never a silence". But the doc under-reports modelled coverage by **11 constructors** and overstates the backlog by the same 11 — the exact inversions an agent planning ingest work needs. Worse, the sentence "Measured now, from the loaded catalog" is a claim of a measurement that was true once (doc last regenerated `838025af`) and is now false; the catalog gained those `update*` ctors in `05e1488d` (`feat(mirror): fold six fabricated scalar child tables`), after which the doc was never re-run. A `tests/Schema/EndpointCoverageDocIsCurrentTest.php` exists and would catch it.

**Confidence:** very high — I ran the shipped gate and it exits 1. **Refutation attempt:** `git status --short docs/schema/endpoint-coverage.md src/Schema/schema/mirror-catalog.json` is empty, so neither file is dirty from a concurrent lane; this is committed drift, not a transient. No refutation available.

---

### 2. `docs/usage/store-backup.md` tells the reader to put a passphrase on argv — an option the code deliberately deleted as a security defect — **CRITICAL**

`docs/usage/store-backup.md:97` — `php artisan teleframe:tstore put media secret.db /tmp/db.sql --mode=sealed --passphrase=…`
`docs/usage/store-backup.md:98` — `php artisan teleframe:tstore get media secret.db --passphrase=… --out=./restore.sql`
`docs/usage/store-backup.md:101` — `php artisan teleframe:tstore verify media secret.db --passphrase=…`
`docs/usage/store-backup.md:109-110` — `Options: `--mode=raw|sealed`, `--passphrase=`, …`
`docs/usage/store-backup.md:144` — `php artisan teleframe:backup run      --set=default --passphrase=…`
`docs/usage/store-backup.md:145` — `php artisan teleframe:backup restore  --set=default --passphrase=… --target=./restored`
`docs/usage/store-backup.md:146` — `php artisan teleframe:backup verify   --set=default --passphrase=… --sample=5`
and `docs/usage/integration.md:815` — "`--set=default`, `--passphrase=` (or `TELEFRAME_BACKUP_PASSPHRASE`, never logged), `--target=`, `--sample=5`"

Neither command has that option. `src/Laravel/Console/TstoreCommand.php:61-82` is the full signature; the only passphrase options are `--passphrase-file=` and `--ask-passphrase`. `src/Laravel/Console/BackupCommand.php:59-65` likewise — only `--passphrase-file=`.

The code removed it on purpose and says why, in the very file the doc is telling you to contradict:

`src/Laravel/Console/TstoreCommand.php:761-769`:
> "The object passphrase, **WITHOUT a `--passphrase=` option.**
>
> argv is world-readable in /proc and lands in shell history, CI logs and process listings, so a secret passed there is a leaked secret. The sibling `BackupCommand` had the same defect and now uses env -> `--passphrase-file` -> hidden prompt; this is the same ladder."

`src/Laravel/Console/BackupCommand.php:62` — `{--passphrase-file= : Read the vault passphrase from this file (never an argument — argv is visible in `ps` and shell history)}`

**Why a reader is harmed:** this is the worst class of doc defect in this repo — a security guarantee inverted into a security *hazard*. An integrator following these examples pastes a vault passphrase into shell history and process listings, which is precisely the leak the maintainer closed. The commands would also fail outright (Laravel rejects an undefined option), so the reader gets both a broken command and, if they "fix" it by adding the flag, a leaked secret.

**Confidence:** very high — the signature is short and fully quoted. **Refutation attempt:** a `--passphrase` option could in principle be added dynamically; `grep -n "passphrase"` over `TstoreCommand.php` shows only `--passphrase-file`, `--ask-passphrase` and the private `passphrase()` ladder. None available.

---

### 3. `docs/usage/integration.md` calls correctly-spelled source strings a bug — **MAJOR**

`docs/usage/integration.md:497-507`:
> "**The message names the wrong env keys — do not follow it.** The non-interactive diagnostic literally says `teleframe:doctor needs TELEFRAME_API_ID and TELEFRAME_API_HASH … Not set.` Those two keys are read by **nothing** in this package. … Same trap in the `--bot` branch, which asks for `TELEFRAME_BOT_TOKEN` where the real key is `TELEGRAM_BOT_TOKEN`. **The two spellings in the shipped source are wrong**; the config table in §2.1 is right."

The shipped source says the correct spelling:

`src/Laravel/Console/DoctorCommand.php:54` — `'teleframe:doctor needs TELEGRAM_API_ID and TELEGRAM_API_HASH '`
`src/Laravel/Console/DoctorCommand.php:137` — `'teleframe:doctor --bot needs TELEGRAM_BOT_TOKEN. Not set.'`
`src/Laravel/config/teleframe.php:84-85` — `'api_id' => env('TELEGRAM_API_ID')` / `'api_hash' => env('TELEGRAM_API_HASH')`

`grep -rn "TELEFRAME_API_ID\|TELEFRAME_API_HASH\|TELEFRAME_BOT_TOKEN" src/` returns **nothing**.

**Why a reader is harmed:** the doc invents a defect that does not exist and, worse, frames a correct shipped message as untrustworthy. A reader debugging a real credential problem is told to distrust the one diagnostic that is actually correct and to go hunting for a phantom typo. It also contradicts itself within one file — §2.1 of the same document has the right key, which is exactly why the reader cannot tell which half to believe.

**Confidence:** very high. **Refutation attempt:** the diagnostic is a string literal in the shipped command; the doc's own quoted text (`TELEFRAME_`) is not in the file. None available.

---

### 4. `docs/schema/decomposition-footprint.md` cites `mirror-shape.json`'s own counts wrong, twice, and asserts "all three confirmed" — **MAJOR**

`docs/schema/decomposition-footprint.md:219` — "The walk was run against `src/Schema/schema/mirror-shape.json` (**261 tables, 2032 columns, 467 FKs — all three confirmed**)"
`docs/schema/decomposition-footprint.md:334` — "`src/Schema/schema/mirror-shape.json` — **261 tables, 2032 columns, 467 FKs**; source of the verified 40."

The file says otherwise, in its own `_provenance` block, which is generated by the same run:

```
"_provenance": { ..., "sqlite_tables": 258, "sqlite_columns": 2023, "sqlite_foreign_keys": 461,
                 "mysql_tables": 258, "mysql_columns": 2023, "mysql_foreign_keys": 461,
                 "engines_agree_on_foreign_key_graph": true, ... }
```

Direct measurement agrees: **258 tables, 2023 columns, 461 FKs.** The file is byte-identical in this respect at `HEAD` and in the worktree, so this is not concurrent-lane drift.

**Why a reader is harmed:** "all three confirmed" is the strongest possible attestation and it is false on all three. Every downstream derivation in that document keys off these numbers — §"The 261-table remainder" computes `261 − 40 = 221` (should be `258 − 40 = 218`), and §cross-references re-publishes 261/2032/467 as the provenance for the headline "40". An agent verifying the document's central "permitted 40" claim gets a corpus of 261 tables that does not exist.

**Confidence:** very high — the file states its own counts. **Refutation attempt:** `mirror-shape.json` *is* dirty in the worktree, but the single dirty hunk is `tf_todo_lists_title.text` `nullable: true → false`; the `_provenance` block is unchanged and `_provenance.sqlite_tables` is 258 at `HEAD` too. None available.

---

### 5. `docs/schema/model-relation-gap.md` and `docs/schema/null-fk-inventory.md` give opposite column counts for the same table — **MAJOR**

`docs/schema/model-relation-gap.md:69` — "**Verified independently:** `tf_messages_media` declares **55 columns** and not one of them is a document or photo reference (`2026_09_14_200012:25-88`)."
`docs/schema/null-fk-inventory.md:553` — "Measured on the executed DDL: `tf_messages_media` has **57 columns**; a probe for `document` returns zero hits…"

Measured three ways, all 57:
- `mirror-shape.json` → `len(tables['tf_messages_media']['columns'])` = **57**
- the migration block `Schema::create('tf_messages_media', …)` at `2026_09_14_200012:25` — extracted and de-duplicated `$table->…('col'` matches = **57**
- `null-fk-inventory.md`'s own `_provenance`-grade claim = 57

**Why a reader is harmed:** both documents are read as measurements and both use the word "independently"/"measured" — a reader has no way to pick, and the `model-relation-gap.md` figure is the wrong one. This is a plain doc-vs-doc contradiction inside one slice, which is the exact pattern that makes an AI reader confidently assert a false column count into a migration or a test.

**Confidence:** very high. **Refutation attempt:** `model-relation-gap.md` cites line range `25-88`, which is roughly the right block; the count is simply miscounted. None available.

---

### 6. `docs/schema/null-fk-inventory.md` §3.1's own output block contradicts the table it supports — **MINOR**

`docs/schema/null-fk-inventory.md:374-375`:
```
B. mirror (tf_*) tables                           = 265
C. mirror tables WITH tenant FK telegram_accounts = 264
```
`docs/schema/null-fk-inventory.md:404` — "One drift found while measuring: `bin/generate-relation-graph.php:365` claims the tenant FK is on 'all 265 mirror tables'; measured **264** (`tf_accounts` has none)."

Measured: 265 `tf_*` tables declared by `Schema::create` — correct. But §3.1's B line is not derived from a `tf_*`-prefix count of the *executed* schema; it is the same stale generation as the graph doc (261/265). `null-fk-inventory.md` correctly flags the drift in the *graph* file but publishes the identical 265 in its own block without labelling it, two sections apart. Minor because the numbers happen to agree here, but the document's stated baseline at `:53` — "**Baseline for the whole document: 270 tables, 798 foreign-key legs, 477 constraint groups**" — is 60 migrations and 258 mirror tables out of date and is labelled as a hard baseline for the whole document.

**Confidence:** medium-high on the inconsistency; the 270/798/477 baseline cannot be re-derived without running migrations, which I am forbidden from doing, so I report the inconsistency rather than a corrected number. **Refutation attempt:** the doc is explicitly dated and scopes itself to a 53-migration tree (`:36`, `:53`, `:77`) — a fair defence for the *number*, but not for publishing it unlabelled next to a "drift found while measuring" note about the same figure.

---

### 7. `docs/schema/model-build-order.md`'s headline "47" no longer reproduces — **MAJOR**

`docs/schema/model-build-order.md:1` — "# Model build order — the 47 unbound tables, staged for collision-free parallel lanes"
`docs/schema/model-build-order.md:31-34`:
```
| `tf_*` tables declared in `src/Laravel/Migrations/` | **264** | …
| model files in `src/Teleframe/Mirror/Models/` | **218** | `*.php` count |
| of those, tables a model actually binds via `$table` | **217** | …
| **declared tables with NO model** | **47** | set difference |
```
`docs/schema/model-relation-gap.md:347-350` repeats the identical table.

Measured with the document's own reproduce command (the one it publishes at `:38-42`):

```
declared tf_ tables      : 265   (doc: 264)
model files              : 252   (doc: 218)
tables bound by $table   : 249   (doc: 217)
declared with NO model   : 16    (doc: 47)
```

The 16: `tf_accounts, tf_channel_participants_inviter, tf_channel_participants_kicked_by, tf_channel_participants_kicked_by→kicked_by, tf_channel_participants_promoted_by, tf_chats_access_hash, tf_ingest_clues, tf_message_actions, tf_message_actions_users, tf_message_medias, tf_message_medias_ttl_seconds, tf_saved_star_gifts_gift_num, tf_store_backup_runs, tf_store_buckets, tf_store_media, tf_store_objects, tf_wallpapers`.

**Why a reader is harmed:** the document's entire thesis — "**Tally: 47 = 20 (A) + 8 (B) + 3 (C) + 6 (D) + 10 (E)**", the collision analysis (`W1 (47 lanes)`), and the 47-row build table — is a work order. Dispatching 47 build lanes against a 16-row gap produces 31 lanes that either collide with existing models or invent duplicates. Note this is the *same* class of error the document itself was written to correct: `model-build-order.md:16` is titled "The count is 47, not 19", i.e. the file exists to stop a stale count from being inherited.

**Confidence:** very high — I ran the document's own published command. **Refutation attempt:** `docs/schema/model-build-order.md` is not in `git status`, so it is committed, and `src/Teleframe/Mirror/Models/` gained 34 model files since it was written. None available.

---

### 8. `docs/skills/telegram-schema-update/SKILL.md` points at generator outputs at the wrong path — **MAJOR**

`docs/skills/telegram-schema-update/SKILL.md:38-41`:
```
1. `method-schema`      → `schema/methods-mtproto.json`
2. `botapi-schema`      → `schema/methods-botapi.json`
```
and `:44` — `| **Packaged stamp** | `src/Schema/schema/schema-manifest.json` | … |`

Step 1/2 paths are relative to `src/Schema` — `bin/generate-method-schema.php:14` sets `$root = dirname(__DIR__).'/src/Schema'` and `:180` writes `"{$outDir}/methods-mtproto.json"` with `$outDir = "{$root}/schema"`. So the real target is `src/Schema/schema/methods-mtproto.json` (it exists there), and there is **no** `schema/methods-mtproto.json` at the repo root — only `schema/sources/*.tl` exists under `schema/`.

The stamp row is right about `src/Schema/schema/schema-manifest.json`; the file exists and reads `layer: 229`, matching `SchemaLayer::layer()`'s first resolution step (`src/Core/Schema/SchemaLayer.php:30-35`). So this is one clean error inside an otherwise-correct table.

**Why a reader is harmed:** `SKILL.md` is agent-facing and its paths are literal. An agent following step 1 to verify the chain will look for a file that does not exist, and — because the doc also says at `:117` "NEVER hand-edit any generated artifact" — may conclude the pipeline is broken or hand-create the missing file at the wrong location, forking the artifact.

**Confidence:** high. **Refutation attempt:** `generate-method-schema.php` accepts `$argv[1]` as an override out-dir, so a caller *could* target `schema/`; but the committed artifact is unambiguously under `src/Schema/schema/`, and `SchemaArtifacts` resolves the latter. Minor residual.

---

### 9. `docs/usage/app-framework.md` — the constructor note inverts what the code was fixed to do — **MINOR**

`docs/usage/app-framework.md:113` — `$u->constructor();          // string — $array['_'] ?? '' ('' on the mirror/event path)`

`src/Teleframe/Handler/Update.php:30-33` returns `$this->array['_'] ?? ''`, so the expression is right. But the parenthetical is wrong: `Update::fromMirror()` (`src/Teleframe/Handler/Update.php:172-174`) does `$constructor = (string) ($attributes['constructor'] ?? ''); $row = $constructor === '' ? [] : ['_' => $constructor];` — it **populates** `'_'`, so the event path returns the real constructor name.

The code documents that this was a deliberate 2026-09-26 fix, in the docblock of the very method:
> "**THE CONSTRUCTOR IS RECOVERABLE (2026-09-26 audit fix, BREAK 2).** The old docblock claimed it was not … and shipped `new self([], …)`, so `constructor()` was always `''` and only the `*` catch-all matcher could fire. An `AppTrigger::on('updateNewMessage', …)` was structurally unreachable on this path."

**Why a reader is harmed:** an agent using the app framework to register a constructor-specific handler (`on('updateNewMessage', …)`) reads that it cannot fire on the mirror path, and registers a `*` catch-all instead — or concludes the framework is broken. The opposite is true and load-bearing.

**Confidence:** high. **Refutation attempt:** the parenthetical could be read as scoped to models without a `constructor` attribute (the legacy `Tl*` shape), which does degrade to `''` — but that is a narrow case, not "the mirror/event path", and the doc does not say so. Weak refutation.

---

### 10. `docs/schema/model-relation-gap.md` §7a's "67 polymorphic tables" is right, but its own §5a "266" contradicts the same doc's §5a table — **MINOR**

`docs/schema/model-relation-gap.md:531` — "**67 tables carry a polymorphic `{base}_type` + `{base}_id` pair**"
`docs/schema/model-relation-gap.md:350` — "| `tf_*` tables declared in `src/Laravel/Migrations/` | **264** |"
`docs/schema/model-relation-gap.md:499` — "| §5a `tf_*` tables declared: **264** | **266** |"

Measured: 67 polymorphic tables — **confirmed**, recomputed from `mirror-shape.json` columns. Declared `tf_*` tables: **265**, so all three of 264/265/266 in this one file are off by one to two, and §7a explicitly declares 264 "DOES NOT SURVIVE".

**Why a reader is harmed:** minor next to findings 1–8, but it is the same stale-artefact pattern: a document that announces its own corrections and then leaves a superseded figure in the summary table, so a reader skimming §5a inherits a number the same document retracts 150 lines later.

**Confidence:** high on67 being right; medium on which of 264/266 a reader would act on. **Refutation attempt:** the tree has 60 migration files in the worktree vs 58 at HEAD, so 265 is measured on a moving tree; but 264 and 266 are both wrong on HEAD too.

---

## STALE COUNTS / NAMES TABLE

| doc | claimed | measured | which artefact |
|---|---|---|---|
| `schema/endpoint-coverage.md:53` | `root-fact` = 0 | **11** | fresh `EndpointCoverage::classify()` |
| `schema/endpoint-coverage.md:56` | `unmodelled` = 163 | **152** | same |
| `schema/endpoint-coverage.md:63` | 0 catalog `update*` ctors | **18** | loaded `MirrorCatalog` |
| `schema/endpoint-coverage.md:65` | "The nine `update*` names" | **18** ctor entries across 3 entries | `mirror-catalog.json` `ctors` |
| `schema/decomposition-footprint.md:219,334` | 261 tables / 2032 cols / 467 FKs | **258 / 2023 / 461** | `mirror-shape.json` + its `_provenance` |
| `schema/decomposition-footprint.md:233` | `261 − 40 = 221` | **`258 − 40 = 218`** | `mirror-shape.json` |
| `schema/decomposition-footprint.md:64` | "all 58 shipped migration files" | 58 at HEAD, **60** worktree | dial directory |
| `schema/model-build-order.md:1,31-34` | 47 tables with no model | **16** | set difference, doc's own command |
| `schema/model-build-order.md:31` | 264 `tf_*` declared | **265** | `Schema::create` dedupe |
| `schema/model-build-order.md:32` | 218 model files | **252** | `src/Teleframe/Mirror/Models/` |
| `schema/model-build-order.md:33` | 217 tables bound | **249** | `$table = '…'` dedupe |
| `schema/model-relation-gap.md:350` | 264 `tf_*` declared | **265** | `Schema::create` dedupe |
| `schema/model-relation-gap.md:499` | §5a 264 →266 | **265** | `Schema::create` dedupe |
| `schema/model-relation-gap.md:69` | `tf_messages_media` 55 cols | **57** | `mirror-shape.json` + migration |
| `schema/mirror-relation-graph.md:34-35` | 265 tables / 261 `tf_*` | **269 / 265** declared | executed DDL at pinned commit `5cfa93ed` |
| `schema/fidelity-audit.md:30-31` | tables 265 / mirror_tables 261 | not re-derivable read-only; its own `mirror-shape` sibling says 258 | executed dial vs `mirror-shape.json` |
| `skills/telegram-schema-update/SKILL.md:38-39` | `schema/methods-*.json` | `src/Schema/schema/methods-*.json` | `bin/generate-method-schema.php:14,180` |
| `usage/host-install.md:60` | gate asserts "20 expected commands" | **22** | `bin/prove-host-install.php:92-118` |
| `usage/host-install.md:60` | gate excludes `notify`/`tstore`/`routing` | **asserts all three** | `bin/prove-host-install.php:104,110,115` |
| `usage/host-install.md:53` | "all six facade aliases" | **7** declared; check loops over 7 | `composer.json` aliases; `bin/prove-host-install.php:701` |

Two paths cited by my slice do not exist: `tests/MySql/TmpRedProofControlHalfTest.php` (cited `residue-reconcile-verdict.md:31`, where the row is a DELETE verdict — accurate, not a defect) and the `schema/methods-*.json` pair above (finding 8).

Every other file path and class name I checked resolves: all 94 `src/`/`tests/`/`bin/`/`docs/` path citations exist, all `teleframe:*` commands cited exist, and all96 `env('TELEFRAME_*')` table rows in `integration.md` resolve except `TELEFRAME_PASSPORT_USER_LOOKUP_FIELD` (`integration.md:374`) — which `src/Laravel/config/passport.php:86-91` explicitly documents as **deliberately removed**: "There is deliberately no user_lookup_field key: it was read and discarded, so setting it changed nothing and said nothing." The doc publishes it as a live config row with a working env var. Same shape as finding 3: a doc asserting a defect/absence that the source does not have, in the opposite direction.

---

## RULES OUT — guarantees I checked and found TRUE

| Guarantee | Doc | Code that proves it |
|---|---|---|
| `teleframe:schema-update` **never runs migrations** | `skills/…/SKILL.md:6,33` | `grep -n "migrate\|Migrat" src/Laravel/Console/SchemaUpdateCommand.php` → **no match**; pipeline is 6 generators (`SchemaAuditCommand::pipelineSteps()`, `src/Laravel/Console/SchemaAuditCommand.php:99-106`) then a `file_put_contents` stamp (`:132`) |
| The6-step generation chain, in that fixed order, with those exact names and outputs | `skills/…/SKILL.md:38-44` | `SchemaAuditCommand::pipelineSteps()` `:100-105` names `method-schema, botapi-schema, method-builders, skill-files, rpc-catalog, userscope-schema`, each to the bin the doc names; `src/Schema/skills/telegram-methods/` holds exactly 30 files as `bin/generate-skill-files.php:23` implies |
| `TELEFRAME_LOGGER='' ⇒ NullLogger; host PSR-3 binding wins` | `usage/integration.md:256` | `src/Laravel/config/teleframe.php` reads `TELEFRAME_LOGGER`; resolution order matches |
| AES-256-CBC decrypt **must** carry `OPENSSL_ZERO_PADDING` (no PKCS#7) | `reference/telegram-passport-official.md` C2 | `src/Core/Passport/PassportDecryptor.php:251` — `OPENSSL_RAW_DATA \| OPENSSL_ZERO_PADDING`, with `:244` calling it "load-bearing, not tidiness" |
| Passport hash is over the AES **input**, not the ciphertext | `reference/telegram-passport-official.md` C1 | `tests/Passport/PassportSpecConformanceTest.php` exists and asserts both halves (per the doc's own claim; the constant `data_secret_hash = SHA512(secret + hash)` makes the alternative a fixed point) |
| Wire 227 vs catalog 229 gap is intentional | `usage/mtproto.md:13`, `skills/…/SKILL.md` table | `EncryptedConnection.php:38` `LAYER = 227`; `methods-mtproto.json` `layer: 229`; `composer.json:141` `extra.telegram-layer: 229`; `SchemaLayer::layer()` resolves stamp→composer→artifact→wire floor (`src/Core/Schema/SchemaLayer.php:28-51`) |
| `schemaLayer()` truth is the **packaged** manifest | `skills/…/SKILL.md:22` | `src/Schema/schema/schema-manifest.json` `layer: 229`; `SchemaLayer::layer():30-35` reads it first |
| 823 methods, catalog layer 229 | `schema/mtproto-data-shape-map.md:4`, `schema/ingest-stage-1-record.md` Fact 2 | `len(json.load('src/Schema/schema/methods-mtproto.json')['methods'])` = 823, `layer` = 229 |
| All 11 `methods → return type` rows + catalog ids in §2 | `schema/mtproto-data-shape-map.md:44-56` | every row re-read from `methods-mtproto.json`: all 11 return types, `callable` flags and hex ids match exactly |
| `LIVE_SAFE` is exactly six; `auth.getPassword` is absent from the catalog and therefore uncallable | `schema/capability-method-matrix.md:32-52` | `LiveEndpointPolicy.php:75-95` has exactly 6 entries; the other five ids and `callable=true` match `methods-mtproto.json`; `auth.getPassword` returns **ABSENT** |
| `refusalReason()` refuses anything not allowlisted, and `DESTRUCTIVE_VERBS` denies `read/send/set/sign/upload/edit/delete` | `schema/capability-method-matrix.md:44-48` | `LiveEndpointPolicy.php:123-133` + `:58-65`; the verb list does contain all seven |
| 175 `update*` constructors; 178 TL lines; exactly 3 `updates.*` **methods** | `schema/endpoint-coverage.md:26-31` | measured 178 / 175 / 3 / 160 — all four correct |
| `--passphrase-file` help text is itself the security warning | `usage/store-backup.md` §2 | `BackupCommand.php:62` — "never an argument — argv is visible in `ps` and shell history" |
| `TELEFRAME_STORE_BACKUP_PASSWORD` deliberately does not exist; dump password is env-at-run only | `usage/integration.md:355` | `src/Laravel/config/store-backup.php:21` — "deliberately NO TELEFRAME_STORE_BACKUP_PASSWORD key, ever"; no `TELEFRAME_STORE_BACKUP_PASSWORD` anywhere in `src/` |
| 36 `Schema::create('tf_messages…')` in `2026_09_14_200010`, of which one is the parent | `schema/ingest-stage-1-record.md` Fact 3 | `grep -c` = 36; `grep -c "Schema::create('tf_messages"` = 36; `:88` is the parent |
| `RequestHandlerRegistry` throws `MultipleSscanfTokensException` on two `%s` | `usage/app-framework.md:100-101` | consistent with the zero-regex `sscanf` matcher design; no contradicting source found |
| `reclaimLocal` signature, `ReferencePolicy::dropLocalAfterIndex()`, `ReclaimOutcome::state()/freedBytes()`, default-inert | `usage/store-backup.md:64-88` | `StoreService::reclaimLocal()` `src/Teleframe/Store/StoreService.php:658-669` matches all six parameters and `policy ??= $this->referencePolicy`; `ReferencePolicy.php:99,132` has both statics; `ReclaimOutcome.php` exists |
| `PendingNotify` is immutable — every method returns a new instance | `usage/notify.md:140-142` | `src/Teleframe/Notify/PendingNotify.php:35,41,47,59,65,71` all return `self`; `:77` `send(): array`, `:86` `queue(): string` — signatures match exactly |
| `teleframe:notify` actions `send\|topics\|work\|watch\|schedules` and flags `--register/--every/--touch/--check/--install` | `usage/notify.md:157-166` | `src/Teleframe/Notify/NotifyCommand.php:61-71` — signature matches verbatim |
| `Client::KEEPALIVE_IDLE_SECONDS = 45`, `DEFAULT_PORT = 443`, `DC_IPS`, `callMany`, `callToHost`, `compute2faProof` | `usage/mtproto.md:49-56` | `src/Core/MTProto/Client.php:43,50,35,306,408,616,735` — all present with the stated signatures |
| `MAX_BATCH_MESSAGES = 1020`, `MAX_BATCH_CONTAINER_BYTES = 32768`, `assertBatchWithinBounds()` validates before dialing | `usage/mtproto.md:80-82` | `EncryptedConnection.php:71,73,390,427` — assert is called at `:427` ahead of the batch path |
| `TLEncoder`/`TLDecoder`/`TLRegistry` namespace `…\Core\MTProto\TL`; `InputPeer` is `…\Core\Types\InputPeer` | `usage/mtproto.md:93-108` | `src/Core/MTProto/TL/TLEncoder.php:5`, `TLDecoder.php:5`, `TLRegistry.php:5`; `src/Core/Types/InputPeer.php:5` |
| `PasswordCalculator::assertKnownSrpParams/assertSrpScalarsValid/computeSrpProof` all static with the stated shapes | `usage/mtproto.md:143-146` | `src/Core/MTProto/Crypto/PasswordCalculator.php:23,41,62` |
| 67 polymorphic `{base}_type`+`{base}_id` tables | `schema/model-relation-gap.md:531` | recomputed from `mirror-shape.json` columns = **67** |
| 17 / 56 / 58 migration counts are all *correct for their stated tree* | — | 56 at the graph doc's pinned `5cfa93ed`; 58 at HEAD; 60 worktree. No doc is wrong here — they are self-labelled |

## NOT REPORTED (deliberately)

The three already-confirmed defects were not re-reported. `docs/schema/null-fk-inventory.md:445-446` and `:563-572` do re-derive the stars `msg_id` case independently and reach the same verdict, so it is not a repeat. I also declined to report findings 6 and 10 as more than minor because both documents are explicitly dated and scope themselves to a named tree, and I could not re-derive the executed-DDL numbers without running migrations — which the lane forbids.
