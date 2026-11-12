You are a CHILD AGENT at level L2. You own ONE narrow measurement task. You are STRICTLY READ-ONLY. You must NOT create, edit, or delete ANY file. You must NOT run `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`. You must NEVER read `.env` or any file containing credentials/session strings/access hashes. You must NOT contact Telegram or the network. Another swarm is working concurrently in the same worktree — do not disturb anything.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

BOUND EVERY COMMAND with `timeout -k 5 <secs> <cmd>` and pick a realistic size. Use read-only commands only: `ls`, `cat`, `sed -n`, `grep`, `rg`, `wc`, `find`, `git log --oneline`, `git status --short`. On ANY provider/network/429/AI-lost error: RETRY THE SAME CALL every ~10 seconds indefinitely. An external error is NEVER a reason to stop or declare a blocker. Keep going until you have the answer or have genuinely exhausted what is checkable.

## YOUR TASK: build the GENERATOR DEPENDENCY MAP — measured, not guessed

The repo has generators in `bin/`. For EACH generator, determine (a) what it produces, (b) what in the repo CONSUMES its output, (c) whether it is invoked by CI or by composer scripts.

The generator scripts to enumerate (there may be more — discover them yourself):
- bin/regenerate
- bin/generate-mirror-shape.php
- bin/generate-relation-graph.php
- bin/generate-method-builders.php
- bin/generate-method-schema.php
- bin/generate-botapi-schema.php
- bin/generate-rpc-catalog.php
- bin/generate-skill-files.php
- bin/generate-userscope-schema.php
- bin/generate-endpoint-coverage.php

For each one, read its header/`@generated` markers and its OUTPUT PATHS (the files it writes). Then GREP the whole repo (src, tests, docs, bin, .github, .gitlab-ci.yml, composer.json, phpunit.xml.dist, phpstan.neon.dist, AGENTS.md) for each output path and for the script name, and record WHO consumes it. Be precise: a hit in a `.md` doc is different from a hit in `src/` PHP code or a CI workflow. Classify each consumer as one of: `CI workflow`, `composer script`, `php src/ code`, `php tests/ code`, `docs only`, `no consumer found`.

ALSO determine, specifically and by grepping:
1. Which CI workflow files invoke ANY generator? Look at `.github/workflows/*.yml` and `.gitlab-ci.yml`. Name the workflow file and the exact job/step name and the exact command line for each. Read them; do not infer.
2. Which of these are currently ACTIVE vs DISABLED (commented out, `if: false`, or in a workflow that never triggers)? Quote the evidence line.
3. What does `bin/regenerate` itself do — does it orchestrate the others? List its subcommands / what it invokes. Read the file.
4. Which generated trees exist on disk right now and how big are they: `src/Schema/Generated/**`, `src/Core/Methods/Generated/**`, `src/Bot/Methods/Generated/**`, `src/Schema/skills/telegram-methods/*.md`, `src/Core/Exceptions/Rpc/RpcErrorCatalog.php`, `src/Schema/schema/mirror-shape.json`, `src/Schema/schema/mirror-catalog.json`. Give file counts and total byte sizes per tree (`find ... | wc -l`, `du -sh`).
5. Is `src/Schema/schema/mirror-catalog.json` HAND-MAINTAINED or GENERATED? Prove it: grep for `@generated` in it, and grep bin/generate-mirror-shape.php for whether it writes the catalog or only the shape.

## WHAT TO RETURN (this is the whole deliverable — be dense, no preamble)

1. A table: generator | outputs (paths) | consumers (classified) | invoked by CI? (yes/no + file:job:command, or "not found")
2. The `bin/regenerate` summary: what it orchestrates.
3. The generated-tree inventory: path | file count | bytes.
4. The mirror-catalog vs mirror-shape ownership answer, with the grep evidence quoted.
5. ACTIVE-vs-DISABLED CI list, with quoted evidence lines.
6. Anything you could NOT determine, stated plainly. Do not guess to fill a gap — an honest "unknown" is worth more than a plausible guess, because your output will be used to schedule destructive work.

I'll start by discovering the generators and their outputs.

Workflow files are unusually large (~45KB each). Let me read the generators first.

Now let me extract exact output paths from each generator.

