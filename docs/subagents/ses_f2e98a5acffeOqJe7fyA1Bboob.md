# Subagent report `ses_f2e98a5acffeOqJe7fyA1Bboob`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Extract next goal (pass 16) (@explore subagent)
- started: 2026-09-24T03:13:26Z
- messages: 13
- tokens in/out/reasoning: 122925/6829/0

---

**NEXT GOAL: G58 — Restore legacy duplicate-leader guard in free tournament team registration**

**Verbatim (mission, 2026-09-23 final-round):** "Tournament surface (G52 touched only the assets)... FULL diff: instagram/postInstagram/verifyInstagramCode + tournament listing + the DOUBAN/PUBG tournament registration flows... Any removed branch (validation/duplicate-entry guard/prize math) = goal. G52 was assets-only — this is behavior."

**Why uncovered:** Pass 6-15 swept routes/views/lanes/session keys/DB columns, and G53-G57 mined the money lanes. The tournament *team-registration* flow (not Instagram) was never byte-compared. Legacy `adminController::regtourback` (free path, `0 == $or->price`) runs a duplicate-entry guard before creating the team:
```
$tornumentuser = tornument::where(['leader_phone' => $leader_phone, 'ss' => 'no'])->first();
if ($tornumentuser != []) {
    return view('auth.msg', ['msg' => 'لیدر تیم قبلا ثبت نام کرده!'], ['noe' => 'e']);
}
```
Main `TournamentController::register()` (routes:343, `post/tour`) → price==0 → session `pgsl_dgt` → redirect `post/tour/baack` → `callback()` → `TournamentService::registerStandard()` (verified: throws only when no active tournament, then blindly `$media[] = $data; update(['media'=>$media])`). **No leader_phone duplicate check exists anywhere on main** — grep `leader_phone` across `app/` shows only session/sig writes (TournamentController:139,146,169,178 + RegisterTournamentRequest:26 max:30). The only "already registered" string on main (`tournament.already_registered_sms`) guards the *Instagram* phone path (status=Success), not team registration. Net effect: same leader phones the team into the prize pool N times, `incrementSettingCounter('rowscoad')` inflates each time — duplicate lottery/team entries, exactly the removed-branch money/prize-integrity class the mission targets. `tornument` legacy store (ss='no' pending semantics) has no main equivalent (teams live in `Tournament.media` JSON with no status), so the parity check must run against existing media entries for the same `leader_phone`.

**Concrete success criteria (hermetic, push OK):**
1. RED-first `tests/Feature/TournamentDuplicateLeaderParityTest.php` (pattern: G55's `CleanDataLayerTestCase`/`RefreshDatabase`): seed active tournament (rowscoad<endscoad, price=0), POST `post/tour` + follow-through to `post/tour/baack` with leader_phone `09121111111` → success (`registration_success`, rowscoad 0→1, 1 media entry); repeat identical request → NOT a second entry, NOT a counter increment, returns legacy message «لیدر تیم قبلا ثبت نام کرده!» (new `tournament.leader_already_registered` lang key fa/en).
2. Guard semantics = legacy: reject only when a prior non-finalized team (legacy `ss='no'`) carries the same `leader_phone`; active-tournament scoped; placed in `callback()`/`registerStandard()` before the media append (same position as legacy — before insert, after session resolution).
3. Gate stays upward-only (current 963 passed/4 skipped), `php -l` clean, commit + push main, BACKLOG/SESSION_STATE/CHANGELOG_AI updated.

**Sweep evidence (planes 2-5):** codetabdil — zero matches in legacy `app/Http/**` (no such handler on legacy either; the code surface reduces to `codetakhfifbuyemal` buy-discount, already covered by G56/G57 money lanes). Gift/هدیه — legacy gift surfaces are `giftauthonce` (KYC 10k, G50-owned) and `cpuadmin($gifttoall=true)` (admin-only executor, G53's signature); no user-facing transfer page/route dropped (main `walletController.php:29` still reads the `gifttoall='no'` eligible-user batch). AI-chat (Ai/BotKyc/BotPay/AdminActionExecutor) — ported pieces with G50/G53 already covering their reachable branches; no new reachable drop found in spot-check. wallet_balance — all main writers (`WalletService.php:18,55,97`, `SettlementService.php:75`, `ListingController.php:374`) target Clean\User; all readers (OrderController:75-76, ListingService:63-64, leaderboard:100-108, FinanceReport:577-591, BotKyc/BotCardChange:122/168) read Clean\User.wallet_balance — no legacy-`cache` column drift.
