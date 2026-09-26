# Subagent report `ses_f389d000cffeeeH82WRFz41i9i`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Write legacy→clean port guide (@general subagent)
- started: 2026-09-22T04:32:29Z
- messages: 14
- tokens in/out/reasoning: 146555/22039/0

---

Done. Guide written to `/home/me/Documents/projects/pubg-sell.ir/docs/project_brain/LEGACY_TO_CLEAN_PORT_GUIDE.md` — **248 lines, untracked, nothing else touched; no commit/push, no tests run.**

Section headings (11):
1. Purpose · 2. Gap inventory (colleague review) · 3. Port status by lane · 4. Name map · 5. Porting recipe (step-by-step) · 6. Parity-test recipe · 7. Gates and commands · 8. Rules digest · 9. Remaining queue · 10. Worked example · 11. How a fresh agent starts

Source items I had to rule on (no guessing — verified from repo):
- **`regprices`→`(none)` in the brief was wrong**: canonical table `listing_prices` EXISTS (migration `000011`). The "no canonical table" note applies only to the AI-lane free-form `expertAnswers[]` data; recorded as a nuance in the name map.
- **CONTROLLER_SEPARATION_INVENTORY.md lives at `docs/clean-data-layer/`**, not `docs/project_brain/` — used that path.
- **HEAD is actually `59b3cb3c`** (brief said `d364bcda`); `d364bcda` is the G6 security-cluster commit — encoded both, and used the live HEAD.
- Verified live before writing: 60 canonical tables via `Schema::create` scan (matches 60 `Clean\*` models), 17 `wc2026_views` fixtures, `tests/Feature/fixtures/madeline_before_deal_*.txt`, both handoff specs (`/tmp/pubg-wave5`, `/tmp/pubg-wave6`) exist.
- Added 2 supplementary gap rows (CI = FIXED via `1adbeb53`; 23-secrets = DEFERRED) drawn from the colleague verbatim demand #2 enumeration — G4 itself didn't list them, but demand #2 did.
