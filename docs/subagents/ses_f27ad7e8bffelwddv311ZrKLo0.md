# Subagent report `ses_f27ad7e8bffelwddv311ZrKLo0`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27af11b6ffeD3PYvvjs5b646f`
- title: Audit Xray config generation (@explore subagent)
- started: 2026-09-25T11:28:00Z
- messages: 60
- tokens in/out/reasoning: 407587/18790/29897

---

Continued the read-only audit to completion. No files were modified, and no tests or external commands were run.

## Confirmed Findings

### 1. Scalar inbound host is selected as one random character

- **Location:** `/home/me/Documents/projects/Marzban/app/xray/config.py:343-354`
- **Location:** `/home/me/Documents/projects/Marzban/app/subscription/share.py:361-376`
- **Flow:**
  - KCP stores `header.domain` directly as a string.
  - HTTP/H2/H3 stores `httpSettings.host` without normalizing strings to lists.
  - `share.py` calls `random.choice(req_host_list)`.
  - Python selects one character when the value is a string.
  - The selected value is then written into the subscription host at `/home/me/Documents/projects/Marzban/app/subscription/share.py:405-420`.
- **Impact:** Default KCP and HTTP-family subscriptions can contain values such as `"k"` or `"."` instead of the configured hostname, producing invalid Host/SNI/format substitutions and failed client connections.
- **Reachability:** The public subscription routes call the generator at `/home/me/Documents/projects/Marzban/app/routers/subscription.py:88-130` and `:256-291`. The default host created at `/home/me/Documents/projects/Marzban/app/db/crud.py:52-65` has no host override, so the scalar inbound value is used.
- **Test gap:** `/home/me/Documents/projects/Marzban/tests_inbound_resolve.py:333-352` explicitly asserts the scalar KCP value, but no test drives scalar resolution through `process_inbounds_and_tags` and checks the rendered subscription.
- **Deduplication:** No matching report was found; the existing G12/G14 work only covered branch behavior and static assembly.

### 2. `raw` transport loses XTLS flow during live user updates

- **Location:** `/home/me/Documents/projects/Marzban/app/xray/config.py:444-456`
- **Location:** `/home/me/Documents/projects/Marzban/app/xray/operations.py:169-181`, `:215-227`
- **Location:** `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py:350-355`, `:482-487`, `:1205-1217`
- **Flow:**
  - Restart-generated configs retain `flow` for `tcp`, `raw`, and `kcp`.
  - V2Ray subscription generation also retains `flow` for `raw`.
  - Live `add_user` and `update_user` operations set `account.flow = XTLSFlows.NONE` whenever the network is not `tcp` or `kcp`.
  - User create/update routes invoke those operations at `/home/me/Documents/projects/Marzban/app/routers/user.py:89` and `:150-151`.
- **Impact:** A VLESS user with XTLS Vision on a TLS/reality `raw` inbound can have a subscription that advertises Vision while the live Xray API has the flow removed. A restart can restore the static-config flow, making behavior dependent on which path last updated the user.
- **Reachability:** Any active user assigned to a `raw` inbound with a non-empty flow and TLS/reality.
- **Test gap:** `/home/me/Documents/projects/Marzban/tests_config_assembly.py:270-369` tests static flow filtering but contains no `raw` case and does not exercise `/home/me/Documents/projects/Marzban/app/xray/operations.py`.
- **Deduplication:** No exact prior finding; this is distinct from the previously documented XHTTP and gRPC issues.

### 3. Duplicate inbound tags are accepted and then resolved inconsistently

- **Location:** `/home/me/Documents/projects/Marzban/app/xray/config.py:127-141`
- **Location:** `/home/me/Documents/projects/Marzban/app/xray/config.py:365-371`
- **Location:** `/home/me/Documents/projects/Marzban/app/xray/config.py:373-376`
- **Location:** `/home/me/Documents/projects/Marzban/app/xray/config.py:430-431`
- **Flow:**
  - `_validate` says tags must be unique but only checks presence and commas.
  - `inbounds_by_tag` keeps the last duplicate.
  - `get_inbound()` returns the first raw duplicate.
  - `include_db_users()` uses the resolved protocol list but appends clients through `get_inbound()`, so different duplicate entries can target the wrong raw inbound.
  - Subscription ordering uses `inbounds_by_tag`, selecting the last duplicate instead.
- **Impact:** A sudo-admin config update can associate users/clients with the wrong duplicate inbound, omit expected users, or produce inconsistent subscription routing. If Xray enforces unique tags, the subsequent core restart may also fail.
- **Reachability:** `/home/me/Documents/projects/Marzban/app/routers/core.py:111-131` accepts the config payload and restarts the core without a duplicate-tag check.
- **Test gap:** `/home/me/Documents/projects/Marzban/tests_inbound_resolve.py:813-861` covers missing tags and comma tags, but not duplicate tags or duplicate-tag assembly.
- **Deduplication:** No exact prior report found.

### 4. Malformed inbound shapes become uncaught 500 errors

- **Location:** `/home/me/Documents/projects/Marzban/app/xray/config.py:134-145`
- **Location:** `/home/me/Documents/projects/Marzban/app/routers/core.py:116-119`
- **Flow:**
  - `_validate()` calls `.get()` on every inbound/outbound entry without checking that it is a dictionary.
  - `_resolve_inbounds()` indexes `inbound["protocol"]` without validating its presence.
  - The core-config route catches only `ValueError`.
  - A list/string inbound entry causes `AttributeError`; a tagged inbound without `protocol` causes `KeyError`.
- **Impact:** A malformed sudo-admin config request returns 500 instead of a controlled 400 validation response.
- **Reachability:** The route constructs `XRayConfig(payload)` directly.
- **Test gap:** Existing validation tests cover only missing containers, missing tags, and comma-containing tags.
- **Deduplication:** Distinct from the already report-pooled `modify_core_config` no-rollback issue.

## Scope Decisions

- The host-cache replacement at `/home/me/Documents/projects/Marzban/app/xray/__init__.py:36-76` is non-atomic, and `DictStorage` refreshes only an empty mapping at `/home/me/Documents/projects/Marzban/app/utils/store.py:45-87`. This is a plausible concurrent subscription/cache race, but I did not promote it without a deterministic concurrent execution proof.
- Stale `ProxyInbound` rows after config replacement remain unconfirmed as a defect; the behavior may be intentional persistence.
- Existing `API_INBOUND` short-circuit behavior is explicitly covered by `/home/me/Documents/projects/Marzban/tests_inbound_resolve.py:890-899` and was not treated as a new defect.
- Standing brain governance at `/home/me/Documents/projects/Marzban/.brain/verbatim-report.md:82-88` and `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:1626-1666` keeps Xray process-coupled areas report-only. I did not create a new brain goal or modify `.brain`; findings involving `operations.py`/core runtime should remain report-only unless that scope is explicitly changed.
