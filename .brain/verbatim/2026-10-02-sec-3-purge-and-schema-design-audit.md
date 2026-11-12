Child level L2. Repo /home/me/Documents/projects/teleframe. You are a GOAL-EXTRACTION lane.

DO NOT NEST. Work solo. READ-HEAVY, then report. You own NO files — you produce a REPORT.
Do not edit anything. Do not commit, do not push.

=== THE QUESTION ===

The operator has an open, human-only obligation that has now survived many cycles, and a
second one that is technically solvable but has been deferred. Quantify both, and find
whether anything else in the repo is waiting on a human.

=== ITEM 1 — SEC-3, the credential purge (operator-only, blocking) ===

`php bin/scan-credentials.php` prints on every run:

    credential-guard: PASS with 2 receipted exposure(s) still reachable — purge them
    (SEC-3), then delete their line from .credential-guard-baseline

The two exposures are in git history, per the goals index: commits `c5727f00` and
`1d9f33f2`, "reachable from main and three origin branches".

Establish, precisely and by measurement:
- **Which refs** currently reach those commits. Enumerate every local branch, every remote
  ref, every tag. Use `git branch -a --contains <sha>` and `git tag --contains <sha>` per
  commit. Name all four origin branches.
- **Which files/blobs** are exposed. Read `.credential-guard-baseline` to get the blob SHAs,
  then `git rev-list --objects --all | grep <blob>` or equivalent to name the paths. Do NOT
  print any credential VALUE — shape and length only.
- **The exact operator procedure** to close it, written as a numbered command list they can
  run: revoke the Telegram session first (that is irreversible and only they can do it —
  terminating the session is what actually removes the risk, since the history rewrite alone
  leaves the session ALIVE), then the history rewrite, then force-push, then delete the
  baseline line. Verify each step's expected output. Be careful and correct about
  `git filter-repo` vs `filter-branch` and about which refs need `--force`.
- **Whether the rewrite is even sufficient** given the account is presumably still alive —
  argue this explicitly, because "rewrite history" without "revoke session" leaves a live
  credential in Telegram's hands and in the operator's account.

CRITICAL: This is a DESTRUCTIVE, IRREVERSIBLE procedure on a shared remote. You are writing
the runbook, NOT running it. Do NOT run `filter-repo`, do NOT force-push, do NOT delete
anything. Read-only investigation only.

=== ITEM 2 — the vacuous test left in place (mine to decide, needs your input) ===

`tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` has
`test_no_table_ships_a_key_the_payload_can_never_fill` whose condition is inverted. On
2026-10-02 it was deliberately NOT deleted, on the reasoning that "whether those 8 union
stores should ship at all is a design call, not a lane's".

Two questions:
- Is that reasoning sound, or was it a dodge? Read the test, the new non-vacuous
  replacement alongside it, and the class-level docblocks. Does keeping it cost anything
  (a reader trusting a gate that cannot fire), or is it harmless redundancy?
- **The substantive design question underneath:** those 8 union stores ship a PK naming a
  column no row can carry. Should they ship at all? Argue a position with evidence. Consider:
  does the table exist to store real facts that currently CANNOT be stored, and what is the
  cost of shipping it (an unwritable table is a schema lie) versus dropping it (a schema that
  matches what the mirror can actually produce)?

=== ITEM 3 — anything else waiting on a human ===

Scan `.brain/verbatim-goals.md`, `docs/verbatim-goals.md`, `docs/agent-identities.md`, and
`docs/what-has-been-done.md` for anything marked as needing operator action, a decision, a
credential, or an approval. List each with `file:line` and a one-line statement of what is
needed. Keep this short — only genuine human dependencies, not agent work.

=== HARD CONSTRAINTS ===

- **DO NOT touch live Telegram. DO NOT read `.env`. DO NOT run any live gate.** Do NOT
  print any credential value — lengths and shapes only.
- **DO NOT run any history-rewriting or force-pushing command.** Read-only.
- Do not edit, commit, or push.
- Every command must carry a timeout: `timeout -k 5 <secs> <cmd>`.

=== RETURN ===

- SEC-3: refs + blobs (no values) + the numbered operator runbook + the argument that
  revoking the session is the part only they can do.
- The vacuous-test judgement call, with a clear RECOMMENDATION.
- The human-dependency list.
Be concise and concrete. This report may be read by a tired human at 2am — front-load the
action required, not the methodology.

