# Subagent report `ses_f26fdfb91ffeKw4ZOCLImmCt2s`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f26fe94a1ffemJ2BpWrQXxTHI2`
- title: Separate G56 defect (@explore subagent)
- started: 2026-09-25T14:39:43Z
- messages: 16
- tokens in/out/reasoning: 33545/6138/9427

---

I have complete evidence. Here is the audit.

---

# 1. Exhaustive G56 references

| File:line | Content |
|---|---|
| `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:1217` | `**Goal 56 — Fix the random_user_agent KeyError in Clash/Clash-Meta subscription generation (config["header"] vs config["headers"])**` — state `[x]` (closed) |
| `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:1222` | Defect body + reachability proof (live repro `KeyError: 'header'` at clash.py:95) |
| `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:1232` | CHECK 1: the fix was exactly −1/+1, `config["header"]` → `config["headers"]` |
| `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:1239` | LEDGER: clash crash fixed; report-only caveat on the v2ray mirror typo |
| `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:1243,1248,1298` | G57, the same family re-adjudicated REACHABLE and fixed |
| `/home/me/Documents/projects/Marzban/.brain/verbatim-report.md:61` | `G56 [x] random_user_agent KeyError in Clash/Clash-Meta generation fixed (config["header"] vs headers)` |
| `/home/me/Documents/projects/Marzban/.brain/verbatim-report.md:62` | `G57 [x] V2rayJsonConfig.http_config shape inconsistency + non-deepcopy http branch fixed` |
| `/home/me/Documents/projects/Marzban/tests_clash_random_user_agent.py:1-9` | G56's RED-first regression file header (documents the singular-`header` KeyError) |
| `/home/me/Documents/projects/Marzban/tests_v2ray_http_config.py:20` | G57 test header citing "G8/G56" as the established seam pattern |
| `/home/me/Documents/projects/Marzban/tests_clash_random_user_agent.py:84-98,134-146` | G56's two locked regression tests (builder + end-to-end) |
| `/home/me/Documents/projects/Marzban/.opencode/goals/state.json.sessions/65d704e9.../state.json:155,160` | Round 61 log: "singbox verified clean (no G56/G57 family)" |

# 2. Exhaustive `random_user_agent` references (94 matches, 14 files)

**Production backend**
- `app/models/proxy.py:208` — `random_user_agent: Union[bool, None] = None` on `ProxyHostModify`
- `app/db/models.py:273` — DB column; `app/db/migrations/versions/31f92220c0d0_add_support_random_user_agent.py:21,27`
- `app/routers/system.py:85-100` — admin `PUT .../hosts` → `crud.update_hosts`
- `app/db/crud.py:177` — `random_user_agent=host.random_user_agent` (update path only; `add_host` at `:105-142` omits it)
- `app/xray/__init__.py:64` — `hosts()` publishes the flag
- `app/subscription/share.py:419` — `host_inbound` carries it into every conf class
- `app/subscription/clash.py:82,92,95,106,109,115,116,169,221,231,279,321,338,373`
- `app/subscription/v2ray.py:693,704,712,724,733,752,784,805,815,849,853,863,875,891,1086,1104,1112,1116,1125,1131,1137,1255`
- `app/subscription/singbox.py:103,118,123,135,152,162,173,183,190,202,226,269,321`

**Frontend** — `app/dashboard/src/components/HostsDialog.tsx:175,392,1670,1676,1684,1687`; build artifact `app/dashboard/build/statics/index.0e92d326.js:2`

**Tests** — `tests_clash_random_user_agent.py`, `tests_v2ray_http_config.py`, `tests_pinning_seam.py:83`

**Docs** — `.superpowers/research-marzban-audit.md:34,73,85,113`

# 3. What G56's key mismatch defect actually is

G56 was a **writer/guard key-name divergence inside one function** — not a data problem:

```
app/subscription/clash.py:92-95   (current tree = POST-FIX)
 92:        if random_user_agent:
 93:            if "headers" not in config:      # guard creates PLURAL "headers"
 94:                config["headers"] = {}
 95:            config["headers"]["User-Agent"] = choice(self.user_agent_list)
```

