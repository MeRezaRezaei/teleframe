You are an L1 agent in a 7-lane parallel wave. Work in /home/me/Documents/projects/teleframe (shared worktree, other agents are running RIGHT NOW).

GOAL (you own exactly this, nobody else's): Make the repo's agent-facing entry documents safe and honest for a PUBLIC repository, and give the operator a public AGENTS.md that describes the real repo instead of the private agent doctrine.

BACKGROUND: The operator is splitting his repos. GitLab keeps the full private repo (`teleframe-private`); GitHub gets the public tree produced by an allowlist manifest (another agent is building `bin/public-manifest.txt`, `bin/check-public-surface.php`, `bin/export-public-repo.sh`). Recorded as D-035 in docs/decisions.md — read it first. Today the tracked internal surfaces include: `.brain/` (11 files), `.ledger/` (38), `.opencode-ci/` (2), `inspection-snapshot/` (33), `docs/subagents/` (218), `docs/verbatim/` (42 — the operator's own raw words), `docs/evidence/` (25), `docs/test-reports/` (2), `docs/plans/`, `docs/decisions.md`, `docs/agent-registry.md`, `docs/agent-identities.md`, `HANDOFF.md`, `.warm-ledger.json`, `.credential-guard-baseline`.

YOU OWN EXACTLY THESE FILES — touch nothing else:
  AGENTS.md          (rewrite)
  HANDOFF.md         (delete or rewrite — your call, justify it)
  llms.txt           (rewrite or verify)
  README.md          (only if it leaks private facts — verify first, do not restructure it unasked)
Other agents own: every .github/workflows/*.yml, .gitlab-ci.yml, bin/*, .gitignore, .gitattributes, and everything under docs/. DO NOT touch docs/, bin/, .gitlab-ci.yml, or .github/.

TASK 1 — the current root AGENTS.md is ~300 lines of INTERNAL operating doctrine. Read it fully (`timeout -k 5 30 cat AGENTS.md`) and inventory every sentence that would be meaningless, misleading, or embarrassing in a public repo: references to `.brain/`, the agent registry, verbatim doctrine, "the operator", the internal doctrine path `~/Documents/projects/goal-driven-parallel-agents/...`, red-line numbering, self-hosted GitLab at `gitlab.pubg-sell.ir`, the internal runner topology, and any real machine/host facts. Then produce a NEW AGENTS.md for the public repo that keeps exactly what a contributor or an AI agent genuinely needs, and drops all of it.

The new AGENTS.md must retain, VERBATIM or near-verbatim where it is contract text:
  - the "Single-package layout" table (src/Core/MTProto, src/Core/Schema, src/{Core,Bot}/Methods + Generated, src/Laravel/Services, src/Teleframe/{...} modules, src/Laravel/Console, src/Teleframe/Handler, the Teleframe/Teleclient faces, src/Laravel glue) — this is real architecture and is genuinely useful;
  - the "Generated artifacts — never hand-edit" section (the @generated markers, the artisan/regenerate commands);
  - the "Hard rules": ZERO REGEX outside `src/Laravel/*`, `src/Schema/*`, `src/Bot/*` (preg_* banned; `src/Teleframe/Handler/*` and `src/Core/*` strictly zero-regex); session strings are credentials, `.env` must never be committed, enforced by `php bin/scan-credentials.php`; the verbatim archive is byte-for-byte IF it stays tracked (say so conditionally, because it becomes private-only); the opaque Redis wire keys that must not be renamed (`tg:stream:updates`, consumer group `teleclient`, `tg:bus:routes`, the DL stream, the reload channel); the fixed public bind keys.
  - a "Gates" section that reflects where the gates RUN NOW: GitHub Actions. Read the other agents' new workflow files under `.github/workflows/` if they already exist when you write; if they do not exist yet, describe the gate COMMANDS (which are stable) and say they run in GitHub Actions on PHP 8.3/8.4 plus postgres:17 and mysql:8.4 service containers, without inventing workflow file names that do not exist yet. Do NOT list workflow filenames you have not verified exist.
  - "Known gaps / limitations" (PSR-7/17 not used by design; Layer 229 schema catalogue vs Layer 227 wire — intentional, never "fix" it; PSR-3 logging seam, silent by default via NullLogger; StreamSocket proxy tunneling).
  - a short "Specs and plans" pointer IF docs/superpowers/specs and docs/superpowers/plans are public (check against the allowlist concept: they are normal project documentation, so they most likely ARE public — verify they contain no private facts, and if they do, say so in your report instead of silently keeping the pointer).
Add one line stating the CI runner is GitHub Actions and that GitLab is used only for the private/public split — so a public reader is never confused about where gates run.

TASK 2 — HANDOFF.md: read it. If it is an internal session-handoff (references to in-flight sessions, agents, private paths), DELETE it (`git rm` is NOT yours to run — simply empty it to a one-line stub: "# Removed — this file was an internal session handoff and is not part of the public repository. It lives only in the private repo."). If it contains genuine user-facing documentation, rewrite it instead. Justify whichever you did.

TASK 3 — llms.txt: read it. It is a machine-facing summary of the repo. Make sure it describes ONLY public reality (the public package, the public gates, the public architecture) and contains no internal doctrine, no `.brain`, no private host. Keep it short and factual — it is read by agents, so literal and specific beats prose.

TASK 4 — README.md: read it and grep it for leaks only (private hostnames, internal paths, credential references, "the operator", `.brain`, gitlab.pubg-sell.ir). If clean, change NOTHING and say so. If it leaks, fix only the leaking lines.

STYLE (this file is read by an AI agent with no other context — see the repo's own rule that docs are written for machine readers too): state rules as literal, checkable statements; every command literal and copy-pasteable with its directory; no "be careful"-tone guidance without a check behind it; at most ONE emphasised line in the file. Do not add motivational prose. Do not reference the private repository, the private repository's URL, or the internal doctrine by path — a public reader cannot follow those links and their presence is itself a leak.

CONSTRAINTS: every command `timeout -k 5 <secs> <cmd>`. Do NOT run composer, phpunit, or composer verify. Do NOT `git add`, `git commit`, `git rm`, or `git push` — deleting HANDOFF.md means emptying the file to the stub above, the orchestrator stages it. Never edit docs/ — another agent owns it.

VERIFY BEFORE REPORTING (quote real output):
  timeout -k 5 20 grep -rniE "\.brain|\.ledger|gitlab\.pubg-sell|goal-driven-parallel|verbatim|agent-registry|HANDOFF" AGENTS.md llms.txt README.md CONTRIBUTING.md
  (that grep must come back CLEAN or with only intentional, justified hits)
  timeout -k 5 20 wc -l AGENTS.md llms.txt README.md HANDOFF.md

RETURN (concise, no preamble): what you wrote per file; the leak inventory from the OLD AGENTS.md as a bullet list of categories dropped; the result of the verification greps (verbatim output); whether README needed changes; and any private fact you found in docs/ (path + line, NO fix — docs/ is another agent's).

I'll start by reading the files I own plus the decision record.

Now let me read D-035, check the workflows, and check the specs for private facts.
