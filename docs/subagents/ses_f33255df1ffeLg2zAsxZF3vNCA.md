# Subagent report `ses_f33255df1ffeLg2zAsxZF3vNCA`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal card R38 (@general subagent)
- started: 2026-09-23T06:01:15Z
- messages: 34
- tokens in/out/reasoning: 229306/22395/0

---

TITLE: GUARD the `/sub/{token}/{client_type}` path against the silent `sub_updated_at`/`sub_last_user_agent` tracking gap — make the explicit-client-type subscription fetch record the same subscription-tracking write as the UA-default path.

REALITY: `app/routers/subscription.py` ships two parallel subscription-delivery paths with divergent side effects. `user_subscription` (the `/sub/{token}` UA-dispatch endpoint) records every fetch through `crud.update_user_sub(db, dbuser, user_agent)` at subscription.py:103, writing `sub_updated_at` + `sub_last_user_agent` onto the user row (crud.py:701-702). `user_subscription_with_client_type` (the `/sub/{token}/{client_type}` endpoint, subscription.py:256-290) delivers the identical artifact — same `subscription-userinfo` headers, same content — but never calls `crud.update_user_sub`, even though it already receives the same `db` dependency (subscription.py:263) and `user_agent` header (subscription.py:264). Consequence: a client fetching its config via an explicit client-type URL (`.../{token}/v2ray`, `/clash-meta`, etc.) never bumps the row fields that downstream surfaces read — `app/telegram/utils/shared.py:59-75` renders "Subscription updated at / last agent" from exactly these two columns, and `SubscriptionUserResponse` (app/models/user.py:70-73) serves them at `/sub/{token}/info`. Because `sub_updated_at` is a plain naive-UTC column (app/db/models.py:93-94) written via `crud.update_user_sub` (crud.py:689-703), the only needed repair is making the client-type path perform the same single call — no schema, model, or other-code change. This is a genuine cross-path state-tracking asymmetry, observable through the real handlers behind the existing test seam (tests_subscription_router.py:31-33 drives real `update_user_sub` on a real SQLite `User` row; Group F at :245-278 already covers the client-type branch's output contract).

CRITERIA: 1 — Extend `tests_subscription_router.py` with a two-request contract test (minting a real token via pinned `create_subscription_token`): a first `GET /{XRAY_SUBSCRIPTION_PATH}/{token}/` (UA-style fetch) must write `sub_updated_at` and `sub_last_user_agent` = the request's UA header onto the seeded `User` row via the real `crud.update_user_sub`; then a `GET /{XRAY_SUBSCRIPTION_PATH}/{token}/v2ray` with a different UA must produce the identical write (same columns, updated values), leaving both columns non-None — i.e. both delivery paths must record the fetch. 2 — Make the single code change (mirror subscription.py:103 inside `user_subscription_with_client_type`), keeping all other branches untouched. Run: `pytest -q tests_*.py test_e2e_samples.py → (511) passed, 0 failed, 0 app-code warnings`.
