# Subagent report `ses_f31165cb3ffemRGYhFLrvp87uS`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: GOAL 24 health probe-key auth (@general subagent)
- started: 2026-09-23T15:36:53Z
- messages: 28
- tokens in/out/reasoning: 76540/19238/0

---

Done. Summary:

**Route split (chosen).** Two distinct surfaces, no conditional behavior in one handler — the public liveness closure is trivially provable non-leaking (`Http::assertNothingSent`), and the keyed detailed probe reuses the untouched `HealthController` under a light `RequireProbeKey` middleware matching the `GuardFrontendManifest` house style.

**Public shape:** `/api/health` returns `{"status":"ok"}` always, **no probing** (cheap liveness, consistent 200, keys ignored).

**Keyed:** `/api/v1/health` via `X-Probe-Key` header or `?key=` (curl). Unconfigured (`null`/empty) → 404 (feature off); wrong/missing → 401 (constant-time `hash_equals`); correct → full HealthController payload with honest 200/503 contract.

**Tests added** (`HealthProbeKeyTest`, 6): public liveness exact-body + nothing-sent; public ignores missing/wrong header/query; correct key → detailed payload (int counts ≥0, stubbed); store down → 503 with `failing[]`; wrong/missing key → 401; key unconfigured → 404 + public still 200. Existing contracts re-pointed to the keyed route (key set in `setUp`); dead `LawController::health()` removed.

**api/v1/health treatment:** became the keyed monitoring surface (replaces `LawController::health`).

**env:** `LAWSEARCH_PROBE_KEY=` + comment block; `'probe_key' => env(...)` in `config/lawsearch.php`.

**Delta:** 267 → 273 (271 passed, 2 skips, 0 failures). Pint 0, phpstan 0. Live stores untouched — no write paths touched, all probes `Http::fake`d, public path asserts zero HTTP egress.
