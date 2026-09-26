# Subagent report `ses_f22a9b737ffekpJjTqNHNHIMaW`

- agent: `explore`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f22a9f003ffeoDr1Ugs6omt0z3`
- title: Probe manifest vs runner stubs (@explore subagent)
- started: 2026-09-26T10:50:14Z
- messages: 38
- tokens in/out/reasoning: 126275/9238/6092

---

## Summary of what I read

All 33 packages under `capabilities/` with a `manifest.json` have a matching `src/capabilities/<site>.ts` runner, and all 33 are wired to a `POST /capability/<site>` route (33 routes, 33 packages, zero orphans both ways — verified by regex + `glob`). **No advertised capability falls into the `unknown … capability` dead branch** — I diffed the `case "…":` label set of every runner against its manifest ids and all 33 are exactly in sync.

The gap is different, and larger: **dispatch presence is not implementation.** 114 of the 161 advertised capability ids return a hardcoded/short-circuit result and never touch a browser.

---

## (a) Advertised-but-not-actually-implemented

### A1. 19 packages where 100% of the surface is a hardcoded login-gated short-circuit — 76 ids

Every branch is `return loginGatedResult(this.profile.id, capability)` from `src/capabilities/gated.ts:38-48`, which returns a constant `{ok:false, data:undefined, loginGated:true, error:"login-required: … recipe shipped, not yet executable"}`. `close()` is a no-op (`// login-gated runners never open a browser`).

| Package | ids | runner `case` lines | Advertised by |
|---|---|---|---|
| adapta | 1 | `adapta.ts:28` | `capabilities/adapta/manifest.json` |
| blackbox | 2 | `blackbox.ts:28,30` | + `recipes/blackbox_chat.json` (has `status:"awaiting capture"`) |
| chatglm | 8 | `chatglm.ts:28-43` | manifest only, 1 recipe |
| codex | 8 | `codex.ts:28-43` | manifest only, 1 recipe |
| conol | 1 | `conol.ts:28` | manifest + recipe |
| copilot-m365 | 5 | `copilot-m365.ts:28-37` | manifest only |
| doubao | 12 | `doubao.ts:28-51` | manifest only |
| google-ai-search | 1 | `google-ai-search.ts:28` | + `recipes/ai_mode_search.json` |
| grok | 1 | `grok.ts:28` | manifest + recipe |
| inner-ai | 6 | `inner-ai.ts:28-39` | manifest only |
| manus | 5 | `manus.ts:28-37` | manifest only |
| notion | 5 | `notion.ts:28-37` | manifest only |
| perplexity | 1 | `perplexity.ts:28` | manifest + recipe |
| poe | 1 | `poe.ts:28` | manifest + recipe (`readiness:"needs-live-capture"`) |
| t3chat | 5 | `t3chat.ts:28-37` | manifest only |
| tinycms | 1 | `tinycms.ts:28` | manifest + recipe (`status:"dead-end"`, `output:null`) |
| v0 | 9 | `v0.ts:28-45` | manifest only |
| xiaomimimo | 3 | `xiaomimimo.ts:28-33` | manifest only |
| zenmux | 1 | `zenmux.ts:28` | manifest + recipe (`status:"dormant"`) |

Note: these runners are **honest** — they return `ok:false` and never claim success. The defect is that the manifest + `/registry` advertise them identically to real ones.

### A2. araprat — 6 posting caps hardcoded login-gated

`capabilities/araprat/manifest.json` declares 6 action caps (`araprat_comment/_like/_follow/_subscribe/_upload/_playlist`) and ships a **recipe file for each of the 6**. `src/capabilities/araprat.ts:232-238` collapses all six into `return this.loginGated(capability)`, whose body is a constant string at `araprat.ts:247-257`. The 3 read caps (`search`, `trending`, `video_detail`) are real DOM work.

### A3. 32 hardcoded `ok:false` stubs inside the 14 "real" (test-covered) runners

