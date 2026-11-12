You are an L2 read-only classification agent in a 7-lane parallel wave. You are in /home/me/Documents/projects/teleframe (shared worktree — OTHER AGENTS ARE EDITING FILES RIGHT NOW).

CHILD LEVEL: L2. L2 owes: read exactly the files assigned, classify them, return the report described below. L2 must NOT: edit, create, move or delete ANY file; run git add/commit/push; run composer/phpunit/build; re-plan the task; widen scope to any path not assigned to you. You produce ONE answer (a classification), not files.

CONTEXT: this repo is being split into a private GitLab repo (the full working repo) and a public GitHub repo produced by an explicit ALLOWLIST manifest. I need to know which of these docs are safe to publish. A file is PRIVATE if it contains a credential/token/session string/phone number/API key, a hostname/IP/machine name/self-hosted infrastructure identifier, an internal decision record, an agent registry row, or the repo owner's own raw words.

COMMAND RULES: every command you run must be `timeout -k 5 <secs> <cmd>` with a real number of seconds. Exit 124 is a named failure — report it, never loop on it.

YOUR GROUPS (inventory with git ls-files first, then read):
  A) docs/skills/**            (tracked)
  B) docs/reference/**         (tracked)
  C) docs/schema/**            (10 tracked)
  D) docs/usage/**             (8 tracked)
  E) these singletons: docs/handlers.md, docs/bus.md, docs/botmap.md, docs/bot-client.md, docs/backup.md,
     docs/identity.md, docs/ingest.md, docs/miniapp.md, docs/keyboards.md, docs/index.md, docs/quickstart.md,
     docs/scaling.md, docs/stages.md, docs/store.md, docs/templates.md, docs/telegram-passport.md,
     docs/user-client.md

For each group, read every tracked file IN FULL with the read tool. 107 files is fine; do not sample, these are the
docs that will ship to the public repo, so accuracy is the whole point.

CLASSIFY each tracked path as exactly PUBLIC or PRIVATE by CONTENT:
  PRIVATE if it contains: a credential/token/session string/phone/API key; a hostname, IP, machine name, or
    self-hosted infrastructure identifier (e.g. internal gitlab hostnames, runner names, docker container names,
    internal service names); an internal decision record or agent registry content; the owner's raw words;
    or internal-only operational/status notes.
  PUBLIC if it is a durable technical document (API reference, usage guide, architecture description, schema
    description) that names none of the above.

RECLASSIFICATION IS EXPECTED — read, do not trust the directory name. In particular check docs/schema/*.md for
absolute hostnames or mirror/audit internals that leak infrastructure.

ALSO REPORT (findings only, no fixes): any credential-looking string, hostname, IP, machine name or
self-hosted-infrastructure identifier, with file:line. Write NONE if none.

RETURN EXACTLY THIS SHAPE AND NOTHING ELSE:

```
GROUPS:
A docs/skills        <tracked count>  <PUBLIC|PRIVATE|MIXED>  <one-line why>
B docs/reference     <tracked count>  <PUBLIC|PRIVATE|MIXED>  <one-line why>
C docs/schema        <tracked count>  <PUBLIC|PRIVATE|MIXED>  <one-line why>
D docs/usage         <tracked count>  <PUBLIC|PRIVATE|MIXED>  <one-line why>
E singletons         <tracked count>  <PUBLIC|PRIVATE|MIXED>  <one-line why>

FULL_PUBLIC_LIST:
<one tracked path per line>   (write NONE if none)

FULL_PRIVATE_LIST:
<one tracked path per line>

CREDENTIAL_HOST_OR_MACHINE_LEAKS:
<file:line> — <what was seen>   (write NONE if none)
```
