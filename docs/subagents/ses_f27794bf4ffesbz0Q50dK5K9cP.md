# Subagent report `ses_f27794bf4ffesbz0Q50dK5K9cP`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f277dc11bffem4n0WdQTcp2WFk`
- title: Audit transport and inbound tests (@explore subagent)
- started: 2026-09-25T12:25:01Z
- messages: 13
- tokens in/out/reasoning: 55433/11443/18429

---

# Read-only audit report

Scope was limited to the eight named root files and the five named source files. No `.brain` content was accessed; no files were created or edited; no tests, Git, shell, or network commands were run. All ranges below are current, 1-based inclusive line ranges. Historical line references embedded in test comments are superseded by the current source ranges shown here.

**Coverage labels:** **D** = directly asserted behavior; **I** = executed incidentally or only used to reach the asserted result.

## Collection and markers

| Root file | Defined cases | Collection behavior | Skip/xfail |
|---|---:|---|---|
| `/home/me/Documents/projects/Marzban/tests_cert_link.py` | 7 `unittest.TestCase` methods | Standard `unittest discover` collects it (`test*.py`). Standard pytest filename matching does not select `tests_*.py`; explicit pytest path/configured matching does. | None |
| `/home/me/Documents/projects/Marzban/tests_cert_extract.py` | 4 `unittest.TestCase` methods | Same as above. | None |
| `/home/me/Documents/projects/Marzban/tests_cert_json.py` | 3 `unittest.TestCase` methods | Same as above. | None |
| `/home/me/Documents/projects/Marzban/tests_v2ray_http_config.py` | 6 `unittest.TestCase` methods | Same as above. | None |
| `/home/me/Documents/projects/Marzban/tests_clash_random_user_agent.py` | 4 `unittest.TestCase` methods | Same as above. | None |
| `/home/me/Documents/projects/Marzban/tests_grpc_multi_path_no_pipe.py` | 5 standalone scenarios | Not pytest-collectable: functions are `scenario_*`, with no `TestCase`. Not unittest-collectable. Runs only through `main()`. | None |
| `/home/me/Documents/projects/Marzban/tests_inbound_resolve.py` | 50 top-level `test_*` functions | Pytest-compatible when explicitly selected or configured to match the filename; standard unittest discovery collects zero because there is no `TestCase`. No direct-execution main hook. | None |
| `/home/me/Documents/projects/Marzban/test_e2e_samples.py` | 1 `unittest.TestCase` method | Standard pytest and unittest filename patterns both match. | None |

No file imports or references `pytest`; no fixtures, parametrization, `skip`, `skipif`, `xfail`, or `expectedFailure` markers occur.

## Current source symbol index

- **V2** — `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py`
  - `cert_pcs_value`: **29-46**
  - `V2rayShareLink`: **49-579**
    - `__init__`: **50-51**; `add_link`: **53-54**; `render`: **56-61**; `add`: **63-191**
    - `vmess`: **193-307**; `vless`: **309-439**; `trojan`: **441-569**
  - `V2rayJsonConfig`: **582-1276**
    - `__init__`: **586-615**; `add_config`: **617-621**; `render`: **623-626**
    - `tls_config`: **628-667**; `splithttp_config`: **729-777**; `http_config`: **870-896**
    - `stream_setting_config`: **945-966**; `vless_config`: **987-1006**
    - `make_stream_setting`: **1070-1174**; `add`: **1176-1276**
- **CL** — `/home/me/Documents/projects/Marzban/app/subscription/clash.py`
  - `ClashConfiguration`: **20-298**
  - `__init__`: **21-42**; `render`: **44-60**; `http_config`: **78-97**
  - `make_node`: **153-254**; `add`: **256-298**
- **FN** — `/home/me/Documents/projects/Marzban/app/subscription/funcs.py`
  - `get_grpc_gun`: **1-11**; `get_grpc_multi`: **14-26**
- **SH** — `/home/me/Documents/projects/Marzban/app/subscription/share.py`
  - `generate_clash_subscription`: **57-72**
  - `generate_v2ray_json_subscription`: **100-111**
  - `format_structure`: **173-180**; `setup_format_variables`: **183-259**
  - `compose_xhttp_host`: **262-323**; `process_inbounds_and_tags`: **326-458**
