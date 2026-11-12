You are a read-only audit child (level L2) inside the repo /home/me/Documents/projects/teleframe (PHP/Laravel package, namespace MeRezaRezaei\Teleframe\*). HEAD is ddd95817. Working tree is SHARED with other agents in flight.

HARD CONSTRAINTS (violating any is a failed lane):
- READ-ONLY on the repository. You may run `grep`, `sed -n`, `cat -n`, `git log`, `git show`, `wc`, `ls` on src/, tests/, docs/, .brain/. You may write ONE throwaway probe ONLY under /tmp/v15-probe-docs-*.php and run it with plain `php`.
- Run NO tests at all (no phpunit, no composer verify).
- Do NOT run bin/regenerate or any `php artisan teleframe:*`.
- Do NOT dial Telegram, do NOT run bin/warm-local.sh, bin/live-walkthrough.php, bin/prove-real-account.php.
- Do NOT read, print or reproduce any value from .env. You may only `grep -c` for the PRESENCE of a key.
- Never run git add/commit/push. Never create a second copy/clone/checkout of the repo.
- Every command carries `timeout -k 5 <SECONDS>`.

YOUR SINGLE QUESTION — settle a recorded contradiction about the Telegram Passport DOCUMENT surface:

Two records disagree.
(a) One says the document surface IS partly wired live: the per-document decrypts run at `src/Teleframe/Passport/PassportLoginService.php:205` and `src/Teleframe/Passport/PassportAnonymousLoginService.php:359`, but NESTED per-document decrypts are never invoked.
(b) Another says the whole document surface is ABSENT: no `help.getFile` download, no `SecureData` decrypt wired into any production path (only counted), no `setPassportDataErrors`.

The parent measured that `src/Teleframe/Passport/` holds 59 files including `PassportDocument.php`, `PassportDocumentResolver.php`, `PassportFileEnvelope.php`, `SecureValueTraversal.php`, and that `setPassportDataErrors` appears in 5 files under `src/`.

WHAT TO ESTABLISH, precisely, with file:line evidence for every claim:
1. `SecureValueTraversal.php` — read it fully. What EXACTLY does it do with file vectors and `SecureData`? Does it ever call `help.getFile`? Does it ever decrypt a `SecureData` AES payload? Quote its own self-description lines (around :33-36, :232, :296, :301) and say whether the code matches the description.
2. Trace the PRODUCTION call path for documents: who calls `SecureValueTraversal`? Who calls `PassportDocumentResolver`? Who calls `PassportFileEnvelope`? For EACH, name the exact caller chain down to a public entry point (facade method, service method, or console command). Distinguish hard:
   - "the class exists and is unit-reachable / constructible" 
   - "it is reached from a production entry point when TELEFRAME_PASSPORT_ENABLED=true"
   - "the returned document data reaches a host-visible sink (a return value, a bound row, a log, an event, a report)"
   Be explicit about which of the three each one reaches.
3. `PassportLoginService.php` around line 205 and `PassportAnonymousLoginService.php` around line 359 — read the surrounding 60 lines each. What exactly is called at those lines? Is it a TOP-LEVEL document decrypt (the credentials blob) or a NESTED per-document decrypt (inside a SecureValue's files[])? Quote the code.
4. `help.getFile`: grep src/ for it (both the constructor name like `help.getFile` / `helpGetFile` and the hex id `39a5f448` / `de33b094`). Report counts and the file:line of every hit. Is there a production caller?
5. `setPassportDataErrors`: grep -rn across src/ and report every hit with file:line. Distinguish (i) schema/JSON spec files under src/Schema/ (catalog data, NOT implementation) from (ii) any actual PHP call site. State plainly how many PHP call sites exist.
6. VERDICT: for each of the three document capabilities (a) `help.getFile` download, (b) `SecureData` decrypt into a production path, (c) `setPassportDataErrors` — answer ONE of: SHIPPED-INTO-PRODUCTION-PATH / PRESENT-BUT-NOT-WIRED / ABSENT. Then explicitly state whether record (a) or record (b) is true, or whether BOTH are true in the precise sense "the top-level credentials decrypt is live while nested per-document decrypts never run".

ALSO: check `docs/` for what the package CLAIMS about documents (grep -rn "getFile\|setPassportDataErrors\|document" docs/usage/passport* docs/passport* 2>/dev/null, and any passport doc file), and report whether the documentation is HONEST about the gap — quote the disclosure line and its file:line.

Also record: commit `9c628c95` is titled "feat: horizontal relations, passport documents, live gate, and hot-reload reseat" and `7dbc4dea` is "docs(passport): correct two 'not implemented' claims that 9c628c95 made false". Run `git log --oneline --stat -1 9c628c95 -- src/Teleframe/Passport/` and `git show --stat 7dbc4dea` to see EXACTLY what each commit added/changed, and use that to explain how the surface moved.

WHAT TO RETURN (this is your whole report, no files to write in the repo):
A markdown report with sections: `## VERDICT` (the three-way answer + which record is true), `## EVIDENCE` (every claim with file:line and short quoted code), `## COMMIT HISTORY` (what 9c628c95 and 7dbc4dea did), `## DOC HONESTY`, `## WHAT IS STILL ABSENT` (smallest action that would close each, one line each). Be terse and concrete. Quote real file:line for every factual claim. If you cannot find something, say "NOT FOUND" with the exact grep you ran.

I'll start by probing the actual state of the repository.

Now targeted greps, excluding the huge schema catalog.