Note: `composer.json` has **no** generator script. Now the CI workflows.

Now checking GitLab CI and disabled states.

Now let me measure the generated trees and classify consumers.

This is key — `SchemaUpdateCommand` orchestrates the bin scripts. Let me read it.

I have everything measured. Final deliverable:

---

## 1. GENERATOR → OUTPUT → CONSUMER MAP

| generator | outputs | consumers (classified) | invoked by CI? |
|---|---|---|---|
| `bin/regenerate` | `<out>/src/Schema/Generated/**` (3390 files) + with `--ship`: `<out>/src/Laravel/Migrations/**` (curated subset) | `php src/ code` (Schema\Generated\* autoloaded), `php tests/ code` (`RegenerationGoldenTest`, `DataCoreReGenerationTest`, `RegenerateModelCoverageGateTest` — all `proc_open` the bin), `docs only` (llms.txt, AGENTS.md) | **YES** — `.github/workflows/regen-gates.yml` job `regen-idempotence (two temp runs byte-identical + drift)` (yml:141): `php bin/regenerate --out=/tmp/regen-a`, `php bin/regenerate --out=/tmp/regen-b`, `php bin/regenerate --out=/tmp/regen-ship --ship` (yml:347,348,416) |
| `bin/generate-mirror-shape.php` | `src/Schema/schema/mirror-shape.json` (663,131 B) + `src/Schema/Generated/Models/*` (258 files) | `php src/ code` (`MirrorShape::artifactPath()` ← `SchemaRegenerator.php:104`; `ModelGenerator`), `php tests/ code` (`RegenerateModelCoverageGateTest` asserts only the *error message* names it — never execs it), `docs only` | **NOT FOUND** — no CI, no composer script, no test execs it. Manual-only. Requires live MySQL + SQLite boot. |
| `bin/generate-relation-graph.php` | `docs/schema/mirror-relation-graph.md` (66,700 B) | `docs only` as an artifact, BUT `php tests/ code` **execs it**: `tests/Schema/RelationGraphIsCurrentTest.php:69` holds `GENERATOR` const and runs `php bin/generate-relation-graph.php --check` via `exec()` | **YES, indirectly** — via `verify-php.yml` job `verify-shards (shard-4)` → `php bin/run-phpunit-shard.php shard-4` → `ci/phpunit-shards.json:119` owns `tests/Schema/RelationGraphIsCurrentTest.php` |
| `bin/generate-method-builders.php` | `src/Core/Methods/Generated/{Account,Auth,Contacts,Help,Messages,Users}.php` (6 files, 36,979 B) + `src/Bot/Methods/Generated/Bots.php` (1 file, 25,849 B) | **`php src/ code`** — `src/Core/Methods/Methods.php:8-14` `use`s all 7 classes. `docs only` (README, composer archive-exclude) | **NOT FOUND** in any workflow. `SchemaAuditCommand::pipelineSteps()` invokes it (schema-update path only). |
| `bin/generate-method-schema.php` | `src/Schema/schema/methods-mtproto.json` (1,330,447 B) | `php src/ code` — `src/Core/Schema/MethodRegistry.php`, `SchemaLayer.php`, `TelegramMethod.php`, `src/Core/MTProto/TL/TLRegistry.php`, `src/Schema/SchemaArtifacts.php`, `src/Teleframe/Ingest/MirrorResultPolicy.php`, `src/Laravel/Services/ReadOnlyVaultDispatch.php`; many `php tests/ code` | **NOT FOUND** in any workflow. `SchemaAuditCommand::pipelineSteps()` + `regenerateTo()` invoke it. |
| `bin/generate-botapi-schema.php` | `src/Schema/schema/methods-botapi.json` (390,497 B) | `php src/ code` — same `src/Core/Schema/*` consumers | **NOT FOUND** in any workflow. `pipelineSteps()` + `regenerateTo()`. |
| `bin/generate-rpc-catalog.php` | `src/Core/Exceptions/Rpc/RpcErrorCatalog.php` (139,039 B) | **`php src/ code`** — `src/Core/Exceptions/Rpc/RpcExceptionResolver.php`, `src/Teleframe/Passport/PassportRefusal.php`, `PasswordRequiredException.php`; `php tests/ code` (`RpcExceptionResolverTest`, `SkillFilesTest`) | **NOT FOUND** in any workflow. `pipelineSteps()`. No `--check` flag exists (grep: 0 hits). |
| `bin/generate-skill-files.php` | `src/Schema/skills/telegram-methods/*.md` (30 files, 78,779 B) | `docs only` as an artifact (README, docs/index.md, llms.txt), `php tests/ code` (`tests/Schema/SkillFilesTest.php` reads 2 files), plus `php src/` indirectly — it *reads* `RpcErrorCatalog` | **NOT FOUND** in any workflow. `pipelineSteps()`. |
| `bin/generate-userscope-schema.php` | `src/Core/MTProto/TL/Schema/UserScopeSchema.php` (92,623 B) | **`php src/ code`** — `src/Core/MTProto/TL/TLRegistry.php`, `src/Teleframe/Passport/PassportWireContract.php`; `php tests/ code` (`ParsedSignatureUserScopeTest`, `AuthorizationImporterTest`) | **NOT FOUND** in any workflow. `pipelineSteps()`. |
| `bin/generate-endpoint-coverage.php` | `docs/schema/endpoint-coverage.md` (61,709 B) | `docs only` as an artifact, BUT `php tests/ code` **execs it**: `tests/Schema/EndpointCoverageDocIsCurrentTest.php:66` runs `php bin/generate-endpoint-coverage.php --check` | **YES, indirectly** — via `verify-php.yml` job `verify-shards (shard-7)` → `ci/phpunit-shards.json:199` |