- **XR** — `/home/me/Documents/projects/Marzban/app/xray/config.py`
  - `merge_dicts`: **21-27**
  - `XRayConfig`: **30-464**
  - `__init__`: **31-63**; `_apply_api`: **65-125**; `_validate`: **127-141**
  - `_resolve_inbounds`: **143-371**; `get_inbound`: **373-376**

---

## 1. `/home/me/Documents/projects/Marzban/tests_cert_link.py`

### Blocks and helpers

- **5-19 — module seam/fixtures:** imports DB before replacing it; defines `MockGetDB` **7-9**, permanently assigns `app.db.GetDB = MockGetDB` **10-11**, then imports the real V2ray symbols **13**. Certificate fixtures and expected SHA-256 are **15-19**.
- **21-29 — `xhttp_inbound`:** builds a VLESS/XHTTP/TLS inbound; optionally adds `extra` and `certificate`.
- **32-40 — `ws_inbound`:** builds a VLESS/WS/TLS inbound; optionally adds `certificate` and `ais`.
- **42-138 — `TestCertLink`**
- **140-141 — direct-execution main:** `unittest.main()`.

### Tests

- **43-49 — `test_cert_pcs_value_computation`**
  - Two subcases: one certificate and a two-certificate PEM chain.
  - **D [V2:29-46]:** each block’s whitespace-stripped base64 is decoded, SHA-256 hashed, uppercased, and joined in source order by commas.
  - **I:** none beyond regex/base64/hash primitives.

- **51-65 — `test_vless_link_carries_pcs_and_extra`**
  - **D [V2:63-191, 112-144, 309-439]:** real `V2rayShareLink.add()` dispatches to real `vless()` for an XHTTP/TLS inbound.
  - **D [V2:369-395]:** XHTTP path/host/mode and the supplied `extra` are serialized into the link.
  - **D [V2:429-439]:** certificate produces `pcs`; URL query encoding is rendered.
  - Assertions: `pcs` exists, equals the expected fingerprint, `fs` is absent, decoded `extra.xmux` is preserved, and `mode=auto`.

- **67-73 — `test_no_certificate_no_pcs`**
  - **D [V2:112-144, 429-432]:** absent `certificate` prevents `pcs` emission.
  - Asserts both `pcs` and `fs` are absent.

- **75-84 — `test_ws_tls_link_carries_pcs`**
  - **D [V2:112-144, 309-439, 401-405, 429-439]:** WS/TLS dispatch and pinning.
  - Asserts `vless://`, expected `pcs`, and absence of `fs`.

- **86-93 — `test_pcs_requires_tls_security`**
  - **D [V2:411-432]:** a supplied certificate with `tls="none"` does not enter the TLS pinning branch.
  - Asserts no `pcs`.

- **95-111 — `test_allowinsecure_suppressed_with_certificate`**
  - Two subcases: pinned TLS certificate plus `ais=True`; unpinned control plus `ais=True`.
  - **D [V2:411-419]:** `allowInsecure=1` is emitted only when `ais` is truthy and no certificate is present.
  - **D [V2:429-432]:** pinned case still emits `pcs`.
  - Asserts pinned output omits `allowInsecure` and `ais`; control emits `allowInsecure="1"`.

- **113-138 — `test_vmess_and_trojan_carry_pcs_and_suppress_allowinsecure`**
  - Two subcases: Trojan and VMess, both WS/TLS with certificate and `ais=True`.
  - **D Trojan [V2:146-178, 441-569]:** password URL, TLS branch, certificate pinning, query serialization.
  - **D VMess [V2:79-110, 193-307]:** base64 JSON payload, TLS branch, certificate pinning.
  - Both assert correct scheme, expected `pcs`, no `fs`, and no `allowInsecure`; VMess is decoded and its JSON payload is inspected.

### Mocks and coverage boundaries

- The real hashing, PEM parsing, protocol serializers, and URL encoding run.
- `GetDB` is replaced with an unrestored global context-manager mock. None of the exercised symbols calls it.
- Certificate input is synthetic DER, not a parsed X.509 certificate.
- `EXTERNAL_CONFIG`, template/global configuration, and the rest of each link payload are not asserted.

