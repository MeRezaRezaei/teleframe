# Subagent report `ses_f7cf1e8deffe46bUf6HXoZxvAR`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f948ee367ffey08taryQQ1z2r9`
- title: Phase 5d message templates (@general subagent)
- started: 2026-09-08T22:05:33Z
- messages: 56
- tokens in/out/reasoning: 102407/62267/0

---

## Phase 5d — Message Templates: report

### Files (all new except one 3-line testsuite entry)
- `src/Teleframe/Message/`: `EntityParser.php`, `FilesystemCache.php`, `MessageCompiler.php`, `MessageFactory.php`, `MessagePlanValidator.php`, `Exceptions/{InvalidMessagePlanException,MessageTemplateException}.php`
- `tests/Message/`: `EntityParserTest.php`, `MessageCompilerTest.php`, `MessageFactoryTest.php`, `TypecheckTest.php`, `fixtures/templates/{greeting,markup,stamp,invalid_key}.php`
- Docs: `docs/templates.md`, `docs/superpowers/specs/2026-09-08-message-templates-design.md`, `docs/superpowers/plans/2026-09-08-phase5d-message-templates.md` (ticked)
- Only edit: `phpunit.xml.dist` +3 lines — added the `Message` testsuite so `composer verify` covers it. No vehicle file touched, nothing committed.

### Rulings + interpretations
- **Q13 (entity representation):** the repo already has `src/Core/Entities/EntityParser` defining the engine entity shape (`'_' => 'messageEntity*'`, `offset`/`length` in UTF-16 code units). **Reuse decision:** new `Message\EntityParser::spans()` is a thin zero-regex adapter over that shape (alias→constructor map, engine-native passthrough, UTF-16 bounds via `CoreEntityParser::getUtf16Length()`, overlap + per-type extra-key validation, offset sort); `html()`/`markdown()` delegate to the existing DOM/tokenizer parsers — zero new parser, zero regex.
- **Q14 (cache artifact):** the compiled **entity plan** (data, not code) is cached. `FilesystemCache` is PSR-16 (`CacheInterface`, real directory store, `serialize` with `allowed_classes:false`, `strcspn` key check); `MessageCompiler::compileFrom()` is the media/album closure fallback (validated, never cached).
- **Cache key / salt invalidation:** key = `sha1(SchemaLayer::cacheSalt($manifest) . '|' . $name)`; salt = `schema-layer-<layer>` (Phase-1 primitive, with the manifest seam carried through so hosts/tests control it). Layer bump → salt string changes → key changes → old artifact orphaned, no mtime involvement.

### Salt-invalidation proof (`test_salt_bump_recompiles_without_mtime_change`)
Temp manifest layer 200→201; stamp template writes `executed.txt` per execution:
1. same-salt second `compile()` → cache hit, **no** re-execution;
2. layer bump → salt `schema-layer-200`→`schema-layer-201`, cache-file mtime recorded and asserted **unchanged**, old artifact still present, store grows to 2 files, and `executed.txt` exists (template **recompiled**) — invalidation from salt, not mtime;
3. `touch()`ing the template file alone does **not** invalidate.

### Test names (key)
EntityParserTest: alias→constructor, native passthrough, text_link url, custom_emoji document_id, mention, offset sort, UTF-16 bounds + rejections (exceeds/unknown type/unknown key/negative/zero-length/overlap), html+markdown delegation. MessageCompilerTest: compile+data, missing-data default, markup plan, cache-hit without re-execution, **salt bump without mtime change**, forget/flush, unknown template/non-array/unsafe-name/invalid-plan rejects, closure fallback uncached. MessageFactoryTest: static/instance finder, markup plan, media fallback, cross-call caching. TypecheckTest: pass+normalize, entities default, and 10 reject vectors.

### Commands
- `composer dump-autoload` → `Generated autoload files`
- `vendor/bin/phpunit tests/Message` → **OK (48 tests, 95 assertions)**
- `vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` → **`[OK] No errors`** (no `preg_*` in `src/Teleframe/Message/`)
- `composer verify` → **Tests: 759, Assertions: 13597, Skipped: 5** (pre-existing opt-in skips; local PG collation-v-warnings are pre-existing noise) + phpstan `[OK]`

Note: `git status` shows many pre-existing uncommitted changes from the 5a/5b/5c workers/coordinator — my footprint is confined to the files above. Not committed.