These are the dangerous ones: the site is real and the site is in the `RUNNERS` list, but the branch is a literal object literal with a `"not built yet"` / `"NOT executable yet"` / `"unverified"` string. Zero browser work.

| Site | Stub capability | Runner line | Literal returned |
|---|---|---|---|
| chatgpt | `chatgpt_conversation_crud` | `chatgpt.ts:226-240` | `"not built yet — ground truth: /backend-api/conversation/{id}…"` |
| chatgpt | `chatgpt_web_search` | `chatgpt.ts:247-259` | `"not built yet — …flag literals in bundle…"` |
| chatgpt | `chatgpt_upload_attach` | `chatgpt.ts:266-279` | `"not built yet — …estuary…"` |
| chatgpt | `chatgpt_artifacts` | `chatgpt.ts:287-300` | `"not built yet — …CanmoreNative…"` |
| chatgpt | `chatgpt_gpts` | `chatgpt.ts:307-319` | `"not built yet — …GizmoInteraction…"` |
| chatgpt | `chatgpt_voice` | `chatgpt.ts:325-337` | `"not built yet — …/backend-api/transcribe…"` |
| copilot | `copilot_search_mode` | `copilot.ts:227-240` | `"NOT executable yet: the composer UI-mode toggle DOM is UNVERIFIED"` |
| copilot | `copilot_thinking_mode` | `copilot.ts:246-259` | same, mode key `td` |
| copilot | `copilot_history` | `copilot.ts:269-283` | `"NOT executable yet … anonymous temp-session REST … TO-VERIFY"` |
| copilot | `copilot_image_gen` | `copilot.ts:293-307` | `"…image endpoint … TO-CONFIRM-LIVE…"` |
| huggingchat | `huggingchat_conversations` | `huggingchat.ts:234-251` | `"not executable yet … cookie set NOT visible in client bundles"` |
| huggingchat | `huggingchat_models` | `huggingchat.ts:259-273` | same cookie-gated v2 REST |
| huggingchat | `huggingchat_settings` | `huggingchat.ts:281-295` | same |
| huggingchat | `huggingchat_mcp` | `huggingchat.ts:303-317` | same |
| venice | `venice_model_list` | `venice.ts:269-280` | `"model picker selectors unverified — profile.json has no model-picker DOM candidate"` |
| venice | `venice_image` | `venice.ts:292-305` | `"not executable yet … no VENICE_API_KEY is provisioned in the runner"` |
| venice | `venice_video` | `venice.ts:307-321` | same |
| venice | `venice_audio` | `venice.ts:323-337` | same |
| claude | `claude_extended_thinking` | `claude.ts:261-272` | `"…profile has no grounded 'thinking' toggle selector — no fabricated selectors"` |
| claude | `claude_artifacts` | `claude.ts:278-287` | `"…UI selector is unverified"` |
| claude | `claude_web_search` | `claude.ts:292-301` | `"…UI selector is unverified"` |
| hunyuan | `hunyuan_deep_search` | `hunyuan.ts:247-263` | `method:"unavailable"`, `"NOT executable yet"` |
| hunyuan | `hunyuan_document_qa` | `hunyuan.ts:275-290` | `method:"unavailable"`, `"NOT executable yet"` |
| hunyuan | `hunyuan_voice_mode` | `hunyuan.ts:303-318` | `method:"unavailable"`, `recipe is scriptable:false` |
| tencent-aistudio | `…_deep_think` | `tencent-aistudio.ts:152-164` | inline in `run()`: `"the Hy4 preview composer exposes NO deep-think toggle button"` |
| tencent-aistudio | `…_web_search` | `tencent-aistudio.ts:165-176` | inline: `"exposes NO search/联网 toggle"` |
| tencent-aistudio | `…_image_gen` | `tencent-aistudio.ts:177-188` | inline: `"/image answers 'Current Page Does Not Exist'"` |
| tencent-aistudio | `…_code_run` | `tencent-aistudio.ts:189-199` | inline |
| tencent-aistudio | `…_file_upload` | `tencent-aistudio.ts:200-210` | inline: `"NO input[type=file] … in the live DOM"` |
| tencent-aistudio | `…_tts` | `tencent-aistudio.ts:211-220` | inline |
| tencent-aistudio | `…_podcast` | `tencent-aistudio.ts:221-232` | inline |
| tencent-aistudio | `…_translations` | `tencent-aistudio.ts:233-243` | inline |

