You are a CHILD AGENT at level L2 in the /home/me/Documents/projects/teleframe repo (PHP/Laravel, MTProto mirror library).

YOU OWN EXACTLY ONE THING: repair ONE failing test method in
  tests/Ingest/EveryCataloguedTableIsReachableTest.php
You may edit ONLY that one test file. Do NOT edit anything in src/, do NOT edit other tests, do NOT edit migrations, do NOT touch src/Schema/schema/mirror-catalog.json. Do NOT run git add/commit/push/checkout/stash/reset.

## The failure (verbatim)

1) …EveryCataloguedTableIsReachableTest::test_every_catalogued_table_has_an_edge_or_a_written_excuse
catalogued tables with neither a reachable edge nor a written excuse.
Each is a Telegram fact the mirror can never recover, silently.
Reachable tables the walk actually found: 29
Excused tables: 4
Failed asserting that two arrays are identical.
--- Expected
+++ Actual
@@ @@
-Array &0 []
+Array &0 [
+    0 => 'tf_channel_updates',
+    1 => 'tf_channels',
+    2 => 'tf_update_differences',
+    3 => 'tf_updates',
+]

## Provenance — I (the parent) have ALREADY PROVEN this was red at HEAD

Commit `05e1488d` added four catalog entries to `src/Schema/schema/mirror-catalog.json`: `tf_updates`, `tf_channel_updates`, `tf_update_differences`, `tf_channels`. I re-ran this exact test class with the HEAD catalog restored byte-for-byte and it produced the IDENTICAL four-name diff, so this failure was introduced by that enrichment, NOT by any current work. Your job is to make the gate model reality again.

## Root cause (measured by me — verify, then fix)

The gate has THREE coverage arms in `test_every_catalogued_table_has_an_edge_or_a_written_excuse()`:
  1. the table is REACHED by `MirrorNestedSourceWalker` over the `REACHABLE` payload map;
  2. `routableTopLevel($catalog, $table)` returns true;
  3. the table is listed in `UNREACHABLE` with a written reason.

The four tables fail arm 1 and arm 2. `routableTopLevel()` (around line 567) builds its dispatchable-ctor set from `updateDispatchableCtors()`, which is derived by reflection from `MirrorIngesterFactory::UPDATE_FACT_FIELD` — a five-entry map (`updateNewMessage`, `updateNewChannelMessage`, `updateEditMessage`, `updateEditChannelMessage`, `updateGroupCall`) that resolves through the scheme to `message`, `messageEmpty`, `messageService`, `groupCall`.

BUT the real seam dispatches far more than that. `src/Laravel/MirrorIngesterFactory.php:121` reads:
    $ctor = (string) ($payload['_'] ?? '');
    $entry = $ctor === '' ? null : $catalog->tableForCtor($ctor);
and `unwrapUpdate()` only rewrites the payload when its `_` is in `UPDATE_FACT_FIELD`. Every other payload keeps its own constructor and is dispatched by it.

MEASURED against the shipped catalog: `tableForCtor('channel')` → `tf_channels`; `tableForCtor('updateUserStatus')` → `tf_updates`; `tableForCtor('updates.channelDifference')` → `tf_channel_updates`; `tableForCtor('updates.difference')` → `tf_update_differences`. So all four ARE reachable by the real top-level ctor dispatch; the gate's second arm simply never looks at them.

## What to do

1. Read the whole file first, including the class docblock and the `routableTopLevel` / `updateDispatchableCtors` docblocks.
2. Extend `routableTopLevel()` so it models the REAL seam rather than only the unwrap map: a table is top-level routable when the catalog claims at least one constructor for it via `tableForCtor()`, and that constructor is not one `UPDATE_FACT_FIELD` unwraps away to a different table. Derive the claim from the real catalog (`$catalog->tables()` / `tableForCtor`), NOT from a hand-typed list of the four names — the file's own doctrine is explicit that a list kept beside the code is exactly what this gate exists to replace. Read `MirrorTableEntry`/`MirrorCatalog` for the accessor that enumerates an entry's constructors.
3. Keep the existing early return for tables that carry a nested `sources` edge — that arm is deliberate (a nested table is reached by the walker, not by top-level dispatch). Verify the four new tables carry no nested `sources` entry before relying on it; if any DOES, it belongs in arm 1 instead and you must handle that honestly rather than routing it through the top-level arm.
4. PRESERVE THE GUARD. Do NOT add the four names to `UNREACHABLE` — they are genuinely reachable, so listing them would convert a true reachability fact into a written excuse and destroy the gate's meaning. Do NOT delete or skip the assertion. Do NOT loosen the comparison into a subset check.
5. ADD A NEGATIVE CONTROL in the same file, following that file's existing style for controls: prove the new arm can still fail — e.g. a table whose ctors are ALL inside `UPDATE_FACT_FIELD` must still be reported unroutable, or an assertion that the arm's derivation is non-empty and the four names are covered by it. A control that cannot fail is worthless; make sure it genuinely goes red when the arm is broken.
6. Update the `routableTopLevel` docblock to record what you measured and why the previous arm was incomplete, with file:line citations, in the file's existing voice.

