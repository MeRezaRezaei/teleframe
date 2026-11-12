READ-ONLY task in the PHP repo /home/me/Documents/projects/teleframe (branch main). You MUST NOT modify, create or delete ANY file, and must not run any git command that writes. `git show`/`git log`/`git diff` and file reads are fine. Do NOT run the test suite or composer verify. Every bash command must be bounded: `timeout -k 5 <secs> <cmd>`.

TASK: Verify two documentation claims about the cold-copy reclaim path, which lives in `StoreService::reclaimLocal` (src/Teleframe/Store/StoreService.php lines 651-898, docblock lines 503-650) and `TelegramTier` (src/Teleframe/Store/TelegramTier.php).

CLAIM 1 — "The remaining TOCTOU limit is documented where an operator/maintainer would actually read it, not only in the commit message."
The commit (eb623778) says the last TOCTOU hop — a LOCAL swap INSIDE the deleter — is NOT closed, only narrowed, and that the mitigation is opt-in: the verified hash is passed to the deleter as a third argument and a deleter that re-verifies closes it. Determine whether this known gap is written down in a human-facing surface. Check, in this order and report what each one actually says:
  a. /home/me/Documents/projects/teleframe/docs/store.md  (if it exists — look for any file matching docs/store*.md)
  b. /home/me/Documents/projects/teleframe/CHANGELOG.md  (or any changelog — find it)
  c. any other operator-facing doc: grep docs/ and README.md for "reclaim", "TOCTOU", "drop-local-after-index", "cold-remote-authoritative", "reclaimLocal"
  d. the source docblock itself (StoreService.php 556-582, 628-650) — confirm the limitation is stated there
Report for each: FOUND (with file:line and a short quote) or NOT FOUND. Then give a plain verdict on whether an operator reading only docs/ (NOT the source, NOT the commit message) would learn that the final TOCTOU hop is unclosed and that the deleter-seam mitigation is opt-in and unenforced. Quote the actual operator-facing wording you find.

CLAIM 2 — "The TelegramTier.php:42 docblock claim that 'a local row is not attacker-writable' was actually corrected."
Read /home/me/Documents/projects/teleframe/src/Teleframe/Store/TelegramTier.php in full. The commit says the old claim was true for `tf_store_objects` and FALSE for `tf_store_media`, and that the docblock "said so and is now corrected".
Report:
  - What the CURRENT docblock around line 42 and elsewhere in the file says about local rows and attacker-writability, with file:line and a quote.
  - Use `timeout -k 5 30 git show eb623778^:src/Teleframe/Store/TelegramTier.php` to get the PRE-commit version, and `timeout -k 5 30 git show eb623778:src/Teleframe/Store/TelegramTier.php` for the committed version, then diff the docblocks. Report exactly what text changed (before quote → after quote) at file:line.
  - Verdict: CORRECTED / NOT CORRECTED / PARTIALLY CORRECTED, with evidence.

Report back concisely with file:line citations and short quotes. Do not speculate beyond what the files say.

I'll start by locating the files and gathering the source material.

Files exist for both (a) and (b). Two independent claims → dispatching as parallel siblings.

AGENTS.md modification predates my dispatch (13:43) — not from these subagents. Continuing to wait.
