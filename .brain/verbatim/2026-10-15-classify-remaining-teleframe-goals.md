Repo: /home/me/Documents/projects/teleframe (PHP/Laravel package). This is a READ-ONLY analysis task. Do NOT edit, create, or delete any file. Do NOT run git commands that mutate state (no add/commit/checkout/reset/stash).

GOAL: find the next ACTIONABLE engineering goal.

SOURCE OF TRUTH: /home/me/Documents/projects/teleframe/.brain/verbatim-goals.md — this file is ~522KB. Do NOT dump it. Use grep/rg with targeted patterns and read only the surrounding lines you need.

It uses markdown checkboxes. Currently exactly 6 goals remain unchecked (`- [ ]`). Find them all, then CLASSIFY each:

CLASS A — ACTIONABLE BY AN AGENT. Something an engineer/agent can complete in-repo with no human decision and no external credentials. These are candidates for the next goal.

CLASS B — USER-GATED. Requires a decision only the human owner can make, or requires real credentials / a live account / a human performing an action in Telegram or on a server. Examples of what you will likely find: "rewrite git history" (destructive, owner decision), "terminate the session in Telegram" (only the account owner can), "run against a real bot". These are BLOCKED and must NOT be reported as next work.

Known from a previous pass, VERIFY each against the file rather than trusting this list:
- "SEC-3 — BLOCKED, user-gated: revoke the exposed session + purge it from pushed history" (around line 971)
- "Complete the live Passport run against a real bot from the owner's dedicated [account]" (around line 3743)
- "PROVEN BROKEN: the whole-Telegram-history ingest writes nothing to MySQL" (around line 3780)
- "Browser-visible E2E — /tg renders the real managed vault account's ..." (around line 548)
- "ok i am going to add another verbatim for now i need a version of this package to be ready..." (around line 1334)
- "i expect you to put long full verify test runs to gitlab using glab command" (around line 1553)

For EACH of the 6 unchecked goals report:
  1. the line number
  2. the goal text, quoted verbatim (trim to the essential sentence or two)
  3. CLASS A or CLASS B, with the specific reason
  4. if CLASS A: the concrete files under src/ or tests/ it appears to touch, and any gate in this repo that would verify it

Then state a RANKED shortlist of the CLASS A goals, best first, with a one-line justification each. If there are ZERO class A goals, say so plainly rather than promoting a blocked goal — do not invent work.

USEFUL CROSS-CHECKS (read-only, safe):
  timeout -k 5 120 git log --oneline -40        # already-done work
  timeout -k 5 30  ls docs/usage/ docs/reference/ 2>/dev/null
  timeout -k 5 60  grep -rn "TODO\|FIXME" src/ --include=*.php | head -40

RETURN: the classification table for all 6, the ranked Class A shortlist, and a final one-line verdict naming the single best next goal (or "no actionable goal remains"). Be concise and factual — quote line numbers so each claim is checkable.

I'll start by finding the unchecked goals in the verbatim file.

All 6 located. Reading each with context.

## The 6 unchecked goals — verified against the file

`grep -n '^\s*- \[ \]' .brain/verbatim-goals.md` → exactly6 hits (548, 971, 1334, 1553, 3743, 3780), against 56 `[x]` in a 4989-line file.

