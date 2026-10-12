# The two-repo Git flow — where code goes, where CI runs

> **Read this when**: you are about to run any `git push`, `git remote`, or are
> deciding which remote a change belongs on. Getting this wrong publishes
> `.brain/` to the internet.

The operator's ruling (2026-10-12), verbatim:

> "the way it works should be store in .brain so all ai knows what to expect
> since there is a gap ai must push to gitlab but read ci cd form git hub and a
> direct push makes things unmanageable if they push to public repo so the
> private one should be portected and public ones shouold not recive direct push"

## THE ONE THING TO KNOW

**`git push` goes to GitLab. It NEVER goes to GitHub public.**

A push to `public` would carry every `.brain/` and `.ledger/` blob in this
repo's history straight onto the open internet. There is no undo that does not
involve rewriting the leaked history. Treat the `public` remote as read-only
for CI status.

## The four remotes

| remote | URL | what it is | may you push? |
| --- | --- | --- | --- |
| `origin` | `gitlab.pubg-sell.ir/MeRezaRezaei/teleframe` | **the canonical working repo — this is what you push** | **YES — this is the normal flow** |
| `storage` | `github.com/MeRezaRezaei/teleframe-private` | long-term mirror, full history, Actions **disabled** | YES, as a backup |
| `public` | `github.com/MeRezaRezaei/teleframe` | **PUBLIC**, single-commit sanitized export, CI/CD runs here | **NO — never** |
| `gitlab` | `gitlab.pubg-sell.ir/...` | alias of `origin`, kept for older scripts | YES |

`origin` deliberately points at **GitLab, not GitHub**. That was not a typo and
must not be "corrected": an agent that assumes `origin == GitHub` will push the
private tree to the public repo.

## Why public can never be pushed to

Three independent locks. All three must hold; one is not a safety net for
another failing.

1. **The push URL is destroyed locally.**
   `git remote get-url --push public` returns
   `DISABLED://no-direct-push-to-public`. Git refuses to push to it at all.
2. **GitHub branch protection on `main`.** Requires 1 approving review,
   `enforce_admins: true`, `allow_force_pushes: false`,
   `allow_deletions: false`. This blocks admins and force-pushes, not just
   ordinary contributors.
3. **The exporter publishes a single orphan commit.**
   `bin/export-public-repo.sh` runs `git init -b main`, so the public repo has
   exactly **1** commit and **no history**. Even a successful push cannot carry
   a private blob in its history, because there is no history.

## How a change actually reaches the public repo

```
  AI / developer
        |
        |  git push origin main          <-- the ONLY normal push
        v
   GitLab (private, full history, .brain intact)
        |
        |  job `publish-public` — the ONE job left in .gitlab-ci.yml
        |    1. php bin/check-public-surface.php --list     (enumerate)
        |    2. bash bin/export-public-repo.sh <dir>        (build export)
        |    3. php bin/check-public-surface.php --tree=<dir>  (GATE THE EXPORT)
        |    4. compare against the public branch with git   (content drift -> FATAL)
        |    5. push as a linear fast-forward, never --force
        v
   GitHub `teleframe` (PUBLIC, 1 commit, 5086 sanitized files)
        |
        v
   GitHub Actions runs the full CI/CD here, on the free public tier
```

The gate is step 3 and it is the load-bearing step. Two rules that are easy to
get wrong:

- **Gate the EXPORT, never the private source.** The private tree is *supposed*
  to contain `.brain/` (386 paths), `.ledger/` (38), `inspection-snapshot/` (33)
  and `.opencode-ci/` (2). Gating it fails on every commit forever. A
  permanently-red gate is not a gate; it is noise that hides the real violation.
- **What the export must be clean**: `php bin/check-public-surface.php
  --tree=<export>` → `0 outside the manifest`. Also run
  `php bin/scan-credentials.php` — it scans history and must exit 0.

## What is private, and why

Stripped from the public tree by `bin/public-manifest.txt` (allowlist) and
`bin/check-public-surface.php` (strip set). A strip-set entry beats the
allowlist, so a path declared private stays private even if the manifest is
later widened to include it:

```
.brain/           the operator's own methodology — verbatim, missions,
                  goals, plans, decisions, registry, evidence
.ledger/          agent working state
.opencode-ci/     the CI agent's own instructions
.graphify/  graphify-out/  inspection-snapshot/
docs/decisions*  docs/verbatim*  docs/evidence/  docs/plans/
docs/superpowers/ docs/subagents/  HANDOFF.md
```

`.github/**` **IS** public (manifest line 110) — the public repo needs the
workflows, because it is where CI runs.

## Rules for an agent

1. `git push origin main` is the normal push. Nothing else.
2. **Never** `git push public ...`. If you need the public repo updated, that is
   the GitLab `publish-public` job's job, not yours.
3. Never flip a GitHub repo's visibility. The public `teleframe` is safe
   *because* it was created fresh from an export; the moment a private history
   is attached to it, it is no longer safe.
4. Verify on a **clean clone** before believing any artifact or count. A dirty
   working tree made `mirror-shape`, the dial count and the relation graph all
   look broken when they were fine on the real checkout.
5. `teleframe-private` has Actions disabled **by design**. Do not re-enable it;
   it is storage, not CI. If it ever needs CI, that is a decision, not a fix.
6. `bin/neutralize-ci.php --mode=disable|--mode=enable` is the reversible
   file-level CI neutralizer for the private tree. `--mode=enable` must be
   byte-identical to before `--mode=disable`; prove it, don't assert it.

## Decision record

- **D-035** in `docs/decisions.md` — the private/public split: allowlist plus
  strip set, `.gitattributes` `merge=ours` on private paths.
- The public repo being a single commit supersedes the strip-commit-after-push
  half of that approach for GitHub: a fresh `git init` means no private blob is
  ever reachable, which is stronger than deleting paths in a later commit.