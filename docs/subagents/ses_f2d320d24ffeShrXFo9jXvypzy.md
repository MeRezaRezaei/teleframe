# Subagent report `ses_f2d320d24ffeShrXFo9jXvypzy`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2d34ca39ffeuUXhsivElsrTXs`
- title: Diff legacy tests dirs vs main (@general subagent)
- started: 2026-09-24T09:45:07Z
- messages: 9
- tokens in/out/reasoning: 14127/2441/54

---

| Dir | legacy | main | status | note |
|---|---|---|---|---|
| Unit/Ai | 30 | 30 (Unit root) | covered-by-G72 | distinct filenames; migrated/reworded |
| Unit root (4+T) | 5 | – | gap | UcStale, WalletGuard, UserNotify, VerifyAutoApprove, GroupInviteFallback |
| Unit/Finance | 1 | 1 | rename-found | → FinanceReportParityTest.php |
| Unit/Support | 2 | 0 | gap | AdPayment, JalaliRange |
| tests/ root | 17 | 0 | gap | 17 domain tests (Bot* , ControlRoom, OrderFacts, Playbook…), all absent except FinanceReport |
| Feature/ | 0 | 110 | empty-both | legacy had no Feature dir |

Verdict: **y** — 24 non-Unit/Ai test files exist in legacy with zero main equivalent (samples 0 hits: PlaybookAssemblerTest, BotIngestTest, WalletGuardTest, VerifyAutoApproveTest, AdPaymentTest, JalaliRangeTest, etc.). Only FinanceReport survived as a rename. `git grep origin/main` confirms true absence, not rename. Dir: legacy `tests/` root (17) + `Unit/` root (5) + `Unit/Support` (2).
