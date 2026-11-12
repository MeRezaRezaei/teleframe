L2 read-only OPTIONS lane in /home/me/Documents/projects/teleframe. NARROW SCOPE: the documentation-contradiction cluster. These were found but never priced. Be fast — this cluster is mostly cheap wins and the value is in correctly scoping them.

CONTEXT: read `.brain/evidence/2026-10-11-defect-hunt-full-ledger.md` — the section "WAVE 2 · LANE H: Docs-vs-code contradictions (ae9b1246)" ONLY. Do not read the rest of the ledger. The four headline items:
- **A1 CRITICAL** — `docs/usage/store-backup.md:97,98,101,109-110,144,145,146` and `integration.md:815` all instruct `php artisan teleframe:tstore put … --passphrase=…` and `php artisan teleframe:backup run … --passphrase=…`. **The code DELETED that option deliberately** (`TstoreCommand.php:61-82`, `BackupCommand.php:59-65` accept only `--passphrase-file=` and `--ask-passphrase`), and the removal is documented in the very file the doc tells you to contradict: `TstoreCommand.php:761-769` says argv "is world-readable in /proc and lands in shell history, CI logs and process listings, so a secret passed there is a leaked secret", and names the sibling BackupCommand as having the same defect. Harm: the reader pastes a VAULT PASSPHRASE into shell history and `ps` output — the exact leak that was closed — then gets a hard failure, so the "fix" is to re-add the flag.
- **A2 CRITICAL** — `README.md:181-183` says the package "ships no Passport HTTP endpoints… no Passport controller anywhere under src/Laravel/Http/, and DashboardRoutes::register() contains zero Passport entries… you must wire the host routes yourself." It ships `src/Laravel/Http/Controllers/Dashboard/PassportController.php` (35,335 bytes) and `DashboardRoutes.php:116-118,120,163` registers four. "The package's only route registrar" is also false — `TeleframeServiceProvider.php:963,979` are `Route::` macros. §4 is titled "Passport host routes are yours to write". **This is the SAME SUBSYSTEM as the passport Critical auth finding.**
- **A3 CRITICAL** — `README.md:94-97` says "266 tf_* tables, 53 carrying a FOREIGN KEY, 213 carrying none — so the mirror does not in fact guarantee orphan-free facts." The artefact README cites as its source, `docs/schema/mirror-relation-graph.md:35-37`, says 261 tables, 260 with >=1 FK, 1 with none. The generator warns at `:19-24` that `grep "->foreign("` cannot reproduce this — which is exactly how README's numbers were obtained. **The answer is backwards.** A third source, `null-fk-inventory.md`, independently measures 34 relation columns with no FK, so BOTH numbers are wrong and the real answer is neither.
- **A4 CRITICAL** — `docs/schema/endpoint-coverage.md` is a `<!-- GENERATED FILE -->` and is STALE: it states root-fact=0, unmodelled=163, "0 update* ctors". Measured through the same `EndpointCoverage::classify()`: root-fact=11, unmodelled=152, 18 update* ctors. **The shipped gate confirms it: `php bin/generate-endpoint-coverage.php --check` prints "STALE… does not match a fresh classification. EXIT=1".** Both files clean in git => COMMITTED DRIFT. This is the project's declared backlog instrument — "so an absence is always a LABEL, never a silence" — under-reporting by 11 ctors.
Plus 16 MAJOR items (B1 notify rate limits claimed unenforced but enforced; B2 backup driver default `memory` vs actual `telegram`; B3 strike counter documented as in-memory but is in Redis; B4 CHANGELOG calls 5 config keys "genuinely-read" while 5 are read by nothing AND the honesty gate `ConfigKeyRegistry.php:211-220` is seeded wrong; B5 model-build-order headline "47" is now 16; B6 my own earlier artifact's counts are wrong; B7 integration.md tells readers to distrust a CORRECT doctor message; B8 handlers.md allow-list block shows `help.*` as a read prefix that the code EXPLICITLY REFUSES; B9 SUPPORT.md wrong repo/binary/PHP floor; B10 PR template gates on non-existent `composer analyse`; B11 bug report template hands users a class that does not exist; B12 AGENTS.md claims the regen gate is not invoked by any workflow while it is; B13 docs/ingest.md cites a 637-migration tree that does not exist; B14 backup.md uses the wrong channel prefix `teleproto-backup:`; B15 a skill file points generators at a nonexistent path; B16 two docs give opposite column counts for the same table) and 23 MINOR items.

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a DB. READ-ONLY. You MAY run `php bin/generate-endpoint-coverage.php --check` (it is a --check/--no-write mode) but NEVER the writing mode. Bound every command `timeout -k 5 <secs> <cmd>`; exit 124 is a named failure. Do NOT run the test suite.

DELIVERABLE:
1. **VERIFY which of the 24 items are STILL TRUE at current HEAD** — the hunt is a day old and the tree moves. For each, one line: still-true / fixed-since / wrong. This is the most valuable output; a plan built on stale items is waste.
2. For A1: what is the CORRECT text, and is there any risk that a host genuinely depends on the documented `--passphrase=` form? (Check `docs/` for anything that documents it as supported, and whether any test or script passes it.)
3. For A2: what is the correct text? Does the README need to point at the shipped routes or at documentation for them? Is there a security angle — does telling an integrator "no controller ships" cause them to hand-roll routes that COLLIDE with the shipped ones and lose the nonce/session binding?
4. For A3/A4: A4 has a `--check` gate that is already red — is running the GENERATOR the fix (and does the generator also need a --check wired into CI, since it apparently is not)? For A3, which of the three sources is authoritative, and should the README number be generated rather than written?
5. **Which of these are generated artifacts that should NEVER BE HAND-EDITED** — for each, name the generator command that produces it. That distinction determines whether the fix is "edit the file" or "fix the generator or the input".
6. **SCOPE AND SEQUENCE**: group the 24 into (a) pure wins — wrong doc, correct code, one-line text edit, zero risk; (b) needs a generator change or a --check wired into CI; (c) genuinely ambiguous and needs the operator's decision. Then give a recommended order, and name any item where you would NOT trust your own verification.

Mark UNVERIFIED claims explicitly. Do not fix anything — this is an options brief.

I'll start by reading the specified ledger section, then verify each item at current HEAD.

Now verifying each item at HEAD.

A4 is fixed since the hunt. Continuing verification of B items.

Verification complete. Here is the options brief.

---

# OPTIONS BRIEF — documentation-contradiction cluster (Lane H)

**HEAD:** `13898639`. Read-only, nothing staged, nothing written outside `/tmp/opencode/`. No migrations, no `artisan teleframe:*`, no DB, no suite.

---

## 1. FRESHNESS VERDICT — which of the 24 surviveThe hunt is from2026-10-11; HEAD is one commit past the pricing commit. **Two items have moved.**

| # | Item | Verdict at HEAD | Evidence |
|---|---|---|---|
| **A1** | `--passphrase=` in docs | **STILL TRUE** | 8 doc hits: `docs/usage/store-backup.md:97,98,101,109,144,145,146`, `docs/usage/integration.md:815`. Code still `passphrase-file`/`ask-passphrase` only. |
| **A2** | README "no Passport controller" | **STILL TRUE — and wider than reported** | `PassportController.php` = 35,335 B. Routes at `DashboardRoutes.php:116,117,118` + `182,184` (anonymous pair). `Route::telegramWebhook`/`telegramWeb` macros at `TeleframeServiceProvider.php:963,979`. |
| **A3** | README table/FK counts inverted | **STILL TRUE — and A3's own cited source is ALSO stale** | `bin/generate-relation-graph.php --check` → **`STALE`, EXIT=1**. The doc README quotes is no longer reproducible. |
| **A4** | endpoint-coverage.md stale | **⚠️ FIXED SINCE — drop it from the plan** | `--check` now prints `current`, **EXIT=0**. Regenerated in `1af58d3d`. File now reads root-fact=11, unmodelled=152, 175 ctors, 18 update-ctor entries — exactly the ledger's measured values. |
| **B1** | Notify budgets "not enforced" | STILL TRUE | `NotifyService.php:96` `$enforceBudgets = true`; `:380` calls `guardBudgets()`. README:220-221 unchanged. |
| **B2** | backup driver default `memory` | STILL TRUE (2 sites) | `config:461` → `telegram`. `docs/backup.md:92` and `docs/quickstart.md:217` still say `(default)`. |
| **B3** | strike counter "in-memory" | STILL TRUE — ledger path is stale | File moved: `src/Teleframe/**Bus**/IngestConsumer.php` (ledger said `Teleframe/Ingest/`). Redis at `:521,523,524,543`. `docs/bus.md:96-100` unchanged. |
| **B4** | CHANGELOG "genuinely-read" keys | STILL TRUE — confirmed both halves | Both `AmqpUploadQueue` sites pass only host/port/vhost/user/pass; queue falls back to literals at `AmqpUploadQueue.php:97-101`. Registry lists all five under READ. |
| **B5** | model-build-order "47" | STILL TRUE, magnitude drifted | Ledger said 16; **I measure 17 unbound** (265 declared / 251 model files / 248 bound) using the doc's own command. Doc claims 47. |
| **B6** | decomposition-footprint counts | STILL TRUE, drift grew | Doc says 261/2032/467; `mirror-shape.json` `_provenance` now says **257/2021/459**. |
| **B7** | integration.md distrusts correct doctor | STILL TRUE | `DoctorCommand.php:54` says `TELEGRAM_API_ID/HASH`, `:137` says `TELEGRAM_BOT_TOKEN`, matching `config:84-85`. Doc:497-507 asserts the opposite. |
| **B8** | `help.*` shown as read prefix | STILL TRUE | `READ_ONLY_PREFIXES` = `updates./contacts.get/channels.get/photos.get` only. `help.*` is 14+ exact names at `:111-125`. Doc:434-435 shows it as a prefix. |
| **B9** | SUPPORT.md wrong repo/binary/PHP | STILL TRUE | `teleproto` ×4, `vendor/bin/teleproto doctor`, "PHP 8.2+" while claiming CI matrix `8.2, 8.3, 8.4` — but composer requires `^8.3`, CI runs 8.3/8.4. |
| **B10** | PR template `composer analyse` | STILL TRUE | scripts: `test, stan, smoke, guard, reap, verify, warm, e2e`. No `analyse`. |
| **B11** | bug_report.yml `Teleproto\Facades\TP` | STILL TRUE | 7 aliases are `TF, Teleframe, TStore, Notify, StoreBackup, TelegramApp, Passport`. Also offers PHP 8.2. |
| **B12** | AGENTS.md "not invoked by any workflow" | STILL TRUE | `regen-gates.yml:113-117` `on: push/pull_request/workflow_dispatch`; `regen-idempotence` job runs unguarded (`grep -n "if:"` → one hit, in a comment at :748). |
| **B13** | ingest.md "637-migration generated mirror" | STILL TRUE | `src/Schema/Generated/migrations` absent; `Generated/` has only Data/Events/Factories/Models/Requests/Validators. |
| **B14** | `teleproto-backup:` prefix | STILL TRUE | `TelegramVault.php:45` = `teleframe-backup:`. `docs/backup.md:30,66` still `teleproto-backup:`. |
| **B15** | skill points at `schema/methods-mtproto.json` | STILL TRUE | Generator root is `dirname(__DIR__).'/src/Schema'`. Skill `SKILL.md:38-41` still says bare `schema/…`. |
| **B16** | 55 vs 57 columns | STILL TRUE, resolved | `mirror-shape.json` → **57**. `model-relation-gap.md:69` says 55; `null-fk-inventory.md:553` says 57. |
| **C1** | guard claims dangling coverage | STILL TRUE | `scan-credentials.php:102` is the *only* `dangling` hit — the comment itself. No slot in the summary. |
| **C2** | text truncation count never printed | STILL TRUE | `$truncatedFiles` at `:778` (init), `:830` (increment) — never read again. Binary count IS printed. |
| **C4** | `docs/decisions.md` cited, D-035 elsewhere | STILL TRUE | 3 citations in `check-public-surface.php` (:23,:49,:419). D-035 is at `.brain/decisions.md:993`. |
| **MIN×23** | the 23 minor items | **MOSTLY STILL TRUE, 4 now WRONG** | ✗ "`teleproto` appears ZERO times in `src/`" → **2 hits** (`Schema/Generator/TeleframeSchemeLoader.php:19`, `Schema/skills/README.md:29`). ✗ "`php teleframe:tstore` binary doesn't exist" → `bin/teleframe` **does** exist. ✗ "`archive.exclude` does NOT drop `schema/`" → **correct, `schema/` is genuinely absent from the exclude list**. ✗ "gitlab ships 2 stages and 5 jobs" → file has 1 stage (`publish`), not 2. Everything else spot-checked holds (README→`docs/superpowers/specs/` still dangling, `user_lookup_field` still documented in integration.md:374 while `config/passport.php:90` says it was deliberately removed). |

**Two items require re-scoping, not just fixing:**
- **A3** — you cannot fix README's number from the artefact README cites, because that artefact's own gate is red. Two `--check`s, not one.
- **B5** — the correct number is 17, not the 16 the ledger recorded. The tree moved (a new migration landed).

---

## 2. A1 — correct text, and is any host depending on it?

**No host can depend on it. Verified, not inferred.**

```
grep -rn -- "--passphrase=" --include=*.php --include=*.sh --include=*.yml --include=*.md .
```
returns exactly **two** hits outside the three offending doc files: the `TstoreCommand.php:762` comment *explaining the removal*, and the ledger itself. **Zero** hits in `examples/`, `bin/`, `.github/`, `.gitlab-ci.yml`. No test, script, CI job or example passes it. The form has been dead since the option was removed; nothing in-repo ever caught up.

**And the repo already contains the correct text, in the sibling file.** `docs/backup.md:199`:

> `**Passphrase handling**: env `TELEFRAME_BACKUP_PASSPHRASE`, `--passphrase-file=PATH`, or a hidden prompt — NEVER `--passphrase=` (argv is visible in `ps` and in shell history); never logged or echoed.`

So this is not "figure out the right answer" — it is "propagate the answer that `docs/backup.md` already gives." The fix for `store-backup.md` and `integration.md` is a **copy of existing in-repo prose**, which is the lowest-risk kind of doc edit available here.

Correct substitutions, three ladders:

| Doc line | Replace `--passphrase=…` with |
|---|---|
| `store-backup.md:97,101` (tstore put/verify) | `--ask-passphrase` (env `TELEGRAM_TSTORE_PASSPHRASE`, or `--passphrase-file=PATH`) |
| `store-backup.md:98` (tstore get) | `--ask-passphrase` |
| `store-backup.md:109` (options list) | `--passphrase-file=`, `--ask-passphrase` — and **delete** the trailing sentence "The passphrase may come from env `TELEGRAM_TSTORE_PASSPHRASE` instead of the flag" (it is already covered, and "instead of the flag" now refers to a flag that does not exist) |
| `store-backup.md:144-146` (backup run/restore/verify) | `--passphrase-file=PATH` (backup has **no** `--ask-passphrase`; its interactive path is `BackupCommand.php:567`, a hidden `secret()` prompt) |
| `integration.md:815` | same as the three above — note this row is a **single summary table cell** carrying three commands, so it needs a compact form, not three lines |

⚠️ **Trap worth naming:** `tstore` has `--ask-passphrase`; `backup` does not — `BackupCommand.php:62` declares only `--passphrase-file=`. A copy-paste fix that adds `--ask-passphrase` to the backup examples would introduce a *new* doc-vs-code contradiction of the same shape. Fix the two blocks separately.

**Residual risk: none for in-repo.** The only exposure is a host that copied the old examples into its own runbook before the removal — that host is already broken today and gets a clearer error after the fix.

---

## 3. A2 — correct text, and the security angle

**The correct text already exists, twice, in the same repo.** `docs/telegram-passport.md:96-108` documents `DashboardRoutes::register()` and tabulates all three routes with names, methods and behaviour; `docs/usage/passport.md:13-21` describes the nonce/session binding. `docs/usage/integration.md:723` repeats the **same false claim** as README §4 — so this is a **3-site** fix, not 1. That is the highest-leverage fact in this section: the fix is not authoring prose, it is deleting a claim that three files make and two other files refute.

**Yes — there is a real security angle, and it is worse than "duplicate routes."**

Read what the shipped routes actually do, from `DashboardRoutes.php:110-118`:

> *Same group middleware as everything else, so the host's own `auth` guard applies: a passport login can only be STARTED from an authenticated Laravel session, which is what the one-time nonce is bound to. **The callback stays in the group on purpose — the credentials are tied to the session that started the trip.***

An integrator who reads README §4 and hand-rolls routes gets three things wrong, in ascending order of severity:

1. **Duplicates** — cosmetic, Laravel last-wins, possibly silent.
2. **Loses the `auth` guard binding** — the nonce's `sessionUserId` is *consumed and checked* against the presenting session inside `PassportLoginService::login()` (`passport.md:11-14`: *"refuses unless the consumed nonce's user id matches the presenting session"*). Hand-rolled routes that call the facade directly without the guard skip the *enforcement point*, not just the middleware.
3. **Loses the anonymous-login rate limit.** `registerAnonymousPassportRoutes()` (`DashboardRoutes.php:163-185`) applies `loginRateLimit()`, default `10/min` **per IP**, on both anonymous routes including marker minting. A hand-rolled `passport/login/*` pair has **no ceiling at all** — it becomes an unthrottled oracle for whether an arbitrary `data`/`hash` blob is a valid Telegram signature. That is a credential-guessing surface on an endpoint whose entire purpose is to accept attacker-supplied signed blobs.

Point 3 is the one to put in the fix's reasoning, because it converts A2 from "docs are wrong" into "docs remove a control." **This is the answer to your question: yes, hand-rolled routes do collide *and* they lose the nonce/session binding, and additionally the per-IP rate limit — which is the actual security cost.**

**Answering "point at the shipped routes or at documentation for them": documentation, with the call site inline.** README §4 should become ~4 lines: the package ships the routes; `DashboardRoutes::register()` registers them; name the three route names; and link `docs/telegram-passport.md §3.2`. Rationale — README is the wrong place for the route table (it already links `docs/usage/passport.md` at :85), and `telegram-passport.md` is where the table already lives. Duplicating the table into README recreates the same two-homes problem (LAW 14 §2) that made this drift possible in the first place.

**Delete outright:** `README.md:176` heading "§4 Passport host routes are yours to write", the sentences *"There is no Passport controller anywhere under src/Laravel/Http/"*, *"contains zero Passport entries"*, *"the package's only route registrar"*, and the whole `"So you must wire the host routes yourself"` instruction including its `Passport::issueNonce()` / `Passport::login($update, $sessionUserId)` recipe.

---

## 4. A3 / A4 — generators, authority, and the CI gap

**A4 is already fixed — do not re-scope it.** Confirmed above. The only residual question is §4/§5's second half:

> **Should `--check` be wired into CI? Yes — this is the one genuine gap A4 exposed.**

I grepped every workflow plus `composer.json`: `generate-endpoint-coverage.php` appears in **zero** workflows and in **zero** composer scripts. Its `--check` mode exists (`bin/generate-endpoint-coverage.php:10`), works, and is invoked by nobody. So the artefact drifted for a day with nothing red — exactly the failure the file's own philosophy ("so an absence is always a LABEL, never a silence") was written to prevent. Compare: the relation graph's generator *does* have `--check` (`bin/generate-relation-graph.php:24`), and `regen-gates.yml` exists and is live. **The pattern is already established; two `--check` modes are simply not on the existing gate.** This is category (b) below.

**A3: which source is authoritative? The generator. Neither README nor the artefact.**

Three sources, ranked:

1. **`bin/generate-relation-graph.php` — authoritative.** It is the only one that *executes* the migrations and reflects via `PRAGMA table_info` / `foreign_key_list`, and it says so at `:19-24`. Text search cannot reproduce it (FKs arrive through `linkChild()`/`participantLink()`/`factKey()` helpers) — which is precisely the mechanism that produced README's wrong number. **Its `--check` is currently RED.**
2. **`mirror-relation-graph.md` — derived, and now stale.** Says261 tables / 257 `tf_*` / 256 with FK / **1 with none**.
3. **`README.md:94-97` — hand-written, wrong, and inverted.** Says 266 / 53 with FK / **213 with none**.
4. **`null-fk-inventory.md` — hand-written, different question, also wrong.** Its 34 is *relation columns without an FK*, not tables without any FK — so it is **not a competing answer to A3 at all**; the ledger treated it as a third source and it is a fourth *measurement*, not a third *verdict*.

**So: run the generator, do not hand-edit the number, and do not copy any existing number into README.** Sequence matters:

1. `php bin/generate-relation-graph.php` (write mode) → regenerates the artefact, and its `--check` goes green.
2. Read the fresh headline counts from the regenerated file.
3. Replace README:94-97 with those numbers **and reword the conclusion** — this is not a number swap, because the current sentence *"so the mirror does not in fact guarantee orphan-free facts"* is the **inverted conclusion**. The regenerated doc's own `single-parent relations that are FK-able but carry NO constraint = 0` row is the load-bearing fact; README should cite that row, not a table/FK census.

**Should README's number be generated rather than written? Yes — and this is the structural fix.** A generated number would never have gone stale. Two viable shapes, and I'd take the second:

- *(worse)* In README, write "measured by `php bin/generate-relation-graph.php` — run it for current counts." Honest, but leaves the reader without numbers.
- *(better)* Have `generate-relation-graph.php` **also stamp its headline block into README**, or add a third thin `bin/` script that renders README's §1 numbers. Either makes README's most-cited integrity claim a function of the migrations.

⚠️ **I did not run the write mode** (you forbade it, correctly). So the current true table/FK counts are **UNVERIFIED** — I know only that they differ from both published figures, because `--check` is red. **Do not let a plan hard-code any number here until the generator has run once.**

---

## 5. Generated artifacts — never hand-edit

| Item | File | Status | Producer |
|---|---|---|---|
| **A4** | `docs/schema/endpoint-coverage.md` | `<!-- GENERATED FILE ... -->` | `php bin/generate-endpoint-coverage.php` (`--check` exists, **not in CI**) |
| **A3** | `docs/schema/mirror-relation-graph.md` | `<!-- GENERATED FILE ... -->` | `php bin/generate-relation-graph.php` (`--check` exists, **not in CI**) |
| `src/Schema/schema/mirror-shape.json` | has `_generated` + `_provenance` | `php bin/regenerate` (via `SchemaAuditCommand::pipelineSteps()`) — the **input** for B6's counts |
| `src/Schema/schema/methods-*.json` | generated | `php bin/generate-method-schema.php` / `generate-botapi-schema.php` |
| `src/{Core,Bot}/Methods/Generated/*` | generated | `php bin/generate-method-builders.php` |
| `src/Schema/skills/telegram-methods/*.md` | generated | `php bin/generate-skill-files.php` |
| `src/Core/Exceptions/Rpc/RpcErrorCatalog.php` | generated | `php bin/generate-rpc-catalog.php` |
| `src/Schema/Generated/**` | generated | `php bin/regenerate` |
| `src/Laravel/Migrations/**` | **curated dial, hand-maintained** | `php bin/regenerate --ship` — *not* generated; 60 files |

**Nothing in the A1/A2/B-cluster is a generated artifact.** A1, A2, B1-B16, C1, C2, C4 are all hand-written prose or hand-written code comments. **Only A3 and A4 touch generated files** — and both of those are *"run the generator," never "edit the file."* B6 is the interesting third case: `decomposition-footprint.md` is hand-written but **cites a generated input** (`mirror-shape.json`) by number, so its fix is to re-read the `_provenance` block, not to recompute by hand.

---

## 6. SCOPE AND SEQUENCE

### (a) Pure wins — wrong doc, correct code, one-line edit, zero risk

**12 items. All are hand-written prose contradicted by shipped code. No generator, no CI, no behaviour change.**

`A1` · `A2` (3 files: README ×1, integration.md ×1) · `B1` · `B2` · `B3` · `B7` · `B8` · `B9` · `B10` · `B11` · `B14` · `B16`

Ranking within (a), by harm-to-reader:

1. **A1** — a vault passphrase into shell history and `ps`. The leak was deliberately closed and the doc re-opens it.
2. **A2** — removes a per-IP rate limit and a session binding from a signed-credential endpoint. Three sites, two of which already contradict it.
3. **B1** — the *known-limitations* section, wrong in the direction that ships broken production.
4. **B8** — a *security-contract* section whose code block shows a prefix the code refuses.
5. **B2, B3, B7, B14** — single-site factual inversions; B3 and B2 mislead in opposite directions (B2 sends you to a volatile store; B3 makes you think you have *more* time than you do).
6. **B9, B10, B11** — stale-brand family. B10 and B11 are the "mechanically unsatisfiable / nonexistent class" pair. Trivially cheap, all three.
7. **B16** — one number, two files.

**Note the shared root cause on B9/B11/B14 and three of the 23 minors: the `teleproto` → `teleframe` rename left residue in `.github/` and in `docs/backup.md`.** One sweep fixes all of them. **A single `grep -rn teleproto docs/ .github/ README.md` is the cheap way to find the rest of that family — recommend it as step 0 of the (a) lane.**

### (b) Needs a generator run, or a `--check` wired into CI

**4 items. Each has a mechanical, already-built fix.**

- **A3** — run `php bin/generate-relation-graph.php` (write), then rewrite README:94-97 *conclusion*. Do not transcribe a number.
- **A3/A4 follow-on** — wire both `--check` modes into the existing `regen-gates.yml` (`on: push/pull_request`, matching `regen-idempotence`). Both modes already exist; both are invoked by nothing. This is the highest-leverage item in the whole cluster: it is what stops this cluster from recurring, and it is ~4 lines of YAML.
- **B6** — re-read `mirror-shape.json` `_provenance` (257/2021/459), correct two lines, and fix the downstream `261-40=221` → `258-40=218
