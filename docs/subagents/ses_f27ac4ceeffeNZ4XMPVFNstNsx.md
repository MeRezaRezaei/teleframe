# Subagent report `ses_f27ac4ceeffeNZ4XMPVFNstNsx`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27b1f156ffeLXQzUpiOF4L0cx`
- title: Audit docs dashboard drift (@explore subagent)
- started: 2026-09-25T11:29:19Z
- messages: 118
- tokens in/out/reasoning: 698671/33553/37445

---

Continued and completed the remaining audit.

**Additional findings**
- **Untranslated expiry-sort label — low severity:** `/home/me/Documents/projects/Marzban/app/dashboard/src/components/UsersTable.tsx:531-533` hardcodes `Sort by expire`; the dashboard supports English, Persian, Russian, and Chinese. The `usersTable.sortByExpire` key is unused and only present in `zh.json:218`.
- **Scroll-listener leak — low severity:** `/home/me/Documents/projects/Marzban/app/dashboard/src/components/UsersTable.tsx:206-213` adds a listener but never returns its cleanup. Navigating away from `/`—including logout—unmounts `Dashboard` while leaving the listener active; repeated visits accumulate handlers.

**Final primary findings**
- XHTTP download security exposes `none` while `/home/me/Documents/projects/Marzban/app/models/proxy.py:158` accepts only `tls`/`reality`; selecting it produces a 422.
- Core logs freeze/collapse due to `logs.length < 40` and incorrect `splice()` trimming in `/home/me/Documents/projects/Marzban/app/dashboard/src/components/CoreSettingsModal.tsx:156-177`.
- Users status selects use `filters.sort` instead of `filters.status` in `/home/me/Documents/projects/Marzban/app/dashboard/src/components/UsersTable.tsx:292-306,549-550`.

No files were modified. The working tree already contained extensive unrelated changes; runtime tests and live-service verification were not run.