---

## 2. `/home/me/Documents/projects/Marzban/tests_cert_extract.py`

### Blocks

- **5-16 — module seam/fixture:** unrestored `MockGetDB` **8-12**, real `XRayConfig` import **14**, fake PEM **16**.
- **18-78 — `TestCertExtraction`**
- **80-81 — direct-execution main**

### Tests

- **19-30 — `test_inline_certificate_kept`**
  - **D [XR:31-63, 181-235, 219-234]:** an inline XHTTP/TLS certificate becomes `cfg.inbounds[0]["certificates"] == [PEM]`.
  - **I [XR:324-341]:** XHTTP path and default XHTTP fields are resolved but not asserted.
  - **I [XR:65-125]:** API configuration is injected.

- **32-49 — `test_certificate_file_read_and_multi_entry`**
  - Two certificate entries: a real temporary UTF-8 file and an inline two-element list.
  - **D [XR:203-217]:** file bytes are read, decoded, and appended.
  - **D [XR:219-234]:** a certificate list is newline-joined into one chain; entry order is preserved.
  - Asserts the exact result `[PEM, PEM + "\n" + PEM]`; temporary file is removed in `finally`.

- **51-61 — `test_missing_file_does_not_raise`**
  - **D [XR:203-217]:** an unreadable certificate file is caught and omitted.
  - Asserts no `certificates` key on the resolved inbound.

- **63-78 — `test_binary_file_does_not_raise`**
  - **D [XR:203-217]:** non-UTF-8 binary certificate-file contents are caught and omitted.
  - Asserts no `certificates` key; removes the file in `finally`.

### Mocks and coverage boundaries

- Filesystem access is real through `NamedTemporaryFile`; no filesystem mock.
- SAN parsing calls at **XR:208** and **XR:226** are incidental: no resulting `sni` value is asserted.
- The PEM is deliberately minimal; certificate-chain extraction is direct, while successful real SAN extraction is not asserted.
- The unrestored DB mock limits only unrelated DB paths; `include_db_users` is never called.

---

## 3. `/home/me/Documents/projects/Marzban/tests_cert_json.py`

### Blocks

- **5-15 — module seam/fixture:** unrestored `MockGetDB` **7-11**, real V2ray import **13**, fake PEM **15**.
- **17-43 — `TestCertJson`**
- **45-46 — direct-execution main**

### Tests

- **18-24 — `test_tls_config_certificate`**
  - **D [V2:628-667, 637-643]:** `tls_config()` normalizes a trailing newline, stores the certificate as a one-element list, disables the system root, and forces `allowInsecure=False` despite `ais=True`.
  - Asserts certificate list, `disableSystemRoot is True`, and `allowInsecure is False`.
  - **I:** SNI insertion and unconditional `show=False` are not asserted.

- **26-28 — `test_tls_config_without_certificate`**
  - **D [V2:633-645]:** the no-certificate branch does not create `certificates`.
  - Asserts only that key’s absence.

- **30-43 — `test_outbound_carries_certificate`**
  - **D [V2:586-626, 1176-1276, 1200-1217, 1239-1276]:** a real VLESS/XHTTP/TLS outbound is built and inspected.
  - **D [V2:1070-1174, 1133-1159, 1168-1174]:** XHTTP network settings and TLS settings are assembled into `streamSettings`.
  - **D [V2:729-777, 757-764]:** supplied XHTTP extra is retained.
  - **D [V2:628-667, 637-643]:** upload TLS certificate is stored as a list.
  - Serialized output is checked for the PEM header line and the exact JSON list `[PEM + "\n"]`.
  - **I:** protocol settings, mux-template loading, empty dialer processing, and other stream fields.

### Mocks and coverage boundaries

- `GetDB` is globally replaced but not used by this path.
- Real V2ray templates are loaded even with `template="{}"`.
- The test serializes `conf.config` directly rather than calling `render()`.
- The serialized substring assertions do not identify the certificate’s exact outbound path.

---

## 4. `/home/me/Documents/projects/Marzban/tests_v2ray_http_config.py`

### Blocks and helpers

