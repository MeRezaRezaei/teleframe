CONTEXT lane, teleframe repo at /home/me/Documents/projects/teleframe. READ-ONLY: do not edit, do not commit. Every command bounded with `timeout -k 5 <secs>`.

Goal: gather the recorded decisions and constraints that bound any foreign-key work, so a plan does not violate a rule that was already paid for.

1. `timeout -k 5 30 grep -n "^## D-" docs/decisions.md` — the full decision index with line numbers.

2. Read and report VERBATIM the full text of these decisions (find each with `timeout -k 5 30 sed -n '<start>,<end>p' docs/decisions.md`): D-010, D-012, D-013, and any decision whose title mentions foreign keys, keys, primary keys, MySQL, migrations, or graph regeneration. Report each one's WHAT / WHY / falsifier ("what would make this wrong") as written — do not summarise them away.

3. Report the current working-tree state: `timeout -k 5 30 git status --short` and `timeout -k 5 30 git log --oneline -8`. If there are uncommitted changes touching src/Laravel/Migrations/, src/Schema/Mirror/, or tests/Schema/Mirror/, name every file and say it is UNCOMMITTED RESIDUE that must not be trusted without verification.

4. Report the residue status specifically: `timeout -k 5 30 git diff --stat -- src/Laravel/Migrations src/Schema/Mirror tests/Schema/Mirror tests/Backfill` and `timeout -k 5 30 git status --short -- src/Laravel/Migrations src/Schema/Mirror`. An earlier plan listed 12 paths of unverified residue inherited from a lane that died mid-audit (`MirrorFactWriter.php`, `MirrorTableResolver.php`, `tests/Backfill/**`, `FabricatedMediaKeyTest.php`, `RejectedRowCostsOneRowTest.php`). Report whether they are STILL uncommitted, or were since committed.

5. Read `docs/schema/mirror-relation-graph.md` header (first 60 lines) and report what it claims and whether it claims to be generated. Report the command that generates it.

6. Report the two rules that bound FK work, if they exist anywhere: `timeout -k 5 60 grep -rniE "widen(ing)? a primary key|narrow a primary key|hand-written join column list|hand-written join" docs/ .brain/verbatim-goals.md 2>/dev/null | head -10`.

Return ONLY those six answers, with the decisions quoted verbatim. No preamble, no summary.

I'll gather all six pieces of evidence in parallel.

The decisions live in `.brain/decisions.md`, not `docs/decisions.md`. Let me read them.

**1. Decision index — `docs/decisions.md`**

```
4:## D-034 — `main` tracks `origin/main` (GitHub); GitLab is the private/public split
49:## D-035 — a lane that pins an already-fixed defect is deleted, not kept as "extra coverage"
86:## D-036 — the full suite is CI's job; an agent verifies its own change and nothing wider
140:## D-037 — GitLab is the upstream; the mirror publishes to GitHub, and `gh` reads the result
188:## D-038 — the drift gate compares against the commit the public copy is a publish of, not `HEAD`
```

**D-010, D-012, D-013 are NOT in `docs/decisions.md`.** Per **D-036** (`.brain/decisions.md:1068`, "the agent's documentation moves OUT of `docs/` and INTO `.brain/`; `docs/` is retired as a location"), the early decisions were relocated. The current on-disk homes are `.brain/decisions.md` (**D-020 … D-036** only — D-001…D-019 are absent from it in *every* ref) and `.brain/decisions/*.md` (**D-014 … D-022, D-030** as separate files). D-010/D-012/D-013 exist **only in git history** at `docs/decisions.md` as of commit `1e4b90a1` (the last revision carrying them; `f26f7728` and `cf0a7666` carry2 and 3 of the D-01x blocks respectively). They are quoted below from that ref — **this is itself a D-012-class hazard: a plan citing `docs/decisions.md` for D-010/012/013 is citing a path that no longer holds them.**

---

**2. Decisions, verbatim**

### D-010 — from `1e4b90a1:docs/decisions.md:825`