Pre-fix, line 95 read `config["header"]["User-Agent"] = ...` (singular) while line 93-94 had just created/guaranteed plural `"headers"` → `KeyError: 'header'`, at the same line, **with the shipped valid 100-entry user-agent list**. The identical divergence existed in every sibling builder (`clash.py:116`, `singbox.py:119`, `v2ray.py:846` — that last one became G57). The fix was a one-token key rename; it is present at `clash.py:95` today.

# 4. Distinctness verdict: **YES — distinct, and not covered**

The empty-list `IndexError` is a **different defect class**:

1. **Different failure kind.** G56 = `KeyError: 'header'` (key-name). Empty list = `IndexError: Cannot choose from an empty sequence` (data precondition).
2. **Different trigger.** G56 fires on the *shipped* list. The IndexError is *unreachable* on a default install — it needs `user_agent_list == []`, which only a custom template can produce (`app/templates/user_agent/default.json:2-103` ships 100 entries).
3. **G56's fix does not address it.** `clash.py:95` still calls `choice(self.user_agent_list)` with no emptiness check; the rename was orthogonal.
4. **Different blast radius.** 10 unguarded call sites across three builders: `clash.py:95,116`; `v2ray.py:705,725,755,865,894`; `singbox.py:119,136,163` — versus G56's single site.
5. **Structurally untestable by the existing guards.** Both G56's and G57's `setUp` *require* a non-empty list — `tests_clash_random_user_agent.py:79-82` and `tests_v2ray_http_config.py:91-94` both `assertTrue(self.conf.user_agent_list, ...)`. The empty branch can never be reached by them.
6. **No guard exists.** A repo-wide grep for `IndexError|Cannot choose from an empty|not self.user_agent_list` returns no guard in `app/subscription/*`.

This is exactly the "latent / custom-template" class G56's own LEDGER flagged (`.brain/verbatim-goals.md:1239`) and G57 re-adjudicated as reachable (`:1298`) — a third, still-open member of that family.

# 5. Reachability chain (config → admin API → public API)

**Config seam producing the empty list**
- `config.py:93` — `USER_AGENT_TEMPLATE = config("USER_AGENT_TEMPLATE", default="user_agent/default.json")` (env-overridable)
- `config.py:64` — `CUSTOM_TEMPLATES_DIRECTORY`; `app/templates/__init__.py:10-15` inserts the user dir at `index 0`, shadowing the shipped file; documented at `.env.example:34`
- `app/subscription/clash.py:30-35` — the load has **no emptiness check on either arm**:
```
 30:        user_agent_data = json.loads(render_template(USER_AGENT_TEMPLATE))
 32:        if 'list' in user_agent_data and isinstance(user_agent_data['list'], list):
 33:            self.user_agent_list = user_agent_data['list']   # isinstance([], list) is True -> [] accepted
 34:        else:
 35:            self.user_agent_list = []                        # fallback is [] too
```
- Same unguarded shape at `app/subscription/v2ray.py:596-599` and `app/subscription/singbox.py:26-29`

**Toggle that arms the branch**
- `app/routers/system.py:87-100` (admin `PUT .../hosts`) → `app/db/crud.py:177` → `app/xray/__init__.py:64` → `app/subscription/share.py:419` → `app/subscription/clash.py:279` → `make_node` `:178-179` (tcp/raw + `header_type=='http'` → `network='http'`) → `http_config` `:218` → `choice([])` `:95`

**Public fetch that 500s**
- `app/routers/subscription.py:88-90` `GET /{token}/` (mounted under `XRAY_SUBSCRIPTION_PATH`, `config.py:46`) → `:124-128` UA-dispatch to `config_format="clash"` for a Clash/Stash client → `share.py:133-134` → `generate_clash_subscription` (`share.py:57-72`) → `process_inbounds_and_tags` → `choice([])` → **HTTP 500**

# 6. RED sketch (code only — not written to disk)