- **41-55 — `make_inbound`:** one VLESS/HTTP/no-TLS inbound.
- **58-82 — `make_host`:** one host with the expected live-Xray host fields.
- **85-173 — `TestHttpConfigRandomUserAgent`**
  - **86-94 — `setUp`:** constructs a real `V2rayJsonConfig`; asserts shipped HTTP settings contain plural `headers` and that the real user-agent template yields a nonempty list. **D [V2:586-615, 594-599, 610-613].**
- **176-212 — `TestGenerateV2rayJsonSubscriptionRandomUserAgent`**
  - **177-179 — `setUp`:** saves live Xray seams.
  - **181-183 — `tearDown`:** restores them.
  - **185-199 — `_generate`:** replaces Xray config/host storage with one synthetic tag/host, invokes the real subscription generator, parses JSON, and returns the first outbound’s `httpSettings`.
- **214-215 — direct-execution main**

### Direct builder tests

- **96-111 — singular header settings, random UA enabled**
  - **D [V2:870-896, 877-894]:** a settings object containing only singular `header` is copied; path/host are emitted; plural `headers["User-Agent"]` is safely created.
  - Asserts path, one-element host list, plural header, exactly one UA, and membership in the real UA list.

- **113-127 — singular header settings, random UA disabled**
  - **D [V2:877-890]:** toggle-off path emits path/host without a `User-Agent`.
  - Asserts path, host, and absence of `User-Agent`.

- **129-151 — successive-call isolation**
  - Two calls: first UA-enabled `/one`, then UA-disabled `/two`.
  - **D [V2:882, 886-894]:** the second result uses its own path/host and the source settings dictionary is not mutated.
  - Asserts the second output has no UA and `self.conf.settings["httpSettings"] == {"headers": {}}`.
  - The first return value itself is not retained or asserted.

- **153-173 — shipped settings shape**
  - Two subcases: UA disabled and enabled.
  - **D [V2:877-894]:** shipped plural-header settings remain intact.
  - Disabled: path/host present, `headers` present, no UA. Enabled: selected UA belongs to `user_agent_list`.
  - All calls use `net="http"`; the h2/h3 branches are not exercised here.

### Real generation tests

- **201-207 — UA enabled end-to-end through the selected pipeline**
  - **D [SH:100-111, 326-458, 344-361, 405-420, 451-458]:** generator → real process loop → real VLESS JSON builder.
  - **D [V2:1176-1276, 1114-1117, 870-896]:** host `random_user_agent=True` reaches `http_config()` and produces one UA.
  - Asserts plural headers, one UA, and membership in the real UA list.

- **209-211 — UA disabled end-to-end**
  - **D [SH:405-420, 451-458; V2:1114-1117, 886-894]:** the false host toggle reaches the builder without writing a UA.
  - Asserts no `User-Agent`.

### Mocks and coverage boundaries

- The real generators, process loop, Pydantic settings object, templates, and V2ray builders run.
- Only `app.xray.config.inbounds_by_tag` and `app.xray.hosts` are replaced, with restoration in `tearDown`.
- The mocked shape contains exactly one inbound, one host, one-address lists, HTTP, no TLS, and no wildcard selection.
- `random.choice` is not patched; tests assert list membership rather than a fixed UA.
- `setup_format_variables()` runs incidentally with minimal data.
- No live Xray configuration, multi-host ordering, wildcard substitution, database, or subscription endpoint is covered by these scenarios.

---

## 5. `/home/me/Documents/projects/Marzban/tests_clash_random_user_agent.py`

### Blocks and helpers

- **32-46 — `make_inbound`:** Trojan/TCP/no-TLS inbound with `header_type="http"`.
- **49-73 — `make_host`:** one host with the expected live-Xray fields.
- **76-110 — `TestHttpConfigRandomUserAgent`**
  - **77-82 — `setUp`:** real `ClashConfiguration`; asserts the real UA template is nonempty. **D [CL:21-42, 30-35].**
- **113-154 — `TestGenerateClashSubscriptionRandomUserAgent`**
  - **114-116 / 118-120 — `setUp` / `tearDown`:** save and restore Xray seams.
  - **122-132 — `_generate`:** synthetic Trojan/TCP-HTTP data through the real generator.
- **157-158 — direct-execution main**