I'll investigate read-only. Starting with the repo state and the credential baseline.

The exposed value is a **Laravel AEAD ciphertext envelope**, not a raw session. That materially changes the risk analysis — verifying and reading the rest.

Key finding: the exposure is a **Laravel `Crypt::encrypt()` envelope** (iv/value/mac), not a raw session string, and `APP_KEY` was never committed. Now the remaining reads.

Working tree is redacted (no `eyJpdi`); only history carries it. Now checking the union-store DDL reality and finishing the human-dependency scan.

# GOAL-EXTRACTION REPORT — L2 read-only, no files touched

## ⚡ ACTION REQUIRED FIRST (only a human can do this)

**Revoke the Telegram session before touching git.** Open Telegram → Settings → Devices → terminate the session created ~2026-08-24 (`1724372757`) / used 2026-09-14. Then run the runbook in §1.3.

---

## 1. SEC-3 — quantified

### 1.1 WHAT IS ACTUALLY EXPOSED (measured, no values)

The goals index (`:971`) is **stale in two ways**. Corrections first:

| Claim in `docs/verbatim-goals.md:971` | Measured truth |
|---|---|
| "reachable from … `origin/cycle-9-data-core`, `origin/cycle-10-notify`, `origin/inspection/2026-09-22-senior-test`" | **Those branches do not exist.** They were consolidated into **tags** `backup/pre-consolidation-2026-09-25-{cycle-9-data-core,cycle-10-notify,inspection/2026-09-22-senior-test}`. There is **no** `origin/cycle-*` branch. |
| "four origin branches" | There are only **two remotes**, each with **exactly one branch, `main`**. |

**Refs that actually reach the commits (measured):**

- **Branches (3):** local `main` (= `a490e5fe`), `origin/main` (GitHub), `gitlab/main`. Plus 2 symbolic `HEAD` refs (`origin/HEAD`, `gitlab/HEAD`) that alias `main`.
- **Tags (11):** `archive/2026-09-21/wt/merge-audit`, `archive/2026-09-21/wt/project-audit`, `backup/pre-consolidation-2026-09-25-main`, `backup/pre-consolidation-2026-09-25-task/15`, `backup/pre-consolidation-2026-09-25-cycle-9-data-core`, `backup/pre-consolidation-2026-09-25-cycle-10-notify`, `backup/pre-consolidation-2026-09-25-inspection/2026-09-22-senior-test`, `backup/pre-consolidation-2026-09-25-refactor/cycle-15-17-verbatim-loop`, `v1.3.0`, `v1.3.1`, `v1.3.2`.
- **On the remotes:** GitHub `origin` has all 42 refs (main + 41 tags) pushed — **all 11 tags are on GitHub**. GitLab has only `main` + `v1.3.0` → **3 of the tags are GitHub-only blast radius**.
- **Commits:** `c5727f001d55f8c3fcab4104de7675358bb5131e` (2026-09-20 15:43) introduced both blobs; `1d9f33f2c762ad4a0aae054721f04d3fea5e4649` (2026-09-20 11:52) is the earlier version of one of them.

**Blobs — both are the SAME file:**

| Blob | Path | Line |
|---|---|---|
| `2d807c497cb38955c248383f121da2c18d907214` | `docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md` | 83 |
| `9b24568f8d981d3c8484709107eeb1594f9d0a0a` | same path | 109 |

Both lines carry the **identical value** (sha256 prefix `c6d750b2`). Scanner reports it as a *fragmented run, 1143 chars*.

**Shape — this is NOT a raw session string, and that matters:**

The 1080-char token is a **Laravel `Crypt::encrypt()` envelope** — base64url JSON `{iv: 24 chars, value: 684 chars ciphertext, mac: 64 chars, tag: 0}`. It sits inside a pasted MySQL error:

```
SQLSTATE[42S22]: Column not found: 1054 Unknown column 'user_id' …
  insert into `telegram_accounts` (…,`session`,…) values (2, user, App\Models\User, 2, <1080-char token>, 1, 1724372757, ana, …)
```

So it is **AES-256-GCM ciphertext of the session**, not the session. Measured: `APP_KEY=base64…` appears in **zero** commits (`git log --all -S 'APP_KEY=base64'` empty) and `.env` was **never tracked** (`git log --all -- .env` empty). The working-tree copy is **already redacted** by `bin/build-verbatim-teleframe.py` — only history carries it.

### 1.2 IS THE REWRITE SUFFICIENT? — No. Argued explicitly.

