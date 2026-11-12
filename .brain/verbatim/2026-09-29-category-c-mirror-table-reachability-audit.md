You are L2 in the Teleframe PHP/Laravel repo at /home/me/Documents/projects/teleframe. READ-ONLY task. Do NOT edit, write, or create ANY file. Do NOT commit. Report findings only.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a reportable failure; name it, never loop on it. Never use `grep -r .` over vendor/ without excluding it.

BACKGROUND
The mirror has 36 catalog tables in `src/Schema/schema/mirror-catalog.json`. Each maps a TL type + its wire constructors to a `tf_` table. Ingest today only ever sees UPDATES (Redis bus), so a table fed ONLY by an RPC RESULT never receives rows ("category C"). A table can also be fed NESTED, via a `sources` declaration on its catalog entry:
  {"ctor": "<wire constructor name>", "field": "<field of that ctor>", "context": [<optional parent params to overlay onto the child>]}
A `sources` entry is validated at `MirrorCatalog::load()` time by `assertNestedSources()` in `src/Schema/Mirror/MirrorCatalog.php` (~line 341). It REQUIRES that the named parent is a CONSTRUCTOR in the TL scheme and that the constructor has a field whose `baseType()` equals the entry's own `tl` type. A method name like `users.getFullUser` is NOT a constructor and will NOT resolve. A bare constructor name like `userFull` DOES resolve (its TL ctor id is `userFull#263`).

The TL scheme is parsed by `src/Schema/Generator/TlParser` from `SchemaArtifacts::tl()` (see `src/Laravel/SchemaArtifacts.php`). Read that file to find the actual .tl path (it is `schema/sources/TL_telegram_v227.tl` at the PACKAGE ROOT).

YOUR TASK — produce an EVIDENCED inventory, not prose:
1. Write a THROWAWAY php script in /tmp (NOT in the repo) that: loads the catalog via `MirrorCatalog::load(SchemaArtifacts::catalog(), TlParser::parseFile(SchemaArtifacts::tl()))`, and for every one of the 36 tables reports: tf name, tl type, ctors, whether it already declares `sources`, and whether its constructor is reachable as a TOP-LEVEL ctor of any constructor in the scheme (i.e. could `tableForCtor` ever route it from the bus?).
2. Classify each table as: (A) reachable top-level from an update, or (B) category-C = only ever appears as a nested field of some OTHER constructor. For every (B) table, find EVERY constructor in the scheme that has a field whose `baseType()` equals that table's `tl` type — and say whether that field is a vector (`Vector<tl>`) or a single object.
3. For each (B) table, report the exact `{"ctor": ..., "field": ..., "context": [...]}` declaration that WOULD validate, or the reason none can. Note: a declaration naming a whole TL `type` is only allowed when EVERY ctor of that type agrees on the field's type; prefer `ctor`.
4. Flag any table whose NOT NULL children could never be filled from the parent (e.g. required fields absent from the ctor), since that would make a row unplaceable.

ALREADY KNOWN — do not report these as findings: the catalog has 52 `FK→Type` declarations JSON-escaped as `FK\u2192` (an ASCII grep for `FK->` misses them); `tf_message_medias` and `tf_message_actions` ship a fabricated key no payload can fill and are explicitly OUT OF SCOPE.

RETURN: a compact table of the category-C (B) tables with their provable declaration (or the blocker), plus the exact count of how many are provably wireable. Include the /tmp script path so the orchestrator can re-run it. Be precise and terse; evidence over prose.

I'll start by reading the key files to understand the structures.

Let me understand what shape the bus actually delivers, since that determines "top-level" reachability.

Now let me check what the bus actually delivers (full Update objects vs bare entities) to define "top-level" correctly.

The routing definition matters. Let me trace what the bus publishes (bare entity vs Update wrapper) and check the chunk-sync surface too.

The bus carries full `Update` objects (the poller emits Update ctors to the sink). But there's also a chunk-sync surface. Let me ground this in the actual catalog and all ingest surfaces before computing.

Now let me look at the TL scheme model and how types/ctors are exposed, plus the NOT NULL handling in decomposer (for task 4).

This is a deep, well-defined analysis. Let me confirm the autoloader and the exact routing tables (unwrap fields, chunk vector types) before writing the script.

I have the full picture. Let me check the catalog entry shape format and NOT NULL handling, then write the script.

I now have enough understanding of the architecture. Let me verify a couple of TL facts, then write the analysis script.

I have the architecture. Let me read the writer/resolver to get part 4 (NOT NULL / key placement) exactly right.

I have the architecture. Let me read the resolver to understand how declared NOT NULL columns map to real DDL columns (critical for part 4 accuracy).
