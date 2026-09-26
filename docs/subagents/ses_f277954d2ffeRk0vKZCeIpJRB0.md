# Subagent report `ses_f277954d2ffeRk0vKZCeIpJRB0`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f277dc11bffem4n0WdQTcp2WFk`
- title: Audit XHTTP and host tests (@explore subagent)
- started: 2026-09-25T12:24:59Z
- messages: 14
- tokens in/out/reasoning: 63790/9465/21164

---

# Read-only audit result

Static inspection only: no tests, Git, network, or file writes were performed; `.brain` was not read.

**Coverage labels**

- **D — Direct:** real behavior is invoked and meaningfully asserted.
- **I — Incidental:** code executes as setup/common plumbing but is not the asserted subject.
- **S — Seam/mock:** behavior behind the supplied stub or dependency boundary is only indirect.

## Collection and markers

- **63 `unittest.TestCase` test methods** across the six files:
  - `tests_xhttp.py`: 4
  - `tests_xhttp_merge.py`: 11
  - `tests_compose_xhttp_host.py`: 27
  - `tests_pinning_seam.py`: 13
  - `tests_hosts_seam.py`: 3
  - `tests_hosts_model.py`: 5
- All filenames match Python `unittest` discovery’s default `test*.py` pattern and each has `unittest.main()`.
- They do **not** match pytest’s default `test_*.py` or `*_test.py` patterns. No root `pytest.ini`, `pyproject.toml`, `setup.cfg`, `tox.ini`, or `conftest.py` was present to override collection.
- Explicit pytest paths or a custom `python_files` setting could collect the `unittest` classes.
- No pytest fixtures, parametrization, imports, skip markers, xfail markers, or `unittest.expectedFailure` decorators occur in these six files.
- Collection/import is side-effectful where modules initialize `app`, `app.xray`, templates, or configuration; those initialization paths are incidental to the assertions below.

## Current source index

| Alias | Absolute path and current relevant symbols |
|---|---|
| `XHTTP` | `/home/me/Documents/projects/Marzban/app/subscription/xhttp.py`: `validate_extra_against_inbound` **11–36**; `resolve_xhttp_mode` **39–42**; `merge_xhttp_extra` **45–52**; `_merge` **55–70** |
| `SHARE` | `/home/me/Documents/projects/Marzban/app/subscription/share.py`: `format_structure` **173–180**; `compose_xhttp_host` **262–323**; `process_inbounds_and_tags` **326–458** |
| `PROXY` | `/home/me/Documents/projects/Marzban/app/models/proxy.py`: `ProxyHostSecurity` **98–102**; `XHTTPXMUX` **145–152**; `XHTTPDownloadSettings` **155–162**; `XHTTPHostSettings` **165–190**; `ProxyHost` fields **193–214**, validators through **281** |
| `XRAY` | `/home/me/Documents/projects/Marzban/app/xray/__init__.py`: decorated `hosts` storage loader **36–77**, host mapping **45–76** |
| `CRUD` | `/home/me/Documents/projects/Marzban/app/db/crud.py`: `add_default_host` **52–66**; `get_or_create_inbound` **69–87**; `get_hosts` **90–102**; `add_host` **105–142**; `update_hosts` **145–194** |
| `DBMODELS` | `/home/me/Documents/projects/Marzban/app/db/models.py`: `ProxyInbound` **222–229**; `ProxyHost` **232–282** |
| `STORE` | `/home/me/Documents/projects/Marzban/app/utils/store.py`: `DictStorage` **45–87**, lazy access **50–84**, explicit `update` **86–87** |
| `V2RAY` | `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py`: `cert_pcs_value` **29–46**; `V2rayShareLink.render` **56–61**; `V2rayShareLink.add` **63–191**; `vless` **310–439**, XHTTP extra **369–395**, TLS/PCS **411–432**, URL encoding **434–439** |
| `XRAYCFG` | `/home/me/Documents/projects/Marzban/app/xray/config.py`: `XRayConfig.__init__` **30–63**; validation **127–142**; inbound resolution **143–371**; XHTTP branch **324–341**; publication/indexing **365–371** |
| `DBBASE` | `/home/me/Documents/projects/Marzban/app/db/base.py`: `Base` **28–29** |
| `DBINIT` | `/home/me/Documents/projects/Marzban/app/db/__init__.py`: real `GetDB` **7–18**, replaced at test import boundaries |

