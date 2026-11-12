You are lane `E-COVERAGE-REALITY`, level **L1**, in the Teleframe repo at `/home/me/Documents/projects/teleframe`.

FIRST ACTION (before reading anything else): append one row to `docs/agent-registry.md` in the existing table format:
`| E-COVERAGE-REALITY | L1 | MEASURE: is root-fact=0 a modelling gap or a classification bug? | docs/superpowers/specs/2026-10-04-endpoint-modelling-backlog.md | <UTC timestamp> | running |`

## THE GOAL — A MEASUREMENT, NOT A FIX
Phase 2 of the plan landed `src/Schema/Mirror/EndpointCoverage.php`, which classifies every `update*` constructor the layer-227 scheme declares into four kinds. **Its measured output is the single most alarming number in this repo:**

```
docs/schema/endpoint-coverage.md counts:
  root-fact       0
  nested-source   0
  unmodelled    175
  total         175
```

**ZERO of 175 endpoints is classified as a root fact.** That means: not one MTProto endpoint is a catalogued table's own row type, and not one is declared as a nested source. Taken at face value it says the mirror models **no Telegram update at all** — which contradicts the fact that `tf_messages` demonstrably stores messages (`HasEndpointFixtures::updateNewMessage` ingests and lands a row), and that the catalog's 36 tables are fed by real payloads.

**So: is `root-fact = 0` a MODELLING GAP (the mirror really is that empty, and 175 endpoints is the honest backlog) or a CLASSIFICATION BUG (the classifier cannot see an edge that demonstrably exists)?** The registry row that recorded this measurement already flagged it as the open question. Answer it.

**You are MEASURING. You are NOT fixing the classifier and you are NOT modelling endpoints.** If the answer turns out to be "classification bug", your deliverable is a precise diagnosis naming the exact accessor whose shape is wrong — the integrator lane will dispatch the fix. Do not edit `EndpointCoverage.php`.

You do NOT commit.

## THE THREE HYPOTHESES TO DISTINGUISH
1. **The classifier reads the wrong accessor.** `EndpointCoverage::build()` gets root facts from `$catalog->tableNames()` / `$catalog->table($tfName)->ctors`, and nested sources from `$catalog->nestedSources()`. If `ctors` or `nestedSources()` returns a different shape than the classifier assumes (e.g. keyed differently, or a list of arrays rather than strings), the classifier partitions into `unmodelled` while the edges exist. **The plan itself flags this exact risk**: "If test 1 reports unclassified constructors, that is NOT a bug in the classifier … Check the accessor's real shape against `TlParser`, fix the accessor use." Note the classifier partitions the universe *by construction*, so a total count proves nothing about correctness.
2. **The catalog genuinely declares no `update*` ctors.** Then root-fact=0 is correct and the 175 are a real backlog. But `mirror-catalog.json` names 9 constructors somewhere — find which 9 and check whether they are `update*` or `message`/`user`/`chat` types.
3. **The scheme parse is returning a different universe than expected.** `EndpointCoverage` reads `schema/sources/TL_telegram_v227.tl` via `TlParser::parseFile()`. Check the constructor count against an independent method.

## THE MEASUREMENTS TO MAKE (each carries its command)
```bash
cd /home/me/Documents/projects/teleframe
# 1. The declared universe, by parse
timeout -k 5 60 php -r '
require "vendor/autoload.php";
$s = MeRezaRezaei\Teleframe\Schema\Generator\TlParser::parseFile("src/Schema/schema/sources/TL_telegram_v227.tl");
$u = array_values(array_filter(array_keys($s->constructors()), fn($n) => str_starts_with((string)$n, "update")));
echo "parsed update* ctors: ".count($u)."\n";
sort($u); echo implode("\n", array_slice($u, 0, 10))."\n";'
# 2. Independent count by grep (the plan notes raw grep gives 178 because updates.getState / getDifference / getChannelDifference are METHODS, not ctors — D-016)
timeout -k 5 30 grep -oE "^update[A-Za-z0-9_]+" src/Schema/schema/sources/TL_telegram_v227.tl | sort -u | wc -l
# 3. What shape does $catalog->table($name)->ctors actually have?
timeout -k 5 60 php -r '
require "vendor/autoload.php";
$s = MeRezaRezaei\Teleframe\Schema\Generator\TlParser::parseFile("src/Schema/schema/sources/TL_telegram_v227.tl");
$c = MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog::load(MeRezaRezaei\Teleframe\Laravel\SchemaArtifacts::catalog(), $s);
echo "tableNames: ".count($c->tableNames())."\n";
$n = $c->tableNames()[0] ?? null; var_dump($n);
if ($n) { $e = $c->table($n); var_dump(get_class($e)); var_dump($e); }
var_dump(array_slice($c->nestedSources(), 0, 3, true));'
# 4. Which update* ctors are named ANYWHERE in the catalog?
timeout -k 5 30 grep -oE '"(update[A-Za-z0-9_]+)"' src/Schema/schema/mirror-catalog.json | sort -u
# 5. The generated doc's own counts
timeout -k 5 30 grep -A9 "^## Counts" docs/schema/endpoint-coverage.md
```

