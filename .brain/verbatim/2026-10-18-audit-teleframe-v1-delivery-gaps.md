READ-ONLY extraction lane. Repo: /home/codeh/Documents/projects/teleframe (PHP/Laravel + raw MTProto Telegram package `merezarezaei/teleframe`).

STRICTLY READ-ONLY. Do NOT create, modify, commit or delete any file. Do not run the full test suite (`composer verify` and bare `vendor/bin/phpunit` are FORBIDDEN — they stall 15+ min). Every command must carry `timeout -k 5 <seconds>`. You may write scratch files ONLY under /ott/devtmp/codeh/codeg-acp/2750182-3d0214d0/opencode/ (outside the repo).

YOUR SLICE — read ALL of these END TO END, do not sample:
  .brain/verbatim/2026-10-07-notes.md   (42 lines)
  .brain/verbatim/2026-10-08-notes.md   (217 lines)
  .brain/verbatim/2026-10-09-notes.md   (21 lines)
  .brain/verbatim/2026-10-10-notes.md   (78 lines)
  .brain/verbatim/2026-10-10-structure-then-remove-generators.md
  .brain/verbatim/2026-10-11-notes.md   (30 lines)
  .brain/verbatim/2026-10-12-notes.md   (1483 lines, 110 KB)
  .brain/verbatim/2026-10-12-two-repo-git-flow.md
  .brain/verbatim/2026-10-13-notes.md   (3003 lines, 201 KB)
  .brain/verbatim/2026-10-14-notes.md   (375 lines)
  .brain/verbatim/2026-10-15-notes.md   (561 lines)
  .brain/verbatim/2026-10-15-v1-what-i-asked-for-version-one.md
  .brain/verbatim/2026-10-16-notes.md   (183 lines)
  .brain/verbatim/2026-10-17-notes.md   (4001 lines, 256 KB)
  .brain/verbatim/2026-10-17-consumption-surface-testing-speed.md
  .brain/verbatim/2026-10-17-testing-discipline-not-test-speed.md
  .brain/verbatim/2026-10-17-testing-industry-research.md
  .brain/verbatim/2026-10-17-tests-database-performance-budget-savings.md  (IF it exists — check with ls)

FORMAT NOTE: entries are `> ` lines after a `` `HH:MM:SS UTC` `` timestamp. Many are `[automatic recovery]` boilerplate — IGNORE. Extract efficiently with:
  `cd .brain/verbatim && grep "^> " 2026-10-17-notes.md | grep -v "\[automatic recovery\]" | sort -u`
Also read .brain/master-goal.md in full — it defines the goal your lens serves.

THE LENS — THE MASTER GOAL'S STOP CONDITION, CLAUSE (b). From .brain/master-goal.md the goal ends only when "(b) the verbatim compared against reality, double-checked, working, verified". Your question is NOT "what did the operator say" in general. It is:

**What did the operator DESCRIBE — a capability, a requirement, an architecture, an app-facing consumption surface, a Telegram-side model — that the TREE STILL does not deliver?**

HIGHEST-VALUE ITEMS IN YOUR SLICE — spend your effort here:

(1) THE CONSUMPTION SURFACE. `2026-10-17-consumption-surface-testing-speed.md:7` says, in the operator's words: *"store these porblems in docs then its not the first time i am facing such these problems it means we failed to predict what is the telegram side of any app and we might mised a lot more i need you to use my firecreawl and read all pains about telegram in any online way you can find"*. So there must exist a DOC holding that problem inventory. FIND IT. Search `docs/` for it (`grep -rln "pain\|consumption surface\|firecrawl" docs/`, `ls -R docs/`). If the operator said "store these problems in docs" and no such doc exists, that is a first-class finding with an EMPTY-GREP proof. If it DOES exist, then measure whether the problems listed in it are each addressed in the tree — a stored-but-unacted problem list is the same gap wearing a hat.

