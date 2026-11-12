You are lane AUDIT-WIPE, child level L2 of lane REGEN-SAFE (L1) in repo /home/me/Documents/projects/teleframe. Read-only task. Do NOT edit, create, or delete ANY file. Do NOT run `php bin/regenerate`, `artisan teleframe:regenerate`, or any command that writes into the repo.

YOUR LEVEL: L2. You owe exactly ONE thing: an exhaustive, evidence-backed inventory of every code path in this repository that DELETES or TRUNCATES a directory tree or a generated file set, and for each one, an answer to "is the tree's producer wired into that same code path, or would a run of it remove files nothing recreates?"

CONTEXT (so you can judge, don't re-derive):
- `src/Schema/Generator/SchemaRegenerator.php` has `private function wipe(string $outputDir)` at ~line 396 which recursively deletes `$outputDir/src/Schema/Generated/{migrations,Models,Data,Factories,Validators,Requests,Events}` and `src/Schema/Generated/schema-manifest.json`. It also has `shipMigrations()` with a classified purge. It was the known landmine (Models producer `ModelGenerator` was constructed with no `MirrorShape`, so it emitted 12 anchor models instead of 265). THAT ONE IS ALREADY BEING FIXED BY YOUR PARENT — do not re-litigate it, just include it as row 1 with a one-line verdict.
- The mirror producer is `bin/generate-mirror-shape.php --write-models`, which writes `src/Schema/Generated/Models/*.php` (265 files) plus the artifact `src/Schema/schema/mirror-shape.json`.

WHAT TO SEARCH (be exhaustive; use grep/ripgrep and glob, not just the obvious dirs):
1. Every recursive-delete / bulk-unlink site in `src/`, `bin/`, `tests/`, and any other first-class dir at repo root (exclude `vendor/` and `node_modules/`). Search for: `removeTree`, `rmdir`, `->delete(`, `unlink(`, `Filesystem::delete`, `array_map('unlink'`, `glob(`+`unlink`, `rm -rf`, `exec(`/`shell_exec(`/`proc_open(` containing a delete, `FilesystemIterator`, `RecursiveDirectoryIterator`, `is_dir`+loop delete.
2. For EACH hit, report: file:line, what tree/pattern it deletes, what guard (if any) stands in front of it, and — the key question — WHICH code path produces those files, with file:line evidence. If nothing in this repo produces them, say "NO PRODUCER" explicitly.
3. Specifically call out, with evidence, whether ANY of these dirs are deleted by a path whose producer is absent:
   - `src/Schema/Generated/migrations` (MigrationGenerator is believed disabled — verify, and state what would happen to any file placed there)
   - `src/Schema/Generated/{Data,Factories,Validators,Requests,Events}`
   - `src/Schema/Generated/schema-manifest.json`
   - `src/Schema/Generated/Models`
   - `src/Schema/Generated/**` anything else that exists on disk but has no in-pipeline producer
   - any other generated tree in the repo (e.g. under `src/Schema/Generated`, `src/Schema/Generated/**`, `src/{Core,Bot}/Methods/Generated`, `src/Schema/schema`, `src/Laravel/Migrations`)
4. List which of those trees currently EXIST on disk with a file count (use `find <dir> -type f | wc -l`), so "would delete" can be weighed against "how much is there".
5. Also report any place that DELETES or rewrites `src/Laravel/Migrations/*` and whether its producer is wired in.

CONSTRAINTS:
- Every command must carry a real timeout, e.g. `timeout -k 5 30 rg ...`. Never run a long build or the test suite.
- Never read `.env`. Never print a credential or session value. Never contact Telegram.
- Read-only: `git status --short`, `git log`, grep, find, and reading files are fine. NO writes.

RETURN (plain text, this exact structure, be terse but include file:line for every claim):
A. TABLE: one row per delete site — `path:line | what it deletes | guard | producer (file:line) or NO PRODUCER | live file count at risk`
B. VERDICT LIST: every site whose producer is NOT wired into the same code path, one line each, ordered by blast radius.
C. FALSE-POSITIVES YOU RULED OUT: delete sites that are correctly guarded, one line each with the guard named.
D. Anything ambiguous you could not resolve from the code alone — say "UNRESOLVED" and why. Do not guess.

I'll start with a broad survey of the repo structure and the delete-site grep sweep.

Tests dominate with temp-dir cleanup. Let me isolate the non-test code paths that matter.

Now let me read the key delete sites in detail.

Now the other delete sites and the producer mapping.

Now the remaining delete sites in `src/` and `bin/`.

Now the CI surface and remaining bin/test wipe sites.

Critical finding at `.gitlab-ci.yml:414`. Let me read that job in full.

Now the critical CI finding and remaining verifications.

Let me verify the last open questions: the Data/Factories producers and whether the regen job is genuinely red today.

I have complete evidence. Let me do a final check on the docs' own claim about the wipes and confirm the ShipDial banner state.

Evidence collection complete. Report below.

---

# LANE AUDIT-WIPE — read-only delete/truncate inventory

## A. TABLE — one row per delete site

| path:line | what it deletes | guard | producer (file:line) or NO PRODUCER | live file count at risk |
|---|---|---|---|---|
| `src/Schema/Generator/SchemaRegenerator.php:399` | `removeTree()` on `src/Schema/Generated/{migrations,Models,Data,Factories,Validators,Requests,Events}` (list at `:398`) | none — unconditional inside `regenerate()`; called at `:124` AFTER generators run, before `writeAll` at `:126`. Only earlier guard is `gate()` (`:374-394`), a ±30% **ctor-count** drift check that does NOT know about file counts | mixed — see verdict list | `migrations` **0** (dir absent), `Models` **265**, `Data` **3116** (799 Methods + 2317 Types), `Factories` **12**, `Validators` **1**, `Requests` **1**, `Events` **1** |
| `src/Schema/Generator/SchemaRegenerator.php:403` | `unlink` on `src/Schema/Generated/schema-manifest.json` | `is_file()` at `:402` | YES — same file, `SchemaRegenerator.php:144-145`, immediately after the wipe | **1** |
| `src/Schema/Generator/SchemaRegenerator.php:240` | `unlink($file)` — one stale migration in `src/Laravel/Migrations/` | **triple-guarded**: `isset($migFiles[$name])` rewrites instead (`:233`); `in_array(APP_OWNED_MIGRATIONS)` → `continue` (`:236`); requires `GENERATED_BANNER` substring (`:238`) **AND** `$this->pruneStaleGenerated` (`:239`), which is set only when `--ship && --prune` (`RegenerateCommand.php:34`) | **NO PRODUCER** — `$migFiles` is always `[]` (`SchemaRegenerator.php:149` passes literal `[]`); `MigrationGenerator` has zero callers in `src/`+`bin/` (grep: only `PortSmokeTest.php:14,29` reflect on the class) | **0 files match the guard** — 0 of 55 ship-dir files contain `GENERATED — do not edit` (`rg -l` → 0) |
| `src/Schema/Generator/SchemaRegenerator.php:234` | **REWRITE** (not delete) `file_put_contents($file, $migFiles[$name])` in ship dir | `isset($migFiles[$name])` — `$migFiles` always `[]`, so arm is dead | NO PRODUCER | 0 reachable |
| `src/Laravel/Console/SchemaAuditCommand.php:372` | `unlink` of `methods-mtproto.json` + `methods-botapi.json` in a given `$dir` | `cleanup()` takes the dir as arg; callers pass only scratch | YES — `bin/generate-method-schema.php`, `bin/generate-botapi-schema.php` (via `regenerateTo` `:119-124`) | 0 (scratch only) |
| `src/Laravel/Console/SchemaUpdateCommand.php:55` | `unlink($tmpDest)` — a failed-curl `.fetching` temp | only on `exit !== 0`; `rename($tmpDest,$dest)` at `:61` is the success path (atomic) | n/a — temp of its own creation | 0 |
| `src/Laravel/Console/SchemaUpdateCommand.php:152,155` | `unlink` files + `rmdir` in `cleanupScratch($dir)` | `$dir` is `sys_get_temp_dir().'/teleframe-schema-update-<hex>'` (`:73`), created at `:74` | n/a — own scratch | 0 |
| `bin/generate-method-builders.php:318` | `unlink` **every** `*.php` in `src/Core/Methods/Generated` (scandir loop `:316-319`) | `! $checkOnly` (`:312`); whole-dir wipe, no per-file ownership | YES — same file, `:329-341` writes the curated group classes from `src/Schema/config/curated-methods.json` | **6** |
| `bin/generate-skill-files.php:204` | `unlink` `*.md` in `src/Schema/skills/telegram-methods` not in the curated set | `! $checkOnly` (`:201`); allow-list `$expected` built from the same curated list (`:188-193`) | YES — same file, `:216` writes every expected page | **31** |
| `bin/generate-mirror-shape.php:389` | `unlink($orphan)` — `*.php` in `src/Schema/Generated/Models` that this run did not emit | **ownership-scoped**: `array_diff($onDisk, array_keys($models))` at `:385-388`, computed *after* the new set is known; only under `--write-models` (`:381`) | YES — same file, `:393`, from `$mysqlShape` measured at `:212` | **265** (would delete only true orphans) |
| `bin/warm-live-host.php:492,494` | full `rmTree` | private `rmTree()` `:481`; operates on the script's own temp host dir only | n/a | 0 |
| `bin/prove-host-install.php:224,226,229` | full `proveRmTree` | docblock `:210` "used ONLY on the temp dir this script created"; asserts repo `git status` unchanged at `:262`/`:863` | n/a | 0 |
| `bin/scan-credentials.php:1116` | `@unlink($shaFile)` | own scratch | n/a | 0 |
| `src/Teleframe/Store/StoreService.php:223,1280,1299,1317` | `@unlink` object-store source paths | post-copy / post-reclaim; S3 gateway or injected deleter | n/a — runtime media | 0 |
| `src/Teleframe/Notify/NotifyService.php:314` | `unlink($path)` spool file | post-publish | n/a | 0 |
| `src/Teleframe/Message/FilesystemCache.php:94,104` | `$filesystem->delete($path)` cache file | per-key | n/a | 0 |
| `tests/Schema/{DataCoreReGenerationTest,RegenerationGoldenTest}.php:76,176` | `exec('rm -rf '.escapeshellarg($outA).' '.escapeshellarg($outB))` in `finally` | both are `sys_get_temp_dir()` out-dirs created by the test | n/a | 0 |

---

## B. VERDICT LIST — producer NOT wired into the same code path (ordered by blast radius)

1. **`src/Schema/Generated/Models` — 265 files, WORST.** `SchemaRegenerator.php:110` constructs `new ModelGenerator` with **no `MirrorShape`** (`:120` — `isset($pass[2]) ? new $class($pass[2]) : new $class`; `ModelGenerator` is a 2-arg-free pass), so `generate()` falls to `generateFromScheme()` (`ModelGenerator.php:162-164`). I ran the scheme-only projection read-only against the real sources: **it emits 12 models** (`TlChannel, TlChannelParticipant, TlChat, TlDialog, TlDocument, TlMessage, TlPhoto, TlStickerSet, TlStory, TlUpdate, TlUser, TlWallpaper`). The 265 on disk are `254 Tf*` + `11 Tl*` and come from the **other** producer, `bin/generate-mirror-shape.php:318,393` (`generateFromMirrorShape($mysqlShape)`), driven by `src/Schema/schema/mirror-shape.json` (265 tables). **A run of `bin/regenerate` removes 265 files and rewrites 12 — and 11 of those 12 differ** (the 11 `Tl*` on disk came from the shape path, which emits casts/relations the scheme path does not). Note `TlStory.php` is *absent* from disk, so the rewrite would also *add* one. **This is the row-1 landmine the parent is fixing — confirmed by independent reproduction.**

2. **CI RUNS THE UNGUARDED WIPE EVERY PIPELINE.** `.gitlab-ci.yml:414` — `php bin/regenerate` with **no `--out`**, so `outputDir` defaults to the package root (`RegenerateCommand.php:30`, `$packageRoot = dirname(__DIR__,3)`), which is an in-repo destructive write. `.gitlab-ci.yml:419` then asserts `git status --porcelain -- src/Schema/Generated` is empty. So the job is a drift gate that **itself performs** the wipe, and it is not `allow_failure`-gated (stage `regen` at `:26`, `workflow:rules` `:44-50` — runs on push/MR/schedule/api/web). **Consequence: the wipe is not merely reachable by a developer, it is on every push — and after it runs, the 265-model state cannot be restored by any pipeline step, only by `bin/generate-mirror-shape.php --write-models` + MySQL.** `:415` also reveals the authors knew: the two *scratch* runs (`:411-412`) are diffed for idempotence, but the third (in-repo) run's output is only checked, never trusted to be sufficient.

3. **`src/Schema/Generated/Data/{Methods,Types}` — 3116 files.** Wiped at `:399`, rewritten by `DtoGenerator` (`:111`, target `Types/`+`Methods/` at `DtoGenerator.php:120,172,211`). **Producer IS wired** — but it is the *same* `regenerate()` run, so it is only safe because the run is the producer. Not a landmine; listed for count.

4. **`src/Schema/Generated/{Validators,Requests,Events}` — 1 file each.** Wired at `:113-115` (declaration-driven, `$registry`). Safe.

5. **`src/Schema/Generated/Factories` — 12 files.** Wired at `:112`. Safe.

6. **`src/Schema/Generated/migrations` — 0 files, dir ABSENT.** **MigrationGenerator is confirmed disabled**: `rg -n 'MigrationGenerator' src/ bin/` outside its own file returns **empty**; `regenerate()` passes a literal `[]` to `shipMigrations` at `:149`. The dir is still in the wipe list at `:398`. **Verdict: a hand-placed file in `src/Schema/Generated/migrations` would be DELETED and never recreated.** (Note `tests/Concerns/RunsPostgresMigrations.php:200` still passes that path to the migrator — a live reference to a dir whose producer is dead.)

7. **`src/Laravel/Migrations` — 55 files.** `shipMigrations()` at `:218` never calls `removeTree`; it is a classified per-file loop (`:231-255`). **NO PRODUCER** for any of the 55 (all hand-authored; 0 carry the GENERATED banner), but the guards make it safe: allow-list at `:174-191` + banner test at `:238` + opt-in `prune` at `:239`. `bin/regenerate --ship` is a **no-op** by construction. **This is the correctly-guarded W-04 design — see C.**

8. **`src/Teleframe/Mirror/Models` — 256 files. NO PRODUCER, and nothing deletes it.** Hand-authored curated layer, `glob`-scanned at `MirrorIngesterFactory.php:619-629`. Not in any wipe list — correctly so, because it is hand-authored. Listed because it is a generated-*shaped* tree with no producer, and anyone widening the wipe list to "Generated-like" dirs would hit it.

9. **`src/Schema/schema/mirror-shape.json` + `mirror-catalog.json` — artifacts, NO PRODUCER wired into any wipe.** `mirror-shape.json` is written by `bin/generate-mirror-shape.php:378` only. `MirrorShape::artifactPath()` is the read side used by `ModelGenerator`. **Not deleted by any site** — but if `ModelGenerator` is wired to read it without also being able to regenerate it, the regen job becomes dependent on a MySQL round-trip it does not perform.

---

## C. FALSE-POSITIVES RULED OUT (correctly guarded)

- `SchemaRegenerator.php:240` (ship-dir unlink) — **triple guard**: `isset($migFiles[$name])` rewrites (`:233`), `APP_OWNED_MIGRATIONS` allow-list `continue`s (`:236`), `GENERATED_BANNER` substring required (`:238`) **and** `pruneStaleGenerated` opt-in (`:239`) which needs `--ship --prune` (`RegenerateCommand.php:34`). Belt-and-braces: **0 of 55 on-disk files carry the banner**, so the arm is currently unreachable.
- `SchemaRegenerator.php:398` including `migrations` — `removeTree()` returns early on `! is_dir` (`:419-421`); the dir does not exist, so it is a no-op today (a latent trap, not an active one).
- `SchemaRegenerator.php:405-407` — `mkdir(..., true)` re-creates `Generated` after the wipe; the wipe cannot leave the parent missing.
- `bin/generate-method-builders.php:318` — whole-`*.php` wipe, but `$outDir` (`:31`) is exclusively owned by the same script, and `$checkOnly` (`:312`) skips it.
- `bin/generate-skill-files.php:204` — orphan-scoped against `$expected` allow-list from the same curated config; `--check` skips it (`:201`).
- `bin/generate-mirror-shape.php:389` — the model wipe is the *one* well-built delete site: `array_diff` against the freshly-measured set, after measurement, `--write-models` only. It does **not** have the bug `SchemaRegenerator::wipe()` has.
- `SchemaUpdateCommand.php:61` — `rename($tmpDest,$dest)` is atomic-replace, not delete; a failed fetch unlinks only its own `.fetching` temp (`:55`).
- `SchemaAuditCommand.php:372` / `SchemaUpdateCommand.php:152` — scratch dirs only, names carry `bin2hex(random_bytes(6))` / created-and-owned.
- All ~90 `tests/**` `unlink`/`rmdir`/`rrmdir` hits — temp dirs and fixture files. `DataCoreReGenerationTest.php:76` and `RegenerationGoldenTest.php:176` `rm -rf` only `sys_get_temp_dir()` out-dirs, and only in `finally`.

---

## D. UNRESOLVED

1. **UNRESOLVED — why the regen job is not currently red.** `.gitlab-ci.yml:414` + `:419` should fail on every push given finding #1 (265 Models deleted → 12 rewritten → `git status` dirty). The committed manifest's pinned SHA **matches** live (`fcb5007d75641e3c96fd03fa5eef797359287827b3a5b226ff32e5373feddb7f`, `RegenerationGoldenTest.php:39`), and the constructor counts are close (committed 1685 vs my read-only measurement 1620 — within the ±30% gate at `:386`). So I cannot determine from the code whether `regen-idempotence` is green, red, or has been failing silently, or whether `tests/Schema/RegenerationGoldenTest.php:88` (`assertLessThan(50, count($models))` vs 265 on disk — **this assertion alone would fail today**) is excluded by shard config. I did not run the suite (forbidden). **Needs the pipeline history for the `regen` stage to resolve.**
2. **UNRESOLVED — the `migrations` dir's fate.** `tests/Concerns/RunsPostgresMigrations.php:200` feeds `src/Schema/Generated/migrations` to the migrator while the dir does not exist and its generator has zero callers. Whether that path is meant to be repopulated by a future mirror-pipeline step or is dead config is not decidable from code.
3. **UNRESOLVED — `FactoryGenerator`/`DtoGenerator` output equivalence between the two producers.** Only `Models` has two producers. `Factories` (12) and `Data` (3116) have one each, but I did not diff generator output against disk (that would require running the generators, which writes). Blast radius of a discrepancy there is bounded by the fact that no second producer touches those dirs.
4. **NOT ATTEMPTED — `.env` and credentials.** Per constraint. `bin/generate-mirror-shape.php:113-125` reads a MySQL password from env; I did not read it and it did not execute.

**Net:** exactly **one** live landmine (`Generated/Models`, 265 files, producer `bin/generate-mirror-shape.php` vs deleter `SchemaRegenerator::wipe()`), plus the CI job that runs the deleter on every push. Everything else is either wired or guarded.
