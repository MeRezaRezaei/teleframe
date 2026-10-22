# Public-history leak incident — evidence (2026-10-22)

**What this is.** Structured incident record for the exposure of private-tree
history on the public GitHub mirror (`MeRezaRezaei/teleframe`), caught by the
credential-guard CI on cycle 29 finalize. Records what was found, the mechanism
with the epoch→UTC timeline, containment, repair design, purity measurements,
public-state facts, and the named residual risk. Facts below are measured; no
claim rests on an uncommitted tree.

## 1. What was found

On 2026-10-22, cycle 29 finalize, the public mirror was found carrying
PRIVATE history. Credential-guard CI went red with two history findings:

- `history@tests/MySql/EveryClassifiedEndpointIngestsOnMySQLTest.php:1230`
  (ref sha256:a10a74fa25f3)
- `history@docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md:83`
  (ref sha256:12cde498bf9b) + `:109` (blob 9b24568f8d98)

`.credential-guard-baseline` lists 3 RECEIPTED blobs (1336458399af, 2d807c497cb3,
9b24568f8d98), so this is **not** a live credential leak. The exposure is
private-tree content (`.brain/verbatim` agent archives, `docs/verbatim`)
published to a public remote.

## 2. Mechanism — epoch→UTC timeline

The private repo's working `.git` carried an extra remote `github-push` =
`https://github.com/MeRezaRezaei/teleframe.git` with push ENABLED, while the
sanctioned remote `public` has `pushurl DISABLED://no-direct-push-to-public`.
The pushes were undocumented (no `.brain/registry` row mentioned github-push).

Reflog `.git/logs/refs/remotes/github-push/main`:

| epoch | UTC | event | refs |
|---|---|---|---|
| 1792609669 | 2026-10-21T19:07:49Z | fetch | head 3d7869cf35 |
| 1792609723 | 2026-10-21T19:08:43Z | **update by push (THE LEAK)** | 3d7869cf → 7c3db72e (force-push of the ~1062-commit private lineage to public main) |
| 1792621237 | 2026-10-21T22:20:37Z | push | → 7a75a49d |
| 1792650303 | 2026-10-22T06:25:03Z | push | → 75088507 |
| 1792650814 | 2026-10-22T06:33:34Z | push | → ca88c36c |
| 1792652169 | 2026-10-22T06:56:09Z | fetch | → 9ab5e608 (the mirror's publish commit landed here) |

Primary reflog also shows `rebase (start): checkout github-push/main`
2026-10-21T19:07:49+0200 / `rebase (abort)` 19:08:27+0200 — the offending
lane treated public main as an upstream.

## 3. Public history measured (at 9ab5e608)

- 1064 commits
- author emails: 700 github-noreply-MeRezaRezaei / 323 openhands@all-hands.dev /
  36 opencode@local / 3 warm-agent@gitlab.pubg-sell.ir / 1 publish@localhost /
  1 agent@localhost
- 1063 impure commits

## 4. Purity rule (decision)

A commit is **pure** iff author+committer emails are both in
`{publish@localhost, export@localhost}` AND the subject starts with
`chore(public):`. `export@localhost` is allowed because the manual exporter
`bin/export-public-repo.sh` uses that identity.

## 5. Containment (DONE 2026-10-22)

- `git config remote.github-push.pushurl "DISABLED://no-direct-push-to-public"`
  in the shared private-repo config (all local worktrees inherit).
- Fetch URL kept.
- No aliases / non-sample hooks found; no `.brain/registry` row mentioned
  github-push (pushes were undocumented).

## 6. Repair design (landing in .gitlab-ci.yml, lane in flight)

In the `publish-public` job, after `PUBLIC_TIP` capture:

1. Count impure commits; if >0, rebuild the publish tree from `EXPORT_DIR` copy
   (exclude `./.git`).
2. `git init -b $PUBLIC_BRANCH`, `add -A` + force-add promise list via
   `php bin/check-public-surface.php --list`.
3. Identity `publish@localhost`; commit
   `chore(public): REPAIR — ...`.
4. Completeness post-condition (`ls-tree` + comm).
5. Pre-push gate `check-public-surface.php --tree`.
6. `push --force-with-lease=refs/heads/$PUBLIC_BRANCH:$PUBLIC_TIP`.
7. Post-push LEAK VERDICT unchanged.
8. NO `--force` comment amended to permit only this gated path.

## 7. Public state facts (already measured)

- `main` NOT protected (`protected:false`)
- forks: 0
- tags: []
- branches: `main` + `publish` (old manual export chain tip
  3d7869cf35ff0aaa505bcd2e1c64dcbd531147cc — the pure publish chain at the
  2026-10-21T19:07:49Z fetch)

## 8. Residual risk (named)

After the force-push, GitHub-side orphaned objects remain reachable via SHA
URLs / cached forks until GitHub GC. Nothing we control removes them.

## 9. Provenance

- Caught during cycle 29 finalize (2026-10-22).
- Containment applied 2026-10-22.
- Repair lane in flight on branch
  `fix/public-history-instrument-and-repair` (52a3ebf9).
