# Subagent report `ses_f36dcedefffex69VZq1MTwdbrh`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36e27097ffedHDUI2jGZocX9t`
- title: Test coverage + quality audit (@general subagent)
- started: 2026-09-22T12:41:53Z
- messages: 96
- tokens in/out/reasoning: 137631/38898/897

---

Done. Findings → `.ledger/tests.md`; status appended.

**Mirror table highlights** (src non-gen classes → suited test files): Bot 0.5, Core 0.64 (strong wire/TL), Laravel 0.40 (Console thin), Schema 0.58 (good), Teleframe per-module 0.5–1.2 (Handler 0.95, Ingest 1.24, Daemon 0.40). Mirror rule holds at module level; Laravel/Daemon/Realtime weak.

**Top 5 missing-test gaps**: 1) `tests/Store`(14 files/~135 tests), `tests/Vault`(7), `tests/Mirror`(6), `tests/New`(1) are **not in any phpunit suite** → ~200 methods never run in CI (critical); 2) `tests/Vault/VaultCommandTest` already **fails outright** when run directly, hidden by the missing suite; 3) `RelayPipeline` (Control onion) has zero direct tests; 4) Console — `PollCommand`/`LoginCommand`/`SchemaUpdateCommand` have no tests (3/16); 5) WIP `tests/Control/` lands in a new suite-less dir with a deviating namespace.

**Quality verdict**: wired matrix is behavior-first, real assertions (byte-exact TL vectors, dispatch counts); no tautologies. All credential/network tests are opt-in env-gated and skip in CI (good). WIP tests are excellent but `TelegramWebControllerTest` hard-fails without `tgweb/dist`, and the two Control tests are orphaned. No coverage config; zero-regex enforced by phpstan only.
