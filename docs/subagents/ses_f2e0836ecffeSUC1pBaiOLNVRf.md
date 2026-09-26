# Subagent report `ses_f2e0836ecffeSUC1pBaiOLNVRf`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36c6a963ffeP9VpZtEY8QmcT3`
- title: Analyze live capture: services+models (@general subagent)
- started: 2026-09-24T05:51:12Z
- messages: 11
- tokens in/out/reasoning: 27627/15917/0

---

Report written. Summary:

**G62 Analysis — Services/Models/Console/Bnpl/MadeLine parity**

**Numbers:** legacy services 74 → main 129; models 53 → main 70 (60 Clean); commands 20 → main 19; SendSmsJob byte-SAME both, dormant (0 prod dispatches). Byte-compare of 207 non-controller files: 72 SAME, 78 DIFF, 57 MISSING. **~26 functional gaps** (9 high/medium, rest dead-table drops).

**Top 5 highest-impact gaps:**
1. `app/Services/Ai/TgAlbum.php:28,113` — TG album posts (`sendMediaGroup`) → **no counterpart** (grep=0 in main).
2. `app/Services/BillMessenger.php:89` — seller bill/فیش DM + `settleWallet` → **no counterpart** (consumed by adminController:2121,2224).
3. `app/Services/WalletGuard.php:41` — rule folded into `WalletService.php:44` (`$allowNegative`), class/message gone.
4. `app/Console/Commands/PgwCreateViewer.php:21` (`pgw:create-viewer`) — panel-admin provisioning → **dropped** (grep=0).
5. Dropped methods: `AdApply.php:37,122,151,200` (restore/undo/deleteTelegram), `AdReviewStore.php:151-277` (6 query methods), `ZaiClient.php:293,314` (maskKey/verifyKey).

**Model tables with no Clean model:** acc_send_tg, admin_logs, amars, cms, groups, mahdis, moarefs, numbersmahds, payeerpays, payers, pyerments, regprices, robatings, telgroups, ucs (22 total; amars/admin_logs/ry_accs confirmed deliberate).

**Notes:** legacy cron was dead code (misspelled `schedule_esegregrs`, Kernel.php:23); TranscodeVideo only help-text change; Bnpl/MadeLine/providers faithful.

Report: `/tmp/codeg-acp/1585-6ba8c4f0/g62-analysis/services-models.md`
