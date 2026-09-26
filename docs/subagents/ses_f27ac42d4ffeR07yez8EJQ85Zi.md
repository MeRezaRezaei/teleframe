# Subagent report `ses_f27ac42d4ffeR07yez8EJQ85Zi`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27b1f156ffeLXQzUpiOF4L0cx`
- title: Verify core settings candidate (@explore subagent)
- started: 2026-09-25T11:29:21Z
- messages: 20
- tokens in/out/reasoning: 78914/6865/7293

---

## Verdict: suspected bug is invalid

Core Settings sends a **valid JSON request**, not form-encoded or double-encoded data. No new user-visible defect is present.

### Exact data flow

- `JsonEditor` exposes `onChange` as a string and wires `onChangeText` directly to it:
  - `/home/me/Documents/projects/Marzban/app/dashboard/src/components/JsonEditor/index.tsx:8-18`
- That string goes directly into React Hook Form’s `config` field and then `updateConfig(config)`:
  - `/home/me/Documents/projects/Marzban/app/dashboard/src/components/CoreSettingsModal.tsx:143-149`
  - `/home/me/Documents/projects/Marzban/app/dashboard/src/components/CoreSettingsModal.tsx:200-202`
  - `/home/me/Documents/projects/Marzban/app/dashboard/src/components/CoreSettingsModal.tsx:240`
  - `/home/me/Documents/projects/Marzban/app/dashboard/src/components/CoreSettingsModal.tsx:257-262`
- The context forwards the same string as the `PUT` body:
  - `/home/me/Documents/projects/Marzban/app/dashboard/src/contexts/CoreSettingsContext.tsx:32-36`
- `/api/` base URL and bearer authorization are added normally:
  - `/home/me/Documents/projects/Marzban/app/dashboard/src/service/http.ts:4-19`
  - `/home/me/Documents/projects/Marzban/config.py:24-26`

### ofetch 1.3.3 is definitive

The lockfile and installed package both identify 1.3.3:

- `/home/me/Documents/projects/Marzban/app/dashboard/package-lock.json:4467-4475`
- `/home/me/Documents/projects/Marzban/app/dashboard/node_modules/ofetch/package.json:1-4`

Its installed source explicitly treats strings as JSON-serializable:

- `/home/me/Documents/projects/Marzban/app/dashboard/node_modules/ofetch/dist/shared/ofetch.00501375.mjs:47-70`

For a truthy `PUT` body, it:

1. leaves an existing string body **unchanged**, rather than `JSON.stringify`-ing it again;
2. supplies `Content-Type: application/json` when absent;
3. supplies `Accept: application/json`.

Evidence:

- `/home/me/Documents/projects/Marzban/app/dashboard/node_modules/ofetch/dist/shared/ofetch.00501375.mjs:193-202`

A network-free capture using the installed package produced:

```json
{
  "request": "/api/core/config",
  "body": "{\"log\":{\"loglevel\":\"warning\"}}",
  "contentType": "application/json",
  "accept": "application/json",
  "authorization": "Bearer local-only",
  "method": "PUT"
}
```

### FastAPI receives a dictionary

FastAPI 0.115.2 sees `application/json` and calls `request.json()`, converting the JSON object into a Python dictionary:

- `/home/me/Documents/projects/Marzban/.venv/lib/python3.12/site-packages/fastapi/routing.py:250-266`

The route is the expected sudo-protected `/api/core/config` endpoint with `payload: dict`:

- `/home/me/Documents/projects/Marzban/app/routers/core.py:17`
- `/home/me/Documents/projects/Marzban/app/routers/core.py:111-133`
- `/home/me/Documents/projects/Marzban/app/models/admin.py:70-86`

### Likely HTTP outcome

For valid JSON-object configuration, valid sudo credentials, and a valid Xray configuration: **HTTP 200**, with the payload echoed. Invalid JSON syntax or a non-object value would correctly produce 422; invalid authorization would produce 401/403.

The UI is reachable through the sudo-only Core Settings button and save form:

- `/home/me/Documents/projects/Marzban/app/dashboard/src/components/Header.tsx:202-213`
- `/home/me/Documents/projects/Marzban/app/dashboard/src/components/CoreSettingsModal.tsx:365-374`

### Rejected-pool status

The prior rejected item is specifically **`modify_core_config` write-then-restart-without-rollback**, not request serialization:

- `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:602-603`
- `/home/me/Documents/projects/Marzban/.brain/verbatim-report.md:82-88`

The alleged content-type mismatch is distinct, but it is **falsified**, so it is not a new reportable defect.

**Reproduction sketch:** not applicable because the finding is invalid. No files were changed, and no network, browser, or live service was used.

nmem-skill-used: brain
