# Subagent report `ses_f38a6a033ffeiHWsozYPsHdx17`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Implement SQLite collation fix (@general subagent)
- started: 2026-09-22T04:21:58Z
- messages: 56
- tokens in/out/reasoning: 81596/28395/0

---

Verified. The LSP diagnostics are pre-existing patterns (standard `$this->app['events']` ArrayAccess + the tests' original `LanguageService|MockInterface` unions), not regressions.

## Report: files changed

1. **`app/Providers/AppServiceProvider.php`** — test-gated (`runningUnitTests()`) `ConnectionEstablished` listener that installs `Tests\Support\SqliteUtf8mb4BinGrammar` on sqlite connections before migrations run.
2. **`tests/Support/SqliteUtf8mb4BinGrammar.php`** — pre-existing, now wired; extends `SQLiteGrammar`, suppresses the `collate 'utf8mb4_bin'` modifier (SQLite default BINARY == MySQL `utf8mb4_bin` byte semantics).
3. **`tests/Feature/ExampleTest.php`** — added `$this->withoutVite()` (missing `public/build/manifest.json` → 500).
4. **`tests/Feature/Services/CueAlignerV2Test.php`** — corrected bogus `$expectedHash` literal to `hash('sha256','hello world') = b94d27b9934d3e08a52e52d7da7dabfac484efe37a5380ee9088f7ace2efcde9`.

*(phpunit.xml `:memory:` diff was pre-existing; left as-is.)*

## Final `php artisan test`

**18 passed / 1 failed / 62 assertions — 0 QueryException.**

## Remaining failure (reported, not fixed; genuine prod bug)

`CanonicalBuilderAnalyzeTest` line 139: `I`/`M` single-uppercase-letter words get 0 features. `CanonicalBuilder::extractLinguisticFeatures()` branch 3 (CanonicalBuilder.php:131-141) is gated on `$isDifferent = ($sanitizedToken !== $coreTokenNormalized)`, but `normalizeToCore()` doesn't lowercase, so `'I'==='I'` → gate false → `Capitalized` never added. Not collation-related; candidate 1-line fix documented in report at `/tmp/codeg-acp/4102878-ac784301/opencode/wave2a-report.md`.

## Registration mechanism

- **Tried:** `PDO::sqliteCreateCollation()` under `ConnectionEstablished` — impossible, this PHP 8.3 build has no such PDO method (`method_exists()===false`). Could only register a collation via that C-API method; it doesn't exist here.
- **Used (verified):** `ConnectionEstablished` listener → for sqlite connections with `getSchemaGrammar()===null` → `setSchemaGrammar(new \Tests\Support\SqliteUtf8mb4BinGrammar($connection))`. Grammar drops the `collate` clause for `utf8mb4_bin`; SQLite BINARY collation is the exact `strcmp`/byte-compare equivalent. Migrations unchanged, production untouched.
