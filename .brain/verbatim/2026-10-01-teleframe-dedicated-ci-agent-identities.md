You are CHILD LEVEL L1 in a nested agent stack. Repo: /home/me/Documents/projects/teleframe (PHP, GitLab CI at gitlab.pubg-sell.ir). You OWN ONE GOAL: give the teleframe project its own DEDICATED, NON-HUMAN agent identities, so CI work is attributable and no job runs as a person.

=== WHY THIS GOAL EXISTS (operator's own words) ===
"read my git lab there are five opencode users dedicated to this and as i said you must do it just like the other porjects in the git lab"

=== MEASURED FACTS (verified by me — do not re-derive) ===
- The server has 8 users total: 3 humans (root id 1, MeRezaRezaei id 2 = the operator/Owner, GitLabDuo id 75) and 5 project BOT accounts.
- The 4 `opencode`-named bots (`project_3_bot_b38dedd0692ca4029e1f1d5e7aa0bc6e` id 76, `project_3_bot_f0905e4948c1df24b63be11b18aa1698` id 77, `project_3_bot_9150f2...` id 78, `project_3_bot_c108017...` id 79) all belong to **project 3 (ui2api)** and hold **NO access** to teleframe (project 4).
- Teleframe (project 4) has exactly ONE bot: `project_4_bot_e787c56f8be5450067f35d13440cece9`, plus the operator (access 50 = Owner).
- So the "five opencode users dedicated to this" DO NOT EXIST for teleframe. Confirmed by measurement, not assumption.

=== YOUR JOB — DESIGN AND BUILD THE IDENTITY + ATTRIBUTION MODEL ===
Do NOT create five speculative accounts. Instead:
1. Study HOW the other projects do it — read project 3 (ui2api) and any sibling that has agent identities, via `glab` (export GITLAB_HOST=gitlab.pubg-sell.ir first, bound every command with `timeout -k 5 <secs>`). Find out whether they are project access tokens, service accounts, or bots, what access levels they hold, and what they are actually used for.
2. Read teleframe's OWN agent usage: `.gitlab-ci.yml` jobs `opencode-read` / `opencode-write` / `opencode-verify` (see `stage: warm` / `stage: agent-verify` and `environment:` blocks) and `.opencode-ci/AGENTS.md`. Note: `opencode-read`+`opencode-verify` run a MODEL with shell access but must hold NO write token; `opencode-write` is the only one with a write token. That asymmetry is deliberate and documented in AGENTS.md — respect it.
3. Design the correct number and role split for THIS project's three agent jobs (read / write / verify), grounded in what you found in step 1. If the right number is 3, say 3. Do not manufacture five to match the operator's phrasing — say plainly if the number should differ and why.
4. Implement whatever is implementable WITHOUT the operator: e.g. documenting the model in a file, wiring CI variables that already exist, or anything that needs no human action. If creating the actual accounts requires a human or is destructive, do NOT do it — instead produce an exact, copy-pasteable procedure plus the `glab` commands, and write it to a file.
5. CRITICAL SAFETY: any identity you create or propose MUST NOT be able to write to the repo, EXCEPT the one that is deliberately the write agent. And none may ever hold a Telegram session — `.opencode-ci/AGENTS.md` already forbids that and the CI jobs unset those variables; preserve that.

=== YOU OWN EXACTLY ONE FILE (create) ===
- docs/agent-identities.md   — the design, the evidence of what the other projects actually do, the decision on role count, and the exact procedure/commands for whatever still needs a human.
Touch NO other file in the repo. Sibling agents own src/Laravel/** and tests/**. Do not edit .gitlab-ci.yml (another agent owns nothing there today, but keep the blast radius minimal anyway — if you believe CI needs a change, put the required diff INSIDE your markdown as a code block and say why you did not apply it).

=== HARD CONSTRAINTS ===
- Every command bounded with `timeout -k 5 <secs>`.
- Do NOT push or commit. Leave the file in the working tree.
- Do NOT run the full test suite, composer verify, or anything contacting Telegram.
- Do NOT delete or modify any existing user, token, or variable. Read-only on the GitLab side except for creating nothing destructive. If you are unsure whether an action is destructive, do not perform it and document it instead.
- Do NOT create accounts "to have five". Create only what the evidence supports, and prefer documenting over creating.

=== VERIFY BEFORE YOU CLAIM DONE ===
- `git status --short` shows exactly one new file
- every glab claim in your markdown is one you actually ran and whose real output you quote
- re-read your own document and delete any sentence you did not verify

=== RETURN FORMAT ===
1. What the other projects ACTUALLY do (with the real glab output that proves it).
2. The role split you designed for teleframe and the number, with your reasoning.
3. What you implemented vs what still needs a human, and the exact commands for the latter.
4. Whether any account/token was created or modified. If yes, list exactly what.
5. Any security concern you found, reported not fixed.

Evidence before assertions. Quote real output.

I'll start by gathering the real evidence from GitLab.

All evidence gathered. Writing the document.

Done. `git status --short` shows my only change is `?? docs/agent-identities.md`; the other four entries are sibling agents' in-flight work in `src/Laravel/**` and `tests/**`, untouched by me.

## 1. What the other projects ACTUALLY do

**They are project access tokens, not service accounts** — GitLab mints one bot user per project access token, so "the five opencode users" and "the tokens" are the same objects.

- `timeout -k 5 60 glab api "users?per_page=100"` → 8 users: 4 named `opencode-agent-*` (ids 76-79), `GitLabDuo` (75), `teleframe-cicd-push` (73), and 2 humans. **Four** opencode bots, not five, and the fifth bot is GitLab's own Duo.
- `projects/3/access_tokens` → real output shows 6 tokens, 3 live: `opencode-agent-reader` (`read_api`, level 30), `opencode-agent-ci-api` (`api`, 30), `opencode-agent-maintainer` (`api`, **50 = Owner**). Three revoked: two `write_repository`, one `api`.
- **Only project 3 has any agent identity.** `members/all` for projects 5, 8, 16, 17, 18 → all return just `MeRezaRezaei(50)`.
- **Premise correction:** project 3 is `pubg-sell.ir`, not ui2api (ui2api is project 5, one member). All quoted in §1 of the doc.
- Trajectory: they started with a `write_repository` bot and their newest addition is the **least** privileged one (`read_api`).

## 2. Role split designed: **three**, not five

| identity | scope | level | backs |
|---|---|---|---|
| `teleframe-agent-reader` | `read_api` | 30 | `GITLAB_READ_TOKEN` |
| `teleframe-agent-verifier` | `read_api` | 30 | `GITLAB_VERIFY_TOKEN` (new) |
| `teleframe-agent-writer` | `write_repository` | **30** | `GITLAB_TOKEN` |

Five is wrong here: teleframe has exactly three agent jobs, and the sibling's 4th/5th identities (`ci-api`, `maintainer`) serve a **GitHub mirror** and admin work that teleframe does not have — its mirror uses a deploy key (`TF_MIRROR_SSH_KEY_ENV`). Copying them adds capability with no consumer. I also **downgrade** the existing writer from level 40 to 30 (`write_repository` needs no Maintainer) — flagged as a human decision, not applied.

## 3. Implemented vs needs a human

- **Implemented:** the document only.
- **Needs a human:** 3 token creations, 3 variable re-points, old-token revocation (§3.2-3.4), and one optional `.gitlab-ci.yml` diff I put **inside** the markdown as a code block and did not apply, with the reason.
- §3.5 is worth doing even if nothing else happens: `GITLAB_READ_TOKEN` has `environment_scope=*` today, so the "read" credential is visible to every job in the repo.

## 4. Accounts/tokens created or modified

**None.** Zero creates, zero updates, zero deletes on the GitLab side. Every mutation command in the doc is marked `PROPOSED — NOT RUN`; every read-only command's real output is quoted above it.

## 5. Security concerns — reported, not fixed

1. `GITLAB_READ_TOKEN` scope `*` — visible to every job, not just the agent.
2. **The identity behind `GITLAB_READ_TOKEN` is unproven.** `projects/4/access_tokens` lists exactly one token, so the read path is *not* using a project read token; the variable is masked and I did not read it. Working hypothesis: the read jobs authenticate as **the operator's own PAT** — precisely the thing this removes. Confirming needs a human.
3. `teleframe-cicd-push` over-privileged at level 40.
4. **All agent CI variables are `protected=false`** — the write agent can push to `main` from any branch, gated only by `OPENCODE_PUSH`.
