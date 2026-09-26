# Subagent report `ses_f54bcb5f6ffeDHpxl1rDFDlGN5`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f64470526ffe6Uvs6egkdQtsPG`
- title: Live-lineage immutability evidence (@explore subagent)
- started: 2026-09-16T17:28:28Z
- messages: 10
- tokens in/out/reasoning: 32117/12931/0

---

All checks complete. Full evidence gathered from local refs and reflog only — no network, no writes.

---

# IMMUTABILITY EVIDENCE

**VERDICT: LIVE LINEAGE: UNTOUCHED ✔**

Every live-lineage ref (`stable`, `production`, `dev`, `sync/live-production`, `legacy/live-2026-09-09`) sits exactly where it was before the 2026-09-16 session. Zero reflog movement, zero pushed remote refs, zero session SHAs reachable from their histories, clean working tree on `main` at the snapshot tip.

---

## 1. Snapshot comparison (rev-parse)

| Ref (local-tracking form) | SHA resolved | Local branch form | Snapshot expected | Result |
|---|---|---|---|---|
| `refs/remotes/origin/stable` | `7ae1775d925d…` | `refs/heads/stable` = `7ae1775d925d…` | `7ae1775d` | **MATCH** |
| `refs/remotes/origin/production` | `8d031ccbfdfe…` | *(no local `production` branch exists)* | `8d031ccb` | **MATCH** |
| `refs/remotes/origin/dev` | `aabb7565ca92…` | `refs/heads/dev` = `aabb7565ca92…` | *(no snapshot value)* | unchanged (tip dated 2026-08-19) |
| `refs/heads/sync/live-production` | `97de4fdb36ef…` | same (local only; no `origin/*` form exists) | *(no snapshot value)* | unchanged (tip dated 2026-08-18) |
| `refs/heads/legacy/live-2026-09-09` | `72a717e993dc…` | `refs/remotes/origin/legacy/live-2026-09-09` = `72a717e993dc…` | *(no snapshot value)* | unchanged (tip dated 2026-09-13; last push 09-13) |

Note: `refs/remotes/origin/sync/live-production` does **not** exist — `sync/live-production` is a local-only branch never pushed to origin.

---

## 2. Full branch inventory (`git branch -a`) — live-lineage classified

Live-lineage branches (name contains stable/production/sync/live/dev/legacy-live):

| Branch | Tip SHA | Tip date | 
|---|---|---|
| `stable` | `7ae1775d` | 2026-09-14 |
| `remotes/origin/stable` | `7ae1775d` | 2026-09-14 |
| `remotes/origin/production` | `8d031ccb` | 2026-07-29 |
| `dev` | `aabb7565` | 2026-08-19 |
| `remotes/origin/dev` | `aabb7565` | 2026-08-19 |
| `sync/live-production` | `97de4fdb` | 2026-08-18 |
| `legacy/live-2026-09-09` | `72a717e9` | 2026-09-13 |
| `remotes/origin/legacy/live-2026-09-09` | `72a717e9` | 2026-09-13 |

Non live-lineage (session/work branches, 50 total incl. `main`): `main`, `agents/*` (4), `feature/*` (8, incl. `feature/seed-determinism`), `refactor/*` (17, incl. `refactor/clean-data-layer`), `wave-*` (7), `wt-*` (13), `hybrid-gemma-integration`, `legacy/madeline-sidecar`. Two borderline notes:
- `legacy/madeline-sidecar` contains "legacy" but **not** "legacy-live"; it is a sidecar work branch (tip `f7c03180`, 2026-09-14), not a live-lineage snapshot.
- Tag `v1.0.0-stable` exists → points at `8d031ccb` (= origin/production tip, 2026-07-29), unchanged.

---

## 3. Reflog for 2026-09-16 on live-lineage refs

Method: `git reflog show --all --date=iso` → 52 entries carry a 2026-09-16 timestamp. After removing HEAD/main and session-work refs, **entries touching stable / production / dev / sync/live-production / legacy/live-\* = 0**.