## Stale in-test source references

- `/home/me/Documents/projects/Marzban/tests_compose_xhttp_host.py:2` names `share.py:242–293`; current `compose_xhttp_host` is `SHARE:262–323`. The branch references at test lines **8–20** and inline comments through line **324** are likewise shifted:
  - mode resolution: `SHARE:268`
  - merge/no-extra gate: `SHARE:270–273`
  - TLS/security gate: `SHARE:274–305`
  - download XHTTP defaults: `SHARE:306–311`
  - inherited extra: `SHARE:312–319`
  - formatting: `SHARE:320–321`
- `/home/me/Documents/projects/Marzban/tests_pinning_seam.py:2` names `share.py:296–420`; current process function is `SHARE:326–458`. References at test lines **4–20** are shifted:
  - effective security: `SHARE:400–403`
  - pinning: `SHARE:423–436`
  - XHTTP/SMUX: `SHARE:438–445`
  - non-XHTTP extra: `SHARE:446–449`
  - `conf.add/render`: `SHARE:451–458`
  - downstream PCS: `V2RAY:429–432`
- The same file’s `make_host` docstring at line **68** cites `app/xray/__init__.py:46–76`; current decorated loader is `XRAY:36–77`.

---

# 1. `/home/me/Documents/projects/Marzban/tests_xhttp.py`

## Blocks

- **19–23 — `MockGetDB`:** `__enter__` returns `MagicMock`; `__exit__` is a no-op. **S**
- **24–25 — import-time rebinding:** replaces `app.db.GetDB` with `MockGetDB`. The original import at line 17 is otherwise unused. **S**; real `DBINIT:7–18` behavior is not exercised.
- **28–29 — source imports:** real `XRayConfig`, `V2rayShareLink`, and unused `V2rayJsonConfig`. **I**
- **31–148 — `TestXHTTPParserAndSubscription`.**
- **150–151 — direct-execution main.**

## Tests

- **32–75 — `test_xhttp_inbound_parsing`**
  - Case: one VLESS XHTTP inbound, port 443, host/path/mode, nested download XHTTP settings, padding, and XMUX; one freedom outbound.
  - **D:** `XRAYCFG:30–63`, `143–371`, especially XHTTP parsing **324–341** and parsed publication **365–371**.
  - Asserts network `xhttp`, host normalized to a list, upload path/mode, and preservation of nested `extra`, padding, download address/path, and XMUX.
  - **I:** API injection `XRAYCFG:63–125` and top-level padding/XMUX promotion **338–341** execute but are not separately asserted.

- **77–116 — `test_xhttp_vless_share_link`**
  - Case: one TLS VLESS XHTTP inbound with host, SNI, path, padding, and download settings; UUID settings.
  - **D:** `V2RAY:63–191`, VLESS dispatch **112–144**, XHTTP query/extra construction **369–395**, TLS fields and URL rendering **411–439**, render **56–61**.
  - Asserts `vless://`, `host=`, `sni=`, and JSON-decoded `extra` retaining padding, download address, and nested download path.
  - **I:** standard-library URL parsing verifies encoding; no subscription process, PCS, or JSON-config behavior is invoked.

- **118–140 — `test_xhttp_host_composition`**
  - Case: inbound padding/XMUX; host mode override, host XMUX, and `{ADDRESS}` download host; format variables for address/host/SNI.
  - **D:** `SHARE:262–323`, `XHTTP:39–70`, `SHARE:173–180`.
  - Asserts mode override, wholesale XMUX replacement, inbound padding retention, formatted download address, upload-path backfill, and inherited download `extra` containing both XMUX and padding.
  - **I:** `HOST` and `SNI` variables are supplied but absent from the asserted formatted structure.

- **142–148 — `test_xhttp_host_composition_no_settings_unchanged`**
  - Case: no inbound `extra` and empty host.
  - **D:** `SHARE:268–273`, `320–323`; `XHTTP:45–52`.
  - Asserts mode defaults to `auto` and no `extra` key is emitted.

No mocked database behavior is asserted; `MockGetDB` only isolates import/initialization.

---

# 2. `/home/me/Documents/projects/Marzban/tests_xhttp_merge.py`

## Blocks