### A4. One semi-case worth flagging: `youtube_playlist_add`

`src/capabilities/youtube.ts:523-557` is real browser work, but `ok` is computed as `ok: opened > 0` where `opened` is only the count of rows in the Save menu (`youtube.ts:539-545`) — the note at `:550` states "no add is committed". The manifest is honest about this (`capabilities/youtube/manifest.json` `youtube_playlist_add.description`: "reads back whether the account's playlist choices rendered; no add is committed until a choice is made"), so it is not a false advertisement — but a consumer reading `ok:true` from `/capability/youtube` as "video was added to a playlist" would be wrong.

### A5. Recipes: no runner ever reads them

I grepped `src/` for recipe consumption: the only reads are `src/registry/install.ts:153-163` (fetch + shape-validate on install) and shape rules. **No runner loads a `recipes/*.json` at runtime.** A recipe is therefore documentation, not an implementation. 25 packages ship 1 recipe while declaring 3-12 capabilities (e.g. `codex`: 1 recipe / 8 ids; `v0`: 1 / 9; `chatgpt`: 1 / 7).

### Where the advertisement happens (no honesty flag reaches the consumer)

- `src/prompt/registry.ts:432-440` — every manifest capability that passes `validManifestCapability` becomes a `tools[]` entry `{name, id, description, method, workType, reloadAfterSuccess, inputSchema}`. There is **no** `implemented` / `stub` / `loginGated` field. A consumer gets a tool it cannot call successfully, with no way to tell.
- `src/prompt/registry.ts:218-265` — `capabilityInputSchema` even invents args for the stubs: e.g. `venice_image`/`chatgpt_web_search` get `{type:"object", properties:{}, required:[]}` (`registry.ts:264`), and the toggle regex at `registry.ts:243` hands `copilot_thinking_mode` a `state` boolean arg.
- `src/prompt/http.ts:585-609` — `GET /capabilities/<site>` reflects the same list with an explicit `source: "manifest"` tag, again with no per-capability status.

---

## (b) What the dispatch fallback answers

Per-site, per-capability:

- **Unknown/unrouted capability id reaching a runner's `default:`** → `{capability, ok:false, data:undefined, error:"unknown <site> capability: <cap>"}`, e.g. `src/capabilities/kimi.ts:193-194`, `chatgpt.ts:181-182`, `tencent-aistudio.ts:244-245`. Reached only for ids the manifest does not declare.
- **http.ts status mapping** — every one of the 33 routes ends in the identical line `return send(res, result.ok ? 200 : 502, result);`. So *every* item in table (a) answers **HTTP 502** with a JSON body carrying `ok:false`, `data:undefined`, and a prose `error`; the 19 gated runners + araprat additionally carry `loginGated:true`. Representative lines: `http.ts:745` (gemini), `:775` (kimi), `:1123` (adapta), `:1683`-adjacent `:1677` (zenmux).
- **Throw path** → `http.ts:747` / `:777` / `:1125` etc.: `send(res, 500, { capability, ok:false, error })`.
- **A site with no route at all** (e.g. `POST /capability/hunyuan-yuanbao`, which is a directory with no `manifest.json`) falls through every `if` to the terminal **`send(res, 404, { error: "not found" })` at `src/prompt/http.ts:1685`**.
- **Global catch** → `http.ts:1697`: 400 for `unknown site |no stored account |is installed and serves POST /capability/`, else 500.

So: **never `ok:true`, never a fabricated payload, never an empty `data:[]` success.** The failure mode is an *over-advertisement* problem at the registry/manifest layer, not a *fabricated-result* problem at the dispatch layer.

---

