# Subagent report `ses_f27b1f156ffeLXQzUpiOF4L0cx`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27bf3856ffeZ9pQqIupkFplrz`
- title: Audit frontend and templates (@explore subagent)
- started: 2026-09-25T11:23:09Z
- messages: 109
- tokens in/out/reasoning: 728065/27974/21627

---

## Strongest new finding

**KCP `header.domain` is truncated to one random character in `v2ray-json` subscriptions.** A KCP inbound with a non-empty `kcpSettings.header.domain` and an empty per-host `host` reproduces the issue: `/home/me/Documents/projects/Marzban/app/xray/config.py:343-348` stores the domain as a scalar, the default host resolves to `[]` (`app/db/crud.py:52-66`, `app/xray/__init__.py:45-53`), and `app/subscription/share.py:372-376` applies `random.choice()` to that scalar; the selected character is emitted as `kcpSettings.header.domain` by `app/subscription/v2ray.py:1118-1119,940-941`. The existing test only checks the raw parser value (`tests_inbound_resolve.py:333-352`), so it misses the downstream corruption. Normalize the KCP domain to the same list-based invariant as other transports and add an end-to-end `v2ray-json` regression test.

The XHTTP `"none"` mismatch was not included: it is already documented in `docs/xhttp_knowledge_base.md:46-49` and `docs/xhttp-doc-drift-audit.md:26,72`. No files were changed and no runtime commands were run; the conclusion is based on read-only source inspection.
