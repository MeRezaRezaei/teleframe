# Next-goals index — the REST of the verbatim archive

**Spine (unchanged, do not renumber):** `.brain/plans/goals-index.md` — goals `G1`…`G10`,
extracted from `.brain/verbatim/2026-10-10-structure-then-remove-generators.md`.
**Mission:** `.brain/missions/2026-10-10-structure-then-remove-generators.md`

This index is **subordinate to that chain**. IDs here continue a separate sequence, `N1`…`N12`.
`N*` goals do not compete with `G*` goals; where one depends on or conflicts with a `G*` goal,
that is stated on the row.

**Written by:** `open_code/NextGoalsIndex` (L1) · **Date:** 2026-10-10
**Scope:** 52 files in `.brain/verbatim/` (52 dated files, 2026-09-03 → 2026-10-10) plus the
`verbatim-coverage.md` ledger. Every acceptance command is copy-pasteable from the repository
root and bounded by `timeout`.

---

## 0. How the archive was read — and what that means for these goals

The 20 `-notes.md` files are transcript dumps, not goal lists. Measured over
`.brain/verbatim/*-notes.md` (20 files, 3,937 quoted blocks, ~9.3 MB):

| Class | Blocks | What it is |
|---|---|---|
| agent dispatch prompts (leaked `role=user` parts) | ~3,300 | Parent-written task briefs: *"You are a delegated sub-agent"*, *"Child level L2"*, *"Repo /home/me/Documents/projects/teleframe"*, *"Register as your FIRST action"* |
| harness control text | many | *"[automatic recovery] Your previous turn failed…"*, `<pty_exited>` |
| pasted skill/doc bodies | ~200 | Whole `SKILL.md` documents pasted by the operator — user-supplied context, not demands |
| **operator's own words** | **~470 blocks, ~137 KB** | Short prose, unpunctuated, operator spelling |

**Only that last class was mined for goals.** The 32 curated dated files were read whole.
A goal appears below only if it survived that filter *and* is still a live demand.

---

## 1. The table

Status values: `open` · `already-done (evidence)` · `superseded-by (G*)` · `user-gated`.

