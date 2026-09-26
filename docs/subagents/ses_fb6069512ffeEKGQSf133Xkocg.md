# Subagent report `ses_fb6069512ffeEKGQSf133Xkocg`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fb69cf1e6ffe11sDI0srMP340r`
- title: Review Task 7 (spec+quality) (@general subagent)
- started: 2026-08-28T20:04:37Z
- messages: 6
- tokens in/out/reasoning: 21343/13797/0

---

**Verdict: Approved** — faithful, high-quality implementation of the brief; the two Important findings are plan-mandated schema gaps, both honestly disclosed by the implementer, and should be routed to the planner rather than blocking this task.

### Spec Compliance

**Step 1 (schema + defaults)** — Implemented verbatim. `xhttp_mode: z.string().nullable()`, `allow_certificate: z.boolean().nullable()`, and the full nested `xhttp_settings` object match the brief's snippet field-for-field (HostsDialog.tsx:189–212 in the diff). `handleAddHost` initial values match the brief's literal (HostsDialog.tsx:389–401). Empty-string/object stripping before submit is implemented (`cleanNullableString`/`cleanRecordForSubmit`/`cleanXhttpSettingsForSubmit`, HostsDialog.tsx:287–336) and applied per-inbound in `handleFormSubmit` (HostsDialog.tsx:884–904).

**Step 2 (controls)** — All present, gated on `inbound?.network === "xhttp"` (HostsDialog.tsx:423):
- Mode `Select` with the five options, `inherit` localized via `mode.inherit` (HostsDialog.tsx:450–463) ✓
- "Advanced XHTTP" nested accordion (HostsDialog.tsx:467–488) with `xPaddingBytes` (placeholder `100-1000`), four `sc*` TextFields, `noGRPCHeader`/`noSSEHeader` Switches via `Controller`, exactly six xmux TextFields, download block (address/port/security select tls+reality/locked path via `DownloadPathField` with `isReadOnly` + `dlPathLocked` label/serverName+alpn under `tlsSettings`) ✓
- All five `info.*` popovers present, matching the brief's mandated topics ✓
- Cert Switch gated `inbound?.tls === "tls"` — all transports, reality excluded, matching the brief's wording "inbound security is tls" (HostsDialog.tsx:784). Correct interpretation; the report's transparency here is a plus.
- No threading needed: I verified `InboundType` declares both `network: string` and `tls: string` (DashboardContext.tsx:26–27), so the existing per-tag inbound lookup the gating reuses is real.

**Step 3 (locales)** — 15 flat keys added to all four files with identical key sets (verified key-by-key: en.json:85–99, fa.json:91–105, ru.json:85–99, zh.json:85–99); all 15 keys are referenced in the component. Flat dot-keys instead of the brief's nested object matches the files' existing convention (all surrounding keys are flat) — correct adaptation, not a deviation. fa/ru/zh are genuine translations, not English copies.

**Step 4/5 (build + commit)** — ⚠️ Build green claimed, not re-run per instructions. Commits match the brief's file list; the extra `aa78f51` is separately messaged and disclosed.

**Extra:** `tsconfig.json`/`vite.config.ts` env-hardening commit (judged below). Necessary load normalization (`normalizeXhttpSettings`, HostsDialog.tsx:862–873) — a correct addition required to make the brief's strict schema coexist with API ints/nulls.

**Missing:** none functional. The only brief omission is `headers`, inherited from the plan (see Important #1).

### Strengths
- Clean normalize-on-load / clean-on-submit separation with typed helpers derived from the zod schema (HostsDialog.tsx:222–336) — no duplicated ad-hoc cleaning at call sites.
- `false ?? null` nullish handling preserves explicit `false` for `noGRPCHeader`/`noSSEHeader` (HostsDialog.tsx:326–327) — subtle and right.
- Submit-side gating nulls stale values for non-xhttp/non-TLS inbounds (HostsDialog.tsx:893–900), so hosts moved between inbound types don't carry dead config to the API.
- `DownloadPathField` isolates the `form.watch` re-render to a tiny component instead of the whole accordion (HostsDialog.tsx:353–366).
- Exceptionally honest reporting: the headers gap, gating interpretation, and record stringification were all disclosed with mechanics I independently verified as accurate (zod strips unknown keys; `Union[int, str]` confirmed at app/models/proxy.py:144–171; the six xmux keys exactly match `XHTTPXMUX`'s fields).

### Issues

#### Critical (Must Fix)
None.

#### Important (Should Fix)
1. **`xhttp_settings.headers` silently deleted on dashboard save (plan-mandated).** The brief's zod schema (task-7-brief.md:18–37, copied verbatim at HostsDialog.tsx:191–212) is a closed object omitting `headers`, which exists in the Task 1 contract (app/models/proxy.py:172). Since `zodResolver` returns parsed data, any headers set via API are stripped the next time an admin saves hosts from the dashboard — silent data loss. Not the implementer's error, but it's a real trust defect in the shipped feature. Cheap fix: add `headers: z.record(z.string()).nullable()` to the schema and pass it through normalize/clean (no UI needed). Route to the planner for fix-or-accept before merge.
2. **Record-typed pass-through fields are stringified on load (plan-mandated).** `z.record(z.string())` (brief-mandated) forced `normalizeRecord`'s `String(value)` coercion (HostsDialog.tsx:243–259): booleans in a hand-set `sockopt` become `"true"` strings, and any nested object would degrade to `"[object Object]"` on a save round-trip. Practical blast radius is narrow (fields set outside the dashboard only; `sockopt` is `Optional[dict]` with no content validation server-side, so mangled values flow into xray config), but it's mutation of user data. Same routing: `z.record(z.unknown())` + value-preserving clean would fix it. Disclosed accurately in the report.

#### Minor (Nice to Have)
1. **tsconfig/vite commit `aa78f51` (out-of-brief, disclosed).** Evaluated from content: `typeRoots: ["./node_modules/@types"]` resolves relative to app/dashboard and is behavior-identical on standard setups (deps installed locally via `npm ci`); it would only diverge under hoisted/monorepo installs where a local `node_modules/@types` doesn't exist — latent caveat, low risk for this repo. `tsconfigPaths({ root })` pinned to the config's own directory is explicit and correct. Justified, cleanly separated, honest. ⚠️ The "pre-existing failure, verified via stash" claim is not verifiable from the diff.
2. Indentation drift on the `use_sni_as_host` `<FormControl>` line (diff line 839, one extra space vs. the file's column) — cosmetic; tsc/vite don't check it.
3. fa locale uses "اینباند" for inbound where the existing fa file convention is "ورودی" (fa.json:84), and "ارثبردن" is missing a ZWNJ — consistency polish only.
4. `sc*`/xmux fields use raw field names as placeholders/labels (`placeholder={field}`, HostsDialog.tsx:551, 639) rather than localized labels — brief only asked for TextFields, so compliant, but unpolished.
5. `name as any` cast in `DownloadPathField` and `host: any` in the reset normalization (HostsDialog.tsx:355, 865) — pragmatic, could be typed.

### Assessment
**Task quality:** Approved
**Reasoning:** The implementation matches the brief verbatim where mandated (schema, defaults, all controls, gating, locales, empty-value stripping) and adds exactly the load-normalization layer the strict schema required — nothing more beyond the disclosed, defensible env commit. The two Important findings both trace to the plan's own zod schema (headers omission; string-typed records), were proactively and accurately disclosed by the implementer, and have trivial fixes that belong in a planner-routed follow-up, not a rework of this task. ⚠️ Residual trust rests on the reported-green build gate, which per review instructions was not re-run.