- **12–17 — `MockGetDB`:** same context-manager stub. **S**
- **20–21 — import-time `app.db.GetDB` replacement.** **S**
- **29–34 — `TestMode`.**
- **36–79 — `TestMerge`.**
- **82–131 — `TestCrossHostIsolation`.**
- **134–135 — direct-execution main.**

## Tests

- **30–34 — `test_inherit_and_default`**
  - Four cases: explicit host mode; `inherit`; both absent; non-inherit override.
  - **D:** `XHTTP:39–42`.
  - Expects host override, inbound fallback, and final `auto` default.

- **37–39 — `test_empty_stays_empty`**
  - Cases: `(None, None)` and `({}, {})`.
  - **D:** `XHTTP:45–52`.
  - Both return `None`.

- **41–45 — `test_scalar_host_wins`**
  - **D:** `XHTTP:55–70`, scalar replacement **68–69**.
  - Host padding replaces inbound padding; unrelated inbound `noGRPCHeader` survives.

- **47–49 — `test_inbound_only_used_when_host_silent`**
  - **D:** deep-copy/empty-host path `XHTTP:45–52`.
  - Returns an equal inbound `scMaxEachPostBytes` structure.

- **51–54 — `test_xmux_replaces_wholesale`**
  - **D:** replacement-key branch `XHTTP:60–61`.
  - Expected XMUX is exactly `{"maxConcurrency": 1}`, not a nested merge.

- **56–60 — `test_headers_shallow_merge`**
  - **D:** shallow-merge branch `XHTTP:62–65`.
  - Preserves `X-A`, replaces `X-B`.

- **62–74 — `test_download_settings_field_merge_and_unknown_keys`**
  - **D:** recursive dictionary merge and unknown-key retention `XHTTP:66–70`.
  - Preserves inbound port and TLS `serverName`, overrides address, merges TLS `alpn`, and retains host `futureKey`.

- **76–79 — `test_host_only_download_settings`**
  - **D:** host-only assignment `XHTTP:49–52`, `68–69`.
  - Host download dictionary is accepted as-is.

- **83–105 — `test_two_hosts_get_their_own_paths`**
  - Case: the same inbound is composed twice with paths `/one` and `/two`.
  - **D:** deep copy `XHTTP:45–52`; per-call backfill `SHARE:270–321`, especially **306–319**.
  - Asserts each output has its own path and the shared inbound never gains `xhttpSettings`.

- **107–113 — `test_merge_does_not_mutate_inbound_extra`**
  - **D:** `XHTTP:45–52`.
  - Mutating the returned download dictionary does not affect the original or a later merge result.

- **115–131 — `test_validate_extra_conflicts`**
  - Three cases: conflicting inbound-enforced padding; client-only XMUX; download path mismatch.
  - **D:** `XHTTP:11–36`.
  - Padding and download-path conflicts are reported; XMUX returns an empty conflict list.

The DB stub is unused by these pure-function assertions.

---

# 3. `/home/me/Documents/projects/Marzban/tests_compose_xhttp_host.py`

## Blocks and parameters

- **38–39:** `CERT_PEM`; `CERT_PEM_N` is the same PEM with a trailing newline.
- **42–50 — `make_dl(security="tls", tls_settings=None, xhttp_settings=None)`:** omits keys whose arguments are `None`. **I**, fixture construction.
- **53–61 — `compose(extra=None, host=None, path="/xdl", format_vars=None, cert_pem=None, mode="auto")`:** creates an inbound containing only `mode` and optional `extra`, then calls real `compose_xhttp_host`. **I** helper; the called function is **D** in every test.
- **64–65 — `dl_of(out)`:** extracts `out["extra"]["downloadSettings"]`. **I**
- No mocks are used in this file.

## `TestAlpnNormalization` — 68–97

- **69–74 — string comma split:** `"h2, http/1.1"` becomes `["h2", "http/1.1"]`. **D:** `SHARE:274–282`.
- **76–85 — list flattening:** `["h2", "http/1.1,h3"]` becomes three trimmed entries. **D:** `SHARE:283–296`.
- **87–92 — non-string entries:** `["h2", 3, None]` remains structurally unchanged. **D:** `SHARE:285–296`.
- **94–97 — empty string:** falsy ALPN remains `""`; normalization is skipped. **D:** `SHARE:277–279`.

## `TestCertPem` — 100–127