| # | ☐ | ID | Goal — operator's own words | Source file : date | Acceptance (single runnable command) | Status |
|---|---|---|---|---|---|---|
| 1 | ☐ | **N1** | *"the condition of done is all aspects of app uses the current core and generates up on it"* | `2026-09-09-app-core-design.md` : 2026-09-09 | `timeout -k 5 30 bash -c 'for d in Models Requests Validators Events; do printf "%s " "$d"; find src/Schema/Generated/$d -name "*.php" 2>/dev/null \| wc -l; done'` → `Requests`/`Validators`/`Events` each **1** vs `Models` **258** | **open** — metamodel is real (27 files under `src/Teleframe/DataCore/`), the generated surfaces are not |
| 2 | ☐ | **N2** | *"making indexes is a key to performance here … so we can use indexing and capabiblities of our databases to make it in favour of ourself"* | `2026-09-09-app-core-design.md` : 2026-09-09 | `timeout -k 5 30 bash -c 'c=$(grep -rho "Schema::create(" src/Laravel/Migrations/ \| wc -l); i=$(grep -rho "\->index(" src/Laravel/Migrations/ \| wc -l); u=$(grep -rho "\->unique(" src/Laravel/Migrations/ \| wc -l); echo "tables=$c index=$i unique=$u"'` → currently **tables=276 index=19 unique=7** | **open** — see the ⚠ on row 3; the ratio is the finding, not a pass line |
| 3 | ☐ | **N3** | *"hey a lot of forign keys are missing from phpmyadmin i can see them forign keys are the only way we can make sure about data integrity you must make me a plan for filling my migrations with full forign keys structure mirror of telegram"* | `2026-10-04-notes.md:198` : 2026-10-04 | `timeout -k 5 30 bash -c 'grep -c "foreignId\|foreign(" src/Laravel/Migrations/*_foreign_key*.php \| head -20'` | **already-done (evidence)** — 16 FK migrations ship (`2026_10_04_000700…000900`, `001200_drop_false_sibling_foreign_keys.php`, `2026_09_14_299999_create_tf_foreign_keys.php`); FK enforcement is a real gate on the MySQL track (`db-tracks.yml:27-28`, `:456`) |
| 4 | ☐ | **N4** | *"i did not understand this section"* → *"Fetching your full history before widening that PK would fetch ~204 million messages into ~38.8 million slots — 81% silently overwritten"* — widen `tf_messages` PK to peer-scoped | `2026-10-03-notes.md:48` : 2026-10-03 | `timeout -k 5 20 grep -n "primary(\['account_id', 'peer_type', 'peer_id'" src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php \| head -1` → prints a line number | **already-done (evidence)** — `2026_09_14_200010_create_tf_messages_tables.php:211,239,252,265` all key `(account_id, peer_type, peer_id, id)`; the header comment at `:36` states why |
| 5 | ☐ | **N5** | *"at first work it must make sure to have all updates from number on to the current inserted into database … i need the full acount hsitory in my database to let me work with it"* | `2026-09-16-parallel-subagent-speedup-and-deep-wire-psr3.md:63` : 2026-09-16 | `timeout -k 5 20 bash -c 'ls src/Teleframe/Backfill/BackfillWorker.php tests/Backfill/CrawlReachesMessageIdOneTest.php'` → both exist, exit 0 | **already-done (evidence)** — `src/Teleframe/Backfill/` (`BackfillWorker`, `DialogDiscovery`, `FetchQueue`, cursor stores), `tests/Backfill/{CrawlReachesMessageIdOneTest,CrawlToMessageIdOneCases,MultiEndpointHistoryLandsTest,ReplayedHistoryPageConvergesTest}.php`, CLI `teleframe:backfill`. Built as a cursor crawl because MTProto has no single "chunk from message 1" call |
| 6 | ☐ | **N6** | *"if all end points ingets in mysql this means all relations are there plus all forignkey contraints the chain must validate each other … we dont need null fk … what ever comes to the system cant be a suprise of realational data but we have all of them in advance"* — no NULL FK on the mirror | `2026-10-05-notes.md:25682` : 2026-10-05 | `timeout -k 5 120 php bin/audit-fidelity.php --no-write 2>&1 \| grep -E "COPYING-GAP\|UNEXPLAINED"` | **open, and subsumed by `G1`/`G2`** — this is the same invariant the main chain measures, on the same instrument. **Run G1/G2; do not open a third lane for this.** The residual known exception is recorded in `.brain/decisions.md:139-141` (`telegram_accounts.app_id` nullable, points at a never-seeded `telegram_apps`) |
| 7 | ☐ | **N7** | *"the final result is the laravel eloquent model conataining all data and realtions can ingets what ever update comes to the system"* + *"the rest of data is always is in our data base query ablr uinsg eloquant models"* | `2026-10-05-notes.md:25682` : 2026-10-05 | `timeout -k 5 600 env TELEFRAME_MYSQL=1 vendor/bin/phpunit tests/MySql/PolymorphicRelationsResolveThroughTfPeersOnMysqlTest.php; echo "EXIT=$?"` → `EXIT=0` | **superseded-by (`G4`)** — this clause *is* G4. The relation layer is built (765 declarations across 234 generated + 195 mirror models); what is missing is the behavioural proof, which G4 owns |
| 8 | ☐ | **N8** | *"telegram has desgined a database base on these data the only thing we should do is doing the same thing … our job is not desgining its copying"* | `2026-10-05-notes.md:25700` : 2026-10-05 | *(none — this is a doctrine, already DECIDED)* | **superseded-by (`G1`–`G3`)** — this is the sentence `bin/audit-fidelity.php` encodes as its seven checks, and it is `.brain/decisions.md` **D-034**. Reference the decision ID; do not re-decide it |
| 9 | ☐ | **N9** | *"its been two days and the teleframe database has more than one tousind tables i am wondring why … the current tables are all routes of end points of the app not reversed engired database of telgram"* | `2026-09-16-parallel-subagent-speedup-and-deep-wire-psr3.md:27` : 2026-09-16 | `timeout -k 5 30 bash -c 'grep -rc "Schema::create(" src/Laravel/Migrations/ | awk -F: "{s+=\$2} END {print \"Schema::create=\"s}"; ls src/Schema/schema/mirror-catalog.json'` → `Schema::create=276` | **already-done (evidence)** — 276 `Schema::create` over a mirror catalog that is a `tl`→table routing table; fabricated scalar child tables were folded (`05e1488d` "fold six fabricated scalar child tables — COPYING-GAP=0"). Two residual type-infidelity COPYING-GAPs remain recorded at `.brain/decisions.md:240` |
| 10 | ☐ | **N10** | *"i need you to install version b of telegram in this packae and let it connect to our system so i can see the accounts in action just like what i see in real teelgram"* | `2026-09-17-update-state-backfill-full-history.md:12` : 2026-09-17 | `timeout -k 5 30 bash -c 'ls tgweb-patches/0004-relay-ticket-seam.patch src/Laravel/Http/Controllers/TelegramWebController.php'` → both exist, exit 0 | **open (one leg)** — installed, routed and relaying: `tgweb/` + 4 patches, `TelegramWebController`, `Route::get('tg', …)`, `RelayServer`/`WebSocketRelayServer`. **The open leg is named by the ledger itself** (`.brain/verbatim-coverage.md:57`): *"`/tg` login still stock (human QR/phone one scan away) — vault-scope session-injection terminal is the documented future seam"* |
| 11 | ☐ | **N11** | *"install dusk and use chromium or sellenium and test what ever you need to test hot and record the results of hot tests since these tests are not repaetable"* | `2026-10-01-notes.md:829` : 2026-10-01 | `timeout -k 5 30 bash -c 'n=$(ls -d tests/Browser tests/Dusk 2>/dev/null | wc -l); c=$(grep -c "laravel/dusk" composer.json); echo "browser_dirs=$n dusk_composer=$c"'` → currently **`browser_dirs=0 dusk_composer=0`** | **user-gated** — the operator reserved it for himself (*"ok wait you cant validate it without me it needs interaction and one security big risk is there"*, `2026-09-24-security-directive-no-session-in-client.md:6`). No agent-side action discharges it. Also recorded at `.brain/verbatim-goals.md:2267` as owner-gated goal #6 |
| 12 | ☐ | **N12** | *"its the tg session string gets into client it must not be like this no real telegram session should not get into client"* | `2026-09-24-security-directive-no-session-in-client.md:6` : 2026-09-24 | `timeout -k 5 120 php bin/scan-credentials.php >/dev/null 2>&1; echo "EXIT=$?"` → `EXIT=0` | **already-done (evidence), with ONE remainder** — ruled Cycle 8a / N4; `RequireTelegramUserSession` + `RelayTicketBroker` (vault-scope session, never a session string), `ScopeTelegramReadOnly`, and `bin/scan-credentials.php` in `composer verify`. **SEC-3 remainder:** *session revocation in Telegram + history purge of the two reachable credential blobs* — `open`, `user-gated` (two owner-only decisions: terminate the session; `git filter-repo` history rewrite), recorded at `.brain/verbatim-goals.md:971` |

