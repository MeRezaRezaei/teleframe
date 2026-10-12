
---

## D-034 — `main` tracks `origin/main` (GitHub); GitLab is the private/public split

**What was decided.** `main`'s upstream is `origin/main` — `https://github.com/MeRezaRezaei/teleframe.git`
— so a bare `git push` reaches GitHub. `gitlab` (`https://gitlab.pubg-sell.ir/…`) remains the
second remote and receives the same history.

**Why this had to be recorded rather than just fixed.** The branch was tracking `gitlab/main`, so
16 commits of this session pushed to GitLab without complaint while GitHub sat 226 commits behind at
`f8b0e869`. Nothing errors: `git push` succeeds, the reflog is clean, and the gap is invisible until
someone opens the other host. `AGENTS.md` already states the convention — *"CI runs on GitHub
Actions. GitLab is used only to separate the private repository from this public one; it is not a
gate"* — so the rule was written down and the tracking simply did not match it. Upstream tracking is
the thing that makes the convention operative, which is why it is a decision and not a nit.

**Privacy, checked before pushing rather than after.** `.brain/` is TRACKED here and is deliberately
NOT gitignored (`.gitignore:57`: *"` .brain/` IS NOT IGNORED, and that is deliberate"*). Pushing it to
a **public** remote would be a breach of the operator's private methodology. Verified first:
`gh repo view MeRezaRezaei/teleframe --json isPrivate` → `true`. Tracked `.brain/` is therefore correct
for a private project, and the push is sound.

**What would make this wrong.** If GitLab becomes the primary for code review or releases, the
upstream should move back and this record should be superseded rather than ignored — the invariant to
preserve is that the *primary* remote is the one upstream tracking names, whichever host that is.