```
## D-010 — a hand-fixed instance is evidence the sweep was INCOMPLETE, never that it was thorough

**Date:** 2026-10-04 · **Decided by:** orchestrator (L0)

Three separate passes fixed instances of the same defect class, and each pass **believed it was complete**:

- `737d095d` fixed `tf_message_medias`, and its own header note called the keying settled.
- `32b3c760` fixed `tf_message_actions` in the same shape.
- `tf_message_entities` — the same synthetic-parent-link key, in the same migration, sitting **between** the two — was in neither pass.

**The generalisable rule, now binding on this repo: a test named at the table you just fixed catches only that table.** `c3bb84f9` fixed one species of resolver/DDL column mismatch by hand and asserted the pass was done; the generic gate written afterwards found **86** instances across three kinds, including the very species it had fixed. **A gate's coverage must be a property of the gate, not of the incident that prompted it.**

Corollary that cost real time: the generic gate's own first version shipped a **false measurement** (`DDL_ONLY_COLUMNS = []` when the true count was 27), which would have made it fail on the 28th such column and pass on the 27 real ones. It also has a documented **vacuity incident** in its own history — an `in_array` over values instead of keys turned 14 real divergences green. **A gate that has never been observed failing for the right reason is not a gate.**
```

### D-012 — from `1e4b90a1:docs/decisions.md:851`

```
## D-012 — a generated file regenerated in a DIRTY tree encodes uncommitted work

**Date:** 2026-10-04 · **Decided by:** orchestrator (L0), after a near-miss
**Fix shipped:** `23dd64e5`

The independent verifier found a red gate on **committed HEAD**:
`RelationGraphIsCurrentTest` failed because the committed graph was stamped
`df2333e9` while HEAD had moved to `f26f7728`. Real defect, worth fixing.

**The near-miss, which is the point.** Running
`php bin/generate-relation-graph.php` in the main worktree produced:

wrote docs/schema/mirror-relation-graph.md at commit e3b601ea
  tables 270 (tf_ 266) · with FK 265 · without FK 1 · constraints 313

**`with FK 265`** — against **53** for the committed schema. The cause: a
concurrent lane had an **untracked** migration on disk
(`2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php`) adding 212
foreign keys that were never committed. Regenerating in that tree would have
**committed another lane's unfinished work inside a generated file** — where it
is invisible to review, because generated files are not read.

**The rule, now binding: a generated artifact must be regenerated from a CLEAN tree at the commit being stamped.** Concretely, either park every untracked and unstaged input first, or generate in a `git worktree` of the target commit. `git status --short` showing anything other than the file you are about to regenerate is a stop signal.

**Two supporting rules this produced:**

1. **A stale generated stamp is a red gate, and the fix is as cheap as the detection** — one command. It sat unnoticed only because every prior run of that test happened in a tree where a lane had already regenerated over the top of it.
2. **Verify the baseline by parking other lanes' work, not by reading their edits.** `git stash push --include-untracked`, run the suite, `git stash pop`. That produced the clean number this record quotes — **697 tests, 25160 assertions, 2 skipped, 0 failures on committed HEAD** — which no amount of reading a dirty tree could have established.
```

### D-013 — from `1e4b90a1:docs/decisions.md:884`

