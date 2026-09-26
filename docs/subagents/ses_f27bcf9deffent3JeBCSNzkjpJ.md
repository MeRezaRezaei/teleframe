# Subagent report `ses_f27bcf9deffent3JeBCSNzkjpJ`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27bf3856ffeZ9pQqIupkFplrz`
- title: Read goal exclusion ledger (@general subagent)
- started: 2026-09-25T11:11:06Z
- messages: 11
- tokens in/out/reasoning: 90364/4243/11023

---

## 1. Highest completed goal

**Goal 72** is the highest completed goal. The report declares all G1–G72 done, and G72 is the final numbered card: `.brain/verbatim-report.md:3-4`, `.brain/verbatim-report.md:77`.

- G2 is intentionally **voided, not failed**.
- G28 is a historical “NO OTHER GOAL” stop marker, not an implementation card.
- Some `[ ]` boxes remain stale in `verbatim-goals.md` despite complete evidence and the report’s `[x]`; the 2026-09-25 report is the completed-goal authority.

## 2. Deduplicated catalogue

### Completed/carded surfaces

#### Foundation and documentation — G1–G7

- **G1:** GitHub production-safety guard; production/tag push allowlist, pre-push hook, identity correction, and safety documentation.
- **G2:** Reverse-tunnel monitoring/subscription handshake; voided under the lab-only rule, with only the already-verified local control-plane result retained.
- **G3:** Eight local suites; baseline **38 passed / 0 failed**; `setuptools<81` compatibility pin and reusable test command.
- **G4:** App deprecation cleanup: 48 warnings to four third-party warnings; 17 app-originated warnings to zero; lifecycle, UTC, Pydantic, and SQLAlchemy modernization.
- **G5:** Retire the self-modifying `patch_operations.py`; documented decision, deletion, byte-identity check, compile, and regression suite.
- **G6:** XHTTP docs/code drift audit and correction, including security enum, certificate pinning, PCS encoding, and migration-location claims.
- **G7:** Phantom XHTTP terminology purge across governance files and historical plans, preserving history through correction annotations.

#### Test-surface expansion — G8–G24

- **G8:** 13 tests for effective security, certificate pinning, fallback certificates, reality/none suppression, and XHTTP mux suppression.
- **G9:** 27 tests for `compose_xhttp_host`: ALPN normalization, verify certificates, mode/path fallback, and download-extra inheritance.
- **G10:** 21 tests for user status transitions, next plans, reminders, webhook gates, and on-hold activation.
- **G11:** 51 model-contract tests for user, template, proxy, format-variable, enum, and pattern validation.
- **G12:** 49 inbound-resolution tests covering transports, fallback, reality keys, XHTTP precedence, recursive merge, validation, and API routing.
- **G13:** 21 notification tests covering dispatch, queue gates, backoff, webhook batching, secrets, payload encoding, and Telegram report text; exposed the future-queue spin.
- **G14:** 20 configuration assembly/generation tests covering source forms, accessors, serialization, copying, and DB-user assembly.
- **G15:** 30 user-CRUD tests; exercised the previously hidden 224-warning DB deprecation backlog and recorded reset/on-hold deviations.
- **G16:** DB-layer naive-UTC helper; removed the 224-warning `models.py`/`crud.py` backlog without changing naive-column semantics.
- **G17:** Final near-zero sweep for `helpers.py` and the Goal-15 test fixtures.
- **G18:** Absolute live-app `utcnow` sweep, including remaining jobs, JWT, templates, notifications, and sharing code; frozen migration excluded.
- **G19:** 43 subscription-router tests covering auth, revocation, legacy fallback, all UA/version gates, info, usage, and explicit client types.
- **G20:** Removed remaining `utcfromtimestamp`, `LooseVersion`, and warning suppression; custom version comparator behavior checked against 16 edge cases.
- **G21:** 24 usage/reset-job tests covering DB retry, hourly buckets, coefficients, aggregation, user usage, and reset cooldown; identified the unreachable reset-time `add_user`.
- **G22:** 48 report-dispatch tests covering ten `app/utils/report.py` functions, notification flags, threshold maps, and 13 Discord builders.
- **G23:** Pydantic JSON/nullable deprecation cleanup in `ProxyHost`; final deprecation saga reached true zero in app code.
- **G24:** Bounded notification-drain budget; 10 tests prove all-future queues terminate and are requeued at most once per pass.

