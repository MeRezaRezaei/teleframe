# Subagent report `ses_f268756d2ffe696EnjkeiI0P5j`

- agent: `general`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_f26f49914ffeAb4jjeu4mNcmCb`
- title: Extract goal: subscription path (@general subagent)
- started: 2026-09-25T16:49:18Z
- messages: 40
- tokens in/out/reasoning: 31434/6589/4211

---

STATUS: goal
TITLE: Make `host_format_vars` tolerate unknown `{KEY}` placeholders so one `PUT /api/hosts` no longer 500s every subscriber's subscription

FILES: `app/subscription/share.py:422-427` (the defect), `app/subscription/share.py:430`, `app/subscription/share.py:432`, `app/subscription/share.py:490-491`, `app/subscription/share.py:358`, `app/subscription/share.py:485` (the unguarded sinks), `app/models/proxy.py:137-139` + `app/models/proxy.py:242-258` (the validator that blesses them), `app/models/proxy.py:199` (`path` has no validator at all), `app/routers/system.py:84-106` (`PUT /api/hosts` persists + republishes `xray.hosts` immediately), `app/routers/subscription.py:119-230`/`288-293` (no `try/except` → 500)

DEFECT: `setup_format_variables` returns a `defaultdict(lambda: "<missing>", …)` (share.py:279) so a missing key is *supplied*, not raised. But the per-host overlay at share.py:422-427 builds `host_format_vars = {**format_variables, "HOST": …}` — dict-unpacking a `defaultdict` produces a plain `dict`, so the `__missing__` tolerance is silently discarded for every downstream `format_map`. `ProxyHost.validate_remark`/`validate_address` (proxy.py:242-258) explicitly *bless* unknown placeholders — they format against `FormatVariables` whose `__missing__` returns `key.join("{}")`, i.e. `"{FOO}"` — and `path` has no validator whatsoever. So an operator who saves `remark: "TG-{FOO}"` or `path: "/p/{BAR}"` through `PUT /api/hosts` is told it stored fine, and then `process_inbounds_and_tags` raises `KeyError` out of the renderer, which has no handler in the subscription route, so **every** subscriber of **every** user bound to that inbound gets a 500 subscription — one bad host row bricks the whole panel's sub output.

PROOF: Read the sources above. Ran, unmodified, `.venv/bin/python` against the real `process_inbounds_and_tags` with a stubbed `xray.hosts` snapshot shaped exactly as `app/xray/__init__.py:53-84` publishes it (real key names `fingerprint`/list-valued `address`/`sni`/`host`) and a real `ProxySettings.from_dict(...)`:
- `ProxyHost(remark='Node {FOO}', address='a.com', path='/p/{BAR}')` → **accepted**, all three values preserved.
- `process_inbounds_and_tags(...)` → `KeyError: 'FOO'` (via share.py:490, the remark), `KeyError: 'BAR'` (via share.py:430, the path), `KeyError: 'UNKNOWN_VAR'` (via share.py:485, `format_structure(extra, host_format_vars)`).
- Mechanism isolated: `setup_format_variables -> defaultdict`, `host_format_vars -> dict`; `'{USERNAME}-{FOO}-{HOST}'.format_map(host_format_vars)` → `KeyError: 'FOO'`, while the same string against the `defaultdict` → `u1 <missing> <missing>`. No `try/except` exists anywhere between `app/routers/subscription.py:119` and the renderer.
- Overlap check: grepped the whole 85-goal ledger for `format_map`/`host_format_vars`/`FormatVariables`/`<missing>`/unknown-variable. The only hits are Goal 78's *evidence* (which noticed the defaultdict-vs-plain-dict asymmetry but fixed it at the source by making `SERVER_IP` non-`None`, and which is explicitly a different defect), plus a Goal 62 ledger correction about a test typo. Goals 72/73/75/78/79/80/81 are all different lines and different mechanisms. Zero existing test file references `host_format_vars` or asserts missing-key tolerance.

FIX-SHAPE: 1 source file. At `app/subscription/share.py:422-427`, build `host_format_vars` as a `defaultdict(lambda: "<missing>", {**format_variables, "HOST": …, "SNI": …, "ADDRESS": …})` (or a `FormatVariables`-style `__missing__`) instead of a plain dict, so all six sinks (430, 432, 358, 485, 490, 491) inherit the tolerance the author already intended. Optionally give `ProxyHost.path` the same `format_map` validator as `remark`/`address` (proxy.py:199) for defence in depth — not required for the fix to hold. Do **not** change what a *known* key renders as, do not touch `xray.hosts` publication, and do not alter the `defaultdict` in `setup_format_variables`.

TEST: new `tests_host_format_vars_missing_key.py`. RED (pre-fix): three sub-cases driving the real `process_inbounds_and_tags` — (a) host `remark="TG-{FOO}"` → `assert "KeyError" not raised` / render returns a string containing `TG-` and the literal `{FOO}` preserved-or-substituted rather than raising; (b) host `path="/p/{BAR}"` with `remark` clean; (c) ws inbound with `extra={"headers": {"X-A": "{UNKNOWN_VAR}"}}`. Plus an anchor case asserting a *known* variable still substitutes (`remark="TG-{USERNAME}"` → `TG-u1`) so the fix cannot pass by blanking the placeholder. RED fails today with `KeyError: 'FOO'` / `'BAR'` / `'UNKNOWN_VAR'`; GREEN passes with the `defaultdict` overlay and the known-key anchor still green.

NON-GOALS: `app/subscription/funcs.py` (`split_max_early_data` / `get_grpc_multi` — G72/G79, closed); `share.py:43-63` public-IP lazy resolution (G78, closed); `xray.py:50` deep-copy / `compose_xhttp_host` mutation (G75, closed); the atomic `xray.hosts` publish in `app/xray/__init__.py:53-98` (G73, closed); `tlsSettings`/`realitySettings` 400-vs-500 (G81, closed); `app/models/proxy.py` `XHTTPHostSettings` range/alpn validators; the `inbound.get("path", "")` explicit-`null` AttributeError variant at share.py:432 (a separate, lower-reachability bug — deliberately out of scope); and no change to `PUT /api/hosts` semantics, the subscription route's status codes, or the goal ledger.