---

## 2. Ordered by dependency and by the operator's stated priorities

The `G*` chain is the spine and runs first. These order **against each other** and **against `G*`**.

**Tier 0 — already-done, recorded so the archive is not re-mined (no action).**
`N3` (FK structure) · `N4` (peer-scoped `tf_messages` PK) · `N5` (full-history backfill) ·
`N9` (mirror is not app routes) · `N12` (no session in client, bar SEC-3) ·
`N8` (copy-telegram doctrine = D-034).

**Tier 1 — open, cheap, **not** blocked by `G*`. Run in this order.**

| Order | ID | Why here |
|---|---|---|
| 1 | **N1** | The metamodel's own done-condition. Pure generation-completeness work; touches `src/Schema/Generated/{Requests,Validators,Events}` only. **⚠ Do not run during `G1`–`G7`** — it writes into a generated tree that `G7` freezes. Run it **after `G7`**, or not at all. |
| 2 | **N2** | Index coverage. Same hazard as `N1` — it edits migrations, which are hand-maintained source. Safe after `G7`. |
| 3 | **N10** | The `tgweb` login leg. Independent of the generator work entirely. **Depends on `G5`** only in the weak sense that `G5` wants a quiescent tree; it does not depend on any `G*` proof. |

**Tier 2 — open, but owned by the operator, not by an agent.**
`N11` (Dusk/Selenium browser E2E) · `N12`-SEC-3 (session revocation + history purge).
Both are **user-gated by the operator's own words.** An agent that "finishes" either has
fabricated a result. Do not dispatch them.

