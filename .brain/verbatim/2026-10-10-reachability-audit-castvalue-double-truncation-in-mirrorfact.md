You are a READ-ONLY investigator in the Laravel PHP package at /home/me/Documents/projects/teleframe. ABSOLUTE RULES: never edit/create/stage/commit/revert/stash/checkout any file in that repo. Read + static reasoning only. You may write throwaway probe scripts to /tmp ONLY. NEVER run migrations, NEVER run `php artisan teleframe:*`, NEVER write to a DB, NEVER open a network connection. Do NOT composer install, do NOT run the full phpunit suite. Bound EVERY command with `timeout -k 5 <secs> <cmd>` using 10-40s.

TASK: Establish REACHABILITY of a specific defect, and return exact `file:line` QUOTED code for every claim.

DEFECT (P1): In `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorFactDecomposer.php` around lines 621-623, the private method `castValue()` does `if (is_int($value) || is_float($value)) { return (int) $value; }` — so every TL `double` value is truncated to an int, silently losing the fraction.

Answer these, each with quoted `file:line` evidence:

1. IS MirrorFactDecomposer ON THE SHIPPED INGEST PATH? Trace the full call graph from a shipped, configured-by-default entry point. Candidate entry points to investigate: the daemon loop (`src/Laravel/Console/DaemonCommand.php` or similar), `IngestCommand.php`, the Bus/consumer path, and the mirror ingester. Follow the chain: entry point -> consumer -> mirror ingester -> MirrorFactDecomposer. Quote each hop as `file:line` plus the actual relevant line of code. If MirrorFactDecomposer is ONLY reached from a test or from a bin/ dev tool, say so plainly and quote the proof (e.g. the only callers).

2. IS THE DEFECTIVE CODE GENERATED OR HAND-WRITTEN? This is critical. Check for an `@generated` marker, a "DO NOT EDIT" banner, or a generator script. Candidates: `bin/generate-mirror-shape.php`, `bin/regenerate`, `src/Schema/Generated/**`, and any generator that writes MirrorFactDecomposer.php. Determine definitively whether editing MirrorFactDecomposer.php directly would be overwritten by a regeneration. Quote the marker/generator, or the proof that it is hand-written.

3. ENUMERATE THE DOUBLE COLUMNS ACTUALLY WRITTEN BY THIS PATH. This is the crux of blast radius. Specifically:
   - Find where MirrorColumn objects are defined/loaded (search for `class MirrorColumn`, and how the column type mapping is built). Quote it.
   - Determine how a TL `double` type maps to a MirrorColumn, and whether `hex`/other flags are set for doubles.
   - List the DOUBLE columns that the mirror path would actually write, grouped by which mirror table they belong to. Name them concretely.
   - CRUCIAL: Are the geo-coordinate fields (e.g. geoPoint latitude/longitude), zoom/mask fields (e.g. mask zoom), and video offset fields (e.g. videoStartTimestamp / video offset seconds) actually DECOMPOSED AND STORED by this path, or are they excluded/not-mirrored? Grep the mirror shape/column config for these field names. If geo/zoom/offset fields are NOT mirrored at all, blast radius shrinks sharply — be precise and name which columns are genuinely affected and which tables they belong to. Quote the evidence either way.

Return a structured report:
- VERDICT: REACHABLE / UNREACHABLE / REACHABLE-ONLY-WITH-NON-DEFAULT-CONFIG
- SHIPPED ENTRY POINT (file:line) + the full quoted call chain
- GUARD / feature flag / default config that short-circuits it (quote it, or say plainly "none found")
- GENERATED OR HAND-WRITTEN (with quoted proof)
- EXACT AFFECTED COLUMNS + tables (be precise, name them)
- CONFIG + concrete user action that triggers it
- Every claim must have a quoted `file:line`. Do not speculate; if you cannot find something, say "could not establish" and name the unproven hop.

I'll start by reading the suspect file and mapping its callers.

Now let me parallelize: two independent investigations while I settle generated-vs-hand-written.

I'll settle question 2 (generated vs hand-written) myself while they run.

Question 2 is settled. Let me do an independent cross-check on Q3 while the agents run.

Confirmed the DOUBLE mapping path. Now checking the catalog itself.

Let me verify at runtime with a read-only probe (plain-PHP constructible, no DB writes).

Critical: resolver produces 83 doubles but shipped DDL has only 4. Let me verify how the writer treats the other 79.

Now let me verify the decoder emits PHP float for `double`, then collect the agents.

Decoder confirmed to emit PHP `float`. Now collecting the two delegated investigations.

Chain A/B traced. Collecting the doubles agent.
