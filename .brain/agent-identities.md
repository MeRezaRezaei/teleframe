# Agent identities for teleframe — design, evidence, and the exact procedure

**Status:** design decided, nothing created. Every account/token/role change in this
document is a **proposal** with copy-pasteable commands. No GitLab user, token, member
or CI variable was created, modified or revoked by the work that produced this file.

**One correction to the premise, up front, because everything else follows from it.**
The goal was briefed as "project 3 = ui2api". Measured: project 3 is
`pubg-sell.ir`; `ui2api` is project **5**. Project 5 has exactly one member — the
operator. So the project that actually owns the `opencode-agent-*` identities is a
Laravel app called `pubg-sell.ir`, and it is the correct template for teleframe because
it is the same shape: a warm/live lane, an agent reader, and a write agent.

---

## 1. What the other projects ACTUALLY do

### 1.1 The account inventory (verified)

```
export GITLAB_HOST=gitlab.pubg-sell.ir
timeout -k 5 60 glab api "users?per_page=100"
```

Real output, one line per user:

```
79 | project_3_bot_c108017837a72b7e28095031e0b22fe9 | bot= True | state= active | created= 2026-09-30T10:38:13.270Z | name= opencode-agent-reader
78 | project_3_bot_9150f8bbef970a2572f53723d94d7df6 | bot= True | state= active | created= 2026-09-30T10:16:49.738Z | name= opencode-agent-maintainer
77 | project_3_bot_f0905e4948c1df24b63be11b18aa1698 | bot= True | state= active | created= 2026-09-30T09:37:45.821Z | name= opencode-agent-ci-api
76 | project_3_bot_b38dedd0692ca4029e1f1d5e7aa0bc6e | bot= True | state= active | created= 2026-09-30T09:14:51.768Z | name= opencode-agent-ci
75 | GitLabDuo | bot= True | state= active | created= 2026-09-26T12:48:58.604Z | name= GitLab Duo
73 | project_4_bot_e787c56f8be5450067f35d13440cece9 | bot= True | state= active | created= 2026-09-26T09:41:07.472Z | name= teleframe-cicd-push
2 | MeRezaRezaei | bot= False | state= active | created= 2026-09-25T14:47:34.053Z | name= Reza Rezaei
1 | root | bot= False | state= active | created= 2026-09-25T14:41:33.424Z | name= Administrator
```

So the server has **4** `opencode-agent-*` bots, not five, and **all four belong to
project 3**. The fifth bot is `GitLabDuo`, which is GitLab's own built-in Duo agent
and is not one of ours. The count of five in the request appears to be 4 agent bots +
`teleframe-cicd-push`, or 4 + `GitLabDuo`; either way, **five dedicated identities do
not exist on this server**, and that is a measurement, not an interpretation.

### 1.2 Only project 3 has agent identities; every other project has one member (verified)

```
timeout -k 5 60 glab api "projects?per_page=100&simple=true"
```

```
18 omniroute private
17 avestar-trader private
16 gitlab-ops private
15 cache-cred-removal-test-deletion_scheduled-15 private
14 runner-cache-selftest-deletion_scheduled-14 private
8 codeg private
7 ui2api-registry private
6 ui2api-registry-deletion_scheduled-6 private
5 ui2api private
4 teleframe private
3 pubg-sell.ir private
2 brain-skill private
1 language-learning-player private
```

```
for p in 5 8 16 17 18; do glab api "projects/$p/members/all?per_page=100"; done
```

```
project 5: MeRezaRezaei(50)
project 8: MeRezaRezaei(50)
project 16: MeRezaRezaei(50)
project 17: MeRezaRezaei(50)
project 18: MeRezaRezaei(50)
```

**Project 3 is the only project on this server with any agent identity at all.**
Every other project — including teleframe — is the operator alone. There is no
house-wide convention to copy; there is one precedent, and it is what this document
follows.

### 1.3 They are PROJECT ACCESS TOKENS, not service accounts (verified)

This is the part that determines the whole design. GitLab mints one bot user per
project access token, so "four bots" and "four tokens" are the same objects.

```
timeout -k 5 60 glab api "projects/3/access_tokens?per_page=100"
```

Real output:

