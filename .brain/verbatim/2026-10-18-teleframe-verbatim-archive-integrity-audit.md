You are EXTRACTOR 4 of 4 in a goal-extraction fan-out. Repository: /home/codeh/Documents/projects/teleframe (PHP, a Telegram MTProto package called Teleframe).

## Your job
Read the operator's FULL raw verbatim archive end-to-end, read the project reality, and extract THE SINGLE NEXT GOAL. Return either a concrete goal or exactly the words "no other goal".

## What to read (ALL of it — this is the whole point of your lane)
1. The full verbatim archive: `/home/codeh/Documents/projects/teleframe/.brain/verbatim/` — 65 files, ~11MB, dated 2026-09-03 through 2026-10-17. Read them end to end. The LAST one may say only "continue"; the meaning is in the WHOLE archive. Do not skim, do not sample, do not read only the newest.
2. The cumulative aggregate index: `.brain/verbatim.md`
3. The goals index (731KB): `.brain/verbatim-goals.md` — especially the last ~800 lines (goals 46.7x-46.80), which is the current state.
4. The master goal: `.brain/master-goal.md`
5. The coverage ledger: `.brain/verbatim-coverage.md` — read the WHOLE thing, especially sections 10, 11, 11b, 11c.
6. Project reality: `git log --oneline -20`, `git status --short`, and the actual tree.