#### API and data-integrity contracts — G25–G37

- **G25:** 45 admin-user HTTP tests; surfaced omitted-proxies corruption and active-next mutate-then-404 defects.
- **G26:** Omitted `proxies` now rejects before commit, matching explicit `{}`; no broken row.
- **G27:** Active-next checks for a plan before applying it; no mutation followed by 404.
- **G28:** Three deliberate no-goal extraction passes and historical stop marker.
- **G29:** Corrected username rejection text to the actual allowed charset.
- **G30:** Synchronized all four Telegram username prompts with the corrected text.
- **G31:** Guarded falsy `get_x25519` results, converting no-match/`{}` crashes into the sibling-consistent reality `ValueError`.
- **G32:** Replaced wall-clock proximity with a deterministic frozen-default assertion; recurring notification timestamp flake resolved.
- **G33:** Bounded `UserTemplate.name` to the documented 64 characters across inherited create/modify/response models.
- **G34:** Unknown user-template inbound tags now reject with HTTP 400 before mutation; 20 real-router tests added.
- **G35:** `POST /api/node` now persists `usage_coefficient`; 16 real-router tests added.
- **G36:** Admin PUT now persists `is_sudo=false` and explicit-null Telegram/Discord clears; 33 router tests added.
- **G37:** Explicit client-type subscription fetches now record the same UA/timestamp state as UA-dispatch fetches.

#### Jobs, singleton rows, partial updates, and xray parity — G38–G55

- **G38:** Periodic reset captures prior limited status and re-adds the user to xray; three reset-job contracts updated.
- **G39:** Expired-user range semantics fixed; nine tests cover lower-only, upper-only, both, neither, delete, and no-match behavior.
- **G40:** Six test-only contracts for `record_node_usages`, including exact System/NodeUsage accumulation, zero-stat no-op, and disable-gate behavior.
- **G41:** Telegram `/usage` now includes the `on_hold` status emoji; six handler tests.
- **G42:** Empty System row is safe in `/api/system`, and usage recording bootstraps then accumulates it; eight tests.
- **G43:** Telegram System/Cancel rendering tolerates a missing System row; three tests.
- **G44:** Omitted `next_plan` is preserved during partial user edits; explicit null/replacement still clear or replace it; four tests.
- **G45:** Corrected inverted `add_remaining_traffic` behavior and added an over-limit clamp contract.
- **G46:** Empty TLS table returns an empty certificate rather than a 500; three tests.
- **G47:** Missing JWT singleton is securely generated and persisted; three tests include real token mint/decode.
- **G48:** Omitted node status no longer re-enables a disabled node or schedules reconnect; three tests.
- **G49:** Notification webhook HTTP calls now have finite `(10, 30)` timeout; three tests include exception/backoff behavior.
- **G50:** Unlimited users with carry-over plans no longer raise `TypeError`; three direct/route tests.
- **G51:** Global reset now resets users across all owners and ownerless users; two tests.
- **G52:** Sole-sudo self-demotion is rejected; multi-sudo resignation remains allowed; one new test plus the flipped old contract.
- **G53:** Telegram subscription revocation now pushes the active/on-hold user update to xray; 11 tests.
- **G54:** Bulk expired deletion and autodeletion now remove each deleted user from xray; three tests.
- **G55:** Telegram edits of on-hold users now push the updated live configuration; 10 tests.

#### Delivery, session, and security families — G56–G61

