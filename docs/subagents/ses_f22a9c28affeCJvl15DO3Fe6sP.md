# Subagent report `ses_f22a9c28affeCJvl15DO3Fe6sP`

- agent: `explore`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f22a9f003ffeoDr1Ugs6omt0z3`
- title: Probe fabrication in runners (@explore subagent)
- started: 2026-09-26T10:50:11Z
- messages: 47
- tokens in/out/reasoning: 145970/7651/6974

---

Investigation complete. Here is the verified report.

## Scope covered
All 36 files in `/home/me/Documents/projects/ui2api/src/capabilities/*.ts`. Every `catch`, all 46 `ok: true` sites, all `??`/`||` fallbacks, and every hit of `mock|sample|placeholder|dummy|hardcod|TODO|not implemented|fake|stub|demo` was read in its surrounding code.

## Bottom line
**No hardcoded sample/mock/demo data exists anywhere in these runners** (no `rows: [...]` / `conversations: [...]` / `models: [...]` literals — the only empty-array literal is `gemini.ts:132`, an initializer that is conditionally filled, with the raw payload preserved). **Every `catch` block that handles a capability failure returns `ok: false` via `this.fail(...)` or an inline `ok: false`** — I verified all 15 runner files with catches; none returns `ok: true`. The stubs that the `stub` grep hits (copilot ×4, hunyuan ×3, huggingchat ×4, venice ×4, chatgpt, tencent ×7, araprat posting) are all `ok: false` with grounded reasons. The 19 `gated.ts`-based runners are all `loginGatedResult(...)` = `ok: false`.

What I *did* find are 11 places where a failed/partial read is coerced into a success-shaped answer. Ranked by severity.

---

## TIER 1 — real fabrications (invented/asserted success, no read-back)

### 1. `src/capabilities/gmail.ts:518-521` (+ `:524`) — mutation read-back that defaults to "sent"
```ts
518:      const sent = await page.evaluate(() => {
519:        const t = document.body.innerText ?? "";
520:        return /sent|message sent/i.test(t) || !/Send\b/.test(t);
521:      });
...
524:        ok: sent,
```
**Genuinely fabricates.** Two independent false-positive paths on a *mutation* capability: (a) Gmail's own left nav contains a "Sent" label, so `/sent/i` matches on virtually any rendered inbox regardless of whether the send worked; (b) `|| !/Send\b/.test(t)` declares success whenever the word "Send" is absent — i.e. a blanked page, a re-render mid-navigation, or the compose window closing all read as `sent: true`. Nothing here reads a real confirmation. Note the code's own comment claims "never fabricated" (`:441`, `:530`) — the implementation does not back that. Compare `duckduckgo_file_upload:626-637`, which does a real chip read-back and returns `ok:false`.

### 2. `src/capabilities/gemini.ts:405-424`, `:435-450`, `:463` — toggle reports the *requested* state as if measured
```ts
419:        if (currentlyOn !== wantOn) {
420:          el.click();
421:          return { ok: true, clicked: true, now: wantOn, source: "composer-standalone", matched };
422:        }
423:        return { ok: true, clicked: false, now: wantOn, source: "composer-standalone", matched };
...
463:      return { capability: "gemini_search_toggle", ok: Boolean(toggled?.ok), data: toggled, method: "dom.composer-toggle" };
```
**Genuinely fabricates the post-state.** `now: wantOn` is copied from the request argument; there is no post-click read anywhere. `matched.checked` is the *pre*-click state. Every peer runner does read back: `duckduckgo_web_search:540-551` (`readBack === enable`), `duckduckgo_reasoning:758-760` (`after.toLowerCase() === requested`), `kimi_long_context:550-563` (`applied.includes(target.name)`), `deepseek.ts:325-326` (`after.selected`). gemini is the sole outlier asserting the desired state. (The `:409` comment shows the authors were hunting exactly this class of bug for the *match*, but not for the *result*.)

### 3. `src/capabilities/kimi.ts:403-415` — upload reports `ok: true` with no upload read-back
```ts
403:      const attached = await page.evaluate(() => {
404:        const chip = document.querySelector(
405:          '[data-testid="file-preview"], [class*="file-preview"], ...'
406:        ) as HTMLElement | null;
407:        return chip ? (chip.innerText || "").trim().slice(0, 60) : null;
408:      });
409:      return {
410:        capability: "kimi_file_upload",
411:        ok: true,
...
413:        data: { file: payload.name, attached },
```
**Genuinely fabricates.** `attached` is `null` precisely when the site rendered no attachment chip, and that `null` still yields `ok: true` with no `error` and no honesty note. `duckduckgo_file_upload:626-637` returns `ok:false` on the same condition; `gemini_file_upload:530-539` returns `ok:true` but ships `verified: false` + an explicit `honesty` string. kimi claims unqualified success on a read that returned nothing.

---

## TIER 2 — empty-but-successful reads (`ok: true`, zero real data, no error)

### 4. `src/capabilities/duckduckgo.ts:805-820` + `:119-160` — IndexedDB failure becomes `ok:true, count: 0`
```ts
805:      return {
806:        capability: "duckduckgo_chat_history",
807:        ok: true,
...
811:          count: chats.length,
```
and inside the page-side string: `open.onerror = () => { ...; return settle(result); }` (`:126`), `wanted.length === 0 → settle(result)` (`:132`), `catch (e) { ...; return settle(result); }` (`:157`) — all three failure modes return `{stores: [], chats: []}`. The evaluator also computes a `watchdog` timeout flag (`:122`) that is **captured in the TS type at `:802` and then never surfaced** in the returned data. A failed IDB open, a missing store, or a 12s watchdog hang is indistinguishable from a genuinely empty inbox at the wire. Judgement: real gap (silent, unreported read failure), though the `note` does explain that a fresh anonymous context is legitimately empty.

### 5. Six `list_conversations` runners return `ok: true` with an empty array
Identical code shape, verified in all six:
- `src/capabilities/kimi.ts:267-272`
- `src/capabilities/claude.ts:243-248`
- `src/capabilities/hunyuan.ts:223-228`
- `src/capabilities/venice.ts:250-255`
- `src/capabilities/deepseek.ts:252-257`
- `src/capabilities/gemini.ts:312-317` (DOM fallback)
```ts
      return {
        capability: "kimi_list_conversations",
        ok: true,                       // <-- unconditional
        method: "dom.sidebar",
        data: { conversations: dom, via: "dom.sidebar", rpcNote },
```
Judgement: the read itself is real and un-fabricated (an empty array is the truth when no anchors match), but a wall, a selector rot, or a signed-out render is reported as a *successful* listing rather than a failure. The in-repo precedent for the honest form exists: `kimi_model_list:305-313` returns `ok:false` on zero rows, `youtube_search:239` uses `ok: rows.length > 0`.

### 6. `src/capabilities/gemini.ts:360-383` — model-list DOM fallback answers `ok:true` with `models: []`
```ts
360:      const models = await page.evaluate(() => { ... });
383:      return { capability: "gemini_model_list", ok: true, method: "dom.picker", data: models };
```
Judgement: same class as #5 — a selector miss yields a successful empty catalog. Note the RPC branch above it (`:356`) *does* gate on `models.length > 0`; the DOM branch does not.

### 7. `src/capabilities/gemini.ts:283-294` + `mapListConversations` at `:129-140` — unparsed RPC payload reported as an empty successful list
```ts
283:      if (rpc.ok && rpc.data != null) {
286:        const shape = mapListConversations(rpc.data);
287:        return { capability: "gemini_list_conversations", ok: true, ... data: shape, ... };
```
`mapListConversations` returns `conversations: []` whenever the proto shape doesn't match (`:134`). Judgement: mitigated — `raw: d` is preserved so the caller can see the unparsed payload — but the `ok` flag asserts a successful normalization that did not happen.

---

## TIER 3 — weak / read-bypass-prone verdicts (flagging, not calling fabrications)

### 8. All nine `driver.ask` chat runners: `ok: true` on a *restricted* (empty) answer
`kimi.ts:213`, `gemini.ts:257`, `deepseek.ts:194`, `chatgpt.ts:205`, `claude.ts:195`, `huggingchat.ts:208`, `venice.ts:200`, `hunyuan.ts:183`, `copilot.ts:201` — all `ok: true` immediately after `await driver.ask(...)`. `src/prompt/driver.ts:523-534` returns (does **not** throw) `{ answer: "", doneReason: "restricted", restrictions }` when a restriction wall is hit. So an upgrade/login wall on the page yields `ok: true` with `answer: ""` from the runner. Judgement: **partially honest** — `doneReason: "restricted"` is passed through into `data`, and `restrictions[]` is dropped by the runners. The genuinely failed cases (no answer at all) *do* throw from `driver.ts:535-540` and the runners have no `catch`, so they propagate — **that is not a gap**.

### 9. `src/capabilities/youtube.ts:399` — `unlike` can be reported `ok:true` on a read that returned nothing
```ts
398:      const isLiked = pressedAfter.some((x) => x.pressed === "true" || x.label.includes("unlike"));
399:      const ok = action === "like" ? isLiked : !isLiked;
```
An empty/failed `pressedAfter` read (DOM rotated after the click) makes `isLiked === false`, so `action: "unlike"` yields `ok: true` with no click ever performed. Judgement: a genuine false-positive path, though bounded — `btn.waitFor({state:"visible"})` at `:363` means the button did exist at some point, so a fully blank page still throws.

### 10. `src/capabilities/youtube.ts:595-601` — upload "success" from a body-wide substring
```ts
596:        const t = document.body.innerText ?? "";
597:        return /processing|selected|processing your video|uploading/i.test(t);
```
`"selected"` is common page chrome; this can pass without any upload state. Judgement: weak read-back, not invented content; the `scaffold` note at `:604` already discloses "no live round-trip yet".

### 11. `src/capabilities/duckduckgo.ts:278` — `|| "body"` answer-selector fallback
```ts
278:      const answerSel = this.profile.answer.join(", ") || "body";
```
If the profile carries no answer selector, the whole `<body>` becomes the answer region, so page chrome can be returned as `answer` with `ok: true`. Judgement: a broadening fallback, not a content fabrication — and every profile passes the GOAL 56/57 selector validation, so the empty case is nearly unreachable. Noted for completeness only.

---

## Explicitly NOT gaps (verified)
- **All catch blocks.** `duckduckgo.ts:328,416,564,650,771,821`; `kimi.ts:273,322,360,416,572`; `gemini.ts:318,384,464,541`; `gmail.ts:281,315,375,432,533`; `deepseek.ts:258,339`; `youtube.ts:249,335,409,459,513,552,608`; `araprat.ts:294,332,422`; `tencent-aistudio.ts:326,353`; `claude.ts:249`; `venice.ts:256`; `hunyuan.ts:229`; `gemini-rpc.ts:144,225,228,232`. Every one returns `this.fail(...)` / `{ok:false, error}` or rethrows. Teardown `catch {}` blocks close browsers only.
- **All "stub" grep hits are honest `ok:false`:** `copilot.ts:227-307` (4 stubs), `hunyuan.ts:247-318` (3 stubs), `huggingchat.ts:234-317` (4 stubs), `venice.ts:269-330` (4 stubs), `chatgpt.ts:229+`, `tencent-aistudio.ts:156-245` (7 measured-dead capabilities).
- **`gated.ts` + its 19 consumers** (`adapta, blackbox, chatglm, codex, conol, copilot-m365, doubao, google-ai-search, grok, inner-ai, manus, notion, perplexity, poe, t3chat, tinycms, v0, xiaomimimo, zenmux`): every branch is `loginGatedResult(...)` = `{ok:false, loginGated:true}`.
- **`araprat.ts:247-257`** posting caps: `ok:false, loginGated:true`, no browser. The three read caps gate properly on hydration (`:270`, `:308`) and `h1`/title (`:392`) before `ok:true`.
- **`gemini-rpc.ts`**: `ok: !er`, and every unparseable/empty/no-frame path returns `ok:false` with the raw body + a named error.
- **Genuinely well-gated reads worth naming as the good pattern:** `duckduckgo_model_picker:363-400`, `duckduckgo_reasoning:684-757`, `kimi_long_context:446-563` (explicit plan-gate detection so a gate can never read as an applied toggle), `deepseek.flipToggle:301-326`, `youtube_transcript:295-305`, `gmail.assertLoggedIn:191-213` + `readInbox:273` / `listThreads:307` / `search:424` / `openThread:367`.
- `gemini.ts:538` and `gemini.ts:480-482` are the *documented* honest-unverified posture (`ok:true = input accepted, NOT a live round-trip claim`) — disclosure, not fabrication.

## The one-line summary
Three real fabrications (`gmail.ts:518` sent-detection, `gemini.ts:419-423` toggle-without-read-back, `kimi.ts:403-415` upload-without-read-back) and four empty-but-successful read paths (`duckduckgo.ts:805`, the six `list_conversations` returns, `gemini.ts:383`, `gemini.ts:286`). No hardcoded sample data anywhere; no `catch` that answers `ok: true`; no `TODO`/not-implemented path answering success.