### Tests

- **84-98 — `test_http_config_random_user_agent_sets_user_agent_header`**
  - **D [CL:78-97]:** real `http_config()` copies `http-opts`, emits path as a list, sets `Host`, creates plural `headers`, and puts the selected UA there.
  - Asserts path, Host, headers, UA membership, and absence of the singular `header` key.

- **100-110 — `test_http_config_without_random_user_agent_has_no_user_agent`**
  - **D [CL:84-97]:** disabled toggle preserves path/Host behavior and writes no UA.
  - Asserts path, Host, and absence of both singular `header` and `User-Agent`.

- **134-146 — real generation with UA enabled**
  - **D [SH:57-72, 326-458, 344-361, 405-420, 451-458]:** real generator/process loop and real Clash builder.
  - **D [CL:256-298, 263-280, 287-298]:** Trojan node creation and password attachment.
  - **D [CL:153-254, 171-184, 217-222, 246]:** TCP plus HTTP header is normalized to network `http`, then `http_config()` supplies `http-opts`.
  - **D [CL:44-60]:** rendered YAML is produced.
  - Parses YAML and asserts `network=http`, `http-opts`, path, headers, and UA membership.

- **148-154 — real generation with UA disabled**
  - Same real pipeline; asserts network and `http-opts` exist but contain no UA.

### Mocks and coverage boundaries

- Only `app.xray.config.inbounds_by_tag` and `app.xray.hosts` are replaced; both are restored.
- One synthetic tag/host, one address, no TLS, and no wildcard are used.
- `random.choice` remains real; UA is checked by membership.
- The regular `ClashConfiguration` is tested; `ClashMetaConfiguration` is not used by the generation path.
- Template loading, remark uniqueness, TLS fields, and other network branches are incidental or unasserted.

---

## 6. `/home/me/Documents/projects/Marzban/tests_grpc_multi_path_no_pipe.py`

### Blocks

- **6-10 — import/setup:** inserts `"."` into `sys.path`; imports the two real functions.
- **13-16 — `scenario_a_multi_path_unchanged`**
  - **D [FN:14-26, 18-26]:** `"/srv|mux"` returns the stream segment after `|`, as `"/mux"`.
- **19-25 — `scenario_b_grpc_gun_unchanged`**
  - Two subcases.
  - **D [FN:1-11]:** `"/srv|mux"` returns `"/srv"`; non-leading-slash `"plain"` is returned untouched.
- **28-34 — `scenario_c_missing_pipe_no_crash`**
  - **D [FN:14-16, 19-24]:** `"/myservice"` does not raise `IndexError`.
  - The output value is printed, not asserted.
- **37-43 — `scenario_d_empty_path_no_crash`**
  - **D [FN:14-26]:** `"/"` does not raise `IndexError`.
  - The output value is printed, not asserted.
- **46-49 — `scenario_e_no_leading_slash_passthrough`**
  - **D [FN:14-16]:** `"plain"` is returned unchanged.
- **52-76 — `main`**
  - Runs all five scenarios, catches `AssertionError` separately from other exceptions, prints failures, and exits nonzero if any scenario failed.
- **79-80 — direct-execution main hook**

### Mocks and coverage boundaries

- No mocks, patching, fixtures, or pytest integration.
- Only the two pure string transforms run.
- Scenarios C and D constrain exception behavior, not the exact returned strings.
- Direct script execution is the only in-file execution path.

---

## 7. `/home/me/Documents/projects/Marzban/tests_inbound_resolve.py`

### Harness and fixtures

- **34-68 — imports and seams**
  - `MockGetDB`: **44-49**; global `app.db.GetDB` replacement: **52-54**, unrestored.
  - Real `XRayConfig` and package imports: **56-57**.
  - `xconfig = sys.modules["app.xray.config"]`: **66**.
  - `xray_core = app.xray.core`: **67**.
- **69 — `OUTBOUND`:** one valid freedom outbound.
- **72-74 — `build`:** constructs a real `XRayConfig` with one inbound and configurable outbounds/constructor arguments.
- **508-516 — `REALITY_TLS`:** shared reality settings fixture.
- No `main()` or direct-execution hook.