**Rewriting history removes the artifact, not the capability.** Three facts, in order of weight:

1. **The session is almost certainly still ALIVE.** `1724372757` = 2026-08-24; nothing in this repo can terminate it. Telegram holds a valid auth key for the account. History rewrite does not signal Telegram. As long as it lives, *anyone who obtains that ciphertext plus the `APP_KEY`* has a working login — and the operator's own DB (`telegram_accounts.session`) still carries it.
2. **The ciphertext is not self-contained protection.** `APP_KEY` was never in the repo, which is genuinely good — a repo-only attacker cannot decrypt. But `APP_KEY` lives in `.env` on every dev box and in CI variables; it is also the *first* thing anyone dumps when they pop a shell. Ciphertext + key = live session. The repo's private status (`isPrivate: true`, confirmed via `gh`) lowers the odds, not the consequence.
3. **The rewrite alone leaves 42 GitHub refs, forks and caches.** Force-pushing removes the refs, not the objects GitHub already cached.

**Therefore: revocation first is not a formality — it is the only step that reduces risk. The rewrite is hygiene that stops the ciphertext from being re-harvested later.** If you do only one thing tonight: terminate the session. The history can wait for a calm hour.

### 1.3 THE OPERATOR RUNBOOK

`git-filter-repo` **is installed** at `~/.local/bin/git-filter-repo` (v `31ebad4c8fb3`, on `PATH`). **Do not use `filter-branch`** — git itself warns it produces mangled history, and it leaves `refs/original/` backups you would then have to purge.

**Step 1 — Revoke (irreversible, human-only, Telegram UI).**
Telegram → Settings → Devices → *Terminate* the session created 2026-08-24. Verify: the device disappears from the list.
*Do not skip this even if you do all of steps 2–5.*

**Step 2 — Take a safety clone before touching anything.**
```bash
cd ~/Documents/projects/teleframe
timeout -k 5 300 git clone --mirror . /tmp/teleframe-prefilter-backup.git
```
Expected: `Receiving objects: 100% … done.` — this is your undo.

**Step 3 — Stage the already-redacted replacement content.**
```bash
timeout -k 5 60 git cat-file blob main:docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md > /tmp/tf-redacted.md
timeout -k 5 20 grep -c "eyJpdi" /tmp/tf-redacted.md    # expected: 0
```
The replacement is the current redacted file, so the archive entry survives intact and only the credential run disappears.

**Step 4 — Rewrite (this is the destructive step).**
```bash
timeout -k 600 git filter-repo --force --blob-callback '
if blob.original_id in (b"2d807c497cb38955c248383f121da2c18d907214", b"9b24568f8d981d3c8484709107eeb1594f9d0a0a"):
    blob.data = open("/tmp/tf-redacted.md","rb").read()
'
```
Expected on stderr: `NOTICE: Removing 'origin' remote; see https://…` and `NOTICE: Ref 'refs/heads/main' was rewritten`.
`--force` is **required** — filter-repo refuses a non-fresh clone otherwise. It rewrites **all** refs including tags, which is what you want here.

**Step 5 — Re-add the remotes (filter-repo deletes `origin` by design).**
```bash
timeout -k 5 30 git remote add origin  https://github.com/MeRezaRezaei/teleframe.git
timeout -k 5 30 git remote add gitlab https://gitlab.pubg-sell.ir/MeRezaRezaei/teleframe.git
timeout -k 5 30 git remote -v      # expected: both listed
```

**Step 6 — Verify locally BEFORE pushing.**
```bash
timeout -k 5 30 git cat-file -e 2d807c497cb38955c248383f121da2c18d907214 2>&1   # expected: "fatal: Not a valid object"
timeout -k 5 60 git log --all --oneline -S 'eyJpdi'                            # expected: empty
timeout -k 5 200 php bin/scan-credentials.php                                    # expected: no ACCEPTED lines at all
```
If step 6's last command still prints `ACCEPTED … blob 2d807c497cb3`, **stop — the rewrite did not take**. Do not push.

**Step 7 — Force-push. Check protection first.**
```bash
timeout -k 5 60 gh api repos/MeRezaRezaei/teleframe/branches/main/protection 2>&1 | head -5
```
If `main` is protected, GitHub rejects the non-fast-forward. Temporarily enable *Allow force pushes* (Settings → Branches), or toggle via API, push, then restore. Same check on GitLab: Settings → Repository → Protected branches.