**Bonus generators discovered** (not in your list, all real):
- `bin/audit-fidelity.php` → writes `docs/schema/fidelity-audit.md`; reads `mirror-catalog.json`. No CI invocation found.
- `bin/run-phpunit-shard.php`, `bin/verify-shard-partition.php`, `bin/rollup-shard-reports.php` — CI harness, not artifact generators.
- `bin/scan-credentials.php`, `bin/standalone-smoke.php` — CI-invoked gates, not generators.

## 2. `bin/regenerate` — what it orchestrates

**It does NOT invoke the `bin/generate-*.php` scripts.** It is a thin runner that boots the composer autoloader, a minimal `Illuminate\Container\Container` (adding only `runningUnitTests()`), instantiates `RegenerateCommand`, and drives it through a Symfony console `Application` (regenerate:38-55).

Flags: `[--force] [--schemas=DIR] [--out=DIR] [--ship] [--prune]` (regenerate:15-20; CI comment at regen-gates.yml:330 lists them).

Engine: `SchemaRegenerator`. It loads `.tl` schemes from `src/Schema/schema/sources/`, reads back `src/Schema/schema/mirror-shape.json` (SchemaRegenerator.php:104), and runs `ModelGenerator`, `DtoGenerator`, `RequestGenerator`, `ValidatorGenerator`, `FactoryGenerator`, `EventGenerator` into `<out>/src/Schema/Generated/{Models,Data,Events,Factories,Requests,Validators}`. `--ship` writes a curated subset of migrations (`DEFAULT_SHIP_NAMESPACES = auth, messages, users, channels, updates, help, contacts`, SchemaRegenerator.php:27) into `src/Laravel/Migrations/`.

**The real orchestrator of the `bin/generate-*` scripts is `teleframe:schema-update`** → `SchemaUpdateCommand::realRun()` (SchemaUpdateCommand.php:112-121) looping `SchemaAuditCommand::pipelineSteps()` (SchemaAuditCommand.php:95-107):

```
method-schema   → bin/generate-method-schema.php
botapi-schema   → bin/generate-botapi-schema.php
method-builders → bin/generate-method-builders.php
skill-files     → bin/generate-skill-files.php
rpc-catalog     → bin/generate-rpc-catalog.php
userscope-schema→ bin/generate-userscope-schema.php
```

Not in the pipeline: `generate-mirror-shape.php`, `generate-relation-graph.php`, `generate-endpoint-coverage.php` — all three are standalone.

## 3. GENERATED-TREE INVENTORY (on disk now)