## Rules
- Never weaken an assertion to get green. If a pin's premise is disproven, replace the fixture with a TRUE one and record why — do not delete the guard.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>`. Use `timeout -k 5 900`.
- Run with: `cd /home/me/Documents/projects/teleframe && timeout -k 5 900 vendor/bin/phpunit tests/Ingest/EveryCataloguedTableIsReachableTest.php`
- Do NOT contact Telegram. Do NOT read .env or any credential file. Never print a secret.

## Return
1. Root cause in one paragraph, with the evidence that all four tables are genuinely top-level dispatchable.
2. Every edit, with before/after text.
3. Verbatim BEFORE (capture by running the class before you edit) and AFTER phpunit summary lines.
4. Your negative control: exactly how you broke the invariant in a scratch copy to show the gate still fails, and the verbatim failure output.
5. Confirmation that no table was added to UNREACHABLE.
6. Anything you could not close honestly, with the reason.

I'll start by capturing the BEFORE state and reading the file.

The seam at line 120-121 dispatches on `$payload['_']` for ALL payloads (not just unwrapped ones). Let me read the catalog and entry accessors.

Now let me measure the four tables against the real catalog.

Both facts confirmed. Now let me measure exactly which tables the broadened arm would newly cover, and check the UNREACHABLE tables are protected by the nested-edge early return.

The broadened arm as naively stated would also make all four UNREACHABLE tables "routable", which would break the sibling control. I need to model the real second seam. Let me read `MirrorResultIngester`.

The broadened arm must not sweep in the four UNREACHABLE tables. Let me verify the real reachability of each of the four by finding every `tableForCtor` caller.

The broadened rule as stated would also make all four UNREACHABLE tables routable. I must verify what genuinely reaches the seam before choosing the rule.

Critical: I must verify honestly whether these payloads genuinely reach the seam, since the naive rule would also sweep in the UNREACHABLE four.

The parent's proposed rule would also make all four UNREACHABLE tables "routable", which would destroy a true excuse. I must verify what actually reaches the seam before choosing.

The parent's proposed rule would also mark all four UNREACHABLE tables routable. I must verify what actually reaches each seam before choosing a rule.

Now I see a second real seam. Let me probe empirically rather than reason further.

Major finding: `tf_channels` is reachable by the **walker** (arm 1), not arm 2. I must verify the other two honestly before choosing.

Let me trace exhaustively what actually reaches the one top-level dispatch site.

Let me verify whether RPC-result payloads ever reach the one top-level dispatch site.

Critical: `tf_channels` is walker-reachable (arm 1). Let me verify the remaining two claims hard before choosing a rule.

Two of the four may not be what I assumed. Let me verify exhaustively what payloads actually reach the top-level dispatch.

Two of the four claims need hard verification. Let me trace every producer of the top-level dispatch.

I have proven `tf_channels` is walker-reachable (arm 1). Now I must rigorously verify the two remaining claims rather than assume.

Two of the four claims need hard verification before I act. Let me check exhaustively.

Let me examine `EndpointCoverage`, which already classifies exactly these constructors.

Critical: I must verify whether the two difference tables reach any top-level route. Let me check `UpdateIngestor`.

Let me decisively determine whether the two difference tables have any shipped route.

Decisive finding: `tf_channels` is walker-reachable (arm 1), and the naive rule would also sweep in all four UNREACHABLE tables. Let me verify the derivation that separates them.

Decisive check: I must verify whether the two difference tables have any shipped write route before trusting the premise.

I now have decisive measurements. Let me verify the discriminating rule holds before editing.

I have decisive measurements. Let me verify the synthetic-catalog shape needed for the negative control.

I have decisive measurements. One last honesty check before editing — whether the difference tables have a real write path.

I have decisive measurements. Let me measure the cost of the derivation before wiring it in.

Cheap enough to derive per call. Now I'll write the fix.

I need to add the import.

Three fixed. `tf_channels` remains — and I proved it is arm‑1 (walker) reachable, needing a TRUE fixture, not an excuse.

`tf_channels` needs a TRUE fixture: the `chats` vector is `Vector<Chat>`, and `Channel` **is** a `Chat` — a real dialogs page carries channels alongside chats. This envelope was unrealistically narrow.

The oldString is missing leading indentation. Let me fix that.

Let me use a precise Python replacement instead.

I omitted a line in my match. Let me patch precisely.

Green. Now the negative control — proving the new arm can still fail.

Now I'll add the negative control after the existing control test.

The synthetic catalog lacks the TL scheme, so `paramsOfCtor` can't resolve. Let me build it through `load()` against the real scheme.

All 5 green. Now I must prove the negative control **genuinely** goes red. I'll mutate scratch copies outside the repo.

PHPUnit needs the filename to match the class. Let me use per-mutation directories.

The scratch copies need the repo-relative layout. Let me build a mirrored tree with symlinks.

All three mutations go red. Let me capture the full verbatim output.

All three mutations go red — Mutation B reproduces the original failure exactly. Now let me verify I broke nothing else.

The Bash tool's own 120s cap hit before my `timeout`. Let me rerun with a larger tool timeout.
