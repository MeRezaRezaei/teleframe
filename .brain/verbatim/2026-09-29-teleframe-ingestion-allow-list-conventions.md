Repo: /home/me/Documents/projects/teleframe (PHP/Laravel Telegram MTProto package, `merezarezaei/teleframe`).

You are a L2 read-only survey agent. Do exactly this and nothing else. Do NOT edit any file. Do NOT run the test suite. Do NOT commit. Do NOT spawn further subagents.

Every shell command must be wrapped: `timeout -k 5 <seconds> <cmd>`. Exit 124 is a reportable failure, never a retry loop.

QUESTION — I need to know EXACTLY how this project already expresses an "opt-in / only these things get ingested or mirrored" decision, so a new policy can follow the same convention instead of inventing one.

Find and report, with verbatim quotes and file:line:

1. The mirror catalog file (find it — likely under src/Schema/, loaded by `MirrorCatalog::load(...)` / `SchemaArtifacts::catalog()`). Show the STRUCTURE of its `sources` declarations: what a `sources` entry looks like in the raw JSON, what the parent key names (a wire CONSTRUCTOR, e.g. `userFull` / `botInfo`, never a method name), and what other top-level sections/keys the catalog has besides `sources`. Paste 2-3 real entries verbatim. Note: the catalog JSON-escapes the arrow in FK declarations as `FK\u2192`, so grep for that and for `sources`, not `FK->`.

2. `src/Laravel/Console/IngestGateCommand.php` (the `teleframe:ingest:gate` command) and whatever class it delegates its decision to. How does it decide WHAT to ingest? Is the decision hardcoded in PHP, read from config, or read from the catalog? Quote the deciding code.

3. `src/Laravel/config/teleframe.php` — the published config. List every key that expresses a scope/allow-list/opt-in choice (e.g. anything with `sources`, `mirror`, `tables`, `ingest`, `enabled`). Quote them.

4. `MirrorNestedSourceWalker` and `MirrorCatalog` (under src/Schema/Mirror/): how does a `sources` declaration become reachable by the walker? What makes a nested fact eligible?

5. Any pre-existing config option, env var, or artisan option that already acts as a method/table allow-list. Grep for `config('teleframe` across src/ and list what exists.

REPORT FORMAT (tight, no preamble):
- Catalog file path + its top-level keys.
- 2-3 verbatim `sources` entries with file:line.
- IngestGate decision mechanism: file:line + the deciding lines quoted.
- Relevant config keys verbatim.
- Walker eligibility rule, quoted.
- Existing allow-list options found (or "none").

I'll survey the repo for these conventions.
