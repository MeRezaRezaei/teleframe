# Subagent report `ses_f27af436fffeFI12Nbr19tYFo3`

- agent: `Code Reviewer`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27b82456ffedx5Us6I7eiyX2y`
- title: Verify Telegram audit findings (@Code Reviewer subagent)
- started: 2026-09-25T11:26:04Z
- messages: 47
- tokens in/out/reasoning: 125722/7106/9526

---

## Candidate B — colon in inbound tag vs. colon-delimited callback payloads

### ⚠️ PARTIALLY CONFIRMED (1 of 3 claimed handler sites refuted)

**Premise holds.** `XRayConfig._validate` is the *only* tag gate and rejects `,` alone — `app/xray/config.py:134-138`:
```python
for inbound in self['inbounds']:
    if not inbound.get("tag"): raise ValueError("all inbounds must have a unique tag")
    if ',' in inbound.get("tag"): raise ValueError("character «,» is not allowed in inbound tag")
```
Reachable from `PUT /api/core/config` (`app/routers/core.py:111-121`) and boot (`app/xray/__init__.py:24`). `':'` is accepted end-to-end. `app/models/user.py:201-202` only checks tag *existence*, not charset.

**Site 1 — `admin.py:1700` ✅ CONFIRMED (crash).** `keyboard.py:350` emits `select_inbound:{inbound["tag"]}:{action}`. Handler does `_, inbound, action = call.data.split(":")` (`admin.py:1700`). For tag `VLESS-TCP:extra` the payload is `select_inbound:VLESS-TCP:extra:edit` → 4 elements → **`ValueError: too many values to unpack (expected 3)`**. Always 4, so deterministic. Reachable: click the protocol, then the inbound row (`keyboard.py:345-352`).

**Site 2 — `admin.py:1744` ❌ REFUTED.** This handler serves `select_protocol:{protocol}:{action}` (`keyboard.py:342`), where the middle field is a **protocol**, never a tag. `inbounds_by_protocol` keys are only ever valid `ProxyTypes` values: `config.py:145-146` skips any inbound whose protocol is not in the enum, and `:369/:371` add keys only inside that loop. `"vless:extra"` can therefore never become a key. The candidate's inclusion of `:1744` is wrong.

**Site 3 — `admin.py:2453` ✅ CONFIRMED (wrong target / KeyError).** `keyboard.py:57` emits `confirm_{action}:{inbound}`; `inbound_command` (`admin.py:315-323`) passes `call.data` through verbatim, so payload is `confirm_inbound_add:VLESS-TCP:extra`. `admin.py:2453` `call.data.split(":")[2]` → `"VLESS-TCP"` (truncated, no crash there). Then `admin.py:2459`:
```python
protocol = xray.config.inbounds_by_tag[inbound]["protocol"]
```
- If no inbound is literally named `VLESS-TCP` → **`KeyError`**, aborting the whole bulk operation (line 2459 is the first statement of the per-user loop, so zero writes commit).
- If an operator named inbounds `VLESS-TCP` **and** `VLESS-TCP:extra` → **silent wrong-inbound mutation across every user**: the admin clicked "extra" and the bot added/removed the base tag (`admin.py:2461-2472`).

**Reproduction:** admin sets an inbound tag containing `:` via `PUT /api/core/config` (or the on-disk `XRAY_JSON`), then in Telegram either (a) edits a user's inbounds and taps the tag row, or (b) uses *Edit All Users → Add/Remove Inbound* and taps the tag.

**Actual impact** — operator-triggered, not user-triggered. Per-call blast radius: the offending update is dropped and a 3 s poll stall logged (telebot `:958-964`); no data loss in the KeyError case; the wrong-inbound case does write incorrect inbound grants/removals for all users.

**Caveats.** (1) Requires an unusual — though permitted — operator-authored tag; default Marzban configs never trigger it. (2) I could not verify from this repo whether xray-core itself accepts `:` in a tag; the claim is scoped to Marzban's own handling. (3) Long tags independently break the 64-byte `callback_data` limit — pre-existing, out of scope.

---

## Candidate C — manual activation of an on_hold user never starts the expiry timer

### ✅ CONFIRMED — highest severity

**Evidence**

| Fact | Evidence |
|---|---|
| Label treats every non-active status as "Activate" | `keyboard.py:93-104` — `text='❌ Disable' if user_info['status'] == 'active' else '✅ Activate'`, `callback_data=f"{'suspend' if ... else 'activate'}:{username}"` |
| Reached for real on_hold users | `user_command` (`admin.py:727-747`) renders `user_menu({"username":…, "status": user.status})` with the live status; `user_list` explicitly lists `on_hold` (`keyboard.py:253`) |
| Handler sets status + pushes xray, nothing else | `admin.py:1841-1846` — `crud.update_user(db, db_user, UserModify(status=UserStatusModify.active))`; `xray.operations.add_user(db_user)` |
| `crud.update_user` never touches `expire` or the on_hold columns here | `app/db/crud.py:520-521` sets only `dbuser.status`; `:544` (`if modify.expire is not None`) and `:570/:573` are skipped because those `UserModify` fields are `None` |
| The correct sibling path does set it | `app/jobs/review_users.py:151-152` — `update_user_status(...)` **then `start_user_expire(db, user)`** |
| What is skipped | `app/db/crud.py:936-953` — `expire = int(utcnow().timestamp()) + dbuser.on_hold_expire_duration`; then clears `on_hold_expire_duration = None` (:949) and `on_hold_timeout = None` (:950) |
| on_hold users have no `expire` at all | `UserCreate.validate_status` forbids `expire` with `on_hold` (`app/models/user.py:224-225`); `crud.create_user` stores `expire=(user.expire or None)` (`crud.py:429`); the bot's on_hold path omits `expire` (`admin.py:2169-2179`) |
| Active users with `expire=None` are never expired | `review_users.py:85` — `expired = user.expire and user.expire <= now_ts` → `None` is falsy, so the cascade at `:104-114` never fires |

**Reproduction:** create an on_hold user with `on_hold_expire_duration = 30 days`; admin opens the user card and taps **✅ Activate** (`activate:{username}`). Result: `status=active`, `expire=NULL` (unchanged), `on_hold_expire_duration=2592000` (stale), `on_hold_timeout` (stale). The card now reads "Expiry Date: Never" (`telegram/utils/shared.py:62-69`, status no longer `on_hold`).

**Actual impact** — two distinct silent failures, both billing/entitlement class, **no error surfaces**:
1. **Over-entitlement (primary):** the user is active forever. The 30-day window the operator configured never begins; no `review()` pass will ever expire them. Permanent free service.
2. **Instant-revert service denial (secondary):** if the on_hold state was reached by *editing* an existing user (the `confirm:edit_user` on_hold branch at `admin.py:2046-2054` leaves `expire` untouched), `expire` retains its pre-on_hold value. If that is already past, the very next `review()` pass flips them to `expired` and calls `remove_user` (`review_users.py:106-114`) — the activation silently undoes itself. If it is in the future, they get the *old* expiry instead of `now + duration`.
3. Stale `on_hold_expire_duration` also re-arms the `activate_all_disabled_users` on_hold query (`crud.py:781-788`) if the user is ever disabled again.

**Caveat.** The failure needs a *human* to press Activate on an on_hold user, so blast radius is one user per press — but it is deterministic, silent, and the resulting wrong state persists in the DB with no self-healing job. Not a crash, not a 500; it is a data-integrity defect.

---

## Non-overlap with G1–G72

I read all 72 lines of `.brain/verbatim-report.md` and swept `.brain/verbatim-goals.md` (1666 lines) for each site.

- **Candidate A — no overlap.** The report-pool item *"renderer-only strftime"* (report line 84; Round 86, `verbatim-goals.md:1651`) refers to `templates/filters.py:26-27` and `discord/handlers/report.py` — display/TZ renderers, not `keyboard.py:332`, and not a type error. Closest goal is **G55** (`admin.py:2067-2070`), which fixed the *xray push gate* on the on_hold **edit-confirm** path — a different function, different line, different defect (push parity, not keyboard rendering).
- **Candidate B — no overlap in goals, but it contradicts a prior ruling.** Round 85 (`verbatim-goals.md:1650`) swept `split()[N]` and classified telegram sites as *"server-generated keyboard payloads, coupled"*. That ruling's premise is exactly what fails: the payload is server-generated from **admin-controlled inbound tags**. **G72** itself is `get_grpc_multi` IndexError in the v2ray subscription renderer — a different subsystem entirely. So B is a defect in the *justification* of a non-extraction, not a re-run of a closed goal.
- **Candidate C — no overlap.** **G55** and **G53** audited the *same* `confirm_user_command` branches — G53 even enumerated them (`:863`: "delete, suspend, activate, reset_usage, charge, inbound") — but scoped strictly to `xray.operations` push parity. Neither touched the expire-timer. Rounds 82–83 (`:1625-1626`) marked telegram handlers *"not house-testable"*, yet G41/G43/G53/G55 all shipped with the FakeBot seam. Nothing in the report-pool list covers on_hold activation.
- **Test coverage:** `rg` across all 44 `tests_*.py` returns hits for `start_user_expire` only in `tests_review_users.py`, `tests_review_users_tz.py`, `tests_review_fire_on_either_sequential.py`, `tests_user_crud.py` — all exercising the *correct* `review_users`/`crud` path. **No test touches `edit_user_data_limit_step`, `select_inbound`, `confirm_inbound_*`, or `user_menu`.** All three defects are uncovered by the 633-test suite.

---

## Final ranking

| # | Candidate | Confidence | Severity | Class |
|---|---|---|---|---|
| **1** | **C** — manual on_hold→active skips `start_user_expire` | **Very high** — full chain verified, `expire=None` proven from the model validator down | **High** — silent, permanent, unbilled access; plus a self-reverting variant | Data integrity / revenue |
| **2** | **A** — `int.strftime` on on_hold data-limit edit | **Very high** — deterministic, model validation guarantees the non-zero int | **Medium** — hard crash, admin-session wedge, **zero** persistence or data loss | Availability (narrow) |
| **3** | **B** — colon-in-tag vs. `split(':')` | **High for `:1700`/`:2453`; refuted for `:1744`** | **Medium-low** — needs an operator-authored colon tag; wrong-inbound writes or `KeyError` | Robustness / config validation |

**Rationale for the order.** C outranks A because it is silent, self-perpetuating, and writes wrong business state to the database with no recovery job — A merely breaks a UI and loses nothing. Both are guaranteed-reachable under default configuration, which B is not; B is real and worth fixing (the `xray/config.py:137` charset check is the natural single-point guard for all three of its sites), but it should not displace C or A.

**Suggested single-point fix for B** (not applied — research only): extend the check at `app/xray/config.py:137` to reject `':'` alongside `','`, since the same delimiter is trusted by `keyboard.py:57`, `keyboard.py:350`, `admin.py:1700`, and `admin.py:2453`. Note this would need a matching change in the already-emitted `inbound_command`/keyboard layer, and a tag-length check for the 64-byte `callback_data` limit.

**Verification honesty note:** all three verdicts rest on static source reading plus the vendored telebot runtime source. I did not execute anything, so the crash sites are reasoned from control flow, not observed. The highest-value confirmation would be a single `tests_telegram_*`-style FakeBot test per candidate — G53/G55 already prove that seam works in this repo.