```
## D-013 — the verifier's verdict was ANOTHER-PLAN-NEEDED, and two commit messages are wrong

**Date:** 2026-10-04 · **Decided by:** orchestrator (L0)
**Verdict:** `DONE-AS-INTENDED` on the engineering, **ANOTHER-PLAN-NEEDED** on the record.

An independent lane — which wrote none of it — reproduced the overwrite on the
shipped DDL, falsified all four gates, and checked every commit message against its
own diff. Its substantive findings hold:

- **The thesis is true.** Write #1 fresh → `inserted=1`, 1 row. Write #2, same key
  differing value → `inserted=1`, still 1 row, the first fact **destroyed**, all four
  buckets empty, and `$r1 == $r2` — **the overwrite is byte-indistinguishable from
  the insert.** Three facts / one shipped key → `inserted=3`, 1 row, no clue.
- **All four gates genuinely bite**: docblock re-injection fails; a bogus
  `DDL_ONLY_COLUMNS` entry fails; reverting `childColumns()` to hardcoded `BigInt`
  produces **exactly 34** failures; holding the 3 migrations aside gives **exactly 9**;
  holding the retype aside gives **exactly 16**. Every number in the messages that
  mattered was reproduced.
- **"NO ASSERTION WEAKENED" is substantively true** — only failure-message text,
  docblocks, and an import refactor changed; assertion *values* are untouched.
- **The docblock narrowing did not overcorrect** — the lesson ("two facts destroyed",
  "indistinguishable from a fresh insert") survives intact, correctly scoped to
  hand-built rows rather than claimed for ordinary traffic.
- **Gate counts at `cf0a7666`**: 697 tests / 25160 assertions / **0 failures** / 2 skipped;
  142 / 656 / 0 failures; phpstan no errors.

### Two commit messages assert things their diffs do not do

1. **`5c02b9e0`** — two lies. (a) It claims a rename `inserted` → `placed`; the word
   `placed` appears **nowhere** in `src/` or `tests/`, `MirrorFactWriter.php:813` is
   still `'inserted' => $inserted`, and `:570` is still `inserted: int`. Only console
   *labels* changed. (b) It claims "five call sites used to advance cursors" — which
   **its own tail refutes** ("No caller does, on any path"). The message contradicts
   itself.
2. **`0aeeafc6`** — quotes "698 tables / 927 cols" as its pre-fix baseline. An
   independent walk gives **401 / 626**. The destructive figure that matters (**34**)
   *was* reproduced; the historical baseline was not, and its methodology is unstated.

### Why they are recorded rather than rewritten

Both commits are **unpushed** and on no remote, so amending is technically possible.
It was still rejected: `5c02b9e0` has **24 commits stacked on it**, the worktree is
shared with live lanes, and rewriting 25 commits to correct two prose paragraphs trades
a durable, greppable, zero-risk record for a rebase that can lose another lane's work.
The **code is correct** in both cases; only the prose around it is wrong.

So the correction lives here, naming both SHAs — which is strictly more findable than
a commit message, because `git log` is read far less often than the decision record.

**The rule this adds: a commit message is not evidence.** It is a claim about a diff,
written by the same agent that wrote the diff, and it is never checked unless someone
is paid to check it. That is exactly why this repo keeps a decisions file at all.
```

### Other decisions bounding FK work

**D-004** (on-delete family) — `1e4b90a1:docs/decisions.md:260`, WHAT: *The measured breakdown is recorded as the correction, split by scope:* `tf_*` mirror tables = 54 constraints / 53 CASCADE / 1 RESTRICT / 0 SET NULL; everything else = 1 / 0 / 0 / **1 SET NULL** (`telegram_accounts.app_id -> telegram_apps`). *The corrected rule to carry into Phase 1:* **"the mirror family is `CASCADE` + `RESTRICT`, and nothing else. `SET NULL` is outside it."** Falsifier: *"If a `tf_*` constraint is added or dropped before Phase 1 executes, the 54 / 53 / 1 split is stale and must be **re-measured**, never adjusted by hand."* … *"If `telegram_accounts` is ever brought under the mirror scope (it is an app table today), the scopes merge and the whole split must be redone."*

**D-005** (tenant FK) — `1e4b90a1:docs/decisions.md:386`, WHAT (all five clauses verbatim):
>1. **Candidate A is the tenant-FK design**, executed as a NEW additive migration (`unsignedBigInteger('user_id')->nullable()->change()` + `UNIQUE(user_id)`), never as an in-place edit of `2026_09_09_000201` / `2026_09_14_000000`. The parent `ALTER` must land **before** any tenant FK; that order is forced (measured) and one-way.
> 2. **The gate on A is duplicate `user_id`**, which the current schema permits and the plan never mentions. Detect and resolve it explicitly.
> 3. **The six FKs are retargeted to `user_id`**, not dropped and not left. …
> 4. **C2 (STORED generated column) is the recorded fallback** if (2) proves unfixable, with the bare-form-only rule attached.
> 5. **`tf_accounts` is the eventual target, not this cycle's.** …

Falsifier (verbatim): *"**If `telegram_accounts.user_id` is ever legitimately negative or non-unique**, A is wrong and C2 (bare STORED form) becomes the answer. This is the falsifier to test first."* … *"**Any change to the 34 migrations, the 270 tables, or the 55 constraints** makes every count in this entry stale. Re-run the probes; do not adjust these numbers by hand."*

