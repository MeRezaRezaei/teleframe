You are an L3 research agent (parent: `nfc-normalisation`, an L2 agent). REPO: /home/me/Documents/projects/teleframe, branch main.

YOU ARE **READ-ONLY**. Do NOT edit, create, or delete ANY file — including NO test file. Do NOT run mutating git commands. Another agent is editing files concurrently. Your job is to REPORT the exact scaffolding I need so I can write one test class correctly the first time.

FIRST ACTION (before any research): append one row to the tail of `/home/me/Documents/projects/teleframe/docs/agent-registry.md` via ONE `cat >> file <<'ROW'` heredoc, using exactly:
`| **test-harness-map** | L3 | execution | nfc-normalisation (L2) | read-only audit: IngestTestCase scaffolding + test naming to avoid collisions | <ISO8601 now> | in progress |`
If it fails, continue and note it.

Every command bounded: `timeout -k 5 <secs> <cmd>`. Exit 124 is a NAMED FAILURE you report.

## CONTEXT
I must add a new PHPUnit test class covering Unicode NFC normalisation on the message search path. It will live under `tests/Ingest/Queries/`. I need to know EXACTLY how to write it so it runs green first time.

## YOUR TASKS

### 1. Read and report the base test class in full
Find the base class used by the existing search tests. `tests/Ingest/Queries/MessageSearchQueryTest.php` extends `IngestTestCase` — find that file (try `grep -rn "class IngestTestCase" /home/me/Documents/projects/teleframe/tests`). Print its FULL contents verbatim (it is a base class, likely short). I need to know:
- Its namespace and exact `use` statements
- What it does in setUp (migrations? in-memory sqlite? schema creation?)
- Any helper methods available to subclasses (e.g. a way to insert a `tf_messages` row, a way to get an account id)
- Whether it is abstract and what it requires

### 2. Report the full set of required `use` imports for a test in that directory
Read the top 30 lines of `tests/Ingest/Queries/MessageSearchQueryTest.php` and `tests/Ingest/Queries/MessageSearchTokenBudgetTest.php` verbatim. I need the exact import list and the PHPUnit base class in use (`PHPUnit\Framework\TestCase` vs something else), plus any attributes/annotations style (e.g. `#[CoversClass]`, `/** @test */` vs `test` prefix).

### 3. Show me a COMPLETE working example of how a test inserts a message and searches
From `MessageSearchQueryTest.php`, quote VERBATIM (with line numbers) one complete test method that:
- inserts a message via `(new MessageSearchIndexer)->index($accountId, $id, $text, $peerType, $peerId)`
- then searches via `(new MessageSearchQuery)->search($accountId, $needle)`
- and asserts on the result count.
I need the exact account id / peer type / peer id literals that make the fixture work (does the row need a matching `tf_messages` row to be returned by search? The search joins back to `tf_messages` — tell me whether the existing tests insert a `tf_messages` row too, and if so quote that insert).

### 4. Name-collision survey
- `ls /home/me/Documents/projects/teleframe/tests/Ingest/Queries/`
- `find /home/me/Documents/projects/teleframe/tests -name '*.php' | xargs -n1 basename | sort` — report any file whose name contains `Nfc`, `NfcNormalisation`, `Unicode`, `Normalis`, `Normaliz`, or `Canonical`. I need a class name guaranteed not to collide with another concurrently-running agent's test file.
- Report the phpunit config: which directories are in the test suite (`phpunit.xml` / `phpunit.xml.dist`) — quote the `<testsuites>` block verbatim.
- Report whether there is a "one test class per file" enforcement test that scans tests/ — grep for something like `classFileNameMatches` or a lint over tests. Quote it if found.

### 5. How to run ONE test file, bounded
- Find the exact command the repo uses to run a single test file with sqlite (no Postgres needed). Quote `composer.json` scripts verbatim, and `phpunit.xml`'s env section verbatim.
- Report the PHP version and whether `vendor/bin/phpunit` exists.
- Confirm whether running `vendor/bin/phpunit tests/Ingest/Queries/MessageSearchQueryTest.php` requires any env var (e.g. `DB_CONNECTION=sqlite`, `TELEFRAME_PG`). DO NOT actually run the suite for longer than a bounded time; if you do run anything, use `timeout -k 5 40` and report the exit code. It is fine to NOT run it.

## RETURN FORMAT
Compact report with verbatim quoted code blocks and file:line references. Where you quote code, quote it EXACTLY — I will copy from your report. Flag explicitly anything that does not exist. Do not write any code or test yourself.

I'll start with the registry row, then audit.

Exit 124 on the single-file run (60s) — migrations are slow. Let me get a real number with a longer bound and read the tokenizer.
