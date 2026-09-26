# Subagent report `ses_f27876e04ffetmiqA2zYz0QgPf`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27a6a2dfffeD9MM9baOEriQPU`
- title: Compare findings to brain (@explore subagent)
- started: 2026-09-25T12:09:35Z
- messages: 44
- tokens in/out/reasoning: 396225/13497/15257

---

Audit complete. I used a conservative rule: a module-level “clean” sweep does not count as coverage of a distinct candidate unless the candidate behavior is explicitly named.

**Totals:** 2 already covered, 1 report-only duplicate, 13 potentially new.

| # | Candidate | Classification | `.brain` evidence |
|---:|---|---|---|
| 1 | `format_time_left` formatting/edge behavior | **Report-only duplicate** | Explicitly named in the Round 82 no-defect sweep as consistent: `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:1625` |
| 2 | `setup_format_variables` matrix for on-hold, unlimited, expired, and data-limit states | **Potentially new** | G62 directly covers only timezone-dependent expiry arithmetic and a future-expiry probe, not the full state matrix: `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:1397-1408`. Round 70 confirms template variables and no-crash behavior but not this matrix: `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:1347` |
| 3 | Numeric version regex plus `_cmp_ver` behavior | **Already covered** | G20 documents the regex as numeric-only, validates comparator equivalence, and records malformed-version divergence as unreachable: `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:450-452` |
| 4 | v2rayNG `reverse=True` routing path | **Already covered** | G19 directly tests v2rayNG `1.8.28(reverse)` and its three-way version gate: `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:428-429` |
| 5 | Empty `user_agent_list` causing `choice([])` | **Potentially new** | G56 covers enabled UA generation and `random_user_agent=False`; it does not cover an empty UA list: `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:1217-1239` |
| 6 | Mux enablement/suppression parity across Clash, sing-box, V2Ray, and Outline | **Potentially new** | G8 covers only XHTTP’s forced `mux_enable=False`: `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:191-205`. G61 checks sing-box builders, while Round 85 is only a broad module sweep: `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:1257`, `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:1650` |
| 7 | Clash Meta dropping VLESS `flow` for KCP | **Potentially new** | G14 covers flow handling in `XRayConfig.include_db_users`, not the Clash renderer: `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:318-327`. Round 85 calls Clash only “thin data-shaping, clean”: `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:1650` |
| 8 | Outline duplicate-remark handling | **Potentially new** | Round 61 says Outline is header-free/upstream-identical, not that remark de-duplication was checked: `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:1257`. Round 85 is only a broad renderer sweep: `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:1650` |
| 9 | Apparently unused `validate_extra_against_inbound` helper | **Potentially new** | Existing XHTTP goals explicitly cover `resolve_xhttp_mode` and `merge_xhttp_extra`, not this validator: `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:192`, `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:222`. Round 83 similarly names only merge semantics and isolation: `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:1626` |
| 10 | Subscription HTML QR/CDN and status-gated links | **Potentially new for the distinct QR/CDN lead** | G65 directly covers only `now().timestamp()`/`remaining_days`: `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:1446-1460`. Round 70 mentions status-enum equality and general HTML coverage, but not QR generation, the CDN dependency, or QR availability: `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:1347` |
| 11 | V2Ray share links omitting Reality ALPN | **Potentially new** | G9 covers XHTTP download-side ALPN normalization and explicitly says Reality has no XHTTP `tlsSettings`; it does not cover ALPN in VLESS/VMess/Trojan Reality share links: `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:211-225` |
| 12 | sing-box’s `tls or tls != 'none'` flow condition | **Potentially new** | No candidate-specific record. Round 85 only states that the sing-box renderer was broadly clean: `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:1650` |
| 13 | Comma-separated port handling differs by renderer | **Potentially new** | The Round 85 split-index sweep addresses JWT and the separate gRPC family, not subscription ports: `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:1650`. G72 is likewise specific to `get_grpc_multi`: `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:1627-1647` |
| 14 | `use_sni_as_host` subscription behavior | **Potentially new** | Its only recorded occurrence is unrelated DB-default persistence when the field is omitted: `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:1625` |
| 15 | Empty/zero request-host fallback | **Potentially new** | No candidate-specific generation record. G8 drives the real host seam, but its evidence names pinning, XHTTP mux suppression, and extra formatting—not empty-host behavior: `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:200-205` |
| 16 | Bare string host passed directly to `random.choice` | **Potentially new** | No candidate-specific record. Round 82’s `use_sni_as_host` mention is persistence-only, and the module clean sweep does not discuss this input-shape issue: `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:1625`, `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:1650` |

### Bottom line
The strongest non-duplicate follow-ups are:

1. Empty `user_agent_list`.
2. `validate_extra_against_inbound` reachability.
3. Reality share-link ALPN handling.
4. Bare-string and empty request-host handling.
5. Cross-renderer mux, port, and remark parity.

No files were modified, and no tests, Git operations, network operations, or validation scripts were run.
