# Subagent report `ses_f7a17b3beffeuFqahKLaL2yVmr`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f948ee367ffey08taryQQ1z2r9`
- title: Validate zero-regex plan (@general subagent)
- started: 2026-09-09T11:23:08Z
- messages: 10
- tokens in/out/reasoning: 132027/5663/0

---

I have all the evidence needed. Let me compile the final assessment.

## Zero-Regex Hardening Plan — Implementation Audit

Plan: `docs/superpowers/plans/2026-08-28-zero-regex-hardening.md` — all checkboxes stale/unticked, but code was restructured into `src/Core/` (`MeRezaRezaei\Teleframe\*`), so all evidence below uses the actual paths.

### Evidence checks (as mandated)

| # | Evidence command | Result |
|---|---|---|
| 1 | `rg -n 'preg_' src/` | **EMPTY** (zero matches). `rg 'preg_' src/Core src/Bot src/Teleframe` also empty. |
| 1b | phpstan gate | `phpstan.neon.dist` has `disallowedFunctionCalls: function: 'preg_*'` with message, `allowIn: src/Laravel/*, src/Schema/*, src/Bot/*` (matches AGENTS.md allow-list). |
| 2 | `TLSignatureParser` | Exists `src/Core/MTProto/TL/TLSignatureParser.php`; `ParsedSignature` at `src/Core/MTProto/TL/ParsedSignature.php`. **No other** `class.*SignatureParser` in `src/`. |
| 3 | `rg 'sscanf' src/` | Present in `RpcExceptionResolver.php:79,89` + Handler/Stage layer. |
| 4 | `rg 'ctype_' src/` | ~25 sites, all in `src/Laravel/*`, `src/Schema/*`, `src/Teleframe/*` which are ctype-allowed zones; **none in zero-regex `src/Core/*`**. |
| 5 | Dotenv | `vlucas/phpdotenv` in composer.json:40; `EnvFile::read` uses `\Dotenv\Dotenv::parse` (src/Core/Support/EnvFile.php:20). |
| 6 | phpseclib PEM | `AuthKeyFactory.php:12-16` imports `PublicKeyLoader`/`RSA`/`ASN1`; `pkcs1DerOf` uses `PublicKeyLoader::load` + `toString('PKCS1')` (no regex scraping). |
| 7 | CI gate | `.github/workflows/run-tests.yml` runs `composer verify` on 3 PHP matrix — verify = phpunit + phpstan, so the preg ban is in CI. |
| 8 | Test files exist | `tests/Core/Wire/TLSignatureParserTest.php` (6 tests), `RpcExceptionResolverTest.php` (13), `AuthKeyFactoryOfflineTest.php` (23), `tests/Core/Support/EnvFileTest.php` (5). |
| 9 | Goldens | `RegenerationGoldenTest + ShipDialGoldenTest`: **OK, 12 tests, 8979 assertions**. |
| 10 | Git history | Commits exist: `27e82fa feat(tl): deterministic TLSignatureParser`, `a37ed9f refactor(tl): parse-once ParsedSignature cache`, `09384e2 refactor(rpc): sscanf`, `8f6a9ca refactor(crypto): phpseclib-structured PEM`. |

### Per-task verdicts