| # | Line | Goal (verbatim) | Class | Reason |
|---|---|---|---|---|
| 1 | **548** | *"Browser-visible E2E — `/tg` renders the real managed vault account's chats … `POST accounts/{id}/switch` visibly re-seats the relay terminal"* | **B** | The ledger's own banner at **:533** reads 🔒 OWNER-GATED and quotes the owner: *"you cant validate it without me it needs interaction"*. A human in a browser is the gate; no driver exists in-repo. |
| 2 | **971** | *"SEC-3 — BLOCKED, user-gated: revoke the exposed session + purge it from pushed history"* | **B** | Self-labelled. Needs (1) a destructive `filter-repo` history rewrite on a shared remote and (2) session termination *inside Telegram*. `.credential-guard-baseline` still carries **3** receipted lines. |
| 3 | **1334** | *"ok i am going to add another verbatim … i need a version of this package to be ready and it must only have these things"* (Version One, V1.1–V1.6) | **A — narrowly** | 11 of 12 code-fixable items closed in `8a6a2b28`; the Passport document surface closed in `9c628c95` (2026-10-14). **One half is still open and is pure code/docs** — see below. |
| 4 | **1553** | *"i expect you to put long full verify test runs to gitlab using glab command and leave them so you can continue working in project async"* (Cycle 22) | **B (residual only)** | Defect 1 closed by `5509458c` (amqp tests now assert through a seam); Defect 2's stale pin closed by `951e1e88` (test derives from the baseline). What remains is the **owner's decision** on the stale `9b24568f8d98` baseline line — the goal says "*no agent edits that file on a guess*". |
| 5 | **3743** | *"Complete the live Passport run against a real bot from the owner's dedicated Telegram account"* | **B** | *"What blocks completion is an INPUT, not code"* — Telegram has no API to list an account's bots; the token is issued once by @BotFather to the creator. Its code residual (documents) shipped in `9c628c95`. |
| 6 | **3780** | *"PROVEN BROKEN: the whole-Telegram-history ingest writes nothing to MySQL. `tf_messages` has 0 rows"* | **DONE — stale checkbox** | Acceptance met live in `511b4621` (`SELECT COUNT(*) FROM tf_messages` → **6**, real ids). Causes fixed: `3ede9fc5` (the "EOF" was a read timeout), `7c6c2f88` (the mirror discarded 99% of what it fetched). The ledger records the closure itself at **:4199** and **:4431**. |

## The one Class A item (goal 1334, residual)

**The last unclosed half of ledger item #12 (line 4860):** `docs/usage/passport.md` §0 still asserts, in shipped docs, two things that are now **false**:

- `docs/usage/passport.md:31` — *"Not implemented: the document surface… does not download them with `getFile`, does not decrypt them… nothing calls `PassportDecryptor` with bytes."*
- `docs/usage/passport.md:44` — *"Not implemented: error re-requesting. There is no `setPassportDataErrors` (Bot API) call and no `users.setSecureValueErrors`."*

Both are refuted by `9c628c95` (2026-10-14): `PassportDocument*.php`, `PassportFileEnvelope.php` (`upload.getFile#be5335be`, with the `help.getFile` non-existence cited in-code), `PassportErrorReporter.php` (`setPassportDataErrors` + `users.setSecureValueErrors#90c894b5`), `tests/Passport/PassportDocumentCoverageTest.php`. `docs/usage/passport.md` was last touched at `7312eda7`, which predates the commit.

**Compounding:** the disclosure is unreachable on a stock install — `composer.json:107` puts `"/docs"` in `archive.exclude`, and `docs/usage/passport.md` is absent from the `bin/public-manifest.txt` allowlist (21 `docs/` entries, passport not one), so the GitHub mirror also strips it.

**Files:** `docs/usage/passport.md`, `docs/telegram-passport.md`, `composer.json:100-112`, `bin/public-manifest.txt`.
**Gates:** `vendor/bin/phpunit tests/Passport`, `php bin/standalone-smoke.php`, `php bin/scan-credentials.php`, `php bin/check-public-surface.php`, `php bin/prove-host-install.php`.

Note: `.brain/verbatim-goals.md:4975` names PASSPORT-DOC as "the next slice" — that pointer is now itself stale; the honesty half is what is left.

## Ranked Class A shortlist

1. **Close goal1334's item-12 half — correct the false Passport "not implemented" disclosures and make them reachable on an install.** Only genuinely un-started, fully in-repo, no-credentials, no-human-decision work left; a shipped doc currently contradicts shipped code.

That is the entire list.

## Verdict

**One actionable goal remains: close the last half of ledger item #12 under the Version One umbrella (line 1334) — correct the now-false Passport surface disclosures in `docs/usage/passport.md` and un-strip `/docs` from the install surface — the other 5 unchecked goals are 4× owner-gated plus 1× already-done-but-unchecked (line 3780, closed live in `511b4621`).**
