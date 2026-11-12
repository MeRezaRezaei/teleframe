You are an L1 agent RE-DISPATCHED to VERIFY and FINISH. Work in /home/me/Documents/projects/teleframe (shared worktree, 5 sibling lanes are running RIGHT NOW).

CONTEXT: the original lane wrote its three files and then wedged silent for two hours before being cancelled. Its work is MOSTLY DONE and unverified. Your job is NOT to rewrite it — it is to read it, prove it is correct, and fix only what is actually wrong. Rewriting good work would be a regression.

YOU OWN EXACTLY THESE FOUR FILES — touch nothing else:
  AGENTS.md        (already rewritten, 129 lines / 12447 bytes)
  HANDOFF.md       (already reduced to a 132-byte stub)
  llms.txt         (already rewritten, 80 lines / 5337 bytes)
  README.md        (must be verified for leaks ONLY; change nothing unless it leaks)
Sibling lanes own `.github/workflows/*.yml`, `.gitlab-ci.yml`, `.gitattributes`, `.gitignore`, `bin/*`, and all of `docs/`. DO NOT touch those.

THE SITUATION: the repo is being split. GitLab keeps the full private repo; GitHub gets the public tree produced by an allowlist manifest. The root `AGENTS.md` used to be ~300 lines of INTERNAL operating doctrine and is now a PUBLIC contributor/agent contract.

STEP 1 — PROVE IT, then fix what fails. Run the leak check first:
  timeout -k 5 20 grep -rniE "\.brain|\.ledger|gitlab\.pubg-sell|goal-driven-parallel|verbatim|agent-registry|opencode-ci|inspection-snapshot|\.superpowers" AGENTS.md llms.txt README.md CONTRIBUTING.md SECURITY.md
  timeout -k 5 20 grep -rniE "the operator|meRezaRezaei|phone|session string|TELEFRAME_SESSION" AGENTS.md llms.txt README.md
Every hit must be either GONE or intentional. The manifest treats `AGENTS.md`, `llms.txt`, `README.md`, `CONTRIBUTING.md`, `SECURITY.md`, `CHANGELOG.md`, `LICENSE` as PUBLIC, so a private reference in any of them is a real leak. Also check `CONTRIBUTING.md` and `SECURITY.md` — you own them for LEAK-CHECKING only; fix a leak, restructure nothing.

STEP 2 — CHECK THE AGENTS.md CONTRACT IS INTACT. It must still contain, faithfully:
  - a single-package layout table (src/Core/MTProto, src/Core/Schema, src/{Core,Bot}/Methods + Generated, src/Laravel/Services, src/Teleframe/{…} modules, src/Laravel/Console, src/Teleframe/Handler, the Teleframe/Teleclient faces, src/Laravel glue);
  - "Generated artifacts — never hand-edit" (@generated markers; the artisan/regenerate commands);
  - the HARD RULES: zero regex outside `src/Laravel/*`, `src/Schema/*`, `src/Bot/*` (`preg_*` banned; `src/Teleframe/Handler/**` and `src/Core/**` strictly zero-regex); session strings are credentials and `.env` must never be committed, enforced by `php bin/scan-credentials.php`; the opaque Redis wire keys that must never be renamed (`tg:stream:updates`, consumer group `teleclient`, `tg:bus:routes`, the dead-letter stream, the reload channel); the fixed public bind keys;
  - a GATES section stating that gates now run in GITHUB ACTIONS on PHP 8.3/8.4 with postgres:17 and mysql:8.4, and that GitLab is used only for the private/public split. List workflow FILENAMES only if they already exist on disk — check with `timeout -k 5 20 ls .github/workflows/`. A sibling lane is still creating `regen-gates.yml` and `security.yml`, so describe gate COMMANDS (which are stable) and avoid inventing filenames you cannot see.
  - Known gaps: PSR-7/17 unused by design; the Layer 229 schema catalogue vs Layer 227 wire gap is INTENTIONAL and must never be "fixed"; the PSR-3 logging seam silent by default via NullLogger; StreamSocket proxy tunnelling.

STEP 3 — HOUSE STYLE, because this file is read by an AI agent with no other context: rules as literal checkable statements; every command literal and copy-pasteable WITH its directory; at most ONE emphasised line in the file; no motivational prose. If the file has more than one `**bold**` lead sentence, reduce it.

STEP 4 — VERIFY the other two files:
  - `HANDOFF.md`: must be the one-line stub saying it was an internal session handoff and is not part of the public repository. Confirm it is exactly that and nothing more.
  - `llms.txt`: must describe ONLY public reality — the public package, the public architecture, the public gates. No internal doctrine, no `.brain`, no private host. Read it fully; if it still describes the internal workflow, rewrite it short and factual. It is read by agents, so literal and specific beats prose.
  - `README.md`: leak-check only. It contains the package description. If clean, change NOTHING and say so.

CONSTRAINTS: every command `timeout -k 5 <secs> <cmd>`. Do NOT run composer, phpunit, or composer verify. Do NOT `git add`, `git commit`, `git rm`, or `git push`. Never reference the private repository or its URL anywhere in these files — a public reader cannot follow it and its presence is itself a leak. Never edit `docs/`, `bin/`, `.github/`, or `.gitlab-ci.yml`.

VERIFY BEFORE REPORTING (quote the real output of each):
  the two greps from STEP 1
  timeout -k 5 20 wc -l AGENTS.md llms.txt README.md HANDOFF.md
  timeout -k 5 20 ls .github/workflows/
  timeout -k 5 20 grep -c "^\*\*" AGENTS.md    # the one-emphasised-line rule

RETURN (concise, no preamble): the leak-grep output verbatim; which files you changed and exactly what you changed (or "verified, changed nothing"); which of the five required AGENTS.md sections were present vs missing; the private fact you most nearly shipped; and anything in docs/ that would leak (path + line, NO fix — docs/ is another agent's).

Now the two fixes. First, the one real leak in my files — `AGENTS.md` lines 61-66 (the raw-operator-words rule):

Now the one house-style defect — `php artisan …` commands carry no directory, so an agent with no context cannot know they run in the host app, not the repo:
