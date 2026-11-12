You are an L2 read-only classification agent in a 7-lane parallel wave. You are in /home/me/Documents/projects/teleframe (shared worktree — OTHER AGENTS ARE EDITING FILES RIGHT NOW).

CHILD LEVEL: L2. L2 owes: read exactly the files assigned, classify them, return the report described below. L2 must NOT: edit, create, move or delete ANY file; run git add/commit/push; run composer/phpunit/build; re-plan the task; widen scope to any path not assigned to you. You produce ONE answer (a classification), not files.

YOUR TASK: classify the tracked files under `docs/superpowers/` for PUBLIC vs PRIVATE visibility in a repo that is about to be split into a private GitLab repo and a public GitHub repo.

COMMAND RULES: every command you run must be `timeout -k 5 <secs> <cmd>` with a real number of seconds. Exit 124 is a named failure — report it, never loop on it.

STEP 1 — inventory:
  timeout -k 5 30 git ls-files docs/superpowers

STEP 2 — group them: list the subdirectory structure (there are ~107 tracked files). For each subdirectory, read AT LEAST one representative file IN FULL with the read tool (not just grep). If a subdirectory has heterogeneous files, read more until you can classify the whole group.

STEP 3 — classify EVERY tracked path under docs/superpowers/ as exactly one of:
  PUBLIC  = genuinely fine in a public repo: technical specs, architecture, API/interface descriptions, methodology
  PRIVATE = must never be published

PRIVATE if ANY of these are true (read the content, do not infer from the filename):
  - it names or contains a credential, token, session string, phone number, API key, host, IP, or machine/hostname
  - it quotes or paraphrases the repo owner's own words / the project's verbatim archive
  - it records an internal decision record, an agent registry entry, an agent identity, an internal plan-of-record
  - it contains internal-only operational detail: self-hosted hostnames, runner names, infrastructure identifiers,
    third-party/internal service names, credentials of any kind
  - it is a working note / status report / handoff rather than a durable technical document

PUBLIC only if it is a durable technical document that names no credential, no machine, no internal decision and no
operator verbatim.

RECLASSIFICATION IS EXPECTED: your job is to READ, not to trust the directory name. `docs/superpowers/specs/` and
`docs/superpowers/plans/` may well differ. Do not guess.

ALSO REPORT (separately, as findings, no fixes):
  - any path under docs/superpowers/ that names a credential/host/machine and the file:line where you saw it
  - any tracked file under docs/superpowers/ that is UNUSABLE as a classification sample because it is binary or enormous
    (state its size in bytes)

RETURN EXACTLY THIS SHAPE AND NOTHING ELSE:

```
SUBDIRS:
<dir>  <tracked count>  <PUBLIC|PRIVATE|MIXED>  <one-line why>

SAMPLE_FILES_READ:
<path>  <bytes>  <PUBLIC|PRIVATE>  <the single phrase that decided it>

FULL_PUBLIC_LIST:
<one tracked path per line, every path you classified PUBLIC>
(note: if there are none, write exactly: NONE)

FULL_PRIVATE_LIST:
<one tracked path per line, every path you classified PRIVATE>

CREDENTIAL_OR_MACHINE_LEAKS:
<file:line> — <what was seen>   (write NONE if none)

BULK_CLASSIFIED_AS:
<path-prefix>  <reason it was bulk-classified without a full read>
```
