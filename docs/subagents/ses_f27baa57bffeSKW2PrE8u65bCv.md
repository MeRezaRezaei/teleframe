# Subagent report `ses_f27baa57bffeSKW2PrE8u65bCv`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27bdeaf8ffeLmmlMkfddsPuun`
- title: Audit Telegram utility seams (@explore subagent)
- started: 2026-09-25T11:13:38Z
- messages: 49
- tokens in/out/reasoning: 518251/18036/29822

---

## Objective
- Continue the read-only static audit of `/home/me/Documents/projects/Marzban` for at most 3 novel, reachable runtime/API/data-integrity defects in Telegram utilities, helper/response utilities, and their callers/tests.
- Report exact absolute `file:line`, entry path, reproduction, expected/actual behavior, and non-duplicate rationale; exclude G1–G72, report-pool exclusions, renderer issues, and Telegram display-timezone issues.
- The user’s latest instruction is to continue when next steps are clear; no clarification is currently needed.

## Important Details
- No file edits, tests, git, node, `mv`, or other state-changing commands; use read/search only.
- `.brain/` is private IP; do not expose or modify it.
- Two strong candidates remain:
  - On-hold data-limit editing drops `expire_on_hold_duration`/`expire_on_hold_timeout` and passes an integer to `.strftime()`.
  - Manual Telegram activation changes status to `active` without calling `start_user_expire()`.
- The `create_from_template` action-mismatch lead is rejected for normal UI reachability because `keyboard.py:337` suppresses protocol/inbound buttons for that action.
- Colon-containing inbound-tag parsing is technically broken, but G47/G72 report-pool rulings may exclude Telegram `split(":")` sites as coupled/server-generated; verify before reporting.
- `calculate_usage_percent()` zero division is guarded. `responses.py` is used for FastAPI/OpenAPI metadata; no concrete helper/response defect is confirmed.
- No new work was performed after the previous summary; the latest user message only requested continuation.

## Work State
### Completed
- Loaded `brain` and `explore`; read `.brain/ENTRYPOINT.md` and repository `AGENTS.md`.
- Read relevant Telegram keyboard, filters, shared helpers, admin/user/report handlers, `helpers.py`, `responses.py`, models, CRUD, jobs, xray configuration, subscription callers, and root-level `tests_*.py` files.
- Delegated Telegram and helper/subscription audits; helper leads (`use_sni_as_host` ordering and empty user-agent lists) remain out of primary scope/unscreened.
- Verified `/home/me/Documents/projects/Marzban/app/xray/config.py:134-138` rejects commas but permits colons in inbound tags.
- Confirmed the on-hold data-limit defect in:
  - `/home/me/Documents/projects/Marzban/app/telegram/handlers/admin.py:337`
  - `/home/me/Documents/projects/Marzban/app/telegram/handlers/admin.py:531`
  - `/home/me/Documents/projects/Marzban/app/telegram/utils/keyboard.py:285-363`
- Confirmed the manual-activation defect in:
  - `/home/me/Documents/projects/Marzban/app/telegram/utils/keyboard.py:93-100`
  - `/home/me/Documents/projects/Marzban/app/telegram/handlers/admin.py:1841-1846`
  - `/home/me/Documents/projects/Marzban/app/db/crud.py:520-528`
  - `/home/me/Documents/projects/Marzban/app/db/crud.py:936-953`
- Eliminated the ordinary-reachability claim for the template action mismatch.
- No files were modified and no tests were run.

### Active
- Resolve whether the colon-tag issue is excluded by the G47/G72 report-pool ruling.
- Reconfirm exact line-level evidence and duplicate coverage for the two strong candidates.
- Select at most 3 findings; if the colon issue is excluded, report the two strong findings only.
- No clarification is required from the user.

### Blocked
- No hard blocker.
- Unresolved: exact report-pool scope for the colon-tag issue and final line-level evidence.
- Verification remains static-only because test execution is outside the current constraints.

## Next Move
1. Read the exact G47/G72 report-pool passages and callback-producing code to decide the colon-tag eligibility.
2. Re-read the precise admin/keyboard/CRUD slices and check nearby tests for duplication.
3. Produce the final evidence-based report without changing files or running tests.

## Relevant Files
- `/home/me/Documents/projects/Marzban/app/telegram/handlers/admin.py`: callback state machine and primary candidates.
- `/home/me/Documents/projects/Marzban/app/telegram/utils/keyboard.py`: callback construction, `user_menu`, `inbounds_menu`, and `select_protocols`.
- `/home/me/Documents/projects/Marzban/app/telegram/utils/custom_filters.py`: `IsAdminFilter`.
- `/home/me/Documents/projects/Marzban/app/telegram/utils/shared.py`: Telegram status/display helpers.
- `/home/me/Documents/projects/Marzban/app/utils/helpers.py`: usage, expiration, and serialization helpers.
- `/home/me/Documents/projects/Marzban/app/utils/responses.py`: FastAPI response metadata.
- `/home/me/Documents/projects/Marzban/app/models/user.py`: username/status/on-hold validators.
- `/home/me/Documents/projects/Marzban/app/db/crud.py`: user updates and `start_user_expire()`.
- `/home/me/Documents/projects/Marzban/app/jobs/review_users.py`: helper callers and automatic activation context.
- `/home/me/Documents/projects/Marzban/app/xray/config.py:134-138`: inbound-tag validation.
- `/home/me/Documents/projects/Marzban/app/subscription/share.py`, `clash.py`, `singbox.py`, `v2ray.py`: unscreened helper leads.
- `/home/me/Documents/projects/Marzban/tests_user_crud.py`: on-hold CRUD/start-expiration coverage.
- `/home/me/Documents/projects/Marzban/tests_user_template_contract.py`: inbound-tag coverage.
- `/home/me/Documents/projects/Marzban/tests_telegram_edit_push.py`: edit-flow coverage.
- `/home/me/Documents/projects/Marzban/tests_telegram_revoke.py`: revoke-flow coverage.
- `/home/me/Documents/projects/Marzban/tests_expiration_days_tz.py`: expiration-day coverage.
- `/home/me/Documents/projects/Marzban/tests_review_users_tz.py`: automatic activation coverage.
- `/home/me/Documents/projects/Marzban/.brain/verbatim-report.md`: G1–G72 summary.
- `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md`: detailed cards/report-pool rulings.
- `/home/me/Documents/projects/Marzban/.brain/ENTRYPOINT.md`: private brain entrypoint.