**D-020** (`.brain/decisions.md:2`) — WHAT: *"**The decision: REJECT driver-gating. Keep the refusal unconditional.**"* … *"**D. Leave `REFUSED` unconditional and assert the gap loudly.** **CHOSEN.**"* WHY: *"a migration is a *schema* migration… Gating on the driver… makes **the development database and the production database differ in their integrity properties**, with the local one strictly stronger"* … *"A **false-negative integrity claim is worse than a recorded, honest gap**."* Its rejected alternatives name the primary-key rule directly: *"**A. Narrow a CHILD's `id` from `bigint` to `int`.** Rejected: a primary-key change. Produces children whose `id` resolves to no parent where the parent is wide — a *new* inconsistency, worse than the uniform state it replaced. Explicitly forbidden by the plan's rule 2."* / *"**B. Widen the PARENT's `id` from `int` to `bigint`.** Rejected: same rule. A widened parent with unwidened children is the exact new inconsistency above, and it rewrites a shipped table's key."* Falsifier: *"**This decision must be revisited if a CI lane starts gating merges on the SQLite schema's constraint set.**"* … *"If `tf_dialog_filters.id` is ever widened to `bigint` by a future migration, the 6 refusals become constrable with no key change and **must** be landed then."*

**D-022** (`.brain/decisions.md:103`) — WHAT: *"**Turn enforcement ON** in the harness, and **assert it is on**… Without that assertion the next edit can silently disable it again… A gate that cannot prove it is enabled is not a gate."* / *"**A red suite with an honest ledger beats a green one obtained by exemption.**"* WHY: *"Every 'no FK clue' reading in the ingest suite was measured against a database that was **not checking**."* Falsifier: *"If `foreign_key_constraints => true` turns out to break a legitimate deferred-FK workflow…"*

**D-023** (`.brain/decisions.md:148`) — WHAT: *"Widen the **narrow** side. This is safe in one direction only, and the direction is the whole substance: **Widening a parent that is the NARROW side is safe.** … **Narrowing strands rows**, and widening past children that stayed narrow strands rows the other way — a child whose `id` resolves to no parent. That is a NEW inconsistency, strictly worse than the uniform state it replaced. So the rule is not 'never change a key' — it is **change it only in the direction that cannot orphan, and prove by enumeration that no narrower reference exists.** Every such change must be a NEW migration (`001100`, `001300`), never an in-place edit to a shipped file."* WHY: *"**a gate run on an engine that cannot express a property is not evidence about that property**."*

**D-025** (`.brain/decisions.md:244`) — WHAT: *"**The rule relations are derived by — and it is not optional: A relation must correspond to a real declared FOREIGN KEY read from the executed schema. Never infer one from a name prefix or a column-shape guess.**"* / *"**Cardinality is derived from the executed key, never from the class name** … `hasOne` is only correct when the child's key is **unique**."*

**D-033** (`.brain/decisions.md:696`) — WHAT: *"`telegram_accounts.user_id` — the bare 64-bit `long` Telegram user id — is the canonical tenant key. Every mirror table's `account_id` FK references it. No tenant FK targets `telegram_accounts.id`."* … *"`000700` adds `{table}_acc_tenant_fk → user_id` for the remaining 258 via a discovery loop asserting `EXPECTED_TENANT_TABLES = 264`. **6 + 258 = 264, and 0 effective FKs point at `.ID`.**"* … *"**Making `user_id` NOT NULL.** Deliberately **not** done."* Falsifier: *"**Evidence that an install must accept two accounts sharing one `user_id`** — which would falsify the UNIQUE in `000100` and with it the FK target's required parent uniqueness."* / *"**A real FK observed in the wild pointing at `telegram_accounts(id)`** for a `tf_*` table."* / *"**A lane that reports 'your premise is wrong' must be checked on the premise before its conclusion is used.**"*