## (c) `test/capability-dispatch.test.ts` — what it pins, what it does not

### What it DOES pin

1. **Unknown-capability guard, 14 runners** (`:205-233`). For each, `run("definitely-not-a-capability")` must settle within `7000ms` (`:49`), yield `{ok:false, capability:"definitely-not-a-capability", data:undefined}` and an `error` containing both `"unknown"` and the site id (`:225-231`). This is a real no-browser-launch proof via the race.
2. **Manifest ↔ dispatch drift, 14 runners** (`:242-279`, `HARD_FAIL_ON_DRIFT = true` at `:54`). `extractDispatchLabels` (`:187-190`, regex `/case\s+"([^"]+)":/g` over the whole source) is deep-equal'd against `extractManifestIds` (`:192-195`). Drift is a hard `assert.deepEqual` failure (`:275`).
3. **Naming convention** (`:250-257`): every `case` label must match `^<site>[-_]..._[a-z_]+$`.
4. **Negative pin** (`:288-306`): a scratch manifest/runner pair is built in a tmpdir and the gate's own `deepEqual` is asserted to throw — proving the gate is reachable/red.

### What it does NOT pin

1. **19 of 33 runner↔manifest pairs are absent from `RUNNERS` (`:70-169`).** Missing: `adapta, blackbox, chatglm, codex, conol, copilot-m365, doubao, google-ai-search, grok, inner-ai, manus, notion, perplexity, poe, t3chat, tinycms, v0, xiaomimimo, zenmux` — i.e. **every single fully-gated scaffold runner.** None of the 76 table-A1 ids is covered by any assertion; I verified they are in sync only by reading them.
2. **It checks that a `case` label string exists, never what the branch does.** `loginGatedResult(...)` and a full `openPage()`+DOM implementation are indistinguishable to this gate. There is **no assertion anywhere** that a declared capability produces data, opens a page, or is not one of the 32 table-A3 literals. All 114 rows in table (a) would pass this suite today, and would keep passing.
3. **No `loginGated` / `scaffold` / `ok:true`-with-real-data assertion.** `youtube.ts`'s honesty fields (`scaffold: SCAFFOLD_NOTE` at `:505, :548, :576, :604`) and `gated.ts`'s `loginGated:true` are never read by any test.
4. **Recipes are never read.** Neither the dispatch test nor the drift gate opens `capabilities/*/recipes/*.json`. `validate-packages.test.ts:112, :118` only emits `t.diagnostic("warn …")` for a missing recipe — a warning, not an assertion.
5. **Nothing pins the advertisement side.** `/registry` `tools[]` (`registry.ts:432-440`), `capabilityInputSchema` (`registry.ts:218-265`), and `GET /capabilities/<site>` (`http.ts:585-609`) are not in the test's scope. A stub advertised identically to a working tool is invisible to it.
6. **Nothing pins http.ts's status mapping.** `result.ok ? 200 : 502` and the `http.ts:1685` 404 fall-through are untested here.
7. **`extractDispatchLabels` is a whole-file regex**, so a `case "x_y":` inside a comment, a string, or a nested switch in an unrelated helper satisfies the gate; conversely a runner dispatching via an if-chain or a lookup table would fail the `dispatch.length > 0` sanity assert at `:248`.
8. **Two packages could not be added to `RUNNERS` without also renaming ids**, because they would fail the test's own naming assertion at `:255` (`^[a-z_]+$`): the 9 hyphenated doubao ids (`doubao_image-generation`, `doubao_video-generation`, `doubao_web-search`, `doubao_deep-research`, `doubao_code-interpreter`, `doubao_document-analysis`, `doubao_audio-voice`, `doubao_ppt-generation`, `doubao_search-images` — all `doubao.ts:30-51`) and `google_ai_mode_search` (`google-ai-search.ts:28`, digits not in `[a-z_]`). I confirmed the `[-_]` prefix substitution does correctly accommodate `copilot-m365` / `tencent-aistudio` / `inner-ai`, so only these 10 ids are the blockers.
