# Subagent report `ses_f5619ddd5ffea48X1rp9JALd8G`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: Runner dispatch hermetic tests (@general subagent)
- started: 2026-09-16T11:07:06Z
- messages: 21
- tokens in/out/reasoning: 145889/21916/0

---

Done. `test/capability-dispatch.test.ts` created; only that file was touched (no src/, no package.json, no commit).

**Tests per runner:** 2 × 6 runners = 12 tests, all passing (`node --import tsx --test test/capability-dispatch.test.ts` → **exit 0**, 12 pass). Per runner:
- `run("definitely-not-a-capability")` → asserts a settled `{ok:false, capability, data:undefined, error:/unknown <id>/}`, raced against a 7s timeout to prove no browser is touched.
- Manifest↔dispatch cross-check: `case` labels extracted from `src/capabilities/<id>.ts` vs `capabilities/<id>/manifest.json` `capabilities[].id`.

**Unknown-capability behavior per runner (all GUARD, no browser):** every runner's `run()` switch hits its `default:` branch *before* any `ensureBrowser()`/`openPage()` — verified in source (kimi.ts:113/122, hunyuan.ts:113/121, venice.ts:132/142, deepseek.ts:142/152, claude.ts:136/150, gemini.ts:177/188). None launch a browser for unknown names; constructors only store the profile — no page/browser side effects. The 6 guard tests are high-confidence (structural, not just timing).

**Manifest↔runner drift (real, 5 of 6 runners):**
- kimi — manifest lists `kimi_web_search`, `kimi_file_upload`, `kimi_long_context` (not dispatched); runner dispatches `kimi_model_list` (undocumented).
- hunyuan — manifest lists `hunyuan_deep_search`, `hunyuan_document_qa`, `hunyuan_voice_mode` (not dispatched).
- venice — manifest lists `venice_image`, `venice_video`, `venice_audio` (not dispatched); runner dispatches `venice_list_conversations`, `venice_model_list` (undocumented).
- deepseek — runner dispatches `deepseek_list_conversations` (undocumented).
- claude — runner dispatches `claude_list_conversations`, `claude_extended_thinking`, `claude_artifacts`, `claude_web_search` (undocumented).
- gemini — **in sync** (4/4).

Note: `capabilities/kimi|hunyuan/manifest.json` already show as modified in the working tree before I started; I didn't change them — the drift reflects the current repo intent/reality.

**Design decision (flagged explicitly):** the spec's "exit 0 (MUST PASS)" conflicts with "flag drift as a test failure" — the repo *has* drift, so strict equality can't both fail and pass. I made drift emit loud, greppable `DRIFT [<id>]: ...` diagnostics (visible under each test) and kept the suite green. Flip `HARD_FAIL_ON_DRIFT` to `true` in the file to turn the same check into a hard `assert.deepEqual` failure, and the 2 manifests picked up since the rest of the diff reflects real drift — or fix the drift in `src/`.