**Tier 3 — do not open as separate work.**
`N6` (no NULL FK) and `N7` (Eloquent is the final result) are **already claimed by `G1`/`G2`
and `G4`.** Listed here so the archive reads complete; opening either as a new lane would
duplicate a proof that the main chain already owns.

---

## 3. Conflicts with the main goal chain — surfaced, NOT resolved

### C1 — `N1`/`N2` write into trees that `G7` freezes. ⚠ The sharpest one.
`G7` deletes the generator scripts and keeps the output as hand-maintained source
(`goals-index.md:90-97`). `N1` wants Requests/Validators/Events generated to parity with Models;
`N2` wants indexes added across migrations. Both are *post-freeze hand-editing* — which is exactly
what `G7` makes permanent and exactly what `G9` (the profound map) is supposed to measure the cost of.
**Consequence if run in the wrong order:** `N1`/`N2` before `G7` produce edits a later
`bin/regenerate` run silently discards. **Resolution: run after `G7`. Recorded, not decided here.**

### C2 — *"i dont want the auto generation any more … so i dont want the auto generation any more"* vs. the regeneration contract.
`2026-09-14-nf5-schema-remediation-and-progress-rally.md:124` orders auto-generation **purged** and
migrations hand-written from the MTProto. But `AGENTS.md` *Generated artifacts* lists
`php bin/regenerate` as a gate and marks `src/Schema/Generated/**` never-hand-edit.
**Measured:** `src/Schema/Generator/MigrationGenerator.php` is now **invoked by nothing** (0 call
sites outside its own file) and its `tf_messages` DDL at `:186-197` still emits
`$table->primary('id')` + `ux_tf_messages_scope` — **divergent from what ships** (`:211` keys
`(account_id, peer_type, peer_id, id)`). So a stale generator sits in the tree.
**This is not a conflict with `G7`** — `G7` deletes that file anyway. **It IS a live divergence
today**, and it is the operator's 2026-09-14 order unexecuted. **Unsurfaced by any current goal.**

### C3 — *"you must add some new env vars that lets you register my curent info as a seed to database"* vs. the vault design.
`2026-09-14-…:97`. **Measured:** `src/Laravel/config/teleframe.php:129-130,140-143` deliberately
moved every secret **out** of env into DB-encrypted columns, and there is **no account Seeder class**
in `src/`. The literal ask was never implemented — the shipped design inverts it.
**Conflict:** a 2026-09-14 order vs. the later security posture. **Do not "fix" this** — the later
security posture wins on its own merits. Recorded so nobody treats it as an oversight.

### C4 — the chunk cap is not the operator's stated size.
*"telgram only accepts p to 4 gig and this is the exct sice we should put there"*
(`2026-09-20-…:298`). **Shipped:** `src/Teleframe/Store/ChunkPlanner.php:53-55` — `FREE_CAP`
1.953125 GiB, `PREMIUM_CAP` 3.90625 GiB, with a written justification at `:17-21` (512 KiB TDLib
parts do not divide 1 GiB). Intent honoured, literal size not met. **Surfaced for a human ruling.**