Count: **NONE**.
- 0 entries on `refs/remotes/origin/stable` / `refs/heads/stable` (last reflog movement: 2026-09-14)
- 0 entries on `refs/remotes/origin/production` (empty reflog — never moved since clone)
- 0 entries on `refs/remotes/origin/dev` / `refs/heads/dev` (last movement: 2026-08-19)
- 0 entries on `refs/heads/sync/live-production` (last `commit` + `branch: Created from 8d031ccb`: 2026-08-18)
- 0 entries on `refs/heads/legacy/live-2026-09-09` / `refs/remotes/origin/legacy/live-2026-09-09` (last `commit`: 2026-09-13; last `update by push`: 2026-09-13)

(The only 2026-09-16 reflog line containing the word "legacy" reads `fix(l12/l13): fully-qualify legacy-branch derefs in seams` — a commit *message* on `refs/heads/refactor/clean-data-layer`, not a ref update.)

---

## 4. History & ancestry checks

**`git log --since=2026-09-16 --oneline <ref>`** — all EMPTY (no commits dated on/after 2026-09-16 in reachable history of):
`stable`, `remotes/origin/stable`, `remotes/origin/production` (no local `production`), `dev`, `remotes/origin/dev`, `sync/live-production`, `legacy/live-2026-09-09`.

**Ancestry scan — session SHAs (9) × live-lineage refs (5) = 45 combinations** (`git merge-base --is-ancestor <sha> <ref>`, 0 = present):

```
6db30025, cdb82fbd, b168344c, 931ee774, 418e4715, 4cb7a62b,
012abaef, b47394e7, c2febd40
  vs origin/stable            → exit=1 (NOT ancestor) × 9
  vs origin/production        → exit=1 (NOT ancestor) × 9
  vs origin/dev               → exit=1 (NOT ancestor) × 9
  vs sync/live-production     → exit=1 (NOT ancestor) × 9
  vs legacy/live-2026-09-09   → exit=1 (NOT ancestor) × 9
```

**RESULT: no session commit is present in any live-lineage history. No RED FLAG.**

**Direction verification for `c2febd40`** (lineage check, correct direction confirmed):
- `origin/stable` → ancestor of `c2febd40`? **exit=0 (YES)** — expected: `refactor/clean-data-layer` was cut from `origin/stable`.
- `c2febd40` → ancestor of `origin/stable`? **exit=1 (NO)** — expected: `stable` never received the data-layer commits. The branch flow is upward only; immutability of `stable` holds.

---

## 5. Working tree & HEAD

- `git status --short` → **empty (clean tree)**
- `git branch --show-current` → **`main`**
- `git rev-parse refs/heads/main` → `b168344c52f8af40ad9b4e782ea44caa1181d928` — **matches snapshot `b168344c`**
- Reflog confirms the session's main timeline exactly: `5a9d9f3c` (checkout onto main) → `c2febd40` → `b47394e7` → `4cb7a62b` → `418e4715` → `012abaef` → `931ee774` → `b168344c`.

---

## 6. Session push targets evidenced today (reflog entries dated 2026-09-16, type "update by push")

Total: **17 update-by-push entries** on exactly **4 remote refs** — all session-work refs:

| Remote ref | Updates today | SHAs pushed |
|---|---|---|
| `refs/remotes/origin/main` | 7 | `c2febd40, b47394e7, 4cb7a62b, 418e4715, 012abaef, 931ee774, b168344c` |
| `refs/remotes/origin/HEAD` (symref → origin/main) | 7 | same 7 SHAs |
| `refs/remotes/origin/refactor/clean-data-layer` | 2 | `6db30025, cdb82fbd` |
| `refs/remotes/origin/feature/seed-determinism` | 1 | `86f274f4` |

**No push touched `origin/stable`, `origin/production`, `origin/dev`, `sync/live-production`, or `legacy/live-2026-09-09` on 2026-09-16** (grep of the dated push entries for those ref paths: count = 0).

---

## Conclusion

All session work on 2026-09-16 was confined to `main`, `refactor/clean-data-layer`, and `feature/seed-determinism`. The five live-lineage branches (stable, production, dev, sync/live-production, legacy/live-2026-09-09) are byte-identical to their pre-session state, contain none of the session's commits, and show no reflog or history activity on the session date.

**LIVE LINEAGE: UNTOUCHED ✔**