- **101–112 — missing trailing newline:** adds one and emits `certificates=[{"usage":"verify", "certificate":[CERT_PEM_N]}]`; sets `disableSystemRoot=True`. **D:** `SHARE:297–304`.
- **114–118 — newline present/absent:** both inputs produce identical output. **D:** `SHARE:297–304`.
- **120–127 — reality security:** PEM is not consulted; no TLS settings or certificates are added. **D:** TLS-only gate `SHARE:274–305`.

## `TestNonTlsSecurity` — 130–147

- **131–132 — `setUp`:** reusable download address.
- **134–140 — `_nontls(security)`:** one subcase helper for `none` and `reality`; asserts no `tlsSettings` and retention of security. **D:** `SHARE:274–305`.
- **142–144 — `none` subcase.**
- **146–147 — `reality` subcase.**

## `TestNonDictTlsSettings` — 150–173

- **151–160 — TLS settings omitted/None:** helper omits the key; `setdefault` creates `{}`, no ALPN/certificate is added, and download path is backfilled. **D:** `SHARE:275–276`, `306–311`.
- **162–173 — TLS settings is a string:** string is preserved; certificate/root logic is skipped without a type error. **D:** type guard `SHARE:276`, certificate block **297–304**.

## `TestPathBackfill` — 176–247

- **177–185 — path `"/"`:** replaced with `/real`. **D:** `SHARE:306–309`.
- **187–194 — path `""`:** replaced with `/real`. **D:** same.
- **196–203 — path `None`:** replaced with `/real`. **D:** same.
- **205–213 — path `"  "`:** preserved because it is truthy and not exactly `/`. **D:** same.
- **215–222 — explicit `"/mine"`:** preserved. **D:** same.
- **224–227 — missing download mode:** inherits resolved outer `stream-one`. **D:** `SHARE:310–311`, `268`.
- **229–236 — empty mode:** inherits `auto`. **D:** same.
- **238–247 — explicit `stream-one`:** preserved. **D:** same.

## `TestDownloadExtraInheritance` — 250–273

- **251–258 — extra omitted:** download XHTTP `extra` inherits all upload extra fields except recursive `downloadSettings`; here only padding remains. **D:** `SHARE:312–319`.
- **260–268 — explicit extra:** `{"custom":1}` is preserved rather than inherited over. **D:** key-presence check `SHARE:313`.
- **270–273 — only download settings:** empty inherited dictionary means no download `extra` key. **D:** `SHARE:314–319`.

## `TestCompositionExtras` — 276–324

- **277–283 — host mode override:** outer and missing download modes both become `packet-up`. **D:** `SHARE:268`, `310–311`; `XHTTP:39–42`.
- **285–291 — host `inherit`, inbound mode absent:** outer mode becomes `auto`. **D:** `XHTTP:39–42`.
- **293–296 — no extra:** exact result is `{"mode":"auto"}`. **D:** `SHARE:268–273`.
- **298–311 — format merged structure:** `{XPAD}` and nested `{ADDRESS}` are substituted while host mode override is retained. **D:** `SHARE:268–271`, `320–321`; `SHARE:173–180`.
- **313–324 — ALPN plus certificate:** exercises normalization and PEM injection together, asserting both resulting TLS fields. **D:** `SHARE:274–304`.

- **327–328 — direct-execution main.**

---

# 4. `/home/me/Documents/projects/Marzban/tests_pinning_seam.py`

## Blocks and seams

- **33–42:** `FAKE_CERT`, `OTHER_CERT`.
- **44:** shared inbound tag.
- **47–64 — `make_inbound(network="tcp", extra=None, **overrides)`:** creates the parsed-inbound shape used by the real process function. **I**
- **67–91 — `make_host(**overrides)`:** creates the plain host-dictionary shape normally emitted by `XRAY:45–76`. **I**
- **94–109 — `RecordingConf`:** captures `add()` arguments and returns them from `render()`. **S**; process orchestration is direct, output-adapter behavior is not.
- **112–135 — `TestPinningSeamBase`:**
  - **113–115 / 117–119:** save and restore real `app.xray` globals.
  - **121–132 — `_drive(host, inbound, conf=None)`:** replaces `xray.config.inbounds_by_tag` and `xray.hosts`, then invokes real `process_inbounds_and_tags` with real `VLESSSettings`. **D** for process behavior; **S** for Xray config/storage producers.
  - **134–135 — `_host_inbound`:** returns the captured composed inbound.
