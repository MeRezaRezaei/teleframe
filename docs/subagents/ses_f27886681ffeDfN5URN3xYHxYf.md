# Subagent report `ses_f27886681ffeDfN5URN3xYHxYf`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f278b1879ffeRiFgHomvE4bQHF`
- title: Audit user template router (@explore subagent)
- started: 2026-09-25T12:08:31Z
- messages: 33
- tokens in/out/reasoning: 218756/10042/21964

---

## Findings

### 1. High — Telegram charging reports success without applying template inbound changes
- `/home/me/Documents/projects/Marzban/app/telegram/handlers/admin.py:1928-1935` computes the required proxy/inbound changes.
- `/home/me/Documents/projects/Marzban/app/telegram/handlers/admin.py:1944-1961` builds `UserModify` without passing `proxies` or `inbounds`.
- `/home/me/Documents/projects/Marzban/app/db/crud.py:493-519` updates those fields only when present and truthy.
- `/home/me/Documents/projects/Marzban/app/telegram/handlers/admin.py:1962-1964` nevertheless updates Xray and reports success.
- **Reachable path:** admin charges a user using a template whose enabled protocols differ from the user’s current protocols.
- **Impact:** added protocols remain absent and removed protocols remain enabled despite a successful response.
- **Confidence:** High.
- **Novelty:** G34 only addressed unknown inbound tags in the HTTP CRUD path at `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:706-726`.

### 2. Medium — Missing or null template names are misreported as duplicate names
- `/home/me/Documents/projects/Marzban/app/models/user_template.py:10-12` permits `name=None`.
- `/home/me/Documents/projects/Marzban/app/db/models.py:190` declares the column `nullable=False`.
- `/home/me/Documents/projects/Marzban/app/db/crud.py:1218-1230` writes the null name and commits.
- `/home/me/Documents/projects/Marzban/app/routers/user_template.py:28-32` catches every `IntegrityError` and returns the duplicate-name 409.
- **Reachable path:** authenticated sudo POST `/api/user_template` with `{}` or `{"name": null}`.
- **Impact:** a NOT NULL violation is reported as “Template by this name already exists.”
- **Confidence:** High.
- **Novelty:** G33 added only the 64-character bound at `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:686-704`.

### 3. Medium — Empty inbound semantics contradict the documented contract
- `/home/me/Documents/projects/Marzban/app/routers/user_template.py:20-26` and `:50-56` promise that an empty dictionary means all inbounds.
- `/home/me/Documents/projects/Marzban/app/models/user_template.py:22` defaults `inbounds` to `{}`.
- `/home/me/Documents/projects/Marzban/app/db/crud.py:1206-1227` creates zero associations for `{}`.
- `/home/me/Documents/projects/Marzban/app/db/crud.py:1270-1276` ignores `{}` during PUT, but clears associations for `{"vless": []}`.
- `/home/me/Documents/projects/Marzban/app/models/user_template.py:58-70` serializes both cases as `{}`.
- `/home/me/Documents/projects/Marzban/app/telegram/handlers/admin.py:1147-1150` stores that empty result, and `:2132-2135` rejects creation with “No inbounds selected.”
- **Reachable path:** create a documented “all inbounds” template using omitted or empty `inbounds`, then use it to create a Telegram user.
- **Impact:** the API stores an unusable template and update semantics are inconsistent.
- **Confidence:** High.
- **Novelty:** G34 covered unknown tags, not empty-as-all semantics.

### 4. Medium — Explicit null cannot clear username prefixes or suffixes
- `/home/me/Documents/projects/Marzban/app/models/user_template.py:19-20` declares nullable affixes but forbids empty strings.
- `/home/me/Documents/projects/Marzban/app/db/models.py:193-194` permits database nulls.
- `/home/me/Documents/projects/Marzban/app/db/crud.py:1265-1268` updates only when the value `is not None`.
- **Reachable path:** create a template with a prefix, then PUT `{"username_prefix": null}`.
- **Impact:** HTTP 200 returns the old prefix; because empty strings are rejected, there is no valid API operation that removes it.
- **Confidence:** High.
- **Novelty:** G36 fixed equivalent admin null-clearing behavior, not user templates, at `/home/me/Documents/projects/Marzban/.brain/verbatim-goals.md:747-764`.

### 5. Medium — Nullable numeric template fields can crash charging
- `/home/me/Documents/projects/Marzban/app/models/user_template.py:13-18` and `/home/me/Documents/projects/Marzban/app/db/models.py:191-192` permit null limits.
- `/home/me/Documents/projects/Marzban/app/telegram/handlers/admin.py:919-928` and `:991-999` pass nullable values directly into date and arithmetic operations.
- `/home/me/Documents/projects/Marzban/app/telegram/handlers/admin.py:1955-1961` performs `... + template.data_limit` without normalization.
- `/home/me/Documents/projects/Marzban/app/db/crud.py:523-524` silently skips a null reset value.
- **Reachable path:** create a template with null `data_limit` or `expire_duration`, then charge a user with a finite limit or expiry.
- **Impact:** unhandled `TypeError`, failed charge flow, or stale limits on reset.
- **Confidence:** High.

### 6. Medium — Invalid prefix/suffix characters make templates unusable in Telegram
- `/home/me/Documents/projects/Marzban/app/models/user_template.py:19-20` validates only length.
- `/home/me/Documents/projects/Marzban/app/models/user.py:16` and `:119-126` restrict actual usernames to a narrower character set.
- `/home/me/Documents/projects/Marzban/app/telegram/handlers/admin.py:1142-1145` and `:1220-1239` concatenate and validate the combined username.
- `/home/me/Documents/projects/Marzban/app/telegram/handlers/admin.py:2181-2202` constructs `UserCreate` before the exception-handling block.
- **Reachable path:** save `username_prefix: "!"`, then create a user from that template.
- **Impact:** every manually entered username is rejected; the random-username path raises an uncaught validation error.
- **Confidence:** High.
- **Novelty:** existing tests cover only affix length at `/home/me/Documents/projects/Marzban/tests_model_validation.py:328-340`.

### 7. Low near-miss — Offset pagination has no stable ordering
- `/home/me/Documents/projects/Marzban/app/routers/user_template.py:75-83` exposes `offset` and `limit`.
- `/home/me/Documents/projects/Marzban/app/db/crud.py:1323-1329` applies both without bounds or `order_by`.
- **Reachable path:** paginate templates while rows are inserted, renamed, or deleted between requests.
- **Impact:** pages can duplicate or skip templates; negative limits and backend-specific negative offsets are also unvalidated.
- **Confidence:** High.

### 8. Low near-miss — GET-by-ID resolves existence before authentication
- `/home/me/Documents/projects/Marzban/app/routers/user_template.py:35-40` declares `get_user_template` before `Admin.get_current`.
- `/home/me/Documents/projects/Marzban/app/dependencies.py:59-64` raises 404 when the ID is absent.
- `/home/me/Documents/projects/Marzban/app/models/admin.py:58-67` performs authentication later.
- **Reachable path:** request an existing or missing template ID without a bearer token; the response can distinguish 401 from 404.
- **Impact:** unauthenticated template-ID enumeration.
- **Confidence:** High, based on FastAPI’s ordered sibling-dependency resolution.
