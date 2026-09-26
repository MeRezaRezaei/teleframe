# Subagent report `ses_fcabc230cffeSsZHhChPdqk9IU`

- agent: `general`
- model: `{"id":"oc/hy3-free","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_fcbf1c035ffeSfCWWcaouP1Yll`
- title: Review madeline-mcp changes (@general subagent)
- started: 2026-08-24T19:33:55Z
- messages: 24
- tokens in/out/reasoning: 68875/3292/10109

---

## Strengths

- **Clean architectural separation.** `toSimple()` lives in `ResponseSanitizer` (ResponseSanitizer.php:121-145), the per-row helpers (`conversationsEnvelope`, `conversationPreview`, `lastSeenText`, `lastSeenEpoch`) live in `ToolCatalog`, and routing is centralized in `McpServer.php:137-144`. The `about`/`rows` reshape is data-only and never mutates `list_conversations`/`get_conversation` business logic.
- **`toSimple` is defensive.** Early-returns on non-array and on `['_error']` (ResponseSanitizer.php:124-126), so error paths leak through unshaped.
- **`list_methods` fix is correct and safe.** `TLMethods::by_method` maps name→int id; the fix resolves `by_id[$id]` and `continue`s if missing (ToolCatalog.php:718-726), so a missing id can't crash `methodShape`.
- **`get_profile` fix is exactly per plan.** Replaced the forbidden `users.getFullUser` call with `$api->getFullInfo($id)` (ToolCatalog.php:675-677).
- **Stable pagination preserved.** Sort/filter are applied once at snapshot creation; `SnapshotStore::take` slices a frozen, already-ordered list (SnapshotStore.php:61-77), so re-list drift is avoided. `include_media` is correctly round-tripped via meta (ToolCatalog.php:824-827, 911-917).
- **Field order matches the spec.** Each row is `username, id, last_seen, last_message, last_message_was_me` (ToolCatalog.php:894-900).
- **All 66 unit tests pass** (2 skipped = live API integration). No regressions.

## Issues

### Important
- **`include_bots` is NOT round-tripped through the snapshot meta (ToolCatalog.php:911-917, 824-827).** `include_media` is read back from `$meta['include_media']` on pagination, but `include_bots` is taken from the *current* call's args. Because bot-filtering happens only at snapshot creation, a paginated call whose `include_bots` arg differs from the original will report a wrong `about.include_bots` (e.g. user passes `true` on page 2 of a bot-free snapshot → `about.include_bots: true` while no bots are present). *Why it matters:* the `about` block is the AI's only source of truth for "what did I ask." *Fix:* store `'include_bots' => $includeBots` in the `create` meta (line 911-917) and read it back like `include_media` (line 827): `$includeBots = (bool) ($meta['include_bots'] ?? $includeBots);`.

- **Media reference format deviates from the plan's `media:#id` contract (ToolCatalog.php:955-959).** `conversationPreview` emits `media:{type}:#id` (e.g. `media:photo:#123`) when `include_media` is on, and `media:{type}` as the placeholder. The plan explicitly specifies a `media:#id` reference the AI hands to `download_media`. `download_media` needs `peer` + `message_id` (ToolCatalog.php:589-604); the reference encodes only the message id (`#123`), relying on the row's `id` (the peer) — workable, but (a) the extra `:{type}` segment is not in the spec and may break any consumer that splits on `#`, and (b) it's unverified that the AI/downstream parses `#123` correctly. *Why it matters:* if the reference shape doesn't match the download path, the entire `include_media` feature silently fails. *Fix:* confirm `download_media`/`get_conversation` parsing expects `media:{type}:#id`, or change to the spec's `media:#id` (type is available from `get_media`/`get_conversation` if needed).

### Minor
- **Default scope changed from `personal` to `all` (ToolCatalog.php:808).** Previously defaulted to 1-on-1 human chats; now returns every chat by default. The new tool description states "all (default)", so it's internally consistent, but it's a silent behavior change versus the prior release. *Fix:* confirm this is intended; the AI-tool "minimal defaults" vision arguably favors the narrower `personal` default.

- **Channel/group `@username` is dropped (ToolCatalog.php:1011-1017).** `resolvePeerInfo` returns `null` for a channel's username, so a channel with `@name` shows its `title` in the `username` field and loses the handle. *Fix:* capture `$c['username'] ?? null` for channels (and groups) in `resolvePeerInfo`.

- **`get_profile` is cleaned twice (ToolCatalog.php:679 + McpServer.php:140).** `getProfile` calls `ResponseSanitizer::clean($full)`, then `McpServer` routes it through `project` (no-op for `get_profile`) + `clean` again. Idempotent, but redundant. *Fix:* drop the inner `clean` in `getProfile` and let `McpServer` own shaping, or skip the else-branch `clean` for `get_profile`.

- **Media message whose `message` field is a file hash (ToolCatalog.php:949).** The plan explicitly flagged "media messages whose `message` field is a file hash." `conversationPreview` checks the `message` string *before* the media branch, so if MadelineProto ever returns a non-empty hash in `message` for a media message, that hash is shown as the preview text. *Why it matters:* the AI sees garbage instead of a media marker. *Fix:* confirm MadelineProto never populates `message` with a hash for media; if it can, prefer the `$msg['media']` branch when `message` looks like a file hash.

- **`last_seen` sort is effectively user-only (ToolCatalog.php:983-997).** Non-user peers (channels/groups) have `status === null` → epoch `0`, so they always sink to the bottom on `last_seen` sort. Acceptable, but the AI should know `last_seen` ordering only reflects users. Minor.

## Recommendations

1. Fix the `include_bots` meta round-trip (Important #1) — it's the only real correctness bug in the pagination `about`.
2. Lock down the `media:#id` reference contract with the `download_media` consumer (Important #2); add a unit test that asserts the exact string shape `conversationPreview` produces for both modes.
3. Add unit tests for the new transformation logic. Currently no tests exercise `conversationPreview`, `lastSeenText/Epoch`, `conversationsEnvelope`, `toSimple` for `list_conversations`/`get_conversation`, or the `sort`/`include_media`/`include_bots` round-trip — the bulk of this change is untested at the unit level (only an `account.*` live smoke test exists). Build a fixture-driven test with a canned `getDialogs` payload.
4. Capture channel usernames in `resolvePeerInfo`.

## Assessment — Ready to merge?

**With fixes.** The architecture and the three commit fixes are sound and all 66 tests pass, but the `include_bots` meta round-trip is a genuine `about`-vs-rows inconsistency on pagination, and the `media:#id` reference format should be confirmed against the `download_media` contract before this ships.