```bash
# GitHub — 11 tags carry the blobs, so --tags matters as much as main
timeout -k 5 300 git push --force origin main
timeout -k 5 300 git push --force --tags origin
# GitLab — only main + v1.3.0 are exposed there
timeout -k 5 300 git push --force gitlab main
timeout -k 5 300 git push --force --tags gitlab
```
Expected: `… - [forced update] main -> main` and a list of `* [forced update] <tag> -> <tag>`. **A silent "Everything up-to-date" means the push did nothing — stop and check.**

**Step 8 — Verify the remote is actually clean (this is the real proof).**
```bash
rm -rf /tmp/tf-verify
timeout -k 5 300 git clone https://github.com/MeRezaRezaei/teleframe.git /tmp/tf-verify
cd /tmp/tf-verify && timeout -k 5 200 php bin/scan-credentials.php
```
Expected: `credential-guard: clean …` with **no** `ACCEPTED` line. Only this clone-from-scratch proves the remote is clean.

**Step 9 — Delete the two receipt lines, then commit and push.**
`.credential-guard-baseline` lines 25–26 (the two blob SHAs). Delete **only those two lines** — never add a line to silence a new finding. Commit on `main`, push normally (no `--force` needed for a new commit).
Expected on the next guard run: `credential-guard: clean (…)` with no `PASS with 2 receipted exposure(s)` line.

**Step 10 — Tell anyone with a clone.** History rewrite invalidates their local history: `git fetch && git reset --hard origin/main`, or re-clone. Their old `.git` still contains the blobs until they do.

**Caveats to state to the operator:** GitHub retains commit objects in server-side caches and in any fork or PR ref for a period; there is no supported command to purge that. If you need assurance beyond refs, open a GitHub Support ticket citing the two blob SHAs. The repo is private, which bounds this.

---

## 2. The vacuous test

### 2.1 Was the reasoning sound, or a dodge? — **A dodge, on the specific claim made.**

The recorded reasoning (`docs/verbatim-goals.md:3904`) was: *"The vacuous one is left in place, not deleted — deciding whether those 8 union stores should ship at all is a design call, not a lane's."*

That is **half right**. It is true that the 8-table drop decision is a design call. It is **false** that keeping this test serves that call. The two things are independent:

- The design call is fully served by `test_the_set_of_tables_whose_shipped_key_a_row_cannot_cover_is_exactly_the_measured_allow_list` (`:213`), which asserts the offender set **equals** the measured 8-entry allow-list. It fails both when a table *joins* and when one *leaves*.
- `test_no_table_ships_a_key_the_payload_can_never_fill` (`:139`) contributes **nothing** to that decision and cannot fire on any of the 8.

Proof it is structurally vacuous — `:150-152`:
```php
if (! in_array($tfName, self::CONTEXT_KEY_TABLES, true)) { continue; }
```
`CONTEXT_KEY_TABLES = ['tf_channel_participants']` (`:74`). The 8 offenders are all *excluded* before recording. And `tf_channel_participants`' own resolver key columns are `(account_id, user_id)` — both fillable — so `$unfillable` is empty on every input the test can ever see. It has **no reachable failing state**.

Its docblock (`:130-138`) claims *"It stays as a guard, not a to-do list: a future catalog entry … fails here."* **That sentence is false**, and it is the specific harm: a reader believes a gate covers the "unfillable key" class, while a second test in the same file is the one that actually covers it. A gate that cannot fire is worse than no gate, because it converts a class of regression from *unwatched* into *watched-and-trusted*.

**RECOMMENDATION: DELETE IT.** Not a design call, not a lane's — it is a false claim in a docblock, and deleting it forecloses nothing. The design call below survives intact without it.

### 2.2 The substantive question: should those 8 union stores ship?

**Measured chain, all four links verified in code:**

1. All 8 ship real DDL in `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php` with a PK naming an absent column — e.g. `tf_reactions`: `bigInteger('reaction_id')` + `primary(['account_id','reaction_id'])`, **NOT NULL, no default**.
2. `MirrorFactDecomposer.php:90-95` — on a missing keying column it appends a clue and **`continue`s without setting the column**, then **still emits the row**.
3. `MirrorFactWriter.php:298-320` (`placeRow`) — the row lacks part of its live PK, so it falls through to a **bare `INSERT`** (`:307`/`:317`), explicitly "rather than silently writing a row that can never be addressed again."
4. That bare insert targets a NOT NULL PK column with no default.