```python
# RED: empty custom user-agent list -> random.choice IndexError in subscription generation.
# G56's key-mismatch family (verbatim-goals.md:1239 report-only caveat, re-adjudicated
# reachable at :1298) has one member still open: the loader accepts a zero-entry list.
# Paste into a scratch REPL/heredoc. Nothing here is written to disk.

import yaml

import app.xray
from app.models.proxy import ProxyTypes, TrojanSettings
from app.subscription import clash as clash_mod
from app.subscription.clash import ClashConfiguration
from app.subscription.share import generate_clash_subscription

TAG = "TROJAN_TCP_HTTP_HEADER"

# An operator's custom user_agent/default.json (config.py:64 / :93) whose list was
# trimmed to nothing. Valid JSON, valid shape -> accepted verbatim at clash.py:32-33.
EMPTY_UA_TEMPLATE = '{"list": []}'


def make_host(**overrides):
    host = {
        "remark": "seam-host", "address": ["node.example.com"], "port": 443,
        "path": "/", "sni": [], "host": [], "alpn": "", "fingerprint": "",
        "tls": None, "allowinsecure": None, "mux_enable": None,
        "fragment_setting": None, "noise_setting": None, "random_user_agent": None,
        "use_sni_as_host": False, "xhttp_mode": None, "xhttp_settings": None,
        "allow_certificate": False, "certificate_pem": None,
    }
    host.update(overrides)
    return host


def empty_ua_window(module):
    """Patch only the USER_AGENT_TEMPLATE render; every other template stays real."""
    real_render = module.render_template

    def fake_render(name, context=None):
        if name == module.USER_AGENT_TEMPLATE:
            return EMPTY_UA_TEMPLATE
        return real_render(name) if context is None else real_render(name, context)

    module.render_template = fake_render
    return real_render


# --- control: proves the seam patch is the ONLY variable -------------------
def scenario_control_non_empty_list():
    conf = ClashConfiguration()                       # real shipped template
    assert len(conf.user_agent_list) > 0, "control: shipped list must be non-empty"
    cfg = conf.http_config(path="/tunnel/", host="node.example.com",
                           random_user_agent=True)
    assert cfg["headers"]["User-Agent"] in conf.user_agent_list


# --- scenario 1: the defect at the builder seam ---------------------------
def scenario_builder_on_empty_list():
    real = empty_ua_window(clash_mod)
    try:
        conf = ClashConfiguration()                   # real __init__ -> clash.py:21-42
    finally:
        clash_mod.render_template = real

    assert conf.user_agent_list == [], "precondition: empty UA list must load intact"

    builders = (
        ("http_config", lambda: conf.http_config(
            path="/tunnel/", host="node.example.com", random_user_agent=True)),
        ("ws_config", lambda: conf.ws_config(
            path="/tunnel/", host="node.example.com", random_user_agent=True)),
    )
    for label, build in builders:
        try:
            cfg = build()
        except IndexError as exc:
            raise AssertionError(
                f"{label} raised {type(exc).__name__}: {exc} "
                f"on a zero-entry user-agent list (clash.py:95 / :116)"
            )
        assert isinstance(cfg, dict), label
        ua = cfg.get("headers", {}).get("User-Agent")
        assert ua is None or (isinstance(ua, str) and ua.strip()), (
            f"{label} emitted an unusable User-Agent: {ua!r}"
        )


# --- scenario 2: the public Clash subscription fetch ----------------------
def scenario_public_clash_subscription():
    real_inbounds = app.xray.config.inbounds_by_tag
    real_hosts = app.xray.hosts
    real_render = empty_ua_window(clash_mod)
    try:
        app.xray.config.inbounds_by_tag = {TAG: {
            "tag": TAG, "protocol": "trojan", "port": 443, "network": "tcp",
            "tls": "none", "host": ["node.example.com"], "path": "/",
            "sni": ["node.example.com"], "header_type": "http",
        }}
        app.xray.hosts = {TAG: [make_host(random_user_agent=True)]}
        try:
            # backs GET /sub/{token}/ for a Clash/Stash UA (subscription.py:124-128)
            rendered = generate_clash_subscription(
                proxies={ProxyTypes.Trojan: TrojanSettings()},
                inbounds={ProxyTypes.Trojan: [TAG]},
                extra_data={"used_traffic": 0},
                reverse=False,
            )
        except IndexError as exc:
            raise AssertionError(
                f"GET /sub/{{token}}/ (Clash UA) would 500: "
                f"{type(exc).__name__}: {exc}"
            )
    finally:
        clash_mod.render_template = real_render
        app.xray.config.inbounds_by_tag = real_inbounds
        app.xray.hosts = real_hosts

    node = yaml.safe_load(rendered)["proxies"][0]
    assert node["network"] == "http"
    assert "User-Agent" not in node.get("http-opts", {}).get("headers", {})


def main():
    scenario_control_non_empty_list()     # GREEN today; guards the seam patch
    scenario_builder_on_empty_list()      # RED today: IndexError at clash.py:95 / :116
    scenario_public_clash_subscription()  # RED today: IndexError inside the sub pipeline
    print("GREEN")


if __name__ == "__main__":
    main()
```