| Plan task | Verdict | Evidence |
|---|---|---|
| **Task 1** — TLSignatureParser tokenizer + ParsedSignature + test | **IMPLEMENTED** | `src/Core/MTProto/TL/TLSignatureParser.php` (character-level cursor loop, `col` errors at lines 29/38/55/58/70/76/100); `ParsedSignature.php:12`. Test passes: `tests/Core/Wire/TLSignatureParserTest.php` **OK (6 tests, 25 assertions)**. | verified 6 test methods match plan | `git 27e82fa` |
| **Task 3** — Resolver + Catalog sscanf/str match | **IMPLEMENTED** | `RpcErrorCatalog.php:2378 templateMatches`, `:2393 templateValue`; `RpcExceptionResolver.php:79,89 sscanf`. Test `testParameterizedMatchesWorkWithoutRegex` (RpcExceptionResolverTest.php:144) present. Suite: **OK (13 tests, 70 assertions)**. | `git 09384e2` |
| **Task 4** — AuthKeyFactory phpseclib PEM | **IMPLEMENTED** | `AuthKeyFactory.php:343 pkcs1DerOf` via `PublicKeyLoader::load` + `toString('PKCS1')` + line-walk (`:338-357`), no regex. `testFingerprintOfEachBundledKeyStaysStable` (AuthKeyFactoryOfflineTest.php:139). **OK (23 tests, 54 assertions)**. | `git 8f6a9ca` |
| **Task 5** — EnvFile Dotenv + LoginCommand/EntityParser string funcs + ctype kill | **IMPLEMENTED (with relocation note)** | `EnvFile.php:20 Dotenv::parse`; composer.json:40 `vlucas/phpdotenv ^5.6`; test `tests/Core/Support/EnvFileTest.php` **OK (5 tests, 12 assertions)**. LoginCommand at `src/Laravel/Console/LoginCommand.php` — **no ctype, no preg**. `src/Core/Entities/EntityParser.php` + `src/Teleframe/Message/EntityParser.php` — **no ctype, no preg**. |
| **Task 2** — Registry + codecs consume cached ParsedSignature | **IMPLEMENTED** | `TLRegistry.php:345 signatureOf()`, `:33 cached struct`, `:237 hasExplicitId` / `:362 crc32Canonical`; `TLEncoder.php:15,94` and `TLDecoder.php:46` iterate `TLRegistry::signatureOf()->fields`. `testSignatureOf...` asserts same-instance cache (TLRegistryTest.php:125). | `git a37ed9f` |
| **Task 6** — no-regex static-analysis gate (phpstan-disallowed-calls) | **IMPLEMENTED** | `composer.json:60 "spaze/phpstan-disallowed-calls": "^4.14"`; `phpstan.neon.dist` includes `extension.neon` + `disallowedFunctionCalls: 'preg_*'` with custom message + `allowIn` zones. `tests/Architecture/` correctly **does NOT exist** (plan says the hand-rolled test should NOT be created — superseded). CI `run-tests.yml` runs `composer verify`. |

### Overall verdict

**FULLY IMPLEMENTED.** Every task in the plan is present in the current code, verified against deletions/test files/git history. Zero `preg_*` anywhere in `src/` (including the zero-regex strict zones). The phpstan disallowed-calls gate statically enforces it across all code paths and is wired into CI.

Genuine gaps / notes (non-blocking):
1. **Path relocations** — Plan's file structure (e.g. `src/MTProto/TL/...`, `tests/Wire/...`) predates the repo merge into `src/Core/MTProto/TL/`, `tests/Core/Wire/` (the package became `MeRezaRezaei\Teleframe\*`). Functionality identical, paths moved.
2. **`reject suffix` comment nuance** — `RpcExceptionResolver.php:138` notes `sscanf %d` alone would admit sign/whitespace; the code deliberately uses `%d%c` trailing-char rejection, which is a *stricter superset* of the plan's spec — behavior compatible with the plan's "malformed must NOT match" intent.
3. **ctype** — plan's global constraint ("kill undeclared ctype") is satisfied: no `ctype_` remains in `src/Core` (strict zone). The ~25 remaining ctype sites are all in `src/Laravel/*`, `src/Schema/*`, `src/Teleframe/*`/`src/Bot/*`, which are explicitly the ctype-allowed (non-strict) zones per AGENTS.md — consistent with the allow-list.
4. **Ran the "full suite" times out** (>120s) in this env — but every plan-referenced targeted test suite (Task 1/2/3/4/5 tests + goldens) passed, and `composer verify` (phpunit+phpstan) is the CI gate.

No genuine implementation gap found. The stale/unchecked boxes are a documentation-tracking artifact, not a code gap.
