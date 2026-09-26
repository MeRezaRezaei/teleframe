# Subagent report `ses_fb5fa1890ffeOdejIqL6oA4Fre`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fb69cf1e6ffe11sDI0srMP340r`
- title: Review Task 4 (spec+quality) (@general subagent)
- started: 2026-08-28T20:18:16Z
- messages: 6
- tokens in/out/reasoning: 9868/6272/0

---

**Verdict: Approved**

### Spec Compliance
- ✅ `compose_xhttp_host` matches the brief verbatim (share.py:236-260 in diff lines 23-45): mode via `resolve_xhttp_mode`, extra via `merge_xhttp_extra`, path backfill, then `format_structure`, cert gate.
- ✅ Host-loop branch is the brief's exact code (share.py:359-364) — xhttp branch added, `elif "extra" in inbound:` passthrough preserved verbatim for non-xhttp inbounds.
- ✅ `downloadSettings.xhttpSettings.path` = the *same* resolved `path` variable set into `host_inbound["path"]` (share.py:332-335, 348, 361) — backfill and upload path cannot diverge.
- ✅ Cert delivery gate (allow_certificate AND tls=='tls' AND certificates) at share.py:250-253; `inbound["certificates"][0]` is a PEM chain *string* — shape verified against app/xray/config.py:235 and tests_cert_extract.py:47 (`certificates == [PEM, PEM+"\n"+PEM]`), so the Task 5/6 contract holds.
- ✅ Tests appended verbatim from the brief inside the existing TestCase (tests_xhttp.py:105-132); stdlib unittest via main venv per report's TDD transcript.
- ✅ **format_structure claim verified** (the one named risk, since diff context didn't show it): share.py:157-164 applies `.format_map()` only to `str` leaves, recurses dict/list, and all other leaves fall through `return data` — the implementer's "no hardening needed" claim is accurate, and the test's `maxConcurrency == 1` (int) assertion exercises it.

### Strengths
- Exact-verbatim implementation of brief-mandated code — zero scope creep, no added comments.
- Report is honest and technically precise: both edge cases (empty-`extra` omission, truthy-non-dict `dl_xh`) were self-disclosed before review, and the format_structure analysis turned out correct on verification.
- TDD evidence matches the brief's predicted RED (ImportError on both new tests, pre-existing 2 still passing) and GREEN (4 OK).

### Issues
#### Critical (Must Fix)
None.

#### Important (Should Fix)
None.

#### Minor (Nice to Have)
- **Empty-`extra` behavior change on xhttp inbounds** (plan-mandated, disclosed): a present-but-empty inbound `extra` now yields no `extra` key where the old passthrough emitted `"extra": {}`. Harmless — Task 5/6 use `inbound.get("extra", {})`.
- **Back-filled path is templated twice** (share.py:335 then again inside `format_structure` at share.py:248 via compose): the path is already `format_map`-resolved before being injected into `extra`, then re-templated. Only matters if a substituted value itself contains `{`/`}` — theoretical, same risk class as pre-existing `remark.format_map`.
- **Truthy non-dict `downloadSettings.xhttpSettings` would raise** on `dl_xh.get` — disclosed by implementer; requires deliberately malformed config since `merge_xhttp_extra` strips `None`s.

### Assessment
**Task quality:** Approved
**Reasoning:** Implementation and tests are character-for-character the brief, the `elif` passthrough and all cross-task contracts (cert PEM string, path equality, mode/extra/certificate keys) verify against the diff and focused source checks, and the one delegated risk (format_structure non-string leaves) was checked and the implementer's claim holds. Remaining issues are disclosed, theoretical, or plan-mandated edge cases.
