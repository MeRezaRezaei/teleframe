# Subagent report `ses_f336360f7ffeSotX0bRq1o7r1A`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36e27097ffedHDUI2jGZocX9t`
- title: Fix W-01 W-04 W-43 schema pipeline (@general subagent)
- started: 2026-09-23T04:53:31Z
- messages: 84
- tokens in/out/reasoning: 437991/134792/0

---

All three findings fixed, verified, and documented.

**W-01 (CRITICAL, inherited+hardened)** — the `isIdentifier` guard in `DtoGenerator`/`TeleframeSchemeLoader` was already landed in the worktree; I re-verified it red→green, fixed the 11 pre-existing broken `Invoke*Data.php` files in place (exactly one `${X` line removed each), and proved a fresh regen reproduces the fixed tree byte-for-byte.

**W-04 (HIGH, fixed)** — `SchemaRegenerator::shipMigrations` no longer does `removeTree()`. It classifies per file: ship-set rewrite > allow-listed preserve > warn+leave; deletes nothing by default, and the new `--prune` opt-in (`RegenerateCommand`) sweeps only GENERATED-banner stale files. Allow-list grew to 6 (incl. the routing table + `tf_accounts` victim). Regression covered by the updated `SchemaRegeneratorTest` plus new `SchemaFixesW04Test` (4 tests).

**W-43 (LOW, fixed)** — `methods-botapi.json` carries `layer: 229` stamped after the `_generated` banner; re-stamp is byte-identical (new `SchemaFixesW43Test`, 3 tests).

**Evidence**: schema suite 151 tests green (13673 assertions, 1 pre-existing skip); regen run twice → identical worktree diff; all 3140 generated files parse with zero `${`; phpstan 0 errors on my scope; smoke exit 0; full suite 1637 tests with the only failure in another lane's in-flight Vault work. Ledger written to `.ledger/fix-fa.md`, `COMPLETE: fa` appended.
