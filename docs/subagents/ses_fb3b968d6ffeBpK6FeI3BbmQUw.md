# Subagent report `ses_fb3b968d6ffeBpK6FeI3BbmQUw`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fb69cf1e6ffe11sDI0srMP340r`
- title: Audit Marzban host/sub code (@general subagent)
- started: 2026-08-29T06:48:09Z
- messages: 14
- tokens in/out/reasoning: 68431/12219/0

---

**Findings:** `/home/me/Documents/projects/Marzban/.superpowers/research-marzban-audit.md`

1. REALITY: pbk/sids/spx come only from the inbound dict (config.py:237-270; fp hardcoded 'chrome'), links emit them when tls=="reality" (v2ray.py:386-392). Hosts can override only sni/fp — no pbk/sid/spx host fields exist; dialog shows zero reality-specific inputs, and `ProxyHostSecurity` has no `reality` option (proxy.py:98-101).
2. Bug found: share.py:297 copies the inbound *before* :305-306 mutates shared `inbound["sid"]` — sid reaches links stale-by-one-host or empty.
3. Security=none (edge-TLS): links carry security=none; partial fix exists via host security="TLS"+sni+fp (share.py:341), but cert pinning is triple-gated on inbound tls=="tls" (share.py:363, HostsDialog.tsx:1750, :1986) so impossible on none-inbounds; no reality choice either.
4. compose_xhttp_host (share.py:242-259): resolves mode (host>inherit>inbound>auto), deep-merges extra (xmux replace, headers shallow — xhttp.py), back-fills downloadSettings path; cert param is **`fs`** (v2ray.py:27), base64 PEM, only when tls=="tls" — no `pcs` anywhere.
5. singbox.py:292 / clash.py:258 skip xhttp/kcp entirely and read only named keys via `.get` — new host fields are safe unless they alter existing `host_inbound` key values (security/tls changes do propagate).
6. UI gating is limited to `InboundType = {tag, protocol, network, tls, port?}` (DashboardContext.tsx:23-29) — no per-inbound reality/cert context reaches the dialog; richer gating needs API extension.