Unless a test directly targets validation or API injection, successful `build()` calls also execute valid `_validate()` and `_apply_api()` behavior incidentally.

### Group A — transport resolution

- **82-109 — TCP default and HTTP-header parsing**
  - **D [XR:181-194, 272-288]:** omitted network defaults to TCP, security none remains none, first path and host list are retained, and header type is `http`.
- **112-127 — TCP string path rejection**
  - **D [XR:280-282]:** string path raises the “path and host must be list” `ValueError`.
- **130-147 — TCP string host rejection**
  - **D [XR:280-282]:** string host raises the same error.
- **150-167 — WS string form**
  - **D [XR:290-306]:** path stays a string, host wraps to a list, header type is empty, heartbeat is retained.
- **170-189 — WS Host fallback**
  - **D [XR:290-306]:** empty host falls back to `headers.Host`; missing heartbeat defaults to zero.
- **192-204 — WS list path rejection**
  - **D [XR:296-298]:** list path raises “path and host must be str.”
- **207-219 — WS list host rejection**
  - **D [XR:296-298]:** list host raises the same error.
- **222-243 — gRPC mapping**
  - **D [XR:307-312]:** service name, authority, empty header type, and `multiMode=True` map directly.
- **246-263 — `gun` alias**
  - **D [XR:307-312]:** `gun` uses gRPC settings; absent authority becomes `[""]`; `multiMode=False` is retained.
  - **M:** `XRAY_FALLBACKS_INBOUND_TAG` is patched to `"fb"`, though this scenario does not use a fallback.
- **266-286 — QUIC mapping**
  - **D [XR:314-317]:** header type, key/path, and security/host are mapped.
- **289-304 — HTTPUpgrade mapping**
  - **D [XR:319-322]:** path is retained and host wraps to a list.
- **307-330 — SplitHTTP defaults**
  - **D [XR:324-335]:** path/host plus all asserted defaults: post size, concurrent posts, interval, padding, xmux, mode, no-GRPC-header, and keepalive.
- **333-352 — mKCP mapping**
  - **D [XR:343-348]:** header type, raw-string domain host, and seed/path are mapped.
- **355-372 — HTTP/H2/H3**
  - Three loop subcases.
  - **D [XR:350-354]:** all three networks read hardcoded `httpSettings`, preserving host/path and leaving header type empty.
- **375-404 — generic unknown network**
  - Two subcases: string host retained as string; list host collapsed to its first element.
  - **D [XR:356-363].**
- **407-417 — non-proxy protocol**
  - **D [XR:144-146]:** Freedom is skipped, leaving resolved `cfg.inbounds` empty.
  - **I [XR:65-125]:** an API inbound is still inserted into raw configuration.
- **420-431 — excluded tag**
  - **D [XR:148-149]:** a tag in `XRAY_EXCLUDE_INBOUND_TAGS` is skipped.
  - **M:** module global is patched to `["skip-me"]`.
- **434-440 — missing settings/clients**
  - **D [XR:151-154]:** missing `settings` is created and `clients` defaults to an empty list.
  - The assertion deliberately finds the raw user inbound after API injection at raw index zero.

### Group B — port and fallback resolution

- **448-453 — own port present**
  - **D [XR:169-172]:** port is retained and `is_fallback` stays false.
- **456-461 — missing port without fallback**
  - **D [XR:156-178]:** base `port=None` remains; no exception.
- **464-478 — port inherited from fallback**
  - **D [XR:60, 169-178, 187-192, 373-376]:** configured fallback supplies port, marks `is_fallback=True`, and its TLS security overrides the user inbound.
  - **M:** fallback tag is patched during construction.
- **481-489 — own port beats fallback**
  - **D [XR:169-178]:** existing port bypasses fallback assignment and remains non-fallback.
  - **M:** fallback tag is patched.
- **492-501 — fallback itself lacks port**
  - **D [XR:173-178]:** raises the explicit “fallbacks inbound doesn't have port” error.
  - **M:** fallback tag is patched.

### Group C — Reality resolution

- **519-540 — public key path**
  - **D [XR:236-243, 272]:** fingerprint, TLS mode, server names, public key, short IDs, SpiderX, and default TCP network are retained.
  - **M:** `get_x25519` is patched to raise if called; the test also asserts it was not called.