**Why it fails today.** With the empty list loaded, `clash.py:95` (`http_config`) and `clash.py:116` (`ws_config`) execute `choice(self.user_agent_list)` on `[]` → `IndexError: Cannot choose from an empty sequence` (CPython 3.14.4 `random.Random.choice` raises exactly this when `not len(seq)`). Scenario 1 converts it to an `AssertionError`; scenario 2 catches it as the 500 the public endpoint would serve. The control runs first so a false RED from a broken seam patch is distinguishable from a true RED.

The invariants are policy-agnostic on purpose — they pass whether the fix omits the header (degrade) or falls back to a default UA. Minimal fix shape: add the emptiness guard at the three loaders (`clash.py:32-35`, `v2ray.py:596-599`, `singbox.py:26-29`), which are the single source of truth for all 10 call sites.

# 7. Premise → evidence map

| # | Premise | Evidence |
|---|---|---|
| 1 | G56 = key-name mismatch, not a data defect | `tests_clash_random_user_agent.py:4-9`; `.brain/verbatim-goals.md:1222`; fix at `app/subscription/clash.py:95`; ledger `.brain/verbatim-goals.md:1232` |
| 2 | G56 is closed, its fix is in the tree | `.brain/verbatim-goals.md:1217` `[x]`; `.brain/verbatim-report.md:61`; `clash.py:95` uses plural |
| 3 | `choice([])` raises IndexError, not another error | CPython 3.14.4 `random.Random.choice` — `if not len(seq): raise IndexError('Cannot choose from an empty sequence')` |
| 4 | The list can be empty in production | `config.py:93` (env-overridable), `config.py:64` + `app/templates/__init__.py:10-15` (dir shadowing), `.env.example:34` |
| 5 | The loader accepts an empty list with no guard | `clash.py:32-35`; `v2ray.py:596-599`; `singbox.py:26-29` (`isinstance([], list)` is `True`) |
| 6 | The empty list is call-guarded nowhere | `clash.py:95,116`; `v2ray.py:705,725,755,865,894`; `singbox.py:119,136,163`; no guard in `app/subscription/*` |
| 7 | The toggle is operator-settable | `app/models/proxy.py:208`; `app/routers/system.py:87-100`; `app/db/crud.py:177`; `app/xray/__init__.py:64`; `app/dashboard/src/components/HostsDialog.tsx:175,392` |
| 8 | It reaches a public endpoint | `app/routers/subscription.py:88-90,124-128`; `app/subscription/share.py:133-134,57-72,419`; `app/subscription/clash.py:279,178-179,218`; `config.py:46` |
| 9 | Existing tests cannot cover the empty case | `tests_clash_random_user_agent.py:79-82`; `tests_v2ray_http_config.py:91-94` (both assert the list is truthy in `setUp`) |
| 10 | Not already fixed/covered elsewhere | grep for `IndexError`, `Cannot choose from an empty`, `not self.user_agent_list` → no guard or test in `app/subscription/*` |

**Conclusion:** G56's defect was a singular/plural key divergence, fixed and locked. The empty-custom-user-agent-list `IndexError` is a **distinct, still-open, lab-fixable defect** in the same family — different exception class, different trigger (custom template only, so hidden on a default install), 10 call sites instead of 1, and structurally excluded from the coverage that G56's own regression tests provide.