- **G56:** Clash/Clash-Meta random UA now writes `headers`; four direct and real-generation tests.
- **G57:** V2ray `http_config` now guards plural headers and deep-copies settings, eliminating the custom-template crash and cross-host leakage; six tests.
- **G58:** Discord webhook delivery now has a finite `(10, 30)` timeout and real exception coverage; four tests.
- **G59:** `connect_node` fetches its node list inside the live DB session, closing the pool leak; two GC-independent tests.
- **G60:** Core/node WebSocket log routes release their DB sessions before streaming; four socket-lifetime tests.
- **G61:** Removed the hardcoded subscription-signing fallback key; seven forgery/revocation tests close the source-reversible token attack.

#### Timezone, reminder, retry, reset, and render families — G62–G72

- **G62:** Subscription expiry display is host-TZ invariant; two tests.
- **G63:** Expiration-day reminders are host-TZ invariant; three tests.
- **G64:** Telegram user-info timestamps correctly convert stored UTC before local relative-time display; three tests.
- **G65:** Subscription page’s `now().timestamp()` is host-TZ invariant; three tests.
- **G66:** On-hold auto-activation is host-TZ invariant; four tests.
- **G67:** `NOTIFY_IF_DAYS_LEFT_REACHED=False` now suppresses both dispatch and reminder; the old locking test was flipped.
- **G68:** Partial multi-webhook success retries only failed destinations; five standalone scenarios plus the old any-success contract flip.
- **G69:** Global reset writes a replacement cadence-anchor log; four standalone scenarios plus the old zero-log assertion flip.
- **G70:** `fire_on_either=False` now fires across sequential limited-then-expired review passes without repeated status churn; five standalone scenarios.
- **G71:** `NextPlanModel.data_limit` now matches the DB’s non-null contract, preventing create 409 mislabels and modify 500s; five standalone scenarios.
- **G72:** Missing-`|` multi-mode gRPC paths no longer raise `IndexError` and abort v2ray rendering; five standalone scenarios.

### Exhausted or clean-tested pools

These were examined and ruled non-cardable, coupled, unreachable, safe, or already covered:

- **Rounds 26–28:** historical no-goal pool included username text, template-name bound, x25519 behavior, and reset `add_user`; later concrete findings supersede that ruling as **G29–G33 and G38**. `AdminModify.is_sudo` remains required-by-design.
- **Round 37:** `partial_update_admin` null-clear concern is unreachable through HTTP; no PATCH route exists, and CLI sentinels use semantics compatible with its guards.
- **Round 47:** simultaneous `fire_on_either` behavior, reset-strategy behavior, produced Telegram callback mapping, post-GetDB rollback no-ops, and truthy `usage_coefficient=0.0` contract were clean. G70 later addressed only the distinct sequential-condition defect.
- **Round 58:** xray-push parity was initially considered complete, but later concrete gaps became G53–G55. The old “complete” ruling must not be reused.
- **Round 61:** Sing-box HTTP/WS/http-upgrade builders, Clash/V2ray post-fix shapes, and Outline rendering were clean; no remaining header-shape family.
- **Round 62:** unreachable `account_model` exception handling, guarded usage-percent division, internally consistent user update/reset paths, unreachable System edge arithmetic, dashboard coverage, node gRPC mocking, and black drift were ruled below the bar.
- **Round 64:** all public-IP, Xray HTTP/gRPC, log-fetch, TCP-probe, notification, Discord, and Telegram network waits were bounded. Only the local Xray CLI subprocess was reserved.
- **Round 67:** async-task creation, thread/executor termination, APScheduler overlap, and log-resource cleanup were examined; `GetBG` is dead hygiene and the node-log deletion race is a low-impact defensive concern.
- **Round 69:** subscription auth behavior, `_from_7` compatibility, admin password-reset checks, date validation, secret generation, deterministic portal UUID bases, and task exception isolation were clean. CORS was explicitly pooled.
- **Round 70:** user usage aggregation, duplicate-create rollback/409 handling, upload absence, core interaction, and template variables were clean. Orphan usage-log rows and Telegram temp-file leakage were classified as hygiene.
- **Round 82:** usage aggregation, `get_users` filters, admin/system/user-template routers, Telegram next-plan routing through the shared CRUD boundary, remaining `share.py`, and zero-division guards were swept.
- **Round 83:** node router/models, core router, home router, crypto/store/system/response utilities, and XHTTP merge semantics were swept; only the standing pools remained.
- **Round 85:** JWT split access, core/system models, dependencies, renderer filters, dashboard build tooling, and all `split()[N]` sites were swept. The JWT split is signature-gated; the others are safe or coupled.
- **Round 86:** Telegram filters/keyboard/shared utilities, Discord reporting, Xray configuration, operations, node, and core were swept. Remaining Xray runtime/process coupling is report-pooled.
- **Round 87:** `add_node`’s background task was empirically safe after request-session teardown; migrations were checked for schema drift; 42 migration scripts and all **129 app Python files** were declared exhausted.
- **Dead historical candidates:** nonexistent `app/discord/site_links.py` and `validators.py`; the “node.py Pydantic” candidate; a hypothetical stale-tag crash defeated by the computed `User.inbounds` property.