- **543-565 — private-key path**
  - **D [XR:243-259]:** private key is passed to core and returned `public_key` becomes `pbk`.
  - **M:** `get_x25519` returns `{"public_key": "SEAM_PUB"}` and is asserted called once with `"PVK"`.
- **568-583 — neither public nor private key**
  - **D [XR:243-247]:** raises the private-key-required `ValueError`.
- **586-602 — core returns `{}`**
  - **D [XR:249-259]:** falsy result leaves `pbk` unset and reaches the public-key-required error.
  - **M:** core result mocked to `{}`.
- **605-621 — core returns `None`**
  - Same falsy-result path and expected error.
  - **M:** core result mocked to `None`.
- **624-648 — lazy core import fails**
  - **D [XR:249-259]:** `ImportError` is swallowed, then the public-key-required error is raised.
  - **M:** `builtins.__import__` raises only for `"app.xray"` and delegates all other imports.
- **651-666 — missing `shortIds`**
  - **D [XR:261-266]:** `None[0]` is converted to the at-least-one-short-ID `ValueError`.
- **669-684 — empty `shortIds`**
  - **D [XR:261-266]:** empty-list indexing reaches the same error.
- **687-700 — missing SpiderX**
  - **D [XR:267-270]:** ordinary `.get("SpiderX")` produces `spx is None`; the bare-exception empty-string assignment is not reached.

### Group D — XHTTP extra precedence

- **708-730 — XHTTP extra overrides defaults**
  - **D [XR:324-341, 336-341]:** `extra.xPaddingBytes` and `extra.xmux` replace corresponding inbound-level values while `settings["extra"]` remains available.
- **733-750 — empty XHTTP extra**
  - **D [XR:324-341, 336-341]:** padding, xmux, and mode defaults remain.
- **753-767 — SplitHTTP does not emit extra**
  - **D [XR:324-341]:** the `extra` field is XHTTP-only; SplitHTTP keeps padding defaults.

### Group E — recursive merge

- **775-781 — nested dictionaries**
  - **D [XR:21-27]:** recursively updates nested value while preserving an untouched sibling and returning/mutating the first dictionary.
- **784-789 — scalar/list replacement**
  - **D [XR:21-27]:** dict-into-scalar and list values replace rather than merge.
- **792-797 — new key**
  - **D [XR:21-27]:** new nested values are added while existing keys remain.
- **800-805 — list inside nested dictionary**
  - **D [XR:21-27]:** nested list is replaced, not extended; sibling remains.

### Group F — validation

- **813-818 — missing inbounds key**
  - **D [XR:127-130]:** raises “doesn't have inbounds.”
- **821-826 — empty outbounds**
  - **D [XR:131-132]:** raises “doesn't have outbounds.”
- **829-834 — empty inbounds list**
  - **D [XR:127-130]:** same missing-inbounds error.
- **837-842 — inbound missing tag**
  - **D [XR:134-136]:** raises the unique-tag error.
- **845-850 — comma in inbound tag**
  - **D [XR:134-138]:** non-empty tag containing comma reaches the comma-specific error.
- **853-861 — outbound missing tag**
  - **D [XR:139-141]:** raises the outbound unique-tag error.

### Group G — API application

- **869-887 — API injection**
  - **D [XR:65-125]:** injects API services, stats, forced policy, API inbound at raw index zero, and routing rule to API.
  - Asserts service names, level flags, system flags, inbound tag/protocol/port/listen, and routing tags.
- **890-899 — existing API inbound**
  - **D [XR:66-70]:** only listen/port are reset; API/stats/policy/routing are not added.
- **902-909 — custom API host/port**
  - **D [XR:31-34, 51-52, 65-125]:** constructor values become injected API inbound listen/port.
- **912-935 — policy merge**
  - **D [XR:81-98; XR:21-27]:** forced nested flags win, while custom sibling fields and other levels are preserved.
- **938-944 — no existing policy**
  - **D [XR:81-98]:** the complete forced policy is installed verbatim.

### Mocks and coverage boundaries