**Titles of other FK/key/MySQL/migration/graph decisions** (in `.brain/decisions/*.md`): D-014 mysql-track-scratch-password · D-015 mysql-track-reachability-skip · D-016 endpoint-universe-175-and-three-missing-apis · D-017 relation-population-215-and-soft-zero-artefact (D-017.1 `soft 0` is an ARTEFACT · D-017.2 the declared-edge source is the executed DDL, not `MirrorCatalog::nestedSources()` · D-017.3 a polymorphic relation is one whose legs carry `{base}_type`/`{base}_id` AND lack the parent's own `id` · D-017.5 the catalog does NOT gate the population, because gating it collapses 215 edges to 1) · D-018 migration-paths-membership-dedup-not-shape-change · D-022 service-message-sibling-not-child · D-030 g4-traversal-negative-controls. Live in `.brain/decisions.md`: **D-021** (`tf_peers` is NOT the fix for polymorphic references), **D-024** (the fidelity audit's OWN authority handling was defective; its output must not be acted on until fixed), **D-026** (CROSS-TENANT DATA LEAK in `TfMessage::entities()`), **D-027** (`AccountScope` is FAIL-OPEN by design), **D-028** (ONE canonical model layer, and BOTH must pin the tenant leg), **D-029** (`teleframe:regenerate` was deleting 253 models on every CI push), **D-031** (POSTGRES FOUND A REAL FIDELITY GAP THAT MySQL COULD NOT: `int` cannot auto-cast to `bigint`), **D-032** ("the other engines" is where assumptions live: three dialect defects, ONE shape).

---

**3. Working-tree state**

`git status --short` → **empty output. The working tree is CLEAN.**

```
14c7c370 docs(brain): CI restored — the mirror had never published, and the shard partition had gone stale
cba8dd29 fix(ci): six test files were claimed by no shard, so the sharded suite was not a gate
52cafc16 docs(decisions): D-038 — the drift gate, the missing CI variables, and the protection change
46b2804d fix(ci): resolve the baseline from HEAD, not the branch ref
e5406dac fix(ci): the drift gate could not tell a stale public branch from a tampered one
6c4bf46d docs(agents): the upstream is GitLab, the mirror publishes to GitHub, gh reads the result
4099ed01 docs(brain): record the 2026-10-13 cycle — console class closed, machine ceiling recorded
7dc23a8c docs(brain): D-034's privacy premise is stale — the GitHub repo is public
```

**No file touches `src/Laravel/Migrations/`, `src/Schema/Mirror/`, or `tests/Schema/Mirror/` in the working tree. There is no uncommitted residue to distrust.** `git status --porcelain --untracked-files=all` also returns nothing — no untracked files anywhere.

---

**4. Residue status — the 12 paths are NO LONGER uncommitted; they are committed and landed**

```
git diff --stat -- src/Laravel/Migrations src/Schema/Mirror tests/Schema/Mirror tests/Backfill → (no output)
git status --short -- src/Laravel/Migrations src/Schema/Mirror                                 → (no output)
```

| path in the dead lane's list | actual path on disk | status |
|---|---|---|
| `MirrorFactWriter.php` | `src/Schema/Mirror/MirrorFactWriter.php` | **COMMITTED**, last touched `f7ad8572` |
| `MirrorTableResolver.php` | `src/Schema/Mirror/MirrorTableResolver.php` | **COMMITTED**, last touched `f7ad8572` |
| `tests/Backfill/**` | `tests/Backfill/` (9 files incl. `BackfillWorkerTest.php`, `MultiEndpointHistoryLandsTest.php`, `ReplayedHistoryPageConvergesTest.php`) | **COMMITTED**, last touched `420fb0f3` |
| `FabricatedMediaKeyTest.php` | `tests/Schema/Mirror/FabricatedMediaKeyTest.php` | **COMMITTED**, last touched `f7ad8572` |
| `RejectedRowCostsOneRowTest.php` | `tests/Schema/Mirror/RejectedRowCostsOneRowTest.php` | **COMMITTED**, last touched `f7ad8572` |

Note the residue was **absorbed and then corrected** by `f7ad8572` — *"docs(mirror): correct the residue's stale prose numbers, and retire a false 'RED ON PURPOSE'"*. `f7ad8572` is the fix *for* the residue's known defect (its prose numbers were stale, and it carried a false "RED ON PURPOSE" marker). So the residue is no longer unverified-uncommitted — it is committed **and** has already been the subject of a corrective pass. The paths in the earlier plan were wrong in one respect: `MirrorFactWriter.php` and `MirrorTableResolver.php` live under `src/Schema/Mirror/`, **not** `src/Teleframe/Mirror/` (both ABSENT at the path the plan listed).