### C5 — live gates: operator wants them standing, `AGENTS.md` forbids them in CI.
*"the full live app in use should be tested agains real situation"* (2026-09-16) and
*"install dusk … test … hot"* (2026-10-01) vs. `AGENTS.md` *Gates*: *"Live gates that need real
credentials are opt-in and never part of CI."* **Not resolved.** It is currently handled by
**owner-gating** (N11), which is consistent with both readings — the operator runs them, the repo
never does. Flagged because a future lane could read one clause and break the other.

### C6 — the verifier-agent CI job exists in GitLab but **not** in GitHub Actions.
Operator: *"run the verifyer as agent aftter each failed ci to investigate the live codes"*
(`2026-10-01-notes.md:27`). **Measured:** `.gitlab-ci.yml:664` declares job `name: agent-verify`
with a `verifier-report.txt` artefact, and `:680` checks `OMNIROUTE_API_KEY_READ`.
**Zero matches in `.github/workflows/`** — only comments referencing it. Since **D-035** moved all
CI to GitHub Actions, this demanded capability was left behind in the retired config.
**This is a real, live gap created by the CI platform switch, and no goal currently covers it.**

---

## 4. Archive files read, and which yielded nothing

**52 dated files + the coverage ledger.** 20 were `-notes.md` transcripts (mined via the
operator-word filter in §0); 32 were curated files (read whole, by five parallel readers).

### Yielded no live goal — 14 files

| File | Why nothing survived |
|---|---|
| `2026-09-05-engine-extraction.md` | Body is `use skills and do multi async subagent driven`, `continue` ×2, a handoff notice. **Filename/content mismatch** — no engine demand in an "engine extraction" file |
| `2026-09-08-consolidation.md` | 8 × `continue`, one `just continue until it gets done`, one git-hygiene remark already covered by the 09-07 structural demand |
| `2026-09-13-framework-vision-and-skill-seeding.md` | yielded 1 (folded into **C2** as a conflict, not a goal); the rest is process/environment, incl. a codeg-systemd item that is **outside this repo entirely** |
| `2026-09-18-gap-sweep-queries-depth-and-proxy-tunneling.md` | **Both entries are the single character `.`.** Filename promises gap-sweep/proxy-tunneling content its body does not contain |
| `2026-09-19-os-stop-resume.md` | One entry: *"something stoped the os lets continue again"* — crash bookkeeping |
| `2026-09-21-harness-app-fact.md` | Headed `NOT VERBATIM — relocated agent note` (coverage §8b). Agent-authored, deliberately relocated out. **Zero goals by construction** |
| `2026-09-22-senior-inspection-requirement.md` | The inspection report was produced and merged (`f1e3d648`/`1ada41d0`/`4cd365e9` → `c70086ee`) |
| `2026-09-23-fix-wave-completion-merge-and-rescan.md` | *"do the remaining … merge … scan for weakness"* — the process rule, discharged (`1ada41d0`, `a3a4912a`, `5e7e447c`) |
| `2026-09-24-ci-gates-via-gh.md` | Superseded twice: 09-25 GitLab switch (`56b40abe`), then D-035 back to GitHub Actions (`ddbdef18`) |
| `2026-09-24-follow-all-verbatims.md` | A process rule, recorded **done (active)** |
| `2026-09-29-session-crashes.md` | Self-declared *"NOT extracted from the chat store"* crash bookkeeping; its durable output is working practice already applied |
| `2026-09-28-notes.md` | Two entries: a `.` and *"Initial code-only Graphify indexing"* with a `.` |
| `2026-10-09-notes.md` | Single entry: *"report"* |
| `2026-10-02-notes.md`, `2026-10-06/07-notes.md` | 6 operator blocks total; all process (*"all of them are dead"*, *"use nested subagents"*, *"the agent inside ci cd is hiting opencode-zen but it must hit opencode in alias oc"*). The last is a real defect report but names a GitLab-CI config that D-035 retired; recorded under **C6** |

