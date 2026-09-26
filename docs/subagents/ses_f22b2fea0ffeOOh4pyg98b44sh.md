# Subagent report `ses_f22b2fea0ffeOOh4pyg98b44sh`

- agent: `general`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f290a62f0ffeczQswq0mHB8HfO`
- title: Extract goal round 2 D (@general subagent)
- started: 2026-09-26T10:40:06Z
- messages: 20
- tokens in/out/reasoning: 17428/5362/6702

---

Rotation item verified: **no literal `gh[op]_`/`glpat-` token in the working tree or in any of the 179 reachable commits (1955 blobs, full-history scan).** But four siblings are concrete and proven.

---

### 116 — The gitlab-auth gate cannot tell a GitLab outage from a bad token; it reports both as "cannot authenticate"

**Evidence** — `scripts/smoke.sh:214-218`:
```bash
elif timeout 40 git ls-remote gitlab main >/dev/null 2>&1; then
  ok "the gitlab remote is credential-free AND usable"
else
  bad "the gitlab remote cannot authenticate — the documented CI push path is broken (mission 95)"
```
`2>&1` is discarded, so the status code that separates the cases is thrown away. Run against a real HTTP server, the gate's own `else` branch:
```
--- server returns HTTP 500 (git exit 128) ---
FAIL: the gitlab remote cannot authenticate — the documented CI push path is broken (mission 95)
   raw git says: fatal: The requested URL returned error: 500
--- server returns HTTP 401 (git exit 128) ---
FAIL: the gitlab remote cannot authenticate — the documented CI push path is broken (mission 95)
   raw git says: fatal: could not read Username for 'http://127.0.0.1:8792': terminal prompts disabled
```
**Why not done:** the 2026-09-26 HTTP 500 *is* this event. The gate told the operator his credentials were broken when the server was down — a false credential alarm one day after he was told to rotate a token. That is the noise that makes operators reflexively re-rotate, and the reflex "fix" for a false auth alarm is pasting a token into the remote URL — which line 212 (`grep -qE 'oauth2|glpat|@gitlab'`) then reports as a violation. The gate manufactures the credential-hygiene anti-pattern it exists to prevent.
**Acceptance:** `bash scripts/smoke.sh --self-test` must include a case where a probe remote returns 500 and smoke prints a distinct non-auth failure naming HTTP 500, and the suite exits 0:
```
bash scripts/smoke.sh --self-test 2>&1 | rg -q 'gitlab remote is DOWN|server-side'
```

### 117 — The `integrity` CI job cannot be GREEN: gate 7j reads a remote that only exists on the operator's box

**Evidence** — `.gitlab-ci.yml:14` claims *"The same gates the ledger claims are GREEN, run in CI, not just locally."* Gate 7j (`scripts/smoke.sh:209-211`) grades `git remote get-url gitlab` — a hand-added remote. A GitLab CI checkout has only `origin`. Suite run in a CI-shaped clone (fresh clone, `origin` only, exactly the CI remote set):
```
FAIL: no gitlab remote configured — the glab gate's push path has no target
SMOKE: RED (2 failures, 62 ok, 3 skipped)   rc=1
```
It is not `--expect-skip`-able either: `smoke.sh:5-9` defines `--repo-only` as *"skip every check that reads the OPERATOR'S MACHINE"*, and 7j reads the machine (hand-added remote + live network), but it sits outside the boundary — unlike its two siblings `install-identity` (`smoke.sh:138-140`) and `live-model-cap` (`smoke.sh:139`), which *are* bounded. One machine fact escaped the scope fence.
**Acceptance:** the CI-shaped run must not fire 7j:
```
rm -rf /tmp/ci && git clone -q . /tmp/ci && ! (cd /tmp/ci && bash scripts/smoke.sh --repo-only 2>&1 | rg -q 'no gitlab remote configured')
```
(fails today), and the gate's machine half must be declared in the `.gitlab-ci.yml:58-60` `--expect-skip` set.

### 118 — The disaster-recovery guarantee is prose-only; no gate proves the private content reached `origin`, and today it exists nowhere

**Evidence** — the guarantee is asserted in `multi-parallel-nested-subagent-goal-driven-development/references/state-and-publishing.md:68-72`: *"If the self-hosted GitLab server is lost: clone the **private** GitHub repo, and `.brain` is on its `brain` branch. Nothing is lost."* The only gates are string-matches on the *script source* (`smoke.sh:237-245` greps `publish.sh` for push shapes; `smoke.sh:266-273` greps for the words `EVERY project using this stack gets the two-remote split` and `losing the self-hosted GitLab server`). Nothing reads remote state. Actual state:
```
$ git ls-remote --heads origin
498637a…  refs/heads/fix/false-green-gates
0809044…  refs/heads/main
$ git branch -a | rg brain        # (nothing)
$ ls .brain                        # No such file or directory
$ git log --all --oneline -- .brain  # (nothing)
```
The `brain` branch exists on neither remote; `.brain` is nowhere. The DR property is not merely untested — it is currently false, and all four gates stay green.
**Acceptance:** a gate that probes the backup, not the working remote:
```
git ls-remote --heads origin | rg -q 'refs/heads/brain' && rg -q 'ls-remote --heads origin' scripts/smoke.sh
```
(fails today) — plus the `brain` branch must actually be pushed, or the `references/state-and-publishing.md:18-25` worktree step executed.

### 119 — The publish job writes a plaintext `GH_TOKEN` into the checkout, un-ignored, and skips its own cleanup on failure

**Evidence** — `.gitlab-ci.yml:95-100`:
```bash
printf 'GH_TOKEN=%s\n…' "$GITHUB_MIRROR_TOKEN" … > .runner.env
chmod 600 .runner.env
CI_ENV_FILE=… bash scripts/publish.sh
rm -f .runner.env
```
`set -eu` at line 93 aborts before the `rm` when `publish.sh` fails. Replaying the block verbatim with a failing publisher:
```
job exit=7
STILL PRESENT: GH_TOKEN=gho_EXAMPLEfakevalue0000000000000000
gitignored? -> NO — not ignored
git would commit it? -> ?? .runner.env
```
`.gitignore` (5 lines) has no `.runner.env`, and `rg -i gitignore scripts/*.sh .gitlab-ci.yml` returns **nothing** — no gate covers ignore hygiene. The same snippet is copied verbatim into the traveling skill at `references/state-and-publishing.md:38-45`, so every project using the stack inherits the un-ignored token and the failure-path leak. The header claim *"no token is ever committed or echoed"* (`publish.sh:21`) is true for echo and false for commit.
**Acceptance:**
```
rg -q '^\.runner\.env$' .gitignore
```
plus a negative test: a publisher forced to fail must leave no `.runner.env` (`trap 'rm -f .runner.env' EXIT`, mirroring `publish.sh:62`) — assertable with the same fake-token replay used above.

---

**Not proposed** (checked, genuinely clean): no `.env` committed (`git ls-files | rg '\.env'` → none); no token literal in the working tree; the `gitlab` remote URL is credential-free; `publish.sh:79-80` does re-scan the public tree for `.brain`; `--force-with-lease` prevents silent clobber. Also absent repo-wide: any retry, backoff, fallback, or health-check for either remote (`rg -i 'retry|backoff|fallback|healthcheck|alert' scripts/*.sh .gitlab-ci.yml` → 0 hits) — folded into 116/118 rather than raised separately, since the fix is the gate reading status codes, not a retry loop.