Then answer the question with evidence.

## THE DELIVERABLE
Write **`docs/superpowers/specs/2026-10-04-endpoint-modelling-backlog.md`** (create it; the directory exists). It must contain:
1. **A one-paragraph verdict**: modelling gap OR classification bug OR both (be specific — "both" is a legitimate answer, say which part is which).
2. **Every measurement above, with its command and its output.** A number without a command is a defect (D-013).
3. **If it is (partly) a classification bug: the exact accessor, the exact line, the shape it actually returns, and the shape the classifier assumes** — precise enough that a fix is mechanical.
4. **The honest 175-endpoint backlog, ranked by blast radius × likelihood × cheapness**, so the follow-on work is dispatchable rather than a to-do fog. For each cluster, name which catalog table would plausibly own it.
5. **Honest limits**: what you did not establish, and what would falsify your verdict.

**A prior `E-coverage-reality` attempt already ran** (its registry row says "measure", twice). Check `git status --short` and see whether a spec file already exists. If it does, you are a RESUME: read it, verify its claims against your own measurements, correct anything wrong, and say in your report what you inherited and what you changed.

## FILES YOU OWN (and only these)
- `docs/superpowers/specs/2026-10-04-endpoint-modelling-backlog.md`
- your own row in `docs/agent-registry.md`

**You must NOT edit `src/Schema/Mirror/EndpointCoverage.php`, `MirrorCatalog.php`, `TlParser.php`, `docs/schema/endpoint-coverage.md` (generated), or ANY other file.** This is a read-and-measure lane. If a measurement requires running code, write it to `/tmp`, never into the repo. **Do NOT touch `tests/Schema/MySqlDialPortabilityTest.php` or `tests/Schema/ShipDialGoldenTest.php`, `docs/schema/mirror-relation-graph.md`, `src/Laravel/Migrations/**`, `tests/MySql/**`, `tests/Ingest/**`.** Do not run `git add`, `git commit`, `git stash`, `git checkout --`, or `git clean` — twenty lanes share this worktree.

## GLOBAL CONSTRAINTS
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`. Exit 124 is a NAMED FAILURE you report.
- **ZERO REGEX in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`** — you are writing a doc, but note the gate.
- Never invent a number. If you could not measure it, say "not measured" — that is a far better outcome than a plausible figure.

## REPORT BACK
- Your verdict in three sentences.
- Every measurement with its command and output.
- If a classification bug: the exact accessor, line, actual shape vs assumed shape.
- The ranked backlog, and the total endpoint count it covers.
- What you inherited from the prior attempt, if anything.
- Anything that contradicts this task description — say so plainly.

I'll start with the registration row, then measure.

Registered. No spec file exists — fresh lane, not a resume. Now measuring.

Path in the task description doesn't exist. Finding the real one.

Path in the task description is wrong — real file is `schema/sources/TL_telegram_v227.tl` (repo root, not `src/Schema/`). Re-running measurements with correct paths.

M1 confirms 175. Now the critical accessor-shape measurement (hypothesis 1).

Now the crux: how does `updateNewMessage` land a `tf_messages` row if no catalog edge exists?

The classifier's accessor is right. Now: how does `updateNewMessage` actually reach `tf_messages` if no catalog edge exists?

The key question: does the ingest path walk by TYPE (deriving edges) rather than by catalog `sources`?

Now the decisive test: run the actual walker against the `updateNewMessage` fixture.

`tableForCtor` is the real routing path. Testing whether `updateNewMessage` reaches `tf_messages`.

Now the decisive measurement: run the real walker and the real ingest path on the fixture.

The walker produces 2 facts, neither `tf_messages`. Testing the actual ingest end-to-end.

Found it. Verifying the bespoke code path.

**Found it.** A hard-coded edge the catalog doesn't declare and the classifier can't see. Enumerating them.

Now the full inventory of hand-written `tf_updates_*` child dials — the classifier's invisible surface.

Now let me measure the exact blast-radius split: which endpoints carry a nested `message` (the one hard-coded edge) vs. pure fact-log.
