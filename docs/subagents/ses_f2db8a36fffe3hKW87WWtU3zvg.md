# Subagent report `ses_f2db8a36fffe3hKW87WWtU3zvg`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2dbb5b99ffeoj819zeLq0Wvwv`
- title: Round 59 goal extraction (@general subagent)
- started: 2026-09-24T07:18:07Z
- messages: 27
- tokens in/out/reasoning: 245600/14985/39

---

Confirmed the full reachable path and that no goal has touched it. The suite's `fake_generate` fixture mocks `generate_subscription`, so the real clash builders are never exercised — the crash is untested.

**Goal card — Fix the `random_user_agent` KeyError in Clash/Clash-Meta subscription generation (`config["header"]` vs `config["headers"]`)**

- **Verbatim slice:** "we are going to make more things in this project … let's start", bounded by lab-only "you must do it all in this server and it is a lab for you"; full-site goal (2026-09-23).

- **Reality it faces:** `app/subscription/clash.py:92-95`, `http_config()` with `random_user_agent=True` does `if "headers" not in config: config["headers"] = {}` then writes `config["header"]["User-Agent"] = choice(...)` — **singular `header`**. The key guaranteed/created is always plural, so the write is `KeyError: 'header'` (reproduced live: `KeyError: 'header'` at clash.py:95). Reachable end-to-end: `xray.hosts` → `process_inbounds_and_tags` (share.py:419 sets `random_user_agent` from `host["random_user_agent"]`, an operator-visible ProxyHost toggle) → `ClashConfiguration.add` (clash.py:279) → `make_node` maps `network in ('tcp','raw')` + `header_type=='http'` → `network='http'` (:178-179) → `http_config(:218)`. Every sibling (ws_config clash.py:116, singbox.py:119, v2ray.py:846) uses plural `headers`; only this branch crashes. Result: any Clash/Clash-Meta client fetch 500s — silent subscription failure for the user. `tests_subscription_router.py` mocks `generate_subscription` (`fake_generate` fixture :370), so the real builders are zero-covered. Not in any ruled/report pool (rounds 26-28 scoped model/router/core; round 58's "/sub covered" claim was router-only).

- **Success criteria:**
  1. Fix = clash.py:95 one token: `config["header"]` → `config["headers"]`; python file I/O, `py_compile` clean, minimal diff, no reformat.
  2. New `tests_clash_random_user_agent.py` (untracked): (a) RED-first — `ClashConfiguration().http_config(path="/abc", host="h", random_user_agent=True)` raises `KeyError: 'header'` on unmodified source, then returns a dict with `headers["User-Agent"] ∈ user_agent_list`, `path`/`Host` set; (b) real generation — drive real `generate_clash_subscription`/`ClashMetaConfiguration` with mocked `xray.config.inbounds_by_tag`/`xray.hosts` (tcp+`header_type='http'` vmess inbound, host `random_user_agent=True`, G8 seam) → rendered yaml contains `http-opts.headers.User-Agent`, RED-first 500-line KeyError before fix; (c) `random_user_agent=False` → no User-Agent (unchanged).
  3. `.venv/bin/pytest -q tests_*.py test_e2e_samples.py` → (591+N) passed, 0 failed, 0 app-code warnings; app/ delta = clash.py only; no node/remote/git ops. Caveat for report: v2ray.py:846 has the mirror typo (plural write vs singular-creation guard :837-838) but shipped settings.json provides plural `headers` — latent only with a custom template, out of scope.
