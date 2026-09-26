# Subagent report `ses_f22bd61fcffeNJTMT5JFvAJ47Y`

- agent: `explore`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f22bde7baffeStZZc0s6eEQCYQ`
- title: Templates render sweep (@explore subagent)
- started: 2026-09-26T10:28:45Z
- messages: 35
- tokens in/out/reasoning: 57919/5418/10161

---

## DEFECT: stored XSS — `{{ link }}` rendered unescaped into an HTML attribute *and* a JS string

**Environment verdict (read first):** `app/templates/__init__.py:15`
```python
env = jinja2.Environment(loader=jinja2.FileSystemLoader(template_directories))
```
No `autoescape=` → **autoescape is OFF for every template, including the `.html` subscription page.** `undefined` = `jinja2.runtime.Undefined` (lenient), no `trim_blocks`. Proven: `autoescape = False | undefined = <class 'jinja2.runtime.Undefined'>`.

**The hole** — `app/templates/subscription/index.html:99-101`, reached from `app/routers/subscription.py:101`:
```jinja
<input type="text" value="{{ link }}" readonly">
<button class="copy-button" onclick="copyLink('{{ link }}', this)">Copy</button>
<button class="qr-button" data-link="{{ link }}">QR Code</button>
```
`link` is an unquoted-HTML, single-quoted-JS interpolation. `share.py:529` passes `address` raw into the builder and `v2ray.py:436` interpolates it raw (`f"{id}@{address}:{port}?"`); `ProxyHost.address`'s only validator is brace balance (`app/models/proxy.py:251-259`).

**Proof (real `ProxyHost` → real `V2rayShareLink` → real `render_template`):**
```
$ PYTHONPATH=. .venv/bin/python /tmp/codeg-acp/487264-2f472b87/opencode/proof_link_escape.py
autoescape = False | undefined = <class 'jinja2.runtime.Undefined'>
ProxyHost accepted: 'a.example.com" onmouseover="alert(1)" x="'
<input type="text" value="vless://1111...@a.example.com" onmouseover="alert(1)" x=":443?security=none&type=tcp&path=&host=#r" readonly>
live handler injected: True
```
`value="` is terminated early → live `onmouseover` handler on the panel's own origin. Single quote:
```
<button class="copy-button" onclick="copyLink('vless://id@a.example.com'); alert(document.domain);//:443?x=1#r', this)">Copy</button>
```
JS string broken → arbitrary script on click. **Honest precondition:** the only plant path is `PUT /api/hosts`, which is `check_sudo_admin` (`app/routers/system.py:85`) — so it's sudo-planted, subscriber-executed (and hits any admin browsing their own `/sub` page). No non-sudo plant path found.

**Coverage gap that let it live:** `tests_subscription_router.py:643` mocks `render_template`; `tests_subscription_page_tz.py:53-58` sets `status=SimpleNamespace(value="active")` so `user.status == 'active'` is False and the whole links branch is skipped. Nothing renders line 99-101.

**Fix shape:** `select_autoescape(["html","xml"])` at `__init__.py:15` (fixes :99/:101 only — HTML entity-decoding re-breaks the JS at :100). For :100, drop JS interpolation entirely: the QR button already reads `qrButton.dataset.link` (index.html:133), so make the copy button do the same; if any JS interpolation must stay, use `{{ link | tojson }}`.

**Catching test:** render `subscription/index.html` with `UserStatus.active` and `links=['vless://id@a" onmouseover="alert(1)" x="#r']`; assert `'" onmouseover="' not in html` and that the `<input ... value=...>` attribute count is 1 — RED now, GREEN after.

**Runner-up (one line):** `index.html:81` `{{ user.data_limit | bytesformat }}` → `readable_size` raises `IndexError: tuple index out of range` for `data_limit >= 1024**9` (`data_limit` has no upper bound), 500-ing that user's page; root cause is `app/utils/system.py:196-203` (not my file).