- The global DB replacement is not restored, but no test calls `include_db_users` or any DB query.
- Reality key derivation is mocked in the private-key/falsy-result scenarios; real `get_x25519` is never asserted.
- Fallback and exclusion behavior uses patched module globals.
- One import-failure scenario patches Python’s import machinery.
- The remaining protocol, port, merge, validation, and API paths use real production code and ordinary temporary dictionaries.
- Successful transport tests execute `_apply_api()` incidentally; this is directly asserted only in Group G.

---

## 8. `/home/me/Documents/projects/Marzban/test_e2e_samples.py`

### Blocks

- **1-11 — imports:** real V2ray and share symbols.
- **13-32 — `CERT_PEM`:** a full multiline PEM fixture.
- **34-63 — `SAMPLE_2_EXTRA`:** XHTTP upload headers/padding/mux and download XHTTP/TLS settings.
- **66-166 — `TestE2ESamples`**
- **169-170 — direct-execution main**

### Test

- **67-166 — `test_sample2_composition_and_json_subscription`**
  - **Composition subphase 68-124**
    - Builds one XHTTP/TLS inbound and a host overriding mode, certificate, and XHTTP settings.
    - **D [SH:262-323]:** real `compose_xhttp_host()` resolves mode, merges extra, injects download TLS certificate, disables the download system root, sets download path/mode, and inherits upload extra into download XHTTP settings.
    - **D [SH:173-180, 320-321]:** formatting and returned `extra`.
    - Assertions cover upload padding/xmux, download address/port/security, download SNI/certificate/disable-root, and download path/mode/extra inheritance.
    - **External/indirect:** lines **SH:266-270** delegate mode/merge behavior to `app.subscription.xhttp`; that implementation is outside the requested source set.
  - **V2Ray JSON subphase 125-147**
    - **D [V2:586-626, 1176-1276, 1200-1217, 1239-1276]:** real JSON config builds a VLESS outbound.
    - **D [V2:1070-1174, 1133-1159, 1168-1174]:** XHTTP and TLS stream settings are assembled.
    - **D [V2:729-777, 757-764]:** composed extra is preserved.
    - **D [V2:628-667, 637-643]:** upload TLS certificate list and system-root behavior.
    - Asserts XHTTP/TLS, upload certificate, and nested download certificate.
  - **Share-link subphase 149-166**
    - **D [V2:63-191, 112-144, 309-439]:** real VLESS link rendering with the same composed inbound.
    - **D [V2:369-395, 411-439]:** XHTTP extra and certificate-derived `pcs`.
    - Asserts `vless://`, presence of `pcs` and `extra`, and nested download address/certificate.
    - The exact `pcs` digest is not asserted in this file.

### Mocks and coverage boundaries

- No mocks or patches. Real templates, V2ray builders, URL/JSON encoding, and `compose_xhttp_host()` execute.
- This is not the full `process_inbounds_and_tags()` pipeline: host selection, live Xray host storage, certificate-precedence logic at **SH:423-445**, and real inbound resolution are bypassed.
- `app.subscription.xhttp` helper internals are only observed through their composed result.
- No X.509 parsing, network access, database access, or alternate protocol is involved.

## Direct versus incidental summary

**Directly locked behavior**

- PEM-chain hashing and `pcs` output across VLESS, VMess, and Trojan.
- Certificate suppression of `allowInsecure`.
- V2ray JSON and Xray inbound certificate extraction/shape.
- V2ray and Clash HTTP random-UA creation, toggle-off behavior, and V2ray successive-call isolation.
- Real Clash/V2ray subscription propagation of `random_user_agent`.
- gRPC gun/multi string transformations and no-`IndexError` behavior.
- Inbound resolution across transports, ports/fallbacks, Reality, XHTTP extra precedence, merge behavior, validation, and API injection.
- XHTTP composition and its propagation into V2ray JSON and VLESS links.

**Incidental execution**

- Real template loading and UA-list construction.
- `setup_format_variables()` during both subscription-generation tests.
- VLESS/Trojan protocol settings and serialization fields not asserted.
- XHTTP transport resolution in certificate-extraction tests.
- SAN parser calls without asserted SAN results.
- `XRayConfig._validate()` and `_apply_api()` in successful inbound tests that are not specifically testing them.
- Unused dialer/mux setup and unrelated serializer work.