- Common **I:** process sorting, one-element SNI/address selection, wildcard replacement, and general host-field update execute at `SHARE:340–421`, but most tests assert only the pin/mux/extra subset.
- `VLESSSettings` construction/model dump is incidental at `PROXY:74–79` and `SHARE:451–456`.

## `TestAllowCertificateFalse` — 138–149

- **139–144:** default `allow_certificate=False`; even two inbound certificates produce no `certificate` key. **D:** `SHARE:423–436`.
- **146–149:** real `V2rayShareLink` output has no `pcs`. **D:** `SHARE:423–458`, `V2RAY:63–191`, `411–432`.

## `TestExplicitPemPins` — 152–169

- **153–160:** enabled host PEM wins over inbound certificate. **D:** `SHARE:425–434`.
- **162–169:** real VLESS link contains `pcs=<cert_pcs_value(FAKE_CERT)>`. **D wiring:** `V2RAY:429–432`; digest helper `V2RAY:29–46`. The expected value is computed by the same production helper, so this asserts helper-to-link wiring rather than an independently fixed digest.

## `TestPemFallback` — 172–195

- **173–179:** missing host PEM falls back to the first inbound certificate. **D:** `SHARE:426–431`.
- **181–187:** blank host PEM behaves as missing. **D:** same.
- **189–195:** no host or inbound certificate source emits no `certificate` key. **D:** `SHARE:425–436`.

## `TestEffectiveSecurity` — 198–225

- **199–206:** host TLS `None` inherits inbound `tls`, so TLS pinning applies. **D:** `SHARE:400–403`, `423–434`.
- **208–216:** explicit host `none` overrides inbound TLS and removes a preexisting `certificate`. **D:** `SHARE:400–436`.
- **218–225:** explicit `reality` prevents pinning and leaves no certificate key. **D:** same.

## `TestXhttpMuxSuppression` — 228–244

- **229–236:** XHTTP forces `mux_enable=False` even when host requests `True`; resolved mode remains `auto`. **D:** `SHARE:438–445`; mode composition `SHARE:268–273`.
- **238–244:** non-XHTTP preserves host `mux_enable=True`. **D:** `SHARE:405–420`, with XHTTP override not entered.

## `TestExtraBranch` — 247–253

- **248–253:** non-XHTTP inbound `extra` is copied into the host inbound; no `mode` is synthesized. **D:** `SHARE:446–449`, `173–180`.
  - The values contain no format placeholders, so the assertion directly covers the passthrough/recursive formatting call, not variable substitution.

- **256–257 — direct-execution main.**

`XRayConfig` parsing and `XRAY.hosts` production are replaced by plain dictionaries here, so those producers are **S/indirect**.

---

# 5. `/home/me/Documents/projects/Marzban/tests_hosts_seam.py`

## Blocks and seams

- **14–26 — import-time DB shim:** `MockGetDB` **17–22**, rebinding **25–26**. **S**
- **28–36:** real SQLAlchemy, ORM, `Base`, CRUD/model, `app.xray`, and storage imports.
- **38–59:** `FULL_SETTINGS` and its expected plain-dictionary dump. **I**
- **62–76 — `_SessionGetDB`:** returns a context manager over the real test session. **S** for actual `DBINIT:7–18`; it does not exercise real session close or SQLAlchemy-error rollback.
- **79–168 — `TestHostsSeam`.**
- **80–86 — `setUp`:** creates a real temporary SQLite database, all metadata, and a real session; saves globals. **D** test infrastructure.
- **88–93 — `tearDown`:** restores globals, closes/disposes the real database, and removes the temporary directory.

## Tests

- **95–113 — `test_add_host_maps_all_three_fields`**
  - Case: real Pydantic `ProxyHost` plus full XHTTP settings, enabled certificate pinning, PEM, and TLS security.
  - **D model:** `PROXY:145–176`, `193–214`.
  - **D CRUD:** inbound creation/default-host path `CRUD:52–87`; host creation/mapping `105–142`.
  - **D ORM/storage:** `DBMODELS:222–282`.
  - Filters the returned relationship to the named host, then asserts one match, mode, exact JSON settings, dictionary type, enabled pinning, retained PEM, and TLS enum value.
  - **I:** `add_default_host` runs while creating the inbound but is filtered out of the assertions.