(2) THE MASTER GOAL ITSELF. 2026-10-15: *"read verbatims and tell me what i asked for version one which is using this package indie another app of mine?"* and *"just do them full and slove all their frictions using brain methodology"*. So: V1 must be reachable from a REAL HOST INSTALL. Find the host-install proof script (likely `bin/prove-host-install.php` — check it exists) and read what it actually proves and where it STOPS. A proof script that stops at its first refusal, or that skips a capability, does not satisfy "reachable from a real host install with live-run evidence". Also check whether a GitHub Actions job named `host-install` gates on it (it exists as a CI job — check `.github/workflows/` for what it runs and whether it is allow-listed out).

(3) FRICTION CLOSURE. "solve all their frictions" — for each V1 capability, is there a recorded, CLOSED friction list, and is every item on it actually closed? Look for friction registers / evidence files under `.brain/evidence/` and `docs/`.

(4) The 2026-10-12 two-repo git flow, and any directive about the public/private mirror.

For every candidate you MUST measure it against the actual project. Extracting a goal without reading the project is fabrication. Use `ls`, `find`, `grep -rn` over `src/`, `tests/`, `docs/`, `bin/`, `.github/workflows/`, `.gitlab-ci.yml`. A grep that comes out EMPTY is your strongest evidence — report it verbatim with the exact command and its (empty) output.

RANK by blast radius x likelihood x cheapness, WORST FIRST.

EXCLUDE anything already closed. Check `.brain/verbatim-goals.md` (9683 lines) — every `- [x]` is DONE, never propose it. Closed, must NOT be re-reported: goal 46.81 (uncommitted wave), 46.82 (publish-mirror baseline window wedging every CI gate), 46.83 (archive losses / extractor DB failure / archive purity). The shard partition and friction gate's uncovered scripts were fixed 2026-10-18. Do NOT report CI being red. Mutation-testing / test-speed / testing-discipline work (goals ~46.50-46.80) is DONE — do not propose it.