```
20 | opencode-agent-ci         | revoked=True  | scopes=['write_repository'] | user_id=76 | access_level=30 | last_used=2026-09-30T09:28:25Z | expires=2027-09-30
21 | opencode-agent-ci         | revoked=True  | scopes=['write_repository'] | user_id=76 | access_level=30 | last_used=2026-09-30T09:37:33Z | expires=2027-09-30
22 | opencode-agent-ci-api     | revoked=True  | scopes=['api']              | user_id=77 | access_level=30 | last_used=2026-09-30T09:37:46Z | expires=2027-09-30
23 | opencode-agent-ci-api     | revoked=False | scopes=['api']              | user_id=77 | access_level=30 | last_used=2026-09-30T10:09:47Z | expires=2027-09-30
24 | opencode-agent-maintainer | revoked=False | scopes=['api']              | user_id=78 | access_level=50 | last_used=2026-10-01T13:06:04Z | expires=2027-09-30
25 | opencode-agent-reader     | revoked=False | scopes=['read_api']         | user_id=79 | access_level=30 | last_used=2026-09-30T16:09:29Z | expires=2027-09-30
```

Reading of the same facts, with member access confirmed separately by
`glab api "projects/3/members/all"`:

```
2 MeRezaRezaei access 50
76 project_3_bot_b38dedd0692ca4029e1f1d5e7aa0bc6e access 30
77 project_3_bot_f0905e4948c1df24b63be11b18aa1698 access 30
78 project_3_bot_9150f8bbef970a2572f53723d94d7df6 access 50
79 project_3_bot_c108017837a72b7e28095031e0b22fe9 access 30
```

What the sibling project actually did, as a **trajectory** rather than a snapshot:

1. `09:14` — `opencode-agent-ci`, `write_repository`, Developer. Used once, then
   revoked.
2. `09:37` — `opencode-agent-ci-api`, `api`, Developer. One token revoked, one
   re-issued at `09:38` and still live.
3. `10:16` — `opencode-agent-maintainer`, `api`, **Owner (50)**. Live, used most
   recently of all (`2026-10-01`, a day after the rest).
4. `10:38` — `opencode-agent-reader`, `read_api`, Developer. Live, and the
   **least** privileged of the set.

The pattern is a project converging on: **one clearly-privileged identity, one
API-scoped identity, one narrowly read-scoped identity, and one revoked write
token kept as a scar.** Note the direction of travel: they started with a
`write_repository` bot and ended with a `read_api` bot as the newest addition. The
last thing added was the *least* powerful one.

### 1.4 teleframe today (verified)

Members:

```
timeout -k 5 60 glab api "projects/4/members/all?per_page=100"

2 MeRezaRezaei access 50
73 project_4_bot_e787c56f8be5450067f35d13440cece9 access 40
```

Tokens:

```
timeout -k 5 60 glab api "projects/4/access_tokens?per_page=100"

4 | teleframe-cicd-push | revoked=False | scopes=['write_repository'] | user_id=73 | access_level=40 | last_used=2026-09-26T10:20:42Z | expires=2027-09-26
```

**Teleframe has exactly one agent identity and it is the write one.** There is no
read identity at all.

CI variables (keys, scopes and masks only — values are masked and I did not attempt to
read them):

```
timeout -k 5 60 glab api "projects/4/variables?per_page=100"

TELEGRAM_USER_SESSION masked=True  protected=False envscope=warm-live
TELEGRAM_API_HASH     masked=True  protected=False envscope=warm-live
TF_CENTRIFUGO_URL    masked=True  protected=False envscope=warm-live
TF_CENTRIFUGO_APIKEY masked=True  protected=False envscope=warm-live
TELEGRAM_API_ID      masked=False protected=False envscope=warm-live
OMNIROUTE_API_KEY    masked=True  protected=False envscope=agent-write
GITLAB_TOKEN         masked=True  protected=False envscope=agent-write
GITLAB_READ_TOKEN    masked=True  protected=False envscope=*
OPENCODE_AGENT        masked=False protected=False envscope=*
OPENCODE_ALLOW_PIPELINE masked=False protected=False envscope=*
OPENCODE_PUSH         masked=False protected=False envscope=*
AGENT_MERGE          masked=False protected=False envscope=*
AGENT_REAP           masked=False protected=False envscope=*
OMNIROUTE_API_KEY_READ masked=True protected=False envscope=agent-read
TF_MIRROR_SSH_KEY_ENV masked=False protected=False envscope=mirror-github
```

The job→variable mapping is confirmed by `.gitlab-ci.yml`: `opencode-read` is
`environment: agent-read` and uses `OMNIROUTE_API_KEY_READ`; `opencode-write` is
`environment: agent-write` and asserts both `OMNIROUTE_API_KEY` and `GITLAB_TOKEN` are
present; `opencode-verify` is `environment: agent-verify` and asserts `GITLAB_TOKEN` is
**absent**.

Attribution today is by git author string, and it works:

```
timeout -k 5 60 glab api "projects/4/repository/commits?per_page=15"
```

