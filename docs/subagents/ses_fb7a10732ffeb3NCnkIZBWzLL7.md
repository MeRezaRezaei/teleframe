# Subagent report `ses_fb7a10732ffeb3NCnkIZBWzLL7`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Final review Plan 2 (@general subagent)
- started: 2026-08-28T12:36:18Z
- messages: 21
- tokens in/out/reasoning: 66023/16928/0

---

### Strengths

- **Reproducibility proven, not claimed.** I re-ran both generators to a temp dir and byte-compared: `methods-mtproto.json` (812 methods, layer 229) and `methods-botapi.json` (185) are **byte-identical** to the committed artifacts. The 11 skipped `{X:Type}` wrapper lines are deterministic, logged to stderr, and don't pollute the diff signal. `@generated` headers on all 7 builder files, `<!-- @generated -->` first line on all 30 skill files, `_generated: true` in both envelopes.
- **Layer 229 vs wire 227 is never conflated.** `MethodRegistry`, `TelegramMethod`, `Methods`, generated builders, and `TeleprotoClient::dispatch` contain zero `layer` reads (grep-verified). The envelope carries `layers:{schema:229,errors:227}` provenance, and only `SchemaDiffer::layersLine` (src/Schema/SchemaDiffer.php:100) consumes it — rendering `layer 229 → X (schema …, errors/wire …)` — with dedicated tests (tests/Schema/SchemaDifferTest.php:82-114).
- **Curated dial ⊂ registry is enforced, not assumed.** `bin/generate-method-builders.php` hard-fails on unknown/mis-filed curated entries (lines 243-251), collision-detects builder class names (group-qualified — the `messages.search`/`contacts.search` collision is real and handled), wipes `Generated/` before writing, and collects all errors before mutating anything. Skills generator symmetrically hard-fails on missing config (the old silent-seed fallback is gone, per wrap-up ruling).
- **Invoker separation is clean.** `dispatch(array $request): array` (src/Services/TeleprotoClient.php:44) routes via `MethodRegistry::apiOf`, strips `_`, returns plain arrays; generated code has zero Illuminate imports; both routes are offline-tested (Http::fake bot path; stub-scope mtproto path asserting `_` is stripped — tests/Schema/GeneratedBuildersTest.php:49-96).
- **Update/audit pipeline is production-sane:** audit regenerates to an isolated temp dir (generators take an argv out-dir), never touching committed files; update fetches atomically (`.fetching` + rename), captures pre-update envelopes in memory before writing, and reports failures with manual curl commands.
- Ledger-carried Task 6 issues (multi-`%d` ArgumentCountError, silent seed fallback) both landed as fixes *with regression tests* (tests/Schema/SkillFilesTest.php:60-71).

### Issues

**Critical**
- None.

**Important**
1. **All 30 skill files teach a fatal call.** `TeleprotoClient::dispatch($request)` (bin/generate-skill-files.php:95; e.g. skills/telegram-methods/messages.sendMessage.md:132) is a *static* call to an *instance* method (src/Services/TeleprotoClient.php:44) — PHP 8 throws `Error: Non-static method … cannot be called statically`. This is a genuine cross-task seam break: T6 rendered the plan's literal example text, T7 implemented instance dispatch; the per-task test pin (tests/Schema/SkillFilesTest.php:80) faithfully pinned the wrong string, so no task-level review could catch it. The skill layer's entire purpose is teaching agents the correct call shape. Fix is mechanical: render `$client->dispatch($request);` (with a construction line), regenerate, update the test pin.

**Minor**
2. `schema/audit-report.md` not gitignored (.gitignore:1-8) while `--write` drops it into `schema/` (src/Console/SchemaAuditCommand.php:48) — one `--write` run away from an accidental commit. (The ledger's noted minor, confirmed still open.)
3. Skills dir never pruned: builders wipe `Generated/` (bin/generate-method-builders.php:310-314) but `generate-skill-files.php` doesn't delete stale `.md` files — shrinking the curated dial leaves orphaned skill pages silently contradicting the builders.
4. `HEADER_DATE` pinned constant (bin/generate-method-builders.php:24) — right call for idempotent regen, but headers go stale forever; a `SOURCE_DATE_EPOCH`-style override would age better.
5. Skill usage examples cap at 3 required setters (bin/generate-skill-files.php:90) — for `messages.getHistory` (7 required) the committed example throws if run verbatim.
6. Hand-written facade accessors (src/Methods/Methods.php:27-60) go stale if a group is removed from the dial; `__callStatic` covers additions, not removals (would fatal with class-not-found instead of the curated-list pointer).
7. Spec §D named `bin/teleproto schema-update/audit/skills-generate`; implementation is artisan commands + `bin/generate-*.php` (plan-sanctioned deviation, functionality complete), but `bin/teleproto` help (bin/teleproto:58-69) doesn't surface the schema workflow at all.
8. `ctype_alpha`/`ctype_digit` in bin/generate-method-builders.php:64-69 — spec §B killed ctype from `src/` only and bin/ is exempt, but `ext-ctype` is still undeclared in composer.json while dev scripts now depend on it.
9. `MadelineProto.log` is tracked at repo root — verified pre-existing in the base (present in main-repo index), so not introduced here, but it's a stray runtime log that belongs in .gitignore.

### Deferred-Minor Triage

**Must land pre-merge:** none beyond Issue 1 (which is a fix, not a minor).

**Legitimately post-merge:** Issues 2-9. Specific ledger items: T5 "docblock drift" and "audit-report gitignore" (2) — post-merge, low risk; T4 "HEADER_DATE pin / wipe-dir note" (4) — post-merge, deliberate determinism trade-off; T6 carried items — already resolved, nothing open; Plan-1 "X:Type substring discriminator / strpos false-cast (unreachable)" — remains noted-only and is now additionally shielded by the generator's explicit skip+stderr path; acceptable to carry. Recommend bundling 2+3 into one hygiene commit immediately after merge since both are one-liners in the same workflow.

### Recommendations

1. Fix Issue 1 now: change the usage template to construct a client then `$client->dispatch($request);`, regenerate all 30 skill files, update tests/Schema/SkillFilesTest.php:80 — one commit, no runtime code touched.
2. Post-merge hygiene commit: gitignore `schema/audit-report.md` + `MadelineProto.log`; prune stale `.md`s in the skill generator (mirror the builders wipe).
3. Consider making `Methods` accessors generated or declaring them via the same registry walk so the facade can't drift from the dial.
4. Document the schema workflow (`schema-update`/`schema-audit`/`skills-generate`) in README or `bin/teleproto help` — currently discoverable only from the SDD docs.

### Assessment: **Ready to merge? With fixes.**

The architecture delivers exactly what §C/§D specified — one derived registry, verified byte-reproducible, feeding runtime/builders/skills with the layer split honored everywhere — but the 30/30 skill files teaching a statically-dispatched call that fatals is a real cross-task seam defect in a first-class deliverable; it's a mechanical fix-and-regenerate, and with it landed this branch is merge-ready.
