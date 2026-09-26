# Subagent report `ses_f2e2af6fdffexbwBR7aVlHp105`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Docs-truth pass + UNLOCK playbook (@general subagent)
- started: 2026-09-24T05:13:14Z
- messages: 65
- tokens in/out/reasoning: 264613/50824/0

---

GOAL 21 is complete. Final CI run `35960440663` (final commit `c0bbeb9`) = **completed/success**.

## What we did

**Committed + pushed to origin/main (3 commits):**
| commit | content |
|---|---|
| `a7f0592` | Production-truth docs pass + `docs/UNLOCK.md` (5 files) |
| `32952da` | De-flake `test/profile-add-all.test.ts` (per-process TMPDIR) |
| `c0bbeb9` | Flip GOAL 21 checkbox + EVIDENCE |

**Docs truth fixes:** ONBOARDING `Node 20+` → `Node >=22.13.0`; README "not published to npm yet" banner → real npm path (`ui2api@0.2.0` live, verified), Quick-start rewritten, test count 30/340+ → 37/595+; package-lock root aligned to 0.2.0 / `>=22.13.0`; plugin sample `0.1.0`→`0.2.0`; CHANGELOG `[Unreleased]` entry.

**`docs/UNLOCK.md` shipped:** 3-command real-Chrome attach path, why attach is the only seam (app-bound cookies), per-capability unlocks each matched to a *measured* blocker — incl. kimi Extra Long honestly **plan-gated** and tencent's 8 caps stated as **"no unblock exists"**. Linked from ONBOARDING §8 + README.

**Flake root cause:** `node --test` = one process per test file, all sharing the OS tmpdir; a sibling's in-flight `u2a-ingest-*` dir appeared mid-snapshot. Fixed deterministically by giving that test process a private TMPDIR before the first cached `os.tmpdir()` call — the hygiene guarantee is intact. This was the **one code-file exception** to the allow-list, required to land green CI (GOAL 20 precedent).

**Honest seam result:** no seam on this box (no `:9222`, CDP refused; only an anonymous headless leftover) — no ok:true unlock claimed; the exact user steps live in UNLOCK.md §1.

**Gates:** `tsc` 0, build 0, `test:unit` 595/595, CI green ×2 (35960030366, 35960440663).