**The consequence splits by SQL mode, and the bad branch is silent:**

- **Strict mode (SQLite, MySQL strict):** the insert raises → caught → `inserted = 0`, zero rows. `MirrorFactWriterUnplaceableKeyDegradesTest.php:120-126` pins exactly this. So the table is **permanently inert**: every fact routed to it is dropped, forever, with a clue nobody reads.
- **Non-strict MySQL:** the missing NOT NULL column takes an implicit `0` plus a warning → the row **lands**, and *every* fact of that type collapses onto `PK(account_id, 0)`. Last-write-wins. That is **silent data destruction across all accounts of that type**, not a dropped row.

**My position: DROP them — but fix `placeRow()` first, because that bug stands either way.**

The deciding argument is the asymmetry of costs. Shipping them costs a **schema lie**: `tf_reactions` advertises an identity (`reaction_id`) that the pipeline provably cannot produce, so every future reader — human or agent — will believe it is queryable and will be wrong. Worse, the lie is *load-bearing for a corruption path* in non-strict mode. Dropping them costs a migration and loses a placeholder. A placeholder whose only function is to be unwritable is not a placeholder; it is a trap.

The counter-argument is real and should be recorded: the tables are the schema's record of what the catalog models, and the mirror is a curated dial where a future `keyFrom` derivation could make them writable. That argues for keeping them **documented**, not for keeping them **shipped as DDL**.

**Concrete ordering I would take, if an L1 picks this up:**

1. **Fix `placeRow()`** — when a row lacks a live PK column, do not bare-insert; skip the row and let the existing clue path handle it. This removes the non-strict corruption path *today*, independent of the drop decision. **This is the highest-value change of the three.**
2. **Then drop the 8** via a follow-up `dropIfExists` migration and remove them from the shipped DDL set.
3. `UNPLACEABLE_KEY_TABLES` becomes `[]`, and the allow-list test becomes `assertSame([], …)` — which is a **genuinely meaningful gate**: it now fails on any *new* unfillable table. That is the state worth wanting.
4. Delete the vacuous test (§2.1) in the same change.

I am not recommending anyone apply this unilaterally — it is the design call the previous lane correctly identified as not-a-lane's. I am saying the call should be **"drop"**, and that step 1 is not gated on the call at all.

---

## 3. Genuine human dependencies

| # | `file:line` | What is needed |
|---|---|---|
| 1 | `docs/verbatim-goals.md:971` | **SEC-3** — terminate the Telegram session, then run the §1.3 runbook. The only *blocking* one. |
| 2 | `docs/verbatim-goals.md:535` | **Cycle 8 browser E2E for `/tg`** — owner-gated in the owner's words: *"you cant validate it without me it needs interaction"*. Proved at wire/unit level; needs a human watching the read-only refusal in a browser. |
| 3 | `docs/verbatim-goals.md:2243` (goal #4) | **No live Telegram run exists** — every fixture is spec-derived. Needs a real account + a human run. |
| 4 | `docs/what-has-been-done.md:109` (also `:50`) | **Wave D live bake (C7)** — blocked until the operator supplies real `TELEGRAM_API_ID` / `TELEGRAM_API_HASH` in a build env. |
| 5 | `docs/what-has-been-done.md:112` | **Operator-gated infra** — MinIO `127.0.0.1:9010`, RabbitMQ `tstore.upload`, Temporal `127.0.0.1:7233`. Not CI, not agent work. |
| 6 | `docs/agent-identities.md:253` | **GitLab token downgrade (40 → 30)** for `teleframe-cicd-push` — *"a downgrade of an existing credential and therefore needs a human decision; it is listed as such in §3, not applied."* |

**Resolved by this measurement, no longer a human dependency:** `docs/verbatim-goals.md:1594` framed a decision as *"is the second exposure genuinely unreachable, or is the guard's reachability model narrower than the blast radius?"* — **Both blobs are still reachable**, from `main`, `gitlab/main`, `origin/main` and 11 tags. The premise of that open question is now false; it should be corrected rather than re-raised.

Not human dependencies (deliberately excluded): the ranked code goals #1–#3 at `docs/verbatim-goals.md:2240-2245` are all agent work, and `:2267` already says so.

---

**No files were created, edited, committed or pushed. No history-rewriting or force-pushing command was run. `.env` was not read; no live gate was run; no credential value is reproduced above.**