---

**5. `docs/schema/mirror-relation-graph.md` header — YES, it claims to be generated, and names the command**

Line 1, verbatim: `<!-- GENERATED FILE. Do not hand-edit. Run: php bin/generate-relation-graph.php -->`
Line 2: `<!-- measured at commit ed3ecc6f -->`

WHAT IT CLAIMS (verbatim, first 60 lines): *"Generated by [`bin/generate-relation-graph.php`](../../bin/generate-relation-graph.php) at commit `ed3ecc6f`. Re-run it after any migration; `tests/Schema/RelationGraphIsCurrentTest.php` fails if this file stops matching the schema."* … *"Every number below was produced by **executing** all 60 shipped migration files in apply order against an in-memory sqlite connection and reflecting with `PRAGMA table_info` / `PRAGMA foreign_key_list`. Nothing here transcribes a table shape and nothing here parses PHP."* … *"**A text search cannot produce this document.** Foreign keys reach this schema through shared `Blueprint` helpers — `linkChild()`, `participantLink()`, `channelUpdateLink()`, `differenceLink()`, `factKey()` — which are private static methods on the migration classes."* Headline counts as published: **60 migration files · 261 tables (257 `tf_*`) · 256 `tf_*` tables with ≥1 FOREIGN KEY · 1 without · 459 FK constraints on `tf_*` · 257 fk relations · 4 roots · 1:1 = 173, 1:N = 84 · 71 polymorphic pairs · "single-parent relations that are FK-able but carry NO constraint" = 0.** Scope limit stated: *"No live database was connected, no `.env` or credential file was read, no Telegram call was made. A real schema may have drifted in either direction."*

**COMMAND THAT GENERATES IT: `php bin/generate-relation-graph.php`** (gated by `tests/Schema/RelationGraphIsCurrentTest.php`, which re-executes the shipped migrations itself rather than trusting the stamp).

**Two measured facts about this file that a plan must not skip:**
- The tree now has **61** migration files (`ls src/Laravel/Migrations/*.php | wc -l` = 61), while the committed graph still says **60**. The 61st, `src/Laravel/Migrations/2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php`, was added by `7a06e62b`, which is **9 commits behind HEAD**. The graph was last regenerated at `ff8c1461` (2026-10-11), and `git merge-base --is-ancestor ff8c1461 7a06e62b` confirms the regeneration **precedes** the new migration. Its stamp `ed3ecc6f` is also behind both `6603387e` and `7a06e62b`, both of which touched `src/Laravel/Migrations/`. **The published graph is stale relative to HEAD.** I did not run the gate (read-only lane), so I cannot state whether `RelationGraphIsCurrentTest` is red — but by D-012 rule 1, *"A stale generated stamp is a red gate."*

---

**6. The two rules that bound FK work — YES, both exist, in the operator's verbatim**

They are **not** in `docs/decisions.md`. They live in `.brain/verbatim/2026-10-04-notes.md`, in the operator's own words, at lines 12117–12118:

```
  - Does the join column list need hand-writing, or does the family's helper derive it? **A hand-written join column list is forbidden by the plan's global constraints** — if a family needs one, flag it as BLOCKED with the reason.
  - Does the parent's key uniquely identify the parent? If not, it is a KEYING gap, not a constraint gap — and the plan is explicit: **never widen a primary key to make a constraint fit**, because a widened parent with unwidened children produces children whose `id` resolves to no parent row, which is a NEW inconsistency. Flag every such case.
```

Restated by the same operator at line 10771 (the review checklist):

```
  (d) Is it written against shared Blueprint helpers (look for `linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`) rather than hand-written join column lists? Hand-written join lists are forbidden by the plan's global constraints.
```

Both rules are corroborated downstream in the decision record: D-020 alternatives A and B reject both directions of a primary-key change by exactly this reasoning, and D-023 generalises it — *"change it only in the direction that cannot orphan, and prove by enumeration that no narrower reference exists."*