## 3. Latest evidence and recurring selection rules

### Latest verification

- G72’s canonical run: **633 passed, 0 failed, 35 subtests, 4 third-party warnings, 23.23 seconds**; `py_compile` clean (`.brain/verbatim-goals.md:1643-1647`).
- The 2026-09-25 report repeats **633/0/35**, app-code deprecation warnings at zero, and no git/node/remote operations (`.brain/verbatim-report.md:79-80`).
- Rounds 85–87 were three genuine empty passes, reaching **3/3**, followed by the verbatim-vs-reality double check (`.brain/verbatim-goals.md:1650-1668`).
- G68–G72 scenario files are explicitly standalone/non-pytest-collected; each has direct-run pass evidence separate from the canonical 633-test gate.

### Recurring Goal N+1 rules

1. The plugin goal remains the single static infinite anti-stop goal; dynamic findings are numbered cards.
2. Select only a real, reachable defect family; dead code, cosmetic drift, safe no-ops, impossible inputs, upstream-identical behavior, pure coverage, and process-coupled surfaces do not qualify.
3. One defect family per goal, with an explicit RED/reproduction or probe where possible.
4. Scan the full permitted site surface, including prior clean surfaces re-opened under a genuinely fresh angle.
5. Extraction is research-only: return the card; do not implement or edit the ledger. The orchestrator independently verifies all work.
6. Preserve lab-only scope: no Server Seven/node/remote/production operations and no git operations in these cycles.
7. A blank/failed dispatch does not count as an empty pass; only a completed no-goal extraction advances the counter.
8. Stop only after three consecutive genuine empty passes plus a verbatim-vs-reality double check, then produce the report and wait.
9. The standing report pool is not to be re-extracted merely because it remains visible.

## 4. Incompletely closed or reserved-but-banned candidates

### Still intentionally reserved

- `modify_core_config` write-then-restart without rollback.
- CORS wildcard plus credentials.
- Dead `GetBG`.
- Orphan user-usage-log rows after user deletion.
- Renderer-only `strftime` and remaining Telegram/Discord display-TZ formatting sites.
- Deliberate Black rerun/cosmetic formatting.
- Naive `astimezone` site in dependencies.
- Loose “3 to 32 characters” username-length wording; the charset defect itself is closed.
- Local Xray CLI subprocess without a timeout.
- Process-coupled Xray/node/core operations.
- The prohibited Server Seven family.
- Node-log deletion-during-watch defensive race.
- Telegram temp-file leak on a non-Telegram exception.
- AIogram-coupled Telegram globals and dashboard/process-coupled tooling.
- `UserTemplate.name` and `get_x25519` appear in the report’s pool note, but both are already closed by **G33** and **G31**, respectively; they must be rejected as duplicates.
- Xray session work is only partially represented by the exclusions: the local DB-session leak/pinning family is closed by G59–G60, while only remote/process-coupled Xray behavior remains banned.
- TZ arithmetic is closed by G62–G66; only renderer/display conversion sites remain explicitly reserved.
- Username handling is closed for the actual charset by G29–G30; only the loose length wording remains banned.

`nmem-skill-used: brain`