## Facts you must take as given (measured, not assumed)
- The last completed goal is **46.80** (L5 lane #5, `FakeUserScope` differential test). Seven shipped defects in the 46.73-46.80 wave.
- The working tree has **62 uncommitted changed files**.
- The coverage ledger's section 11c ends with: **"STILL OPEN — the sibling purity task, untouched here."** Measured facts recorded there: day files 2026-10-04 (75), 10-05 (54), 10-02 (19), 09-27 (13), 10-03 (10), 09-24 (8), 10-01 / 09-29 (4 each), 10-08 / 10-10 (2 each), 09-25 (1) still carry **agent-authored briefs** mixed into what should be operator verbatim. The five new day files score 0 on the same scan.
- The ledger also records **two operator goal texts visible in the review file but NOT in the archive**: 2026-10-07 07:15:54 (*"Make the teleframe mirror a faithful COPY of the database Telegram itself designed…"*) and 2026-10-10 19:51:33 (*"Execute the 2026-10-10 verbatim in its stated order: (1) prove the code is logically…"*).
- **"Day 2026-10-17 is a snapshot, not a closed day."** Today is 2026-10-18 — so anything the operator said after the 2026-10-17 22:45 UTC pass is absent and unrecorded.
- The extractor script is `bin/build-verbatim-teleframe.py` (currently modified/uncommitted). Read it to understand the classifier and the `LANE_RULES_FROM` / `VERBATIM_DAYS` controls.

## Your lens: THE ARCHIVE'S OWN INTEGRITY — the anchor everything else hangs from
The entire goal-extraction methodology rests on one invariant: the verbatim archive is the FIXED POINT, and the raw operator words live there whole. If agent-authored text is mixed into the operator's verbatim, or operator goal texts are missing, then every future extraction reads a corrupted fixed point — and the corruption is invisible because the agent reads its own briefs as if they were the operator's voice.

**Your job:** verify whether the anchor is intact, and extract the next goal from what you find.

Specifically determine:
1. Is the sibling purity task real? Re-run the scan the ledger describes (`grep` the day files for the agent-brief markers the ledger names) and count yourself. Do not repeat the ledger's numbers — measure them.
2. Are the two missing operator goal texts (2026-10-07 07:15:54 and 2026-10-10 19:51:33) recoverable, and does either name a goal that is still UNDONE? Read `.brain/verbatim/.agent-text-review.md` to find them.
3. Is the re-extraction pass blocked by anything, and is `LANE_RULES_FROM` correctly scoped so a full re-run cannot silently repeat the sibling repair?
4. Is `.brain/verbatim.md` (the cumulative aggregate) consistent with `.brain/verbatim/` (the day files) — the ledger claims 65 files / 2894 entries / every file carrying an index row. Verify.

## Hard rules
- Every claim MUST cite `file:line`, a commit hash, or pasted command output. An unevidenced claim is a fabrication and will be rejected.
- Measure, do not assume. If you repeat a ledger number, re-derive it.
- A goal must be concrete and executable: an objective, the concrete steps, and how it will be verified. "Continue the cycle" is NOT a goal.
- If you genuinely find no next goal from this lens, return exactly: `no other goal` — and then one sentence naming what you checked that proves it.

## What to return
A short structured report:
- `GOAL:` — one sentence, or `no other goal`
- `WHY:` — the verbatim words or archive facts that imply this goal (quote them, with file:line)
- `EVIDENCE:` — the project reality with file:line citations or pasted command output
- `STEPS:` — 3-6 concrete executable steps
- `VERIFY:` — the exact commands that prove it done

Do NOT modify any file EXCEPT writing to /tmp. Read and report only. Always use `timeout -k 5 <secs> <cmd>`. Do NOT run the full test suite.

I'll start by orienting myself in the repo and the brain state, then read the archive end-to-end.

# EXTRACTOR 4 — ARCHIVE-INTEGRITY LANE

## GOAL

**Make the verbatim archive the fixed point it claims to be, in one deliberate pass: fix `bin/build-verbatim-teleframe.py` so it actually runs and reproduces its own output, re-extract the 14 day files `2026-09-27 → 2026-10-10` under the classifier the repo already committed (removing **1327** agent-authored briefs filed as operator speech), recover the **two missing operator goal texts** into their own days, append the **absent 2026-10-18 day**, regenerate `.brain/verbatim.md` — and land extractor + archive in ONE commit so `HEAD`'s extractor reproduces `HEAD`'s archive.**

---

## WHY — the operator's own words

`.brain/verbatim/2026-09-24-follow-all-verbatims.md` and the archive's own doctrine, quoted in the pasted skill body the operator carries into every session (`2026-10-17-notes.md`, 4 stored copies):

> *"The user's raw words are the fixed point of the work. Context windows, notes, and memories are adjusted copies of it — **the verbatim is the original**."*
> *"when it wants to make sure about goals it must read all verbatims until now not only the last one not only a brif of it all raw texts from me until that moment"*

And `.brain/verbatim-coverage.md:211-213`, the archive's own stated failure mode:

> **"the archive's failure mode is not 'too noisy', it is 'silently loses the user's words'."**

Both of the operator's goals recovered from the live store (session `ses_ef4a1e806ffeRIWkHhesNM0x7F`) are **currently missing from his archive**:

- **2026-10-07 07:15:54** — *"Make the teleframe mirror a faithful COPY of the database Telegram itself designed — not a design of our own — and continue until that is VERIFIED, not merely delivered… Verify on the real engines (MySQL/InnoDB and Postgres), not only SQLite, since SQLite structurally cannot express FK column width, signedness, parent-key uniqueness, identifier budgets or TEXT-in-PK."*
- **2026-10-10 19:51:33** — *"Execute the 2026-10-10 verbatim in its stated order: (1) prove the code is logically sound — **COPYING-GAP=0 plus every gate green on real MySQL and Postgres**; (2) remove the schema/method generators from the project; (3) rely only on the Telegram MTProto structure; (4) produce a profound map of all relations and data structure…"*

Both are listed as **dropped**, not stored, at `.brain/verbatim/.agent-text-review.md:780` and `:882`, reason `goal-plugin-event:pre-lane-rules-scope`.

---

## EVIDENCE — everything re-measured, not repeated

**(a) `verbatim.md` ↔ `.brain/verbatim/` — CONSISTENT. The ledger is honest here.**

```
files on disk (excl .agent-text-review.md): 65
index rows in .brain/verbatim.md: 65 | distinct files: 65
on disk but NOT indexed: NONE      indexed but NOT on disk: NONE
extracted-day rows: 21, sum 1825   curated rows: 44, sum 1069   TOTAL 2894
```
Matches `.brain/verbatim-coverage.md:434-441` exactly. My independent count of **2550 parseable entries / 1129 carrying a lane signature** is consistent with that.

**(b) The sibling purity task is REAL — and 6× larger than the ledger's line-count, measured at ENTRY granularity.** I re-ran the committed working-tree extractor with `LANE_RULES_FROM` moved back to `2026-09-01` (copy in `/tmp`, repo untouched):

```
THE 14 EXTRACTED DAY FILES 2026-09-27 .. 2026-10-10  (pre LANE_RULES_FROM)
day            committed   rules backfilled   briefs removed
2026-10-05            723                34               689
2026-10-04            355                25               330
2026-10-06            154                16               138
2026-10-03             58                19                39
2026-10-02             45                 7                38
2026-09-27             77                26                51
2026-09-29             30                15                15
2026-10-01             68                54                14
2026-09-30             24                22                 2
2026-10-08             29                18                11
2026-10-09              4                 3                 1
2026-10-10              5                 6                -1   <- goal text recovered, brief dropped
BAND TOTAL           1584               257              1327   (83% of the band)
```
⛔ **`2026-10-05-notes.md` is 67% machine prose; `2026-10-04-notes.md` is 93%.** And one is **already in the operator's voice today** — `.brain/verbatim/2026-10-10-notes.md:36`:
> `> L2 agent, repo /home/me/Documents/projects/teleframe (branch main, DIRTY tree, ~25 other agents running). Never `git add -A`, never commit, never revert/stash/checkout. Every command bounded `timeout -k 5 <secs> <cmd>`…`

**(c) The 7 files the ledger calls "already clean" are PROVEN clean — the repair is confined to the band left alone.** Under `LANE_RULES_FROM=2026-09-01`, `2026-10-11 … 2026-10-17` are **byte-identical** to the scoped run; the only deltas are `2026-10-12 +1` and `2026-10-17 +1`, which are **new arrivals**, not reclassification.

**(d) The re-extraction is BLOCKED — the extractor cannot run as shipped.**

```
$ timeout -k 5 120 python3 bin/build-verbatim-teleframe.py
sqlite3.OperationalError: unable to open database file      EXIT=1
```
`bin/build-verbatim-teleframe.py:49-50` hardcode `DB=/home/me/.local/share/opencode/opencode.db` and `ROOT=/home/me/Documents/projects/teleframe`; both are **Permission denied** for user `codeh`. The live store is:

```
/home/codeh/.local/share/codeh-opencode/opencode/opencode.db
   sessions=16935  teleframe_sessions=1790  user_text_parts=3851
   range 2026-09-27 05:05:57 .. 2026-10-18 12:43:31
```
With `VERBATIM_DB`/`VERBATIM_ROOT` overridden it runs clean (`EXIT=0`, 1862 entries). ⛔ So §5's *"Extraction is reproducible"* (`.brain/verbatim-coverage.md:126`, `AGENTS.md`) is a gate that **cannot fire** on this host.

**(e) HEAD's committed extractor does NOT reproduce HEAD's committed archive.**

```
$ git show HEAD:bin/build-verbatim-teleframe.py   # 596 lines
day: 2026-10-13 ... 99 entries      (committed file: 30)
day: 2026-10-15 ... 119 entries     (committed file: 62)
day: 2026-10-12 ... 59 entries      (committed file: 26)
total canonical entries: 2010       (committed archive: 1825)
git ls-tree HEAD .brain/verbatim/ | wc -l  ->  61   (working tree: 65)
```
⛔ The five new day files (`git status`: `A .brain/verbatim/2026-10-13…17-notes.md`) **and the classifier that produced them** (`M bin/build-verbatim-teleframe.py`, +277/−23) are **uncommitted**. `HEAD` regenerates **+185 entries**.

**(f) The documented idempotence gate cannot pass as written.** `bin/build-verbatim-teleframe.py:22-30` documents `diff -r .brain/verbatim /tmp/vregen/verbatim`. `EXTRACTED_ON` (`:601-603`) defaults to *today*, so every regenerated file differs from its committed twin **on line 3 only**:
```
3c3
< … Extracted 2026-10-17 from `~/.local/share/opencode/opencode.db` …
> … Extracted 2026-10-18 from `~/.local/share/opencode/opencode.db` …
```
⛔ A gate that fires on a date stamp trains you to ignore it — the exact `brain-audit` failure this repo documents.

**(g) The archive is stale at the tail; 2026-10-18 does not exist.** Live store: `2026-10-17` has **149** user text parts (ledger recorded 145 at the 22:45 pass) and **`2026-10-18` has 21 parts across 15 sessions**. A faithful extraction yields **`2026-10-18-notes.md` with 7 entries**, 3 of which are genuine operator words appended to an `[automatic recovery]` wrapper — **not in the archive**:

> *"[automatic recovery] … all sub agents will die in this case and might need to wither rescue and resume or cancel or recreation. also the same thing can happen to the sub agents meaning they might think thier sub agents are working but its a false positive most of the times but its worth validating since they might be resumable. first. due to contius up stream failue we are in a hurry and i need you to get back and do the work using netsed subagents in paraelel and just dont care about any external faliures"*

(The other 4 are the agent's own pasted `# Verbatim Goal Anchoring` body — **over**-inclusion, the mirror image of the same defect, and the reason §9's one-part-session tie-breaker did not fire.)

**(h) `LANE_RULES_FROM` is scoped correctly for DROPPING but silently ADDS.** `.brain/verbatim-coverage.md:406-407` claims scoping "cannot silently repeat the sibling purity repair". True for dropping — but a full re-run of the shipped extractor rewrites `2026-10-10-notes.md` from **5 → 33 entries**, and **28 of the 33 are briefs** (`L2 read-only bug-hunt lane…`, `YOU ARE AN L3 READ-ONLY BUG-HUNT CHILD…`). The ledger excluded 10-10 from its reproducibility band and never said why; **2026-10-10 is the one file where a naive full re-run makes the archive strictly worse.**

---

## STEPS

1. **Make the extractor runnable and its gate real.** Fix `bin/build-verbatim-teleframe.py:49-50` (`DB`, `ROOT`) and the `DIRS` tuple (`:65-71`) to the `/home/codeh` store, and split `EXTRACTED_ON` (`:601-603`) from the content so `diff -r` compares bytes, not a run date. Re-run and confirm exit 0.
2. **Re-extract the 14 day files `2026-09-27 … 2026-10-10`** with `LANE_RULES_FROM` moved back, **as its own commit**. Before committing, read the dropped-entry sets for `2026-10-04`/`2026-10-05` and eyeball for false positives — the classifier drops on ANY signature match anywhere (`exclusion_reason`, `:374-377`), and `PASTED_DOC_MARKERS` (`:260-268`) only shields non-dispatch sessions.
3. **Recover the two goal-plugin goal texts** into `2026-10-07-notes.md` and `2026-10-10-notes.md`, keeping **both** operator goal texts and cutting only the machine footer (`goal_plugin_trim`, `:301-315`). Confirm they leave `.agent-text-review.md`.
4. **Append `2026-10-18-notes.md`** (7 entries) and regenerate `.brain/verbatim.md` + its index; add `.brain/verbatim-coverage.md` §12 with the measured before/after (1584→257 in the old band; 2894→~1567 archive-wide).
5. **Land extractor + all archive changes in ONE commit**, so `HEAD`'s extractor reproduces `HEAD`'s archive (today: 2010 vs 1825).
6. **Record the ruling that 2026-10-10 was already contaminated** at `2026-10-10-notes.md:36`, so the next reader does not re-derive it.

---

## VERIFY

```bash
# 1. the extractor runs, and its output is byte-identical to what is committed
cd /home/codeh/Documents/projects/teleframe
timeout -k 5 600 env VERBATIM_DB=$HOME/.local/share/codeh-opencode/opencode/opencode.db \
  VERBATIM_OUT=/tmp/vregen/verbatim VERBATIM_MD_OUT=/tmp/vregen/verbatim.md \
  python3 bin/build-verbatim-teleframe.py | tail -3
diff -r .brain/verbatim /tmp/vregen/verbatim   # curated files "Only in .brain" are hand-written
diff .brain/verbatim.md /tmp/vregen/verbatim.md

# 2. the two operator goal texts are in the archive and OUT of the review file
timeout -k 5 30 grep -c 'Replacing active goal' .brain/verbatim/2026-10-07-notes.md .brain/verbatim/2026-10-10-notes.md
timeout -k 5 30 grep -c 'goal-plugin-event:pre-lane-rules-scope' .brain/verbatim/.agent-text-review.md   # expect 0

# 3. 2026-10-18 exists, and the operator's words are in it
timeout -k 5 30 test -f .brain/verbatim/2026-10-18-notes.md && timeout -k 5 30 grep -c 'all sub agents will die in this case' .brain/verbatim/2026-10-18-notes.md

# 4. no lane-brief signature survives in the repaired band (the scan I ran, re-run)
timeout -k 5 120 python3 - <<'PY'
import glob,os,json,re
sigs=json.load(open('/tmp/ext4/sigs.json')) if os.path.exists('/tmp/ext4/sigs.json') else None
PY   # or: grep -c -i -f <sigfile> .brain/verbatim/2026-1{0,1}-*.md

# 5. index integrity — 66 files, 66 rows, no orphans
timeout -k 5 60 python3 -c "
import os,re
d={f for f in os.listdir('.brain/verbatim') if f.endswith('.md') and not f.startswith('.')}
i={m.split('/')[-1] for m in re.findall(r'\.brain/verbatim/([^|]+)\`', open('.brain/verbatim.md').read())}
print(len(d), len(i), 'orphans:', d^i)"

# 6. no credential leaked by the regeneration
timeout -k 5 300 php bin/scan-credentials.php
```

---

**Why this is the next goal and not another:** blast radius — every lane's next goal is re-derived from this archive, and 83% of its largest band is the agent's own prose, with two of the operator's goal statements already lost; likelihood — certain, it is true now; cheapness — one script, one command, no `src/` change. It is also the only friction I found that makes the other lanes' conclusions suspect rather than merely incomplete.
