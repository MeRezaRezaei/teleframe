# Subagent report `ses_fb3b98ac0ffevTJkCsoT6uSKbt`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fb69cf1e6ffe11sDI0srMP340r`
- title: Research v2rayN client behavior (@general subagent)
- started: 2026-08-29T06:48:01Z
- messages: 12
- tokens in/out/reasoning: 111343/8310/0

---

Web was reachable; all findings verified against master (tree 521230c).

**Summary:**
1. **Extra is verbatim**: `xhttpSettings.extra = JsonUtils.ParseJson(xhttpExtra)` — opaque `object?` field, never merged/filtered; only rewrite is chain-mode injection of `downloadSettings.sockopt.dialerProxy` (V2rayOutboundService.cs).
2. **Pinning**: share param `pcs` → `tlsSettings.pinnedPeerCertSha256` (Xray-only, labeled in UI). Format: uppercase hex SHA256, comma-separated for chains. Precedence: full PEM `certificates` (usage:"verify", disableSystemRoot) > `pcs` hash. FetchCert/FetchCertChain dial a live TLS connection validated against embedded Chrome/Mozilla roots, store PEM in `Cert`; CertSha auto-derived (`UpdateCertSha`).
3. **Form** (gridTransportXhttp): mode combo (`auto`,`packet-up`,`stream-up`,`stream-one`), host, path, and a JsonEditor (`txtExtraXhttp`) inside an always-expanded Expander — no validation. TLS grid: SNI/fp/alpn/allowInsecure/EchConfigList/VerifyPeerCertByName + pinning flyout (FetchCert, FetchCertChain, sha256 box, PEM box). Reality grid: SNI/fp/pbk/sid/spx/pqv only.
4. **xmux/padding/sc\* have no form fields** — raw extra JSON box only.
5. **Round-trip**: parse → pretty-print (WriteIndented=true, UnsafeRelaxedJsonEscaping) → store → re-parse → compact → URL-emit as `extra=`; unknown keys survive via JsonNode.
6. **xhttp+reality works**: independent security/network branches; reality gets fp/sni/pbk/sid/spx/mldsa65Verify, no pinning.

Findings: `/home/me/Documents/projects/Marzban/.superpowers/research-v2rayn.md`
