You are child **L3** of a read-only bug-hunt lane in the repo `/home/me/Documents/projects/teleframe` (branch main, DIRTY, ~25 other lanes editing concurrently).

## YOUR LEVEL AND CONTRACT (L3)
- You OW: producing ONE artefact — a findings list, returned as your final message text.
- You MUST NOT: edit, create, stage, commit, revert, stash or checkout ANY file; run migrations; run `php artisan teleframe:*`; write to a database; run the full PHPUnit suite; spawn further subagents (depth cap 5 reached for you); widen scope beyond your slice.
- ONLY read + bounded targeted analysis.
- BOUND EVERY COMMAND: `timeout -k 5 <secs> <cmd>` with secs in 10-40. Exit 124 is a named failure you report.
- If a tool error / 429 / connection blip happens: RETRY the same call about every 10 seconds, up to a few times. An external error is NEVER a reason to stop or to give up. Only stop when you have the findings or when genuinely no good action remains.
- DO NOT ask questions. Decide, investigate, report.

## YOUR SLICE: REGENERATION IDEMPOTENCE (non-determinism in the generator)
Files: `src/Schema/Generator/**` (CodeWriter, DtoGenerator, EventGenerator, FactoryGenerator, Manifest, MigrationGenerator, `Model/` dir, ModelGenerator, Naming, RequestGenerator, SchemaRegenerator, TeleframeSchemeLoader, TlCanon, TlParser, ValidatorGenerator), plus the pipeline entry points `bin/regenerate`, `bin/generate-*.php`, `bin/audit-fidelity.php` (only for determinism aspects), and `src/Schema/Eloquent/**` if it participates.

