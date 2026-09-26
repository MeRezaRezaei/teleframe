# Subagent report `ses_f3218dab0ffeAMn15f9J6NJscB`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: G30 env-to-config migration (@general subagent)
- started: 2026-09-23T10:54:32Z
- messages: 112
- tokens in/out/reasoning: 461031/89635/251

---

G30 complete. Summary:

**Found & fixed a test-regression wave my migration caused.** Production now reads `config()` (compiled at boot), so the 20 tests that seeded migrated keys via runtime `putenv`/`$_ENV` (which never reach config) broke. All fixed by switching them to the config seam with restore:

- `PriceBookParityTest` (10) — `ZAI_API_KEY` → `config(['ai.zai_api_key' => …])` in setUp/test
- `AiSupportControlRoomTest` (5) — `setEnv` helper now also writes the config home (`ai.*` keys) + restores in tearDown
- `AiControlRoomTablesRewireTest` (1) — `AI_ASSIST_DRYRUN` → `config(['ai.ai_assist_dryrun' => …])`
- `Wc2026ParityTest` / `WcEditionE2eGeneralityTest` / `WcLaneParityTest` (4) — `allowAdmin` now writer `config(['worldcup.admin_id' => …])`, with teardown undo

**Verified:**
- Previously-failing batch: **63 passed** (was 20 failed)
- Broad smoke (all affected lanes + guard + EnvContract + ControllerStandards + CleanBootSmoke): **110 passed**
- `php -l` clean; `env(` = **0** in `app/`, `routes/`, `bootstrap/`
- `docs/verbatim-report.md` untouched; nothing committed; tree dirty as required

Left untouched (passing, but now vestigial env-seeding): `AiControlRoomTablesRewireTestB.php:128` and `TelegramObservationLaneRewireTest`'s `setEnv(['MADELINE_URL'…])` — noted for the report. Full 801-suite gate still needs CI.
