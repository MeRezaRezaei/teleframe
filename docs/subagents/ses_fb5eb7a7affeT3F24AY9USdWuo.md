# Subagent report `ses_fb5eb7a7affeT3F24AY9USdWuo`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fb69cf1e6ffe11sDI0srMP340r`
- title: Review Task 6 (spec+quality) (@general subagent)
- started: 2026-08-28T20:34:14Z
- messages: 7
- tokens in/out/reasoning: 10463/7322/0

---

**Verdict: Needs fixes** — one Critical (plan-mandated) schema violation; otherwise clean, faithful implementation.

### Spec Compliance

- ✅ `tls_config` gains `certificate` param — v2ray.py:573-574. When set: cert emitted (v2ray.py:581) AND `allowInsecure` forced `False` (v2ray.py:582).
- ✅ JSON outbound assembly passes `certificate=inbound.get("certificate")` — v2ray.py:1144 → `make_stream_setting` kwarg (v2ray.py:969, threaded at 1037) → `tls_config` in the `tls == "tls"` branch only (v2ray.py:1036); reality branch untouched.
- ✅ `tests_cert_json.py` created, stdlib unittest; report claims all six P0 suites green (25 tests) — not re-run per review instructions.
- ✅ Scope: diff touches only `v2ray.py` (+19/−8) + `tests_cert_json.py` (new, 43 lines); no Task-5 whitespace hunk leaked.
- ❌ **Emitted JSON shape vs DOCUMENTED schema: FAILS.** Code emits `tlsSettings["certificate"] = [full-chain-string]` (v2ray.py:581). The documented client-side TLSObject field is `certificates: [CertificateObject]` with `CertificateObject = {usage: "verify", certificate: [PEM lines], ...}`. The singular `certificate` key at tlsSettings level is **not** in the documented schema — Xray-core will ignore it. Two further sub-mismatches even under the documented key: no `usage: "verify"` (required semantics for client-side server-cert verification), and the value is one blob with embedded `\n` instead of one PEM line per array element.

### Strengths

- Brief's Step-3 snippet implemented verbatim; threading is keyword-default-only, so no positional-arg breakage for any existing caller.
- Deviation handling was disciplined: rather than rewriting the brief's test, minimal backward-compatible production changes were made — and I independently verified the safety claims: sole production ctor call is `V2rayJsonConfig()` (share.py:92); `app/templates/v2ray/default.json:47` always has `"outbounds": []`; the `__new__`/`__init__` split is the correct idiom for a `str` subclass that must accept ctor kwargs.
- The one-line test fix is correct: `json.dumps` always escapes `\n` inside string values, so the brief's `assertIn(PEM, out)` is unsatisfiable as written; `PEM.replace("\n", "\\n")` (tests_cert_json.py:221) still proves full-chain presence. The RED log honestly documents a second failure the brief didn't predict (`'template' is an invalid keyword argument for str()`), which corroborates genuine TDD rather than test-after.

### Issues

#### Critical

1. **Emitted TLS shape contradicts the documented Xray schema — plan-mandated** (v2ray.py:581). Per the controller ruling, the documented shape is `tlsSettings.certificates = [{usage: "verify", certificate: [line, line, ...]}]`; the emitted singular `tlsSettings.certificate = [chain]` is undocumented and will be silently dropped by Xray-core. Runtime consequence: `allowInsecure` is forced `False` but no pin is installed, so against a self-signed/non-system-root cert the connection simply fails — the pinning feature this whole spec delivers silently doesn't work. The code follows the brief verbatim (brief lines 9 and 76 mandated exactly this shape), so per the ruling this is labeled **plan-mandated**: the implementer did what was asked; the plan is wrong. Fix requires escalating to the controller/plan first, then a small diff: emit `tlsSettings["certificates"] = [{"usage": "verify", "certificate": chain.splitlines()}]` and update the three assertions (tests_cert_json.py:202, 207, 221) to the documented shape.

#### Important

2. **Tests lock in the invalid shape** (tests_cert_json.py:202, 221). `assertEqual(tls["certificate"], [PEM])` and the escaped-substring check assert the undocumented key round-trips, so the suite is green while the feature is inert. When #1 is fixed, these must assert `certificates[0]["usage"] == "verify"` and per-line elements — otherwise the next reader gets false confidence. (This is the "silent failure has no canary" consequence of #1, worth its own checklist item during the fix.)
3. **The implementer's self-flagged concern understates the problem** (report §Concerns #1). Judged on merits against the documented schema: the multi-PEM-chain worry is real but secondary — even a single-cert PEM is emitted under an undocumented key in the wrong element format. The self-review was performed against the plan text, not the documented schema, which is why the bigger issue was missed.

#### Minor

4. v2ray.py:539 template-fallback line runs ~104 chars. No lint config exists and the file already has longer lines; acceptable, but fold into the fix commit.
5. Global `app.db.GetDB` monkey-patching in the test is import-time mutation (tests_cert_json.py:24). Brief-verbatim, harmless in a standalone runner; fine to leave.

### Assessment

**Task quality:** Needs fixes

**Reasoning:** Mechanically, this is a high-quality task execution: the brief's snippet is implemented verbatim, threading is correct and non-breaking, deviations are minimal, well-justified, and independently verified as behavior-preserving, and the one brief bug (unsatisfiable assertion) was correctly diagnosed and fixed with honest TDD evidence. But this gate's binding yardstick is the documented Xray TLS schema, and the emitted `tlsSettings.certificate = [chain]` shape fails it outright — undocumented key, missing `usage: "verify"`, wrong element format — meaning Xray-core ignores the pin and the feature silently no-ops at runtime while its tests stay green. Because the brief itself mandated the invalid shape, the fault originates in the plan, not the implementation; still, a task-scoped gate cannot approve a diff whose externally observable behavior contradicts the spec's purpose. Route back to the controller to amend the plan (documented `certificates[]` shape), then re-run this task as a small fix to v2ray.py:581 plus the three test assertions.
