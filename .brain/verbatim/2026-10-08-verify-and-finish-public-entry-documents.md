You are an L1 agent replacing a lane that FAILED (provider-side) after partially finishing its work. Work in /home/me/Documents/projects/teleframe (shared worktree; 3 sibling lanes run concurrently).

GOAL (yours alone): VERIFY and FINISH the public-facing entry documents. The previous lane wrote them and died before verifying anything. Your job is to prove them correct and fix only what is actually wrong — rewriting good work would be a regression.

YOU OWN EXACTLY THESE FILES: `AGENTS.md`, `HANDOFF.md`, `llms.txt`, `README.md`, plus LEAK-CHECK-ONLY access to `CONTRIBUTING.md` and `SECURITY.md`. Do NOT touch anything else — `.github/`, `bin/`, `.gitlab-ci.yml`, `.gitattributes`, `.gitignore`, `docs/` all belong to siblings.

RESIDUE on disk: `AGENTS.md` 12182 bytes (was rewritten twice by dead lanes), `HANDOFF.md` a 132-byte stub, `llms.txt` 5337 bytes, `README.md` untouched by the dead lane.

WHY THIS MATTERS: the manifest treats `AGENTS.md`, `llms.txt`, `README.md`, `CONTRIBUTING.md`, `SECURITY.md`, `CHANGELOG.md`, `LICENSE` as PUBLIC. GitLab keeps the full private repo; GitHub gets the public tree. A private reference in any of these files is a real leak.

STEP 1 — leak check first, then fix only real hits:
  timeout -k 5 20 grep -rniE "\.brain|\.ledger|gitlab\.pubg-sell|goal-driven-parallel|agent-registry|opencode-ci|inspection-snapshot|\.superpowers|docs/verbatim" AGENTS.md llms.txt README.md CONTRIBUTING.md SECURITY.md
  timeout -k 5 20 grep -rniE "the operator|MeRezaRezaei|session string|TELEFRAME_SESSION|D-0[0-9][0-9]" AGENTS.md llms.txt README.md
Note `docs/verbatim` may legitimately appear IF the text states the archive is private-only; that is a correct mention, not a leak. Everything else must go. Never reference the private repository or its URL anywhere in these files.

STEP 2 — AGENTS.md must still carry, faithfully: (a) the single-package layout table — src/Core/MTProto, src/Core/Schema, src/{Core,Bot}/Methods + Generated, src/Laravel/Services, src/Teleframe/{…} modules, src/Laravel/Console, src/Teleframe/Handler, the Teleframe/Teleclient faces, src/Laravel glue; (b) "Generated artifacts — never hand-edit" with the `@generated` markers and the artisan/regenerate commands; (c) the HARD RULES — zero regex outside `src/Laravel/*`, `src/Schema/*`, `src/Bot/*` (`preg_*` banned; `src/Teleframe/Handler/**` and `src/Core/**` strictly zero-regex), session strings are credentials and `.env` must never be committed (enforced by `php bin/scan-credentials.php`), the opaque Redis wire keys that must never be renamed (`tg:stream:updates`, consumer group `teleclient`, `tg:bus:routes`, the dead-letter stream, the reload channel), and the fixed public bind keys; (d) a GATES section saying gates now run in GITHUB ACTIONS on PHP 8.3/8.4 with postgres:17 and mysql:8.4 service containers, and that GitLab is used only for the private/public split — list workflow FILENAMES only if they already exist on disk (check `timeout -k 5 20 ls .github/workflows/`); siblings are still creating `regen-gates.yml` and `security.yml`, so describe gate COMMANDS and never invent a filename you cannot see; (e) Known gaps — PSR-7/17 unused by design, the Layer 229 schema catalogue vs Layer 227 wire gap is INTENTIONAL and must never be "fixed", the PSR-3 logging seam silent by default via NullLogger, StreamSocket proxy tunnelling.

STEP 3 — house style, because this file is read by an AI agent with no other context: rules as literal checkable statements; every command literal and copy-pasteable WITH its directory; AT MOST ONE emphasised line in the file (check with a grep for bold lead-ins and reduce if there are more); no motivational prose.

STEP 4 — verify the other three: `HANDOFF.md` must be only the stub saying it was an internal session handoff and is not part of the public repository; `llms.txt` must describe only public reality (package, architecture, gates), no internal doctrine, no private host, short and literal; `README.md` is leak-check only — if clean, change NOTHING and say so.

CONSTRAINTS: `timeout -k 5 <secs>` on every command. Do NOT run composer, phpunit, composer verify. Do NOT `git add`/`commit`/`rm`/`push`.

VERIFY (quote real output): the two STEP-1 greps; `timeout -k 5 20 wc -l AGENTS.md llms.txt README.md HANDOFF.md`; `timeout -k 5 20 ls .github/workflows/`; the bold-line count.

RETURN: leak-grep output verbatim; which files you changed and exactly what (or "verified, changed nothing"); which of the five required AGENTS.md sections were present vs missing; the private fact you most nearly shipped; any docs/ leak (path + line, no fix).

I'll start by verifying the current state of the files on disk.

Leak grep 1: clean. Grep 2's hits are all public-identity strings (composer package name, PSR-4 namespace) and the public "session strings are credentials" rule — not private references. Now reading the files.

Now verifying facts the docs assert: bold-line count, and whether referenced paths exist in the public tree.

Checking the workflow files and locating `errors.json`, since AGENTS.md claims it is "the committed `errors.json`".

Now verifying the GATES section's claims against what CI actually runs.

Checking the DB-track PHP versions so my Gates fix is precise, not guessed.

Verifying the `errors.json` provenance before fixing that path.

Confirmed. Now making three minimal edits — no rewriting of good work.