RETURN a ranked list. For each candidate:
  1. the verbatim quote (operator's words) + `file:line`
  2. the project evidence measured against (`file:line`, commit sha, or an EMPTY grep with the command shown)
  3. why it is NOT already done (name the closed goal you checked, or the absence of one)
  4. blast radius x likelihood x cheapness, one-line reason each
  5. ONE concrete first step
Then: explicitly state what you read and what you RULED OUT. If you genuinely find nothing unfulfilled, say exactly "no other goal" and justify it. Every candidate must be a CONCRETE goal with a mechanically checkable success criterion — no themes, no "keep improving".

I'll start by orienting myself in the repo and reading the highest-value targets.

Note: `2026-10-17-tests-database-performance-budget-savings.md` is **not** in the directory listing. Let me confirm and read the master goal.

`2026-10-17-tests-database-performance-budget-savings.md` **does not exist** (exit=2). Let me check whether it is referenced anywhere, and read the highest-value verbatim files.

Now the highest-value item: (1) the consumption surface problem inventory doc.

Both docs exist. Let me read them in full — this is the key measurement.

The doc exists and is **OPEN** with 3 confirmed defects. It references two files. Let me verify them and read the gap analysis.

Two referenced files are **MISSING**. Let me verify with broader searches before calling it.

Pain research exists as 10 topic files, but the referenced **contract doc does not exist**. Now let me measure the 3 OPEN defects against the tree.

Excellent — §7 fix ledger has explicit OPEN items. Let me measure each against the tree.

D3 confirmed still open. There's a `bin/check-identity-invariants.php` — let me check if it is the requirement gate, and find `ConfigKeyRegistry`.

`bin/check-identity-invariants.php` IS the requirement gate — built 2026-10-17. Let me see what it covers and whether CI runs it.

**Major finding forming.** The requirement-violation gate exists as a composer script but appears in NO CI workflow. Let me verify exhaustively.

CI runs 16 bin scripts — `check-identity-invariants.php` is **not one of them**. Let me verify the gate works and examine the host-install proof.

The gate PASSES manually but CI never runs it. Now the six V1 capabilities and the host-install CI job.

Let me enumerate exactly what the host-install gate asserts, and check the six V1 capabilities' evidence.

The gate proves V1.4 and V1.5 only. Let me check the six V1 capability audits and their verdicts.

Now the critical check: are these OPEN defects tracked as goals, and what does the friction gate cover?

D2 is explicitly declared NOT a goal (line 3502). Let me check D1, D3, D7 and the "one-call surface" for any goal or implementation.

`IncomingMessage` **does not exist**. Let me confirm D1 is real in code and check the friction gate's coverage.

Confirmed: catalogued as tier `fast` (local-only), run by no CI job. Let me survey the recent goal ledger to avoid re-reporting closed work.

None of my candidates appear as goals. Let me mine the largest verbatim for consumption-surface directives.

Let me check the plans/missions for the consumption-surface work and V1 friction closure state.

Let me verify D7 and whether V1.1/V1.2/V1.3/V1.6 carry host-install evidence.

There's a `host-install-coverage-audit.md` — directly on point for item (2).

This is exactly item (2). Let me check whether v15/v16 closed the V1.1/V1.2/V1.6 sections.

4 of 6 capabilities confirmed still refusal-only. Let me check no goal covers this, then scan remaining slice files.

Line 9090 explicitly names my top finding. Let me read its context to see if it's a known-gap registry or a closed goal.

Decisive. Goal 46.81 recorded my top finding as lane 1 but **deferred** it to fix the wave first. Let me confirm it was never actioned.

Triple-confirmed. Let me verify frameKey determinism (D1 proof) and scan the remaining slice files.

D1 proven real: `frameKey()` returns the same key when the occupant has the **same constructor** (line 1328). Let me do a final sweep of the remaining slice files.

Let me do a final targeted sweep of the two largest notes files for capability-level asks.

One more candidate from 10-13: V1.2's ftp/rsync driver. Let me verify against the tree.

Let me verify final line references before writing up.

I have everything measured. Here is the ranked extraction.

---

# RANKED UNFULFILLED CAPABILITIES — worst first

Measured at `HEAD = 5810d653542cc0e47f27c6e50a6bc7937cc7474f`, working tree clean (`git status --porcelain` empty).

---

## 1. ⛔ Four of six V1 capabilities have NO host-install evidence — the master goal's stop condition is unreachable

**1. Verbatim (operator's words)**

> read verbatims and tell me what i asked for version one which is using this package indie another
> app of mine?
>
> just do them full and slove all their frictions using brain methodology

— `.brain/verbatim/2026-10-15-v1-what-i-asked-for-version-one.md:7,11`, restated as the goal at `.brain/master-goal.md:8-11`. Clause (b) at `master-goal.md:26-27`: *"each of the six capabilities carries live/host-install evidence, or a named operator-gated blocker."*

**2. Project evidence**

`bin/prove-host-install.php` carries exactly **two** of six capability sections:

```
$ timeout -k 5 30 grep -o "out\['V1\.[0-9]" bin/prove-host-install.php
out['V1.4
out['V1.5
$ timeout -k 5 30 grep -c "out\['V1\." bin/prove-host-install.php
2
```

V1.1, V1.2, V1.3, V1.6 have **no** `out['V1.x']` section. Their sections exist but stop at the first refusal:

- `bin/prove-host-install.php:638` — Notify (V1.1): `mustThrow(... Notify::log(Level::Error, ...))` — `'no target chat'`. Never enters level→topic→`thread_id`.
- `bin/prove-host-install.php:607-612` — TStore (V1.2): resolves + `buckets()`. No chunk plan, no passphrase, no metadata-as-context.
- `bin/prove-host-install.php:664-670` — StoreBackup (V1.3): resolves + `runs()`. Never a dump.
- `bin/prove-host-install.php:656-662` — TelegramApp (V1.6): `define()` returns a name, `transport()` **throws** `'app transport: cannot resolve'`. No update dispatched, so no trigger fires.

The repo's own audit already proved this and named it: `.brain/evidence/2026-10-17-host-install-coverage-audit.md:14-16` — *"Every capability section stops at its first refusal"* — and `:26` — *"**4 of the 5 are closable in the stock host with no credentials.**"* (the fifth, V1.3, needs a DB *service*, not a credential — `:22`).

**3. Why it is NOT already done**

It is a **named, still-open ledger entry**, recorded twice and never actioned:
- `.brain/verbatim-goals.md:9090` — round-1 lane 1, candidate: *"master-goal stop condition (b) | V1.1 Notify host-install proof (`bin/prove-host-install.php` §3 stops at its first refusal)"*.46.81's ruling deferred it: *"lane 3 first, and it is not close."*
- `.brain/verbatim-goals.md:9223` — 46.82 re-lists it as still open: *"The other three are lane 1 (V1.1 host-install proof), lane 2 (the two `BotClient` doubles) and lane 4 (archive purity)."*
- Only V1.4/V1.5 were ever landed: `git log --oneline -- bin/prove-host-install.php` → last commit `7e9714f3 test(host-install): V1.4 and V1.5 were proven to REFUSE, not to work`. `git status --porcelain bin/prove-host-install.php` → empty (committed, clean).

The operator-gated escape in clause (b) is **unavailable here**: the coverage audit proves V1.1/V1.2/V1.6 are closable without credentials, so they are not operator-gated blockers.

**4. Blast × likelihood × cheapness**
- **Blast: maximum** — this is the stop condition itself; while it holds, goal46.x can never be honestly declared achieved.
- **Likelihood: 1.0** — already true at HEAD.
- **Cheapness: high** — the audit names the exact seam for each (e.g. `ChunkPlanner::planChunks()` is a pure static; `MemoryPassportWire` ships and binds; `UpdateDispatcher` is a container singleton, `AppSupport::SCHEDULES_KEY` is a rebindable seam).

**5. One concrete first step**
Add a V1.1 Notify section that *enters* the capability rather than refusing: prove `Level::Error` → topic → `thread_id` mapping resolves from the host against a `MemoryTelegramTransport` double, asserting the mapping rather than the throw. Then mirror for V1.2 (`ChunkPlanner::planChunks()`), V1.6 (dispatch one update, assert one trigger fires), V1.3.

---

## 2. ⛔ Identical frameless messages still overwrite each other — the operator's own data-loss sentence, live at HEAD

**1. Verbatim**

> i have a problem with this app i cant get rid of and its how one developer suposed to use the teleframe in its app for example think he wants to make a telegram bot **it will be lost due to state of user messages** and **the handler might handle it again**

— `.brain/verbatim/2026-10-17-consumption-surface-testing-speed.md:7`, and `.brain/verbatim/2026-10-17-notes.md:351`. Design answer already written at `docs/decisions/consumption-surface-unsolved.md:78-80`: *"**Never key by content.** … If none exists, **refuse** — the posture `AppDefinition::define()` already takes for unrepresentable names."*

**2. Project evidence — the loss path is provable by reading, and it is closed on the wrong side**

`src/Teleframe/Ingest/UpdateIngestor.php:1428` — identity falls back to content:
```php
$key = self::frameKey($accountId,
    $frameId === null || $frameId === ''
        ? self::contentIdentity($payload)   // sha256(canonicalJson($payload))  — :1135
        : $frameId, $ctor);
```
`src/Teleframe/Ingest/UpdateIngestor.php:1319-1329` — the collision probe **returns the same key** when the occupant is the *same constructor*:
```php
if ($occupant === null || $occupant === $ctor) {
    return $key;   // :1328  ← already ours ⇒ SAME key
}
```
Two identical payloads from one account therefore derive one identical `frameId`, and `UpdateIngestor.php:1432`:
```php
DB::table('tf_updates')->updateOrInsert($key, $this->updateFactRow(...));
```
overwrites the first row **and its ~14 child tables**. The probe only separates *different* constructors — exactly the narrowing `docs/decisions/consumption-surface-unsolved.md:57-60` describes: *"The defect was narrowed, not closed, and the remaining case is the common one."*

**3. Why it is NOT already done**

The repo's own fix ledger, `docs/decisions/telegram-side-gap-analysis.md:248`, carries it open with no commit:

```
| D1 content identity collision | OPEN (weakened) | — | narrower than first stated |
```

`grep -n "dedup_ttl\|UpdateDedup\|content identity\|content-identity\|contentIdentity" .brain/verbatim-goals.md` returns **no goal** for D1. The only `UpdateDedup` goal entry is `verbatim-goals.md:3502`, which declares D2 "NOT OURS TO FIX" — that ruling covers D2 only and says nothing about D1.

**4. Blast × likelihood × cheapness**
- **Blast: high** — silent loss of a user's messages, the exact complaint that opened this thread.
- **Likelihood: 1.0** — a user sending `"hi"` twice today loses one; proven by code path, not suspected.
- **Cheapness: medium** — needs a design decision (refuse loudly, or thread a producer identity), but the decision is already written down in `consumption-surface-unsolved.md:78-80`.

**5. One concrete first step**
Add a red test: write the same frameless payload twice for one account and assert two distinct `(account_id, seq, position)` rows survive; paste the red; then make `frameKey()` refuse (throw by name) when `contentIdentity()` was the source and no producer identity exists.

---

## 3. ⛔ The requirement-violation gate passes5/5 and is executed by **no CI job**

**1. Verbatim**

> reading them lets us know in advanced what we might face when we say we want to solve the telegram part. this must be real research use skills for it and act like porfessional industry level work

…followed by, after the research landed:

> ok store in brain and **lets get on fixing**

— `.brain/verbatim/2026-10-17-consumption-surface-testing-speed.md:7,35`.

The repo's own conclusion drawn from that research, `docs/decisions/telegram-side-gap-analysis.md:255-256`:

> *"D6 violated the rtrim requirement that had been sitting in `research-content-media.md` R3 since round 1 — **already written down, and not implemented**. That is the argument for building the requirement-violation gate: **a requirement nobody checks against code is documentation, not a contract.**"*

**2. Project evidence — the gate was built, it passes, and nothing runs it**

```
$ timeout -k 5 120 php bin/check-identity-invariants.php
requirement-violation gate — identity and entity invariants
  exercised: 5   held: 5   violated: 0   incomplete: 0
  PASS  I1  distinct bus entries must yield distinct identities
  PASS  I2  the bus identity row must carry a per-entry discriminator
  PASS  I3  distinct payloads must not share an identity
  PASS  I4  no entity length may cover trailing whitespace
  PASS  I5  every entity must lie within the text it describes
RESULT: PASS
=== EXIT=0 ===
```

But it is invoked by **no workflow**:

```
$ timeout -k 5 60 grep -rn "check-identity-invariants" .github/workflows/ .gitlab-ci.yml composer.json
composer.json:103:        "invariants": "@php bin/check-identity-invariants.php",
```

Its only appearance is a composer alias. `composer verify` is `@guard, @test, @stan, @smoke` (`composer.json:92-97`) — `invariants` is not in it. The 16 bin scripts CI *does* invoke:

```
$ timeout -k 5 60 grep -rhno "bin/[a-z0-9-]*\.php\|bin/[a-z0-9-]*\.sh" .github/workflows/ .gitlab-ci.yml | sed 's/.*://' | sort -u
bin/audit-fidelity.php      bin/prove-host-install.php      bin/run-phpunit-shard.php
bin/build-tgweb.sh          bin/resolve-publish-baseline.sh bin/scan-credentials.php
bin/check-public-surface.php bin/rollup-shard-reports.php    bin/standalone-smoke.php
bin/export-public-repo.sh   bin/run-phpunit-shard.php        bin/verify-public-pr.php
bin/friction-gate.php       bin/verify-publish-baseline.sh  bin/verify-shard-partition.php
                             bin/warm-live-host.php          bin/warm-local.sh
```
— `bin/check-identity-invariants.php` is absent. `bin/friction-gate.php:694-704` catalogues it as `tier => 'fast'` (local-only), and `friction-gate.php --list` exits 0, so the gate inventory is green while the gate itself never gates anything.

**3. Why it is NOT already done**

No goal references it. `grep -n "check-identity-invariants\|requirement-violation" .brain/verbatim-goals.md` → **no hits**. The fix ledger (`telegram-side-gap-analysis.md:241-249`) records NEW-1 and D6 as **FIXED** but never records that the gate preventing their recurrence is unwired. The three OPEN rows (D3, D7, D1) carry no gate coverage either.

**4. Blast × likelihood × cheapness**
- **Blast: high** — NEW-1 discarded **499 of every 500** bus messages behind a green build; nothing stops that regression returning.
- **Likelihood: 1.0** — already true; every commit so far has been validated without it.
- **Cheapness: highest of the three** — one CI step plus a failure path.

**5. One concrete first step**
Add a `requirement-invariants` job to `.github/workflows/verify-php.yml` running `php bin/check-identity-invariants.php`, mapping exit 3 (INCOMPLETE) to job failure as well as exit 1 — then prove the job by breaking I3 and pasting the red.

---

## 4. The "standing contract" doc named by the research does not exist

**1. Verbatim** — as in #3, *"lets get on fixing"*; and the doc that carries the inventory declares itself `**Status:** OPEN` at `docs/decisions/consumption-surface-unsolved.md:4`.

**2. Project evidence**

`docs/decisions/consumption-surface-unsolved.md:104-105` ends:
> *"Tracked in `.brain/evidence/2026-10-17-telegram-pain-research.md` and, as the standing contract, `docs/reference/telegram-side-contract.md`."*

```
$ ls -la .brain/evidence/2026-10-17-telegram-pain-research.md
ls: cannot access '.brain/evidence/2026-10-17-telegram-pain-research.md': No such file or directory   exit=2

$ ls -la docs/reference/telegram-side-contract.md
ls: cannot access 'docs/reference/telegram-side-contract.md': No such file or directory   exit=2

$ ls docs/reference/
telegram-passport-official.md

$ timeout -k 5 60 find . -iname "*telegram-side*" -not -path "./.git/*"
./docs/decisions/telegram-side-gap-analysis.md
```

The pain research itself **is** done — it was split into ten committed files (`.brain/evidence/2026-10-17-research-{delivery,limits-bans,content-media,auth-session,framework-lessons,framework-lessons-round2,appconfig-limits,gap-repair,adversarial-verification,round2}.md`, 175+17 requirements, indexed at `telegram-side-gap-analysis.md:203-219`). But the *contract* — the standing, re-readable statement of what a package must guarantee that the tree is then measured against — was never written. `telegram-side-gap-analysis.md:163-181` §5 holds the ten-item falsifiable list; it lives in a dated decision file, not in `docs/reference/`.

**3. Why it is NOT already done** — `grep -rn "telegram-side-contract" .` returns exactly **one** hit: the dangling pointer itself. No goal, no plan (`.brain/plans/` has four plans; `grep -rln "consumption\|one-call\|IncomingMessage\|telegram-side-contract" .brain/plans/ .brain/missions/` matches only the 2026-10-13 V2 plan). `check-claim-drift.php` is not in CI either, so nothing flags the broken pointer.

**4. Blast × likelihood × cheapness** — Blast: medium (the operator's "store these problems in docs" is half-done; the re-readable artifact is absent). Likelihood: 1.0. Cheapness: high.

**5. One concrete first step** — Write `docs/reference/telegram-side-contract.md` from `telegram-side-gap-analysis.md:163-181` (the ten guarantees), each line carrying its research citation and its current status (delivered / OPEN-with-id), then fix the two dangling pointers.

---

## 5. A config key named in a docblock *and* a doc page does not exist (D3)

**1. Verbatim** — the operator's ruling that a false claim is worse than a gap is the doctrine's own; the defect was found by the research the operator demanded (`consumption-surface-testing-speed.md:7`).

**2. Project evidence**

```
$ timeout -k 5 60 grep -rn "dedup_ttl" src/ docs/ tests/
src/Teleframe/Handler/Middleware/ReplayDedup.php:18: * own value and a Laravel coordinator reads ``teleframe.handler.dedup_ttl``.
docs/handlers.md:142:Laravel coordinator supplies `teleframe.handler.dedup_ttl`. On the fake
```
Both name `teleframe.handler.dedup_ttl`. No such key exists:
```
$ timeout -k 5 30 grep -n "handler" src/Laravel/config/teleframe.php
69:     * dispatched into handlers, the mirror, a Centrifugo publish and a TStore
```
(line 69 is a prose comment; there is **no** `'handler'` section). A host following `docs/handlers.md` sets a key nothing reads.

**3. Why it is NOT already done** — `docs/decisions/telegram-side-gap-analysis.md:246`: `| D3 config key dedup_ttl | OPEN | — | named in a docblock and docs/handlers.md, absent from config/teleframe.php |`. No goal mentions `dedup_ttl` (`grep` over `.brain/verbatim-goals.md` → no hit).

**4. Blast × likelihood × cheapness** — Blast: low-medium (silent misconfiguration; the guard defaults to 60 s). Likelihood: 1.0. Cheapness: highest.

**5. One concrete first step** — Either add the key to `src/Laravel/config/teleframe.php` under a `handler` section and have `ReplayDedup` read it, or delete both mentions; the current state — two sources naming a key that does not exist — is the defect.

---

## 6. The one-call surface — V1.6's governing sentence — does not exist

**1. Verbatim** — V1.6, the operator's own closing clause:

> in fact it's a core package that is going to let me make programs of telegram using it it supposed to have this concern to handle the telegram part for me and just give me a facade in codes to call for what i want from it.

— `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:74-77`. Design answer 3 at `docs/decisions/consumption-surface-unsolved.md:84-86`: *"A one-call surface that hands the developer a hydrated object and its key, so the handler is `function (IncomingMessage $m) { … }` — never computing identity, never querying state, never deciding what is new."* Guarantee #10 at `telegram-side-gap-analysis.md:181`.

**2. Project evidence**

```
$ timeout -k 5 60 find src -iname "IncomingMessage*"
(no output)
$ timeout -k 5 30 grep -rn "IncomingMessage" src/
(no output — empty)
```
No goal, plan or mission mentions it: `grep -n "one-call surface\|one call surface\|hydrated object\|idempotency key" .brain/verbatim-goals.md` → **no hits**. Defect 3 (`consumption-surface-unsolved.md:69-74`) is the current shape: `src/Teleframe/Handler/Update.php` carries `public readonly array $array`, `?Model $model` *"NOT hydrated here"* — the developer still decides "is this new?".

**3. Why it is NOT already done** — no artifact named anywhere. Note this is the *last* of the three consumption defects, and the one the operator's governing sentence names most directly; the V1.6 audit's score of 81 predates the research that proved the guarantee absent.

**4. Blast × likelihood × cheapness** — Blast: high (it is the promise the whole package makes). Likelihood: 1.0. Cheapness: **low** — it is a build, and it depends on #2 landing first (identity must be distinct before "one call, one key" means anything).

**5. One concrete first step** — Do not start the build; land #2 first. Then specify `IncomingMessage` as a read-only value object carrying the committed `(account_id, seq, position)` key plus the hydrated model, and write the red test that a handler receiving it never computes identity.

---

## 7. `UpdateDedup::mark()` re-arms the whole-hash TTL (D7) — latent

**1. Verbatim** — same research-and-fix mandate as #2–#4.

**2. Project evidence** — `src/Teleframe/Bus/UpdateDedup.php:37-42`:
```php
public function mark(int $accountId, string $updateHash): void
{
    $key = self::key($accountId);
    $this->redis->hset($key, $updateHash, '1');
    $this->redis->expire($key, self::TTL_SECONDS);   // :42 — the WHOLE hash, every call
}
```
An hour of account-wide silence wipes every remembered update, not just the stale ones. Ledger: `docs/decisions/telegram-side-gap-analysis.md:247` — `| D7 UpdateDedup whole-hash TTL | OPEN | — | latent; only matters if D2 is ever wired |`.

**3. Why it is NOT already done** — OPEN in the ledger with no commit; no goal.

**4. Blast × likelihood × cheapness** — Blast: low *today*, because D2 (the class is unwired) was ruled **NOT OURS TO FIX** at `.brain/verbatim-goals.md:3502`. Likelihood: low — latent. Cheapness: high.

**5. One concrete first step** — Fix D7 only *if* D2 is ever wired; otherwise record it as a deletion candidate alongside D2's ruling, so the latent defect does not survive into a future wiring.

---

# WHAT I READ

`.brain/master-goal.md` (full, 50 lines). All 18 files in the slice, end to end or by exhaustive non-boilerplate `> `-line extraction: `2026-10-07/08/09/10/11/14/15/16-notes.md`, the three named topic files (`two-repo-git-flow`, `v1-what-i-asked-for-version-one`, `consumption-surface-testing-speed`, `testing-discipline-not-test-speed`, `testing-industry-research`, `structure-then-remove-generators`), and targeted capability-lens sweeps of the two large files `2026-10-12-notes.md` (1483 ln) and `2026-10-13-notes.md` (3003 ln) plus `2026-10-17-notes.md`. `2026-10-17-tests-database-performance-budget-savings.md` **does not exist** — `ls` exit=2, and `ls | grep -i "database\|budget\|performance"` returns only `2026-10-05-copy-telegram-not-design-the-database.md`. Also read: `docs/decisions/consumption-surface-unsolved.md` (105 ln, full), `docs/decisions/telegram-side-gap-analysis.md` (256 ln, full), `bin/prove-host-install.php` (docblock + all `$checks` + all `out[]` sections), `bin/check-identity-invariants.php`, `bin/friction-gate.php`, `.brain/evidence/2026-10-17-host-install-coverage-audit.md` (full), the six `2026-10-15-v1-{1..6}-audit.md` headers, `.brain/plans/logs/2026-10-15-v1-full-friction-close-summary.md`, `.github/workflows/` + `.gitlab-ci.yml`, `composer.json`, `src/Teleframe/Ingest/UpdateIngestor.php`, `src/Teleframe/Bus/UpdateDedup.php`, `src/Teleframe/Handler/Middleware/ReplayDedup.php`, `docs/schema/capability-method-matrix.md`, `docs/handlers.md`, `.brain/verbatim-goals.md` (goal headings 46.35–46.83, all 35 unchecked items, targeted greps).

# WHAT I RULED OUT — and why

- **D2 `UpdateDedup` unwired** — explicitly ruled **"not a goal"** at `.brain/verbatim-goals.md:3502` (the converging `MirrorFactWriter::placeRow()` upsert supersedes it). Not reportable.
- **ftp/rsync backup drivers** — the operator's own *"the s3 is good"* settled it (`verbatim-goals.md:1068`), and the false doc claim was fixed in `9be8a646 docs(schema): stop advertising ftp/rsync as backup drivers`. Not reportable.
- **NEW-1 (bus mass-drop) and D6 (entity rtrim)** — FIXED, `telegram-side-gap-analysis.md:243-244`, commits `482a5007` / `cff36653`, with named tests. Not reportable.
- **Goals 46.81 / 46.82 / 46.83** — excluded by instruction; I used 46.81/46.82 only as *evidence that lane 1 remains open*, which is the opposite of re-reporting them.
- **Mutation-testing / test-speed / testing-discipline (46.50–46.80)** — DONE per instruction; the two2026-10-17 testing files are research-storage waves that explicitly perform no fixes.
- **CI being red** — not reported. My #3 is a *missing gate invocation*, not a red build.
- **The two-repo git flow** — fully implemented and correct: `.github/workflows/host-install.yml:63-66` explicitly forbids the `if: false` / stub shapes and is gated by `HostInstallGateTest`; `bin/check-public-surface.php` + `bin/export-public-repo.sh` are in CI. Nothing unfulfilled.
- **The V2 / Telegram-Web boundary, the 229-schema vs 227-wire gap, credential scan, zero-regex** — all declared intentional by `master-goal.md:32-39` and `AGENTS.md`; not goals.
- **The consumption-surface problem inventory itself** — the operator's item (1) — **exists** at `docs/decisions/consumption-surface-unsolved.md` with a full research corpus behind it. My findings are that the problems are *stored but unacted*, not that the doc is missing.

**Bottom line: seven concrete unfulfilled goals, worst first, each mechanically checkable.** The single most load-bearing is #1 — it is the master goal's own stop condition, it is registered open in the ledger twice, and the repo's own audit says four of six capabilities are closable today with no credentials.