- **115–133 — `test_update_hosts_maps_all_three_fields`**
  - Case: add an initial XHTTP-enabled host, then replace it with one whose mode/settings are `None` and pinning is false.
  - **D CRUD:** initial `CRUD:105–142`; replacement `145–194`.
  - **D ORM:** query by new remark and assert persisted `NULL` mode/settings plus false pinning.
  - **I:** relationship replacement and delete-orphan behavior execute at `DBMODELS:227–229`, `CRUD:190–194`; the test observes the final single returned/queryable host but does not separately assert the removed-row count.

- **135–168 — `test_hosts_dictstorage_and_compose_receive_plain_dicts`**
  - Case: one host containing mode, full XHTTP settings, and enabled pinning is persisted, loaded through `XRAY.hosts`, then composed.
  - **D CRUD/storage:** `CRUD:69–102`, `145–194`; real `XRAY:36–77`; explicit storage update `STORE:86–87`.
  - Replaces only `xray.config.inbounds_by_tag` with `{"seam-inbound": {}}`; **S** for actual Xray config production.
  - Asserts one stored host, mode, pinning, dictionary type, exact settings, then real composition produces packet-up mode, host XMUX, and preserves `/orig`.
  - **D composition:** `SHARE:262–323`, especially `268–270`, `306–321`; merge engine `XHTTP:45–70`.
  - Because SQLite JSON returns `xhttp_settings` as a dictionary, this exercises the `else host.xhttp_settings` side of `XRAY:69–73`; the `hasattr(..., "model_dump")` side is not the storage path used here.
  - Explicit `update()` means the storage assertion is not relying on `DictStorage.__getitem__` lazy refresh at `STORE:50–54`.
  - `certificate_pem`, security mapping, and the model-dump ternary’s true branch are executed or represented in the host dictionary but are not asserted by this test.

- **171–172 — direct-execution main.**

---

# 6. `/home/me/Documents/projects/Marzban/tests_hosts_model.py`

## Blocks

- **5–48 — `TestXHTTPHostModels`.**
- **50–51 — direct-execution main.**
- No mocks or storage calls occur.

## Tests

- **6–23 — `test_proxy_host_accepts_xhttp_fields`**
  - Case: nested XMUX and download models, packet-up mode, and enabled pinning.
  - **D:** `PROXY:145–176`, `193–214`.
  - Asserts accepted mode/pinning and `model_dump(exclude_none=True)["xmux"]`.
  - Download-model acceptance and padding occur, but their serialized values are not asserted.

- **25–27 — `test_range_validation_rejects_garbage`**
  - **D:** range validator `PROXY:178–190`.
  - `xPaddingBytes="abc"` raises an exception; the assertion is intentionally broad (`Exception`).

- **29–31 — `test_unknown_extra_keys_pass_through`**
  - **D:** `ConfigDict(extra="allow")` at `PROXY:176`.
  - Unknown `futureParam=123` survives model dump.

- **33–40 — `test_proxy_host_accepts_security_and_cert_pem`**
  - **D:** `PROXY:98–102`, `193–214`.
  - TLS security and PEM are retained; string-enum equality is asserted.

- **42–48 — `test_old_rows_without_fields_default`**
  - **D:** `PROXY:200–213`.
  - A newly constructed model without XHTTP/pinning fields yields `None` mode/settings/PEM, false pinning, and `inbound_default` security.
  - Despite the method name, this is model-default construction; no database “old row” is loaded.
  - Valid `remark`/`address` validators execute incidentally at `PROXY:242–258`; `from_attributes=True` is not exercised.

---

## Direct versus seam-only summary

- **Direct real behavior:** XHTTP parsing; VLESS link generation; merge/mode/conflict functions; all major `compose_xhttp_host` branches; process-level pinning/effective security/mux/extra; Pydantic models; real SQLite CRUD; `XRAY.hosts` mapping; explicit storage refresh; composition from stored host dictionaries.
- **Seam-only/indirect:** real `GetDB` lifecycle/error handling, Xray-config production, process-wide host-storage production, and output adapters behind `RecordingConf`.
- **Incidental but executed:** API-inbound injection, default-host creation during inbound creation, common process host-field assembly, one-element random/SNI selection, `VLESSSettings.model_dump`, and import-time package/Xray initialization.
