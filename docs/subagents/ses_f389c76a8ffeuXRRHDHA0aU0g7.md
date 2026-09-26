# Subagent report `ses_f389c76a8ffeuXRRHDHA0aU0g7`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Fix xhttp_knowledge_base.md (@general subagent)
- started: 2026-09-22T04:33:04Z
- messages: 16
- tokens in/out/reasoning: 65989/8845/0

---

Done. Summary:

**Claims fixed (6):**
1. `downloadSettings.security` `tls`/`reality`/`none` → `Literal["tls","reality"]` only; `none` rejected (proxy.py:158); `network` passes via `extra="allow"` unvalidated
2. `xPaddingBytes` "range must fit within server" → exact string equality, no clamping (xhttp.py:19-23)
3. `scMaxEachPostBytes` "server caps" → exact equality, no capping (xhttp.py:19-23)
4. "rejected with HTTP 400/413" → `validate_extra_against_inbound` is dead code, no router caller (xhttp.py:11); rejection is Xray-core runtime
5. Auto cert-pinning → gated on `allow_certificate: true` (default false) + effective `tls`; uses `certificates[0]`, no SNI matching (share.py:394-397, proxy.py:212-213)
6. Edge-TLS `certificate_pem` pinning → requires `allow_certificate: true` + host effective security `tls` (share.py:394)

**Real paths verified:** no `app/xray/v2ray.py` — `ls app/xray/` = `config.py, core.py, node.py, operations.py`; `grep -rn "pcs" app/xray/` = 0 matches; `pcs` emission is `app/subscription/v2ray.py`. Quoted in doc.

**No other files touched** (only `docs/xhttp_knowledge_base.md`; working tree's other changes pre-exist).

**git diff --stat:** `docs/xhttp_knowledge_base.md | 32 insertions(+), 19 deletions(-)`
