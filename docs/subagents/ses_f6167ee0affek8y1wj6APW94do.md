# Subagent report `ses_f6167ee0affek8y1wj6APW94do`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f64470526ffe6Uvs6egkdQtsPG`
- title: Review M5 WC2026 (@general subagent)
- started: 2026-09-14T06:26:01Z
- messages: 12
- tokens in/out/reasoning: 174476/17936/0

---

## Task M5 — World Cup 2026 module port (invariant #12) — Reviewer verdict

I verified the worktree `.worktrees/wave-m5-wc2026` against the legacy ground truth. All checks below were static (diff/read/grep/php -l) — I did not run the suite (READ-ONLY), so execution claims are reported-not-re-executed.

### 1. Migration faithfulness — PASS
`2026_09_14_000086` creates `wc_team`, `wc_match`, `wc_user_profile`, `wc_prediction`. No repo-side legacy DDL exists (grep of `docs/p3-schema-as-used.md` has no wc tables; consistent with the NO-DDL / gap-inventory claim), so I reconstructed the shape from model fillables + controller queries + validation strings:

- `wc_team`: `name/name_en/flag/group_name` + id/timestamps — all present (varchar 255/100 supersede the admin max:60/30 rules) ✓
- `wc_match`: `home_team_id/away_team_id/match_datetime/venue/stage/home_score/away_score/result_set` — all present, FK→wc_team ×2, `stage`/`match_datetime` index ✓
- `wc_user_profile`: `user_id/nickname/champion_team_id/total_points/champion_points_awarded/is_bot` — all present, unique nickname, FK→users + wc_team, `is_bot` index ✓
- `wc_prediction`: `user_id/match_id/home_score_prediction/away_score_prediction/points_awarded` — all present, unique(user_id,match_id), FKs ✓

Every column the ported code reads exists; no migration column is unread by the ported surface. `down()` drops in FK order.

### 2. CleanSchemaNamingTest — PASS
4 wc tables added to `legacyTables()` (correctly exempting singular legacy names from plural/forbidden checks), count assertion 85→89. Coherent; no wc column collides with the forbidden list.

### 3. Controllers — PASS (verbatim)
`diff` against legacy: public controller = **only trailing-EOL difference**; admin controller = **only trailing-EOL difference**. `WcMatch` differs only in the `App\jdf` → `app(JalaliService::class)` seam (2 call sites + import); `JalaliService::jdate()` has the identical 5-arg signature. Seeder differs only in the MySQL-guarded `SET FOREIGN_KEY_CHECKS` (sqlite-safe child-first truncate). None behavior-changing.

### 4. Routes — PASS
35 routes (13 public `wc2026.*` + 22 admin `wc2026.admin.*`). Compared one-for-one against the legacy block: URIs, methods, controller classes, names all identical, including the `auth` middleware group.

### 5. Seeder — PASS
48 teams / 72 matches; content diff-identical to legacy aside from the FK guard. Test asserts 48/72 counts, name_en uniqueness, 12 groups × 4, and spot-field checks (Iran/Mexico/England/Portugal/Argentina).

### 6. Parity test — PASS
5 tests; `scorePoints` matrix (10/7/5/2) matches the ported controller logic exactly; setup→predict→result→leaderboard E2E, admin 403 gate, and locked-match 422 all align with the real controller branches. 578 assertions is high but plausible: the 72-match loop alone fires 288 (4 asserts/match) and the 48-team loop ~212.

### 7. php -l — all 11 files clean. No credentials reviewed.

### Judgment call — deferred blades
**Acceptable** for the test-level parity proof. Plan Task 5 scoped models/controllers/seeder/routes/test only; views were never in the port contract. Controller logic is fully exercised through the 17 stub fixtures (all 16 view names resolved by `addLocation`). Caveat: a live GET `/world_cup_2026` on a clean deploy **would 500** on missing blades — this is a real production-deploy blocker, correctly recorded as Deferred #1. Not an invariant #12 failure.

### Deviations / recorded limits (none behavior-changing in the test surface)
- **MySQL-only paths** `backfillBots()` (`REGEXP`) and `deleteSuspicious()` (DELETE…JOIN) would misbehave on sqlite if invoked — untested here, verbatim, production is MySQL. Flagged in report Deferred #2 ✓.
- **Observation (not a port defect):** clean app timezone is **UTC** vs legacy **Asia/Tehran**. Seeded `match_datetime` strings parse 3.5 h later as instants, so `isLocked()` thresholds and `matchDayJalali()` grouping drift vs legacy. Pre-existing clean baseline (affects all modules), not introduced here, and none of the tested invariants depends on it — recommend a follow-up ruling, not a fix in this task.

### Verdict
**SPEC PASS — Approved.** Every ported file is byte-faithful to legacy (modulo the three documented seams), the migration reproduces the reconstructed live shape, routes register 35/35 with legacy names, and the parity test exercises the invariant #12 prediction flow on a clean DB. Execution-gate numbers (574/3634, 578 assertions, 89 tables) are **⚠️ cannot-verify** (not re-executed per READ-ONLY), but are consistent with the static evidence. Two production follow-ups must ship with the merge note: restore real blades on live, and guard/timezone rule for `match_datetime`.