### Read, yielded goals, already recorded as done by earlier cycles (not re-listed)
`2026-09-03`, `2026-09-04`, `2026-09-06`, `2026-09-07` (the 8,462-char single-paragraph framework
vision at `:225` — merge, `teleframe` name, `findTF`, keyboards, Blade-for-Telegram, stages,
bot map, mini-app, loop prevention, schema-upgrade skill, non-auto-update), `2026-09-12`,
`2026-09-14` (8 demands), `2026-09-15`, `2026-09-16`, `2026-09-20` (control layer, TStore, MinIO),
`2026-09-22`, `2026-09-24` ×3, `2026-09-25`, `2026-10-01` ×2, `2026-10-02` ×2, `2026-10-05`,
`2026-10-10`.

---

## 5. Could not determine — stated plainly, not fabricated

1. **How many of the ~3,300 dispatch-prompt blocks leaked genuine operator words.** The filter is
   heuristic (marker matching). A single-word reply buried inside a prompt body would be missed.
   **I did not count these and will not guess a number.** The 137 KB figure is the residue I
   *actually read*, not a claim that it is exhaustive.
2. **Whether the operator's 2026-09-16 *"the full live app … tested against real situation"* is
   still wanted as a standing gate** or was satisfied by the one-time live bake recorded at
   coverage §2c row C7. Both readings are live. See **C5**.
3. **Whether the 2026-09-20 order to strip personal info from the published skill still stands.**
   Measured: `gitlab.pubg-sell.ir` is still present in 4 files of the installed skill
   (`SKILL.md` ×2, `references/ci-offload.md`, `references/environment-facts.md`,
   `references/operating-doctrine.md`). **I did not decide whether a private host and an MIT
   copyright line are "personal info".** It lives outside this worktree, so nothing here fixes it.
4. **Whether *"one update should udpates the database not the four of them"* (cross-account single
   update, `2026-09-09:18`) was ever built.** `src/Teleframe/Bus/UpdateDedup.php:18-21` dedups
   per-`accountId` — that is re-delivery dedup, **not** a cross-account shared-row collapse. I
   found no such seam. **Unknown, and I did not manufacture a goal from it**, because I cannot
   tell whether he meant dedup (done) or cross-account row sharing (absent).
5. **The 2026-09-14 *"nothing should be deleted until the app works"* standing posture.** Read
   literally it forbids `bin/regenerate` purges, `SafeDelete`, and the schema-update path — all of
   which the repo's gates actively exercise. It is recorded in **C2**'s neighbourhood but not
   raised as an `N*` goal, because I cannot tell whether it was a one-off safety instruction or a
   standing rule.
6. **How many *more* goals the 32 curated files contain that I have not listed.** Five parallel
   readers each reported 10–20 candidates; I kept 12 after dropping items that were either
   already-DECIDED, already-done-with-evidence (and recorded elsewhere in `.brain/`), pure process,
   or unreadable as a predicate. **The drop count is a judgement, not a measurement.**

---

## 6. Provenance and honesty notes

- **No goal here was invented to fill space.** A file yielding nothing is recorded in §4 with its
  reason; that is the finding, not a gap in the work.
- **No `already-done` claim was taken on trust.** Every one names a file path, line, or commit that
  was measured in this worktree. Where a reader *claimed* done and I could not verify it, I
  downgraded it to `unknown` (see the stage→Laravel-web return-route flag and the keyboard
  injection-prevention property, both left unverified and therefore not listed).
- **Conflicts are surfaced, never resolved.** C1 is a scheduling hazard; C2/C3/C5 are genuine
  contradictions between two of the operator's own orders or between an order and the repo's rules.
  Each names what would have to be true for one side to win.
- **Credential hygiene.** Two redacted credential-shaped blobs confirmed in place at
  `.brain/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md:83` and `:94` (SEC-1/2,
  redacted 2026-09-25). **No credential value was read, printed, or reproduced anywhere in this
  index.** No `.env` was opened.
- **This index changes nothing.** It is one new file. No source, test, schema, config, or any other
  `.brain/` file was modified. Nothing was committed or pushed.