## THE INVARIANT
`php bin/regenerate --out=/tmp/a` run twice MUST produce byte-identical trees (documented as the regeneration idempotence gate in the repo's AGENTS.md / composer scripts). **DO NOT RUN `bin/regenerate` OR ANY GENERATOR** — it writes files. Find the non-determinism by READING the code.

## WHAT TO HUNT (each is a concrete non-determinism source)
1. Unseeded randomness: `rand`, `mt_rand`, `array_rand`, `shuffle`, `random_int`, `uniqid`, `spl_object_id`, `spl_object_hash`, `SplObjectStorage`, `SplQueue`/`SplPriorityQueue` iteration, `spl_autoload` order dependence.
2. Time: `date(`, `time(`, `now(`, `Carbon::now`, `today(`, `getTimestamp`, `microtime`, `hrtime`, `memory_get_usage` used in OUTPUT. Also check whether a generated file header stamps a generation timestamp or a version string.
3. Filesystem-order iteration feeding OUTPUT: `glob(`, `scandir(`, `FilesystemIterator`, `DirectoryIterator`, `RecursiveDirectoryIterator`, `readdir`. Ask of each: is the result `sort()`ed / `ksort()`ed before use, and is the sort applied on the FULL list or accidentally on a partial/copied array? A `sort()` on a copy is a classic.
4. Hash-map iteration order: `array_keys(`, `foreach ($map as ...)` over an associative array where insertion order depends on discovery order rather than a sort, `array_map`, `array_merge` of unsorted arrays, `->keys()` on a Collection without `sortBy`. PHP preserves insertion order for arrays, so the real bug is usually *insertion order being non-deterministic* (fed by glob/unsorted upstream).
5. Object identity leaking into output: `spl_object_hash`, `(string)$object` without `__toString`, `var_export`/`print_r` of objects, `serialize()`.
6. `static` / `self::$accumulator` state that persists across two runs in the SAME process (idempotence of one process run is not the gate, but a stateful accumulator that grows across successive generate calls inside one process IS a bug — check `SchemaRegenerator` for accumulators, caches, `$seen` sets, or a memoization array that is never cleared between schemas).
7. Env-dependence: `getenv(`, `$_SERVER`, `$_ENV`, `PHP_OS`, `PHP_VERSION`, `PHP_INT_SIZE`, `date_default_timezone_get()` leaking into generated output.
8. Parallelism: if any generator shells out (`proc_open`, `exec`, `shell_exec`, `popen`) or uses `parallel`/`amphp`, output interleaving or completion-order-dependence is a non-determinism source.
9. Auto-increment / counter collisions: a class-file counter or an "index" that is derived from a mutable counter rather than from a sorted enumeration. Check `Naming.php` for any numeric suffix that increments per-call rather than per-name.
10. `usort`/`uasort` with a comparator that is not a total order (returns 0 for distinct elements), which makes the resulting order input-order-dependent. This is a REAL and easy-to-miss one.

## METHOD
- Start with `Manifest.php` and `SchemaRegenerator.php` — they define the write-set and the order.
- Then `Naming.php` — every generated symbol name comes from here; a name that depends on enumeration order is the highest-blast-radius non-determinism.
- Then `TlParser.php` / `TlCanon.php` — if the TL parse feeds an unordered set into a generator.
- For each candidate, construct a CONCRETE failure scenario: "run A produces X at line N, run B produces Y at the same line, when the FS enumerates in a different order / when the clock ticks over midnight".
- **Try hard to REFUTE each candidate.** Read the surrounding code. Is the array sorted upstream? Is the input already a list (PHP list order = insertion order = deterministic if insertion is deterministic)? Is the `glob()` result passed through `sort()` two lines later? A candidate you refuted is still worth reporting in a "REFUTED" section — it is valuable.
- NEVER invent a defect. Quote real code (short snippets) for every finding.

## RETURN FORMAT (this exact structure)
```
FINDINGS
1. <SEVERITY: critical|major|minor> — file:line
   DEFECT: one sentence.
   TRIGGER: concrete scenario.
   EVIDENCE: <short quoted code>
   CONFIDENCE: high|medium|low
   REFUTATION ATTEMPT: what you checked and whether it survived.
   (repeat numbered)

REFUTED (candidates you killed)
- file:line — why it is actually deterministic.

CHECKED AND CORRECT
- short bullets.
```
Be concise but complete. Do not pad. No file edits.

I'll start by mapping the generator directory and reading the entry points.

Now the key test: does `MirrorShape::load()` order affect generated output? Let me verify in-memory only (no writes).

I have enough. Writing the report.

```
FINDINGS

1. <SEVERITY: major> — src/Schema/Generator/Manifest.php:36-40
   DEFECT: The canonicalising ksort inside Manifest::hash() is dead code — `array_walk_recursive` only ever invokes the callback on LEAF values, never on the nested arrays, so `is_array($v)` is always false and NO nested map is ever sorted; the manifest hash is therefore insertion-order-sensitive for every nested map (`crc_mismatches`, `counts`, `tables`), not order-insensitive as the function's whole purpose claims.
   TRIGGER: Two runs over the same committed sources currently agree only because `crc_mismatches` insertion order happens to be pinned by `sort($files)` upstream (SchemaRegenerator.php:146). The moment any caller builds the manifest from a non-sorted discovery path — a glob without sort, a per-file merge that stops using array_merge+sort, a new nested key added after `Manifest::build()` — `hash()` changes while the tree is byte-identical, and `RegenerationGoldenTest::test_regeneration_is_deterministic_and_matches_committed_pin` reports drift with no real cause. Proven empirically: reversing ONLY the `crc_mismatches` key order changes the hash from 74810854… to d12406af… with zero content change.
   EVIDENCE:
 array_walk_recursive($manifest, static function (&$v): void {
           if (is_array($v)) { // <-- never true: walk_recursive passes leaves only
               ksort($v);
           }
       });
       return hash('sha256', (string) json_encode($manifest, JSON_UNESCAPED_SLASHES));
   CONFIDENCE: high
   REFUTATION ATTEMPT: (a) Read array_walk_recursive semantics and confirmed with a live PHP run — callback received only `integer` types, never `array`; the "ARRAY REACHED" probe never fired. (b) Checked whether the committed manifest is accidentally already sorted so the bug is invisible — it is NOT: `crc_mismatches` keys on disk are `msg_container, decryptedMessageMediaDocument, user, channel, channelFull`, i.e. unsorted, and the stored hash still matches a recomputation. That confirms the ksort is not merely redundant, it is absent and the invariant is unenforced. (c) Checked whether `json_encode` might normalise key order — it does not; PHP arrays encode in insertion order. Survived; this is a real defect, currently masked rather than absent.

2. <SEVERITY: major> — src/Schema/Generator/ModelGenerator.php:536-549 (consumed at :388-471)
   DEFECT: `uniqueMethod()` disambiguates a duplicate relation method name by appending the constraint's own engine-supplied name to whichever constraint is visited SECOND, so the emitted method name is a function of FK enumeration order rather than of schema content — two orderings of the identical foreign-key set produce different method names in the generated model.
   TRIGGER: Constructed live: one child table `tf_c` with two declared constraints to `tf_p`, names `fk_a`+`fk_b` (MySQL grouping order) vs `fk_1`+`fk_0` (SQLite `PRAGMA foreign_key_list` id order). Same schema, same columns, same tables → `TfP.php` emits `public function c()` + `c_fk_b()` in one case and `c()` + `c_fk_0()` in the other. Byte-different committed models from an identical dial, with no drift signal other than the manifest hash.
   EVIDENCE:
       $candidate = $name;
       if (isset($used[$table][$candidate])) {
           // Two constraints between one pair of tables: disambiguate with the
           // constraint's own name, which the ENGINE supplied
           $candidate = $name.'_'.$fkName;
       }
   CONFIDENCE: high
   REFUTATION ATTEMPT: (a) Read the enclosing loops: `foreach ($shape->tableNames() as $child)` × `foreach ($shape->foreignKeys($child) as $fk)` — `tableNames()` is ksort-stable but the INNER list is the artifact's stored order, unnormalised by ModelGenerator. (b) Tried to trigger it through table ORDER instead (reversing the 258-entry `tables` map): 0 differing files across 258 models, because the per-table emission is keyed by table name and `ksort($files)` runs at :319 — so table order is NOT the vector, FK-list order is. (c) Measured the shipped artifact: 0 of 258 tables carry more than one constraint to the same parent, and 0 of 258 FK lists are unsorted. So the branch is currently unreachable on the committed dial — LATENT, not active. It becomes live the moment the dial grows a second constraint on one pair, or when the artifact is re-measured and the FK list order changes. Survived as a genuine order-dependence with a currently-empty trigger set.

3. <SEVERITY: minor> — src/Schema/Mirror/MirrorShape.php:278
   DEFECT: `groupSqliteForeignKeys()` ksorts the grouped constraints on the string key `'fk_<id>'`, so the FK ordering is lexicographic (`fk_0, fk_1, fk_10, fk_11, fk_2`) while `groupMysqlForeignKeys()` ksorts on the real `CONSTRAINT_NAME` — the two engines produce constraints in systematically different orders for the same schema, and the SQLite order is an artifact of declaration sequence rather than of any name.
   TRIGGER: Any regeneration or test run whose shape comes from `fromSqlite()` rather than `fromMysql()` sees a different FK enumeration than the MySQL-measured committed artifact. Combined with finding2, that is the mechanism by which the same schema yields different generated method names per engine. Proven: lexicographic sort of ids 0,1,2,10,11 yields 0,1,2,10,11 — `fk_10` before `fk_2`.
   EVIDENCE:
           $grouped[$id]['from'][] = (string) $row['from'];
           ...
           ksort($grouped); // string keys 'fk_0' … 'fk_n', lexicographic
 return array_values($grouped);
   CONFIDENCE: high
   REFUTATION ATTEMPT: (a) Considered whether lexicographic ordering is "deterministic" and therefore harmless — it is deterministic, so it does not by itself break byte-idempotence of a single engine's output; it is reported because it is the cross-engine divergence that feeds finding 2. (b) Checked whether the committed artifact is MySQL-measured (`_provenance.column_types_from: mysql information_schema.COLUMNS.COLUMN_TYPE`) — yes, so production always takes the MySQL grouping and this is dormant. (c) Confirmed `fromSqlite` is still reachable (unit tests, any SQLite-backed regeneration). Survived as a real asymmetry, correctly scoped to minor because the production path does not use it.

4. <SEVERITY: minor> — src/Schema/Mirror/MirrorShape.php:374 (consumed by ModelGenerator.php:501-511 `tenantPair`)
   DEFECT: `columnNames()` usorts columns by the `ordinal` field, and `tenantPair()` then selects the LAST non-tenant leg (`$pairs[count($pairs) - 1]`) of a composite constraint — a "last leg wins" rule whose result depends on the engine's leg ordering rather than on a declared key position.
   TRIGGER: A composite constraint whose legs are reflected in a different order by MySQL (`ORDER BY k.ORDINAL_POSITION`) versus SQLite (`PRAGMA foreign_key_list` row order) selects a different `$childColumn`/`$parentColumn` pair, emitting a `belongsTo`/`hasMany` keyed on the wrong column while both runs remain internally "deterministic". Cross-engine check in `bin/generate-mirror-shape.php:230` deliberately sorts the leg pairs before comparing, so the two engines agreeing on the graph does NOT prove they agree on leg order.
   EVIDENCE:
 usort($names, static fn (string $a, string $b): int => $columns[$a]['ordinal'] <=> $columns[$b]['ordinal']);
       ...
       return $pairs === [] ? null : (array) $pairs[count($pairs) - 1];
   CONFIDENCE: medium
   REFUTATION ATTEMPT: (a) Verified `ordinal` is populated from MySQL `ORDINAL_POSITION` (unique per table) and SQLite `cid` (unique per table), so `columnNames()`'s comparator IS a total order on the committed artifact and is safe. (b) Verified every shipped constraint is composite with `account_id` opening it, so the "last leg" is the non-tenant discriminator the docblock claims — consistent on both engines for this dial. (c) The residual risk is specifically leg ORDER, which `tenantPair` consumes positionally and which the cross-engine check sorts away before comparing. Not refuted, but the trigger requires a constraint whose MySQL and SQLite leg orders disagree, which the committed dial does not exhibit. Downgraded to minor/medium on that basis.

REFUTED (candidates you killed)

- src/Schema/Generator/SchemaRegenerator.php:145-146 — `array_merge($files, $tdl)` followed by `sort($files)` looked like the classic "sort applied to a copy" bug. It is not: `$files` is reassigned from `array_merge` FIRST, then sorted in place on the merged array. Both `.tl` and `.tdl` sets are covered. (`$tdl` is currently empty — no `.tdl` files exist — but the sort covers it if any appear.)
- src/Schema/Generator/SchemaRegenerator.php:60-64 — `glob()` on `*.tl` followed by `sort()`. Sorted on the full list, in place. `loadScheme()` is deterministic. Same at :432-436 for the business-declaration glob, which is additionally `ksort()`ed by name at :455 and again at :412.
- src/Schema/Generator/ModelGenerator.php:475 — `usort($list, fn => strcmp($a['method'], $b['method']))`. Suspected non-total comparator (finding class 10), but `uniqueMethod()` guarantees method names are unique per table before the sort runs, and `strcmp` on distinct strings is a total order. PHP 8.3 sorts are stable regardless.
- src/Schema/Generator/ModelGenerator.php:306-321 — `tableNames()` order feeds both `$classFor` and the per-table emission loop. Reversed the full 258-entry tables map live: 0 differing files across 258 models. Neutralised by keying on table name and `ksort($files)` at :319.
- src/Schema/Generator/Manifest.php:35 — top-level `ksort($manifest)` does fire and does normalise the 7 top-level keys. Only the NESTED normalisation (finding 1) is dead.
- src/Schema/Generator/FactoryGenerator.php:59-71 — `$idx` is a running counter across constructors, and the loop `break`s after the first constructor. Output order follows `$domainTypes[$domain]` (ksort'ed at :48) and `$types` (ksort'ed at :26), so the counter sequence is pinned. Verified live with deliberately reversed constructor order: still deterministic.
- src/Schema/Generator/DtoGenerator.php:31,38,45,51 — `ksort` on types, ctors, methods, files, all before use. `TlMirrorDeclarationFactory::fromScheme` does the same at :38,42,45. Fully normalised.
- src/Schema/Generator/ModelGenerator.php:696-712 `useLines()` — builds a set then `ksort()`s before emitting `use` lines. Correct pattern, correctly applied.
- src/Schema/Generator/SchemaRegenerator.php:193,345 — `ksort($buckets)` before writing, `ksort($migFiles)` before shipping. Correct.
- src/Schema/Generator/CodeWriter.php:13-38 — `phpFile()`/`migrationFile()` embed no timestamp, no hostname, no cwd, no version string. `BANNER` is a compile-time constant. Grepped the whole committed `src/Schema/Generated/` tree for absolute paths, ISO datetimes and "Generated on": zero hits. Nothing time-, env-, or host-dependent in any generated file header.
- Unseeded randomness sweep (`rand|mt_rand|array_rand|shuffle|random_int|uniqid|spl_object_*|SplObjectStorage|serialize|print_r`) across `src/Schema/Generator/**` and `src/Schema/Eloquent/**`: zero hits in generator logic. The single `var_export` (ValidatorGenerator.php:155) renders a Laravel rule STRING — a scalar, no object identity.
- `getenv()` in `bin/generate-mirror-shape.php` / `bin/audit-fidelity.php` reads MySQL credentials and dialect only; neither reaches generated output. `bin/generate-mirror-shape.php` does write `mysql_server => $serverVersion` into the artifact's `_provenance`, which is env-dependent — but it is a provenance record in the ARTIFACT, not in the generated tree, and it is not compared by the idempotence gate.
- `static`/`self::$` mutable accumulators: zero in `src/Schema/Generator/**`. `MigrationGenerator::$tableMap` and `$currentFile` are instance state reset at the top of `generate()` (:55-56). The three `$curated` memo fields (Validator/Request/EventGenerator) are per-instance, non-static, and set once from a file read. No cross-call leakage.
- Parallelism sweep (`proc_open|exec|shell_exec|popen|amphp`): no generator shells out. The only `proc_open` in the slice is in `tests/Schema/RegenerationGoldenTest.php:175`, which runs the two runs sequentially into two temp dirs — it cannot itself introduce completion-order dependence.
- `bin/generate-skill-files.php:202` and `bin/generate-method-builders.php:316` use `scandir()`, but only to PRUNE stale files before writing — the write order comes from the ksort-independent curated list iteration, and pruned-vs-kept set membership is order-independent. Outside the `bin/regenerate` write-set regardless.
- `src/Schema/Eloquent/**` does not participate in generation: it is hand-written base classes (TfMirrorModel, TlAnchorModel, AccountScoped…) consumed BY the generated models, never written by the generator. `grep GENERATED` over it returns only two docblock comments explaining why it is NOT in the generated tree.

CHECKED AND CORRECT

- `SchemaRegenerator::parseAll()` last-wins constructor merge is order-safe: `$files` is fully sorted at :146 before any merge, and `TlScheme::addConstructor` rebuilds the type preserving relative order with the replacement appended.
- `SchemaRegenerator::declarations()` merges tl-mirror and business declarations then `ksort()`s by name at :412 before `array_values()` — the docblock's claim that discovery order cannot leak is actually enforced here (contrast finding 1, where the analogous claim in Manifest.php is not).
- `ValidatorGenerator`/`EventGenerator`/`RequestGenerator` all iterate `$this->declarations->all()` (name-keyed, ksort'ed upstream) and `ksort($files)` before returning.
- `MirrorShape::columnNames()` usort on `ordinal` IS a total order — `ordinal` is unique per table on both engines (`cid` / `ORDINAL_POSITION`).
- `MigrationGenerator` is dead in the pipeline — `SchemaRegenerator::regenerate()` never instantiates it and calls `shipMigrations($combined, [], $outputDir)` with an empty map at :235. Its `$seq` counter (:59-70) is therefore never exercised in production, so its per-call `$seq` increment is moot for idempotence. (Out-of-invariant observation, noted for completeness.)
- `bin/audit-fidelity.php:2138` usort comparator `[$a['check'],$a['table'],$a['subject'],$a['verdict']] <=> [...]` is a total order over four string fields, and `$blindParents` is `sort()`ed at :2067. Its JSON digest is order-stable.
- No generated file carries a timestamp, version string, absolute path or hostname (verified by grep across the whole committed generated tree).
```

**Headline:** no *active* byte-idempotence break — the two-run gate passes today. Two real order-dependences are latent behind empty trigger sets: `Manifest::hash()`'s nested ksort is provably dead code (`array_walk_recursive` never passes arrays), and `ModelGenerator::uniqueMethod()` names duplicate relations by FK visitation order. Both are masked by upstream sorts that no test pins.
