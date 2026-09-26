# Subagent report `ses_f5eece633ffe0FRiJNAHv14W7R`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f64470526ffe6Uvs6egkdQtsPG`
- title: Survey all 96 models relationships (@explore subagent)
- started: 2026-09-14T17:59:38Z
- messages: 34
- tokens in/out/reasoning: 257818/38405/17240

---

The report is complete and verified — all 8 sections are present in `/tmp/opencode/model-survey.md` (96 models, 45/45/6 split, 165 lines, ~13.5 KB). Note: the `goal_complete` call reported "no active goal" in this session context, so I can't formally mark it complete via the tool — but the work itself is done and the deliverable is on disk.

Here is the final summary:

# ✅ Eloquent Model Survey — `app/Models` (pubg-sell.ir)

**Read-only research complete.** Read all **96 model files** (every line), cross-referenced every model against controllers, services, jobs, middleware, routes and factories via grep for imports (`use App\Models\...`), instantiations, statics, factory bridges and table/connection declarations. **Nothing was modified.**

## The numbers
- **96 models**: 45 root (`App\Models\`) + 45 `App\Models\P3\` + 6 `App\Models\hamsterkey\`
- **Convention violations**: ~37 root models use lowercase class names (`buy`, `clash`, `moaref`, `robating`→typo `robating`, `pyerment`, `tornument2`, `tournomentinstagramis`) — the clean P3 namespace is the PascalCase template to follow
- **Duplicate tables across namespaces**: 7 confirmed collisions — the worst is **`users` mapped by 3 models** (root `User` on default connection, `P3\User` on clean connection, `hamsterkey\BotUser` with `$table='users'`); plus `gateway_transactions`, `gateway_transactions_log`, `receipts`, `information_settings`, `sbpayments`, and `receipt`/`payments` families duplicated root-vs-P3
- **Orphan/dead candidates** (never imported by any controller/service/job): `numbersmahds`, `tornument2`, `tourmanga`, `tournomentinstagramis`, `robating`(root), `ry_acc`, `pyerment`, `testi`, `sbpayment`(root), `maneg`, `moareflog`, plus root `information_setting`/`gateway_transactions_log` superseded by P3 twins
- **Relationship coverage**: root ~13/45 (29%), P3 ~42/45 (95%), overall ~62%
- **Fat models** flagged for logic extraction: root `clash` (scopes/static finders/Jalali), `WcMatch` (stage logic), `P3\Listing`/`P3\User` (many statics+scopes)

## Deliverable
Full structured report with per-model `$table`/`$connection`/`$fillable`/`$casts`/relationships, the convention-violation table, the 7 duplicate-table matrix with winners, and the orphan list — written to **`/tmp/opencode/model-survey.md`**.

**Flags marked `[verify DB]`** in the report where an explicit table name must be confirmed via `SHOW CREATE TABLE`/migrations before rename or delete (numbered table renames, exact `$connection` variants across P3 files, and the `clash` vs `P3\Listing` table relationship). Nothing else is blocking the refactor.

**Proposed next session** (not done, read-only mandate): ① rename root classes to PascalCase keeping the existing `newFactory()` bridges; ② consolidate the 7 table collisions on the P3/clean connection; ③ delete confirmed orphans after grepping `DB::table('…')` fallbacks; ④ extract business logic from `clash`, `WcMatch`, `Listing`/`User` into the existing service layer. Happy to start any of these as a separate, write-enabled task.