| path | files | bytes | du |
|---|---|---|---|
| `src/Schema/Generated/` | **3390** | 3,568,041 | 14M |
| — `Data/` | 3116 | 2,899,563 | |
| — `Models/` | 258 | 655,021 | |
| — `Factories/` | 12 | 9,855 | |
| — `Events/` | 1 | 601 | |
| — `Requests/` | 1 | 661 | |
| — `Validators/` | 1 | 1,018 | |
| — `schema-manifest.json` | 1 | 1,322 | |
| `src/Core/Methods/Generated/` | 6 | 36,979 | 52K |
| `src/Bot/Methods/Generated/` | 1 | 25,849 | 32K |
| `src/Schema/skills/telegram-methods/` | 30 | 78,779 | 140K |
| `src/Laravel/Migrations/` (mixed: generated + hand-authored) | 59 | 744,282 | 852K |
| `src/Schema/schema/methods-mtproto.json` | 1 | 1,330,447 | |
| `src/Schema/schema/methods-botapi.json` | 1 | 390,497 | |
| `src/Schema/schema/mirror-shape.json` | 1 | 663,131 | |
| `src/Schema/schema/mirror-catalog.json` | 1 | 31,786 | |
| `src/Core/MTProto/TL/Schema/UserScopeSchema.php` | 1 | 92,623 | |
| `src/Core/Exceptions/Rpc/RpcErrorCatalog.php` | 1 | 139,039 | |
| `docs/schema/endpoint-coverage.md` | 1 | 61,709 | |
| `docs/schema/mirror-relation-graph.md` | 1 | 66,700 | |

Note: `src/Schema/Generated/Models/` is 247 `Tf*` + 11 `Tl*` files. The 247 `Tf*` are **NOT** what `generate-mirror-shape.php` writes there today — grep for `generate-mirror-shape` inside `src/Schema/Generated/Models/` returns **0 hits**, and the live `Tf*` models live in `src/Teleframe/Mirror/Models/` (252 files). The `Models` dir under `Generated/` appears to be written by `SchemaRegenerator`'s `ModelGenerator` pass.

## 4. mirror-catalog.json — **HAND-MAINTAINED**

Evidence:

1. **No `@generated` marker.** `rg -n "@generated|_generated|hand-edit|GENERATED" src/Schema/schema/mirror-catalog.json` → **zero matches**. The file opens straight into data:
   ```json
   {
 "tf_attach_menu_bots": {
     "tl": "AttachMenuBot",
   ```
   Contrast `mirror-shape.json:2`:
   ```json
   "_generated": "MirrorShape — MEASURED from the shipped DDL, not transcribed. Regenerate with: php bin/generate-mirror-shape.php (boots both engines).",
   ```

2. **`generate-mirror-shape.php` writes only the shape.** Grepping `bin/generate-mirror-shape.php` for `catalog|Catalog` returns **zero matches**. Its only two write targets are `$target = MirrorShape::artifactPath()` (line 309 → `src/Schema/schema/mirror-shape.json`, per MirrorShape.php:335-338) and `$modelDir = $root.'/src/Schema/Generated/Models'` (line 320).

3. **No generator in `bin/` writes `mirror-catalog.json`.** The only `bin/` references are *readers*: `generate-relation-graph.php`, `generate-endpoint-coverage.php` (both as `$catalog` loaded via `MirrorCatalog::load`), and `audit-fidelity.php:655`. The CI regen gate explicitly classifies `src/Schema/schema/**` as the **input** tree: *"the regeneration modified its own INPUT tree"* (regen-gates.yml:487-497).

4. **Provenance doc** — `docs/schema/residue-reconcile-verdict.md:291`: `**"All 36 catalogued tables" / "mirror-catalog.json (36 tables)" — STALE, now 35.**` A generated file would not need hand-correction of its own description.

5. **Heavy `php src/` consumption** (so editing it is a live-code change): `src/Teleframe/Ingest/UpdateIngestor.php:751`, `src/Laravel/MirrorIngesterFactory.php:57,60,223`, `src/Laravel/Console/IngestGateCommand.php:80,82`, plus 15+ test files holding `private const CATALOG = .../mirror-catalog.json`.

**Verdict: HAND-MAINTAINED routing table. `mirror-shape.json` is GENERATED.**

## 5. ACTIVE vs DISABLED

