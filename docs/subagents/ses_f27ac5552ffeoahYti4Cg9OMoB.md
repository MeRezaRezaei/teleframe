# Subagent report `ses_f27ac5552ffeoahYti4Cg9OMoB`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27b1f156ffeLXQzUpiOF4L0cx`
- title: Audit subscription templates (@explore subagent)
- started: 2026-09-25T11:29:16Z
- messages: 99
- tokens in/out/reasoning: 1013962/35559/33853

---

## Static audit result

I completed the next read-only steps. No files were changed, no tests were run, and the pre-existing dirty working tree was preserved.

### Confirmed new functional defect: mKCP domain truncation

**Severity:** Medium  
**Affected outputs:** V2Ray subscription links and V2Ray JSON

Flow:

1. `/home/me/Documents/projects/Marzban/app/xray/config.py:343-348` maps `kcpSettings.header.domain` to `settings["host"]` as a raw string.
2. `/home/me/Documents/projects/Marzban/app/subscription/share.py:372-376` treats that value as a collection and calls `random.choice()`.
3. When no database host override is present, a value such as `"kcp.host"` is treated as a character sequence, producing one character instead of the full domain.
4. `/home/me/Documents/projects/Marzban/app/subscription/share.py:405-410` then overwrites `host_inbound["host"]` with that truncated value.
5. V2Ray JSON generation passes it to `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py:917-943` and writes it to `kcpSettings.header.domain` at `:940-941`.
6. V2Ray link generation also passes the truncated value through `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py:112-127,226-238`.

Expected result:

```text
kcp.host
```

Actual result can be:

```text
k
```

This is reachable for a KCP inbound with a nonempty domain and an empty host override. Clash and Sing-box skip KCP at:

- `/home/me/Documents/projects/Marzban/app/subscription/clash.py:256-259`
- `/home/me/Documents/projects/Marzban/app/subscription/singbox.py:286-293`

The repository declares KCP supported for V2Ray in `/home/me/Documents/projects/Marzban/app/templates/v2ray/README.md:23-33`.

The current test `/home/me/Documents/projects/Marzban/tests_inbound_resolve.py:333-352` actually asserts the raw-string behavior, so it does not catch the incompatible downstream selection. The underlying KCP code predates the current working-tree changes and was not found in the prior audit notes; this is a pre-existing defect newly identified by this audit, not a duplicate of the prior renderer-support findings.

### Additional confirmed documentation drift

These are lower-severity but concrete code/documentation mismatches:

- **Clash README uses the wrong directory:**  
  `/home/me/Documents/projects/Marzban/app/templates/clash/README.md:42-51` instructs users to create `templates/v2ray`, while the configured paths are `clash/...` in `/home/me/Documents/projects/Marzban/config.py:54-55` and `/home/me/Documents/projects/Marzban/.env.example:35`. The example environment assignments also contain unmatched closing parentheses.
- **Sing-box README uses the wrong directory:**  
  `/home/me/Documents/projects/Marzban/app/templates/singbox/README.md:43-52` instructs users to create `templates/sing-box`, while the application and `.env.example` use `singbox/...`.
- **Clash HTTP settings example has the wrong shape:**  
  `/home/me/Documents/projects/Marzban/app/templates/clash/README.md:14-20` documents `http-opts` as a list, but the shipped `/home/me/Documents/projects/Marzban/app/templates/clash/settings.yml:1-7` and consumer `/home/me/Documents/projects/Marzban/app/subscription/clash.py:78-97` expect a mapping. Following the README can produce incompatible output or a `TypeError` when the code assigns `config["path"]` or `config["Host"]`.

### Not counted as new findings

- The Reality SID issue mentioned in older research is not active here: current code assigns to `host_inbound`, not the shared inbound.
- `SpiderX` casing is already documented in `/home/me/Documents/projects/Marzban/.superpowers/research-marzban-audit.md:18`.
- Optional-field omission in `crud.add_host` is present, but the only production caller constructs a minimal host; the full host-edit path uses `update_hosts`.