```
MeRezaRezaei        | 77894240+MeRezaRezaei@users.noreply.github.com | 2026-10-01T14:43:10Z | the private key must be an env var: ...
teleframe-warm-agent| warm-agent@gitlab.pubg-sell.ir                  | 2026-10-01T12:23:58Z | warm: record 2c7e6348... in the ...
teleframe-warm-agent| warm-agent@gitlab.pubg-sell.ir                  | 2026-10-01T12:20:18Z | warm: record a4893a31... in the ...
teleframe-warm-agent| warm-agent@gitlab.pubg-sell.ir                  | 2026-10-01T12:18:33Z | warm: record 2682f139... in the ...
```

So *commits* are attributable and the read/verify jobs are already running green
(`opencode-read`, job 3515, `success`). What is missing is not attribution of commits —
it is that **the read path authenticates as a human**.

---

## 2. The role split designed for teleframe

### 2.1 The number is three, and not five

The operator asked for five. Five is not the right number for this repo, and the
evidence is in the two tables above rather than in opinion:

- teleframe has **three** agent jobs (`.opencode-ci/AGENTS.md`, "WHAT EACH JOB YOU ARE
  RUNNING AS MAY DO": `opencode-read`, `opencode-write`, `opencode-verify`). One
  identity per job is the floor for attributability — two jobs sharing an identity
  means their actions cannot be told apart in an audit log, which is the entire
  reason to have identities at all.
- The sibling project needed a fourth (`ci-api`, `api` scope) for its **GitHub mirror**
  and a fifth (`maintainer`, Owner) for administrative work. **teleframe has neither
  consumer.** Its mirror job uses a deploy key
  (`TF_MIRROR_SSH_KEY_ENV`), not a GitLab API token, so `ci-api` has no job to serve.
  A `maintainer` at Owner level would be a live Owner credential on a repo with no
  administrative automation — strictly more privilege than anything needs, which is
  the opposite of the point.
- So: **three identities — reader, verifier, writer.** The two privileged patterns from
  the sibling (`api`-scope, Owner) are deliberately *not* copied, because copying them
  would add capability that has no consumer.

### 2.2 The three

| # | Token name (becomes the bot's display name) | Scope | Access level | Backs | Environment scope it should have |
|---|---|---|---|---|---|
| 1 | `teleframe-agent-reader` | `read_api` | 30 Developer | `GITLAB_READ_TOKEN` | `agent-read` |
| 2 | `teleframe-agent-verifier` | `read_api` | 30 Developer | `GITLAB_VERIFY_TOKEN` (new) | `agent-verify` |
| 3 | `teleframe-agent-writer` | `write_repository` | 30 Developer | `GITLAB_TOKEN` | `agent-write` |

Reasoning per row:

**Reader — `read_api` / Developer.** Matches the sibling's `opencode-agent-reader`
token id 25 exactly (same scope, same access level). This job reads the commit and
prints a verdict. It writes nothing, so `write_repository` would be unearned.

**Verifier — `read_api` / Developer, separate from the reader.** The verifier is
unattended, runs on someone else's red pipeline, and is the job most likely to be
pointed at untrusted input (a red log, a failure report). It gets its own identity
rather than sharing the reader's so that: (a) its API calls are attributable
separately in the audit log; (b) the two can be granted independently later — when the
verifier gains the ability to file an issue or open an MR, it gets its own token
promoted and the reader is untouched; (c) revoking a misbehaving verifier does not
also blind the reader. The sibling did not separate these two, but it also never had a
verifier job.

**Writer — `write_repository` / Developer, downgraded from Maintainer.** The existing
`teleframe-cicd-push` (token id 4) is `write_repository` at access level **40
(Maintainer)**. `write_repository` only needs push; 40 additionally confers the
ability to edit project settings, CI/CD variables and protected branches — none of
which the warm-ledger commit uses. Level 30 is what the sibling used for its
write-scoped token. This is a downgrade of an existing credential and therefore needs a
human decision; it is listed as such in §3, not applied.

### 2.3 The safety properties this preserves

- **Only the writer can write.** Two of three tokens are `read_api`. Even a fully
  prompt-injected reader or verifier cannot push, and `.gitlab-ci.yml` already proves
  the absence of `GITLAB_TOKEN` at the top of both jobs, so the isolation is asserted,
  not assumed.
- **No identity may hold a Telegram session.** Verified: all five Telegram-related
  variables are `envscope=warm-live`, and the only job using that environment is the
  human-run warm lane. The three agent identities are wired to `GITLAB_READ_TOKEN`,
  `GITLAB_VERIFY_TOKEN` and `GITLAB_TOKEN`, none of which are session credentials, and
  `opencode-verify` additionally `unset`s `TELEGRAM_USER_SESSION TELEGRAM_API_ID
  TELEGRAM_API_HASH TELEFRAME_WARM` and then proves the absence. Creating these tokens
  does not touch that boundary: a GitLab token is not a Telegram session, and none of
  the three identities is ever granted a variable scoped to `warm-live`.

---

## 3. What needs a human — exact commands

**Nothing below has been executed.** Each `glab api` call that *would* create
something is unverified-by-execution, and is marked `PROPOSED — NOT RUN`. Every
read-only call in §1 was executed and its real output is quoted above.

Run all of these with the host exported, from anywhere:

```bash
export GITLAB_HOST=gitlab.pubg-sell.ir
```

### 3.1 The decision that must come first

Whether to **replace** or **add to** the existing writer token. Replacing means the old
`teleframe-cicd-push` secret stops working; if anything outside this repo uses
`GITLAB_TOKEN`, it breaks silently at the next pipeline. I did not check for external
consumers and cannot. **Recommendation: add first, cut over second** — create all three,
re-point the variables, verify one green pipeline, then revoke the old token. That is
the order the commands below are written in.

### 3.2 Create the three identities (PROPOSED — NOT RUN)

```bash
# 1. the reader — read_api, Developer(30). Expires in 1 year.
timeout -k 5 60 glab api --method POST "projects/4/access_tokens" \
  --field name=teleframe-agent-reader \
  --field scopes='["read_api"]' \
  --field access_level=30 \
  --field expires_at="$(date -d '+1 year' +%Y-%m-%d)"

# 2. the verifier — read_api, Developer(30).
timeout -k 5 60 glab api --method POST "projects/4/access_tokens" \
  --field name=teleframe-agent-verifier \
  --field scopes='["read_api"]' \
  --field access_level=30 \
  --field expires_at="$(date -d '+1 year' +%Y-%m-%d)"

# 3. the writer — write_repository, Developer(30). NOT 40; see 2.2.
timeout -k 5 60 glab api --method POST "projects/4/access_tokens" \
  --field name=teleframe-agent-writer \
  --field scopes='["write_repository"]' \
  --field access_level=30 \
  --field expires_at="$(date -d '+1 year' +%Y-%m-%d)"
```

Each response contains the token **value** exactly once. Do not paste it into a file,
a commit, or a chat. Pipe it straight into the variable and discard.

### 3.3 Wire them to CI variables (PROPOSED — NOT RUN)

`GITLAB_READ_TOKEN` already exists at scope `*`; §3.5 narrows it. `GITLAB_VERIFY_TOKEN`
is new and must be added — nothing consumes it until the CI diff in §4 is applied.

```bash
# GITLAB_READ_TOKEN -> the reader's secret, narrowed to agent-read
timeout -k 5 60 glab api --method PUT "projects/4/variables/GITLAB_READ_TOKEN" \
  --field value="$READER_TOKEN" --field masked=true --field environment_scope=agent-read

# new: GITLAB_VERIFY_TOKEN -> the verifier's secret, scoped to agent-verify only
timeout -k 5 60 glab api --method POST "projects/4/variables" \
  --field key=GITLAB_VERIFY_TOKEN --field value="$VERIFIER_TOKEN" \
  --field masked=true --field environment_scope=agent-verify

# GITLAB_TOKEN -> the writer's secret, still agent-write only
timeout -k 5 60 glab api --method PUT "projects/4/variables/GITLAB_TOKEN" \
  --field value="$WRITER_TOKEN" --field masked=true --field environment_scope=agent-write
```

### 3.4 Retire the old writer token — LAST, and only after a green pipeline (PROPOSED — NOT RUN)

```bash
timeout -k 5 60 glab api --method DELETE "projects/4/access_tokens/4"
```

This is destructive and irreversible. It removes `teleframe-cicd-push` (token id 4,
user id 73) and leaves `user 73` behind as an orphaned, powerless bot. Do not run it
until §3.2 and §3.3 are done and one `opencode-read` + one `opencode-write` pipeline has
gone green. Verifying without waiting on CI: `glab api "projects/4/access_tokens"` will
show the new tokens with a fresh `last_used_at` after the first run.

### 3.5 Narrow `GITLAB_READ_TOKEN` today, with no new token at all (PROPOSED — NOT RUN)

Independently of the above, this one is safe and is worth doing regardless of whether
the rest happens: `GITLAB_READ_TOKEN` currently has `environment_scope=*`, which means
it is visible to **every job in the repo**, not just the agents. Restricting it to
`agent-read` costs nothing and shrinks the blast radius immediately.

```bash
timeout -k 5 60 glab api --method PUT "projects/4/variables/GITLAB_READ_TOKEN" \
  --field value="$CURRENT_VALUE" --field masked=true --field environment_scope=agent-read
```

(The value must be re-supplied; `--field value=` with the existing secret is required
because `PUT` replaces the whole variable. If the value is not to hand, do this at the
same time as §3.3, when the new token value is in hand anyway.)

---

## 4. CI change that is needed but NOT applied

`opencode-verify` currently has no `GITLAB_*` variable of its own — it uses
`CI_JOB_TOKEN` opportunistically and degrades gracefully without it. Giving it
`GITLAB_VERIFY_TOKEN` therefore requires a one-line addition to its `before_script`
block in `.gitlab-ci.yml`, and **only** if the operator wants the verifier to be able
to read job logs through the API rather than re-deriving them.

I did not apply this. `.gitlab-ci.yml` in this repo carries long measured comments
about runner failures and isolation proofs; editing it is a change to a file whose
history is load-bearing, and the benefit is optional. The diff, if wanted:

```diff
--- a/.gitlab-ci.yml
+++ b/.gitlab-ci.yml
@@ opencode-verify before_script
       for V in GITLAB_TOKEN; do
         if [ -n "$(eval echo \$$V)" ]; then echo "FATAL: $V is in scope for the VERIFIER job"; exit 1; fi
       done
-      test -n "${OMNIROUTE_API_KEY_READ:-}" || { echo "FATAL: the verifier has no LLM credential"; exit 1; }
+      for V in GITLAB_TOKEN GITLAB_READ_TOKEN; do
+        if [ -n "$(eval echo \$$V)" ]; then echo "FATAL: $V is in scope for the VERIFIER job"; exit 1; fi
+      done
+      test -n "${OMNIROUTE_API_KEY_READ:-}" || { echo "FATAL: the verifier has no LLM credential"; exit 1; }
+      test -n "${GITLAB_VERIFY_TOKEN:-}" || { echo "FATAL: the verifier has no read identity"; exit 1; }
       echo "isolation OK: no write token in the verifier environment; read-scoped LLM key present"
```

Note the second line: once `GITLAB_READ_TOKEN` is narrowed to `agent-read` (§3.5), the
verifier's assertion must assert against **both** GitLab tokens, or the isolation proof
silently stops covering the reader's credential.

---

## 5. Security concerns found — reported, NOT fixed

1. **`GITLAB_READ_TOKEN` has `environment_scope=*`.** Verified in §1.4. It is
   therefore in scope for every job in teleframe, not only `opencode-read` — including
   every cold gate and the mirror job. It is the one credential in this repo whose
   scope contradicts its name. Fix in §3.5, not applied.

2. **The identity behind `GITLAB_READ_TOKEN` is unproven.** Verified: `projects/4/
   access_tokens` lists exactly one token (`teleframe-cicd-push`), so the read path is
   **not** using a project-scoped read token. The variable is masked and I did not
   attempt to read it, so I cannot state whose credential it is. The working
   hypothesis is that the read jobs currently authenticate as the **operator's own
   personal access token** — which is the exact thing this document exists to remove.
   Confirming it requires reading the variable's value in a secure context; that is a
   human action and I did not take it.

3. **`teleframe-cicd-push` is over-privileged at access level 40.** `write_repository`
   does not require Maintainer. See §2.2 and §3.4.

4. **Every agent CI variable is `protected=false`.** Verified in §1.4 — all seven
   `OPENCODE_*`/`AGENT_*` switches and both GitLab tokens. So an agent pipeline can run
   from any branch, and the write agent can push from any branch. `OPENCODE_PUSH`
   gating is the only thing between a feature branch and a push to `main`, since
   `opencode-write` runs `git push origin HEAD:main`. Not fixed here: making these
   protected changes which pipelines run at all, which is a policy decision.

---

## 6. Appendix — the model in one paragraph

One identity per agent job, and only for jobs that exist. `read_api` for every job that
does not write; `write_repository` for the single job that does; no `api` scope and no
Owner level anywhere, because teleframe has no mirror-by-token and no administrative
automation to justify them. Each token is environment-scoped to the job that holds it, so
a credential's reach is its name. Each job already proves the absence of what it must not
hold before it starts, and those proofs are extended — not weakened — by this change. The
writer never holds a Telegram session, because every Telegram variable is scoped
`warm-live` and the warm lane is `when: never` and human-run.