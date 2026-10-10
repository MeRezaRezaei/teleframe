# Subagent report `ses_f36dd33ceffe6S4COI2GUM56MA`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36e27097ffedHDUI2jGZocX9t`
- title: Architecture consistency audit (@general subagent)
- started: 2026-09-22T12:41:36Z
- messages: 18
- tokens in/out/reasoning: 52994/14580/0

---

**ARCH AUDIT — contract drift: 8 findings; 0 hard-missing, 0 dead, 0 PSR-4, 0 stubs (3694 files swept).**

Missing pieces: none claimed-but-absent. `SessionData` is a file not dir (F4).

Dead code: zero non-generated classes unreferenced; ~1000 generated DTOs unreferenced-by-FQCN but string-loaded (expected). 8 TODO hits, all Telegram `TODO_*` codes in generated RpcErrorCatalog — effectively none.

Top 3 structural weaknesses:
1. **Doc-contract path drift (MED)** — RelayPresenceController/RelaySwitchController are in `src/Laravel/Http/Controllers/Dashboard/`, contract says `Laravel/Services/`; `Realtime\PresenceFeed` is `src/Teleframe/Realtime/`, not `Laravel/Realtime/`. Code + routes correct; AGENTS.md stale.
2. **`EntityParser` name collision (MED)** — `Core\Entities\EntityParser` (DOM/HTML) vs `Message\EntityParser` (MarkdownV2), same role, no shared contract; wrong-import hazard.
3. **Contract under-reports presence (LOW)** — 7 undocumented `teleframe:*` commands (daemon, ingest:gate, tstore, vault-×4) + 13 undocumented modules (BotMap, Mirror, Vault, Stage…); tests/ mirror is flat, not literal.

Verified PASS: layer 227/229 gap real + intentional (never fix); all 10 contract commands; provider/glue/middleware/webhook macro/facades/config; compose-not-own Teleframe + byte-stable Teleclient.

Full report: `.ledger/arch.md`; status appended: `COMPLETE: arch - 2026-09-22`.