**ACTIVE:**
- `.github/workflows/regen-gates.yml` — `name: regen-gates`; trigger `on: push / pull_request / workflow_dispatch` (yml:107-110). Jobs `regen-idempotence` (yml:141) and `standalone-smoke` (yml:540). No `if:` guard on either.
- `.github/workflows/verify-php.yml` — `name: verify-php`; `verify (${{ matrix.php }})` php 8.3/8.4, `verify-shards (${{ matrix.shard }})` shard-1…shard-8, `verify-shard-rollup`. This is what transitively execs `generate-relation-graph.php --check` (shard-4) and `generate-endpoint-coverage.php --check` (shard-7).
- `.gitlab-ci.yml` — GitLab is **demoted to a mirror, not a gate**. Its own header says so (gitlab-ci.yml:8-27) and AGENTS.md: *"GitLab is used only to separate the private repository from this public one; it is not a gate."* **No generator appears anywhere in `.gitlab-ci.yml`** — the only `php bin/` calls are `check-public-surface.php`, `scan-credentials.php`, `warm-live-host.php`.

**DISABLED / NOT PORTED (evidence quoted):**
- `host-install` — regen-gates.yml:25-27: *".gitlab-ci.yml:437-470 host-install (stage host-install) — DELIBERATELY NOT PORTED, see the commented-out block at the end of THIS file"*. regen-gates.yml:709-710: *"It is deliberately NOT invented, stubbed, or marked `if: false`."*
- GitLab lanes `warm-live-host` (gitlab-ci.yml:405 `- when: never`), `opencode-write` (gitlab-ci.yml:565 `- when: never`), `opencode-verify` (gitlab-ci.yml:671 `- when: never`).
- `bin/regenerate --ship` in CI is **explicitly reduced** to a partial check: regen-gates.yml:466 says *"Re-run: php bin/regenerate --ship --prune"* but the gate never passes `--prune` (regen-gates.yml:337-338: *"`--prune` is NOT passed either: it only has meaning together with `--ship` and it DELETES files, and a gate that deletes files is not a gate."*).
- No `if: false` exists anywhere in `.github/workflows/` (grep confirmed).

## 6. WHAT I COULD NOT DETERMINE

1. **Whether the 6 unexecuted generators are drifted on disk.** `generate-method-schema.php`, `generate-botapi-schema.php`, `generate-method-builders.php`, `generate-skill-files.php`, `generate-rpc-catalog.php`, `generate-userscope-schema.php` all ship a `--check` mode, but **nothing in CI or tests invokes it**. Four of six ARE at least *named* by `SchemaAuditCommand::pipelineSteps()`, but that command (`teleframe:schema-update`) is itself never invoked by CI. I cannot tell you whether their committed output matches a fresh run without executing them — which is a write-capable operation and outside my read-only mandate.
2. **`generate-rpc-catalog.php` has no `--check` at all** (grep for `--check`: 0 hits). Its output is unconditionally rewritten. There is no read-only staleness probe for it.
3. **`generate-mirror-shape.php --check` has no CI or test invoker either.** Its only test reference (`RegenerateModelCoverageGateTest.php:222`) asserts an *exception message* contains the script name. Whether `mirror-shape.json` and `src/Schema/Generated/Models/` currently match a fresh two-engine measurement is **unknown** — and it requires a live MySQL server to answer.
4. **Whether `src/Laravel/Migrations/`'s 59 files are currently drifted.** The CI ship-gate covers this, but only for files the generator produces; the split between GENERATED-banner and hand-authored files is decided inside `SchemaRegenerator.php:322-326` at runtime. I did not enumerate the split.
5. **Whether the two exec-based gates actually pass right now.** Both `--check` generators boot migrations/SQLite and parse schemes; running them is read-only but writes to `/tmp` and takes up to 300 s each. I did not run them — that is beyond a measurement sweep, and the swarm in this worktree has uncommitted migration changes (`git status` shows `?? src/Laravel/Migrations/2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php`) that would change any such result.
6. **`src/Schema/Generated/Models/` ownership is ambiguous.** `generate-mirror-shape.php:320` targets that directory, but 0 of the 258 files there carry its banner, and 247 `Tf*` files that look mirror-shaped are absent from it. Whether the directory is currently mirror-shape output or SchemaRegenerator output — I cannot say from the artifacts alone.
