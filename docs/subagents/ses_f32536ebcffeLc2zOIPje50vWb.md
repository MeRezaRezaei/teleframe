# Subagent report `ses_f32536ebcffeLc2zOIPje50vWb`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3253ae34ffeiLczwZmktJ6n4y`
- title: Sweep for behavioral gaps (@explore subagent)
- started: 2026-09-23T09:50:33Z
- messages: 24
- tokens in/out/reasoning: 433351/20926/12381

---

I have a fully verified, concrete candidate. Here is the deliverable.

## The gap: a partial user update silently deletes the user's queued `next_plan`

### Exact location
- `app/db/crud.py:575-583` — inside `crud.update_user`:
  ```python
  if modify.next_plan is not None:
      dbuser.next_plan = NextPlan(...)
  elif dbuser.next_plan is not None:
      db.delete(dbuser.next_plan)      # <-- runs when next_plan is omitted OR null
  ```

`UserModify.next_plan` defaults to `None` (`app/models/user.py:88-90`, `UserModify(User)` inherits it; the example at `user.py:237` only shows a value, there is no default). Since `update_user` never checks `model_fields_set`, the `elif` fires for **both** an omitted field and an explicit `null`.

### Concrete behavior / user-visible effect
1. Admin creates a user with a next plan (auto-upgrade on renew) — supported via `POST /api/user` and the Telegram add-user flow.
2. Admin then does any routine partial edit that omits `next_plan`:
   - HTTP `PUT /api/user/{username}` with a partial body such as `{"note": "VIP"}` (`app/routers/user.py:147`), or
   - the Telegram bot edit-note flow — `app/telegram/handlers/admin.py:621-622` literally does `modify = UserModify(note=note)` then `crud.update_user(db, db_user, modify)`; same for edit data/duration/charge flows at `admin.py:817, 1520, 1544, 1645, 1733, 1966, 2011`.
3. Result: the `next_plans` row is deleted, committed. `GET /api/user/{u}` returns `next_plan: null`. The scheduled upgrade never fires from `review_users`.

This is a silent **data-loss** on a valid, extremely common path.

### Why it is a defect, not a reshape of anything resolved
- **Contract violation**: the PUT route's own docstring (`app/routers/user.py:136`) states: *"Note: Fields set to `null` or omitted will not be modified."* The delete branch contradicts it.
- **Asymmetry vs sibling fields**: in the same function, every other field guards with a pure `is not None` no-op — `expire` (:543), `note` (:563), `data_limit_reset_strategy` (:566), `on_hold_timeout` (:569), `on_hold_expire_duration` (:572). `next_plan` is the **only** field whose "omitted" case destroys data, and the only one with no way to leave it untouched.
- **Not locked-in/resolved**: the reset paths that do drop `next_plan` (`POST /user/{u}/reset` at `crud.py:614-616`, `active-next`) are deliberate endpoints with explicit semantics and are already asserted by tests (`tests_user_crud.py:299,331`, `tests_admin_api_contract.py:39,694,699`). Grep shows **zero** existing tests combining `update_user` (or PUT) with an existing `next_plan`. Not in the G29-43 resolved list, not report-only, not doc-shape.

### Clean test angle (passes today → fails on the bug)
Following the existing seams (`tests_user_crud.py` crud-level, or `tests_admin_api_contract.py` router-level — `seed_user` already accepts a `next_plan` kwarg at `tests_admin_api_contract.py:172-174`), the router-level version:

```python
def test_partial_put_preserves_next_plan(db_session):
    seed_admin(db_session, "root1", sudo=True)
    root = db_session.query(AdminRow).first()
    seed_user(
        db_session, "ion", admin=root,
        next_plan={"data_limit": 500, "expire": 998, "add_remaining_traffic": False},
    )
    client = _make_client(db_session)
    resp = client.put("/api/user/ion", json={"note": "VIP"}, headers=admin_auth("root1"))
    assert resp.status_code == 200
    assert resp.json()["next_plan"] is not None        # FAILS today: next_plan is null
    assert db_session.query(User).filter(User.username == "ion").one().next_plan is not None  # FAILS today
```

The crud-level equivalent (`tests_user_crud.py` style) is even tighter: `crud.update_user(db, dbu, UserModify(note="tweak"))` after creating a user with a `NextPlanModel` → assert `dbu.next_plan is not None` (fails today).

### Runner-up (noted for completeness)
`PUT /api/user/{username}` with `status: "on_hold"` triggers `report.status_change` (`user.py:159-167`), but the real Telegram and Discord builders key a `_status` dict that has no `'on_hold'` entry (`app/telegram/handlers/report.py:129-144`, `app/discord/handlers/report.py:31-36`), so the channels raise `KeyError`, silently swallowed by the `try/except` in `app/utils/report.py:48-51` — contradicting `tests_report_dispatch.py:249-255` (which asserts channels *do* send for `on_hold`). Weaker impact (notification drop, no data loss) and adjacent to the already-flagged telegram `on_hold` KeyError family, so I did not pick it as the primary.
