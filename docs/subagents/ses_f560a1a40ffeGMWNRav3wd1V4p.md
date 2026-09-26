# Subagent report `ses_f560a1a40ffeGMWNRav3wd1V4p`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: Gemini live re-verify retry (@general subagent)
- started: 2026-09-16T11:24:19Z
- messages: 5
- tokens in/out/reasoning: 12084/2577/0

---

Good — I've found the key issues. Let me now produce the plan.

---

## Verification Plan: Gemini Capability Surface Live Test

### Payload Mismatches Found

The user's test payloads use **unprefixed capability names** and a **wrong field name**, but the code requires:

| User's payload | Actual code path | Fix needed |
|---|---|---|
| `"capability":"list_conversations"` | `gemini_list_conversations` (gemini.ts:181) | Add `gemini_` prefix |
| `"capability":"model_list"` | `gemini_model_list` (gemini.ts:183) | Add `gemini_` prefix |
| `"capability":"chat","args":{"text":"say OK"}` | `gemini_chat` + `args.prompt` (gemini.ts:179,194) | Prefix + `prompt` not `text` |
| `"capability":"search_toggle"` | `gemini_search_toggle` (gemini.ts:185) | Add `gemini_` prefix |
| `POST /prompt {"site":"gemini","text":"say OK"}` | `body.prompt` (http.ts:130) | Field is `prompt` not `text` |

### Corrected Test Payloads

```
1. POST /capability/gemini  {"capability":"gemini_list_conversations"}
2. POST /capability/gemini  {"capability":"gemini_model_list"}
3. POST /capability/gemini  {"capability":"gemini_chat","args":{"prompt":"say OK"}}
4. POST /capability/gemini  {"capability":"gemini_search_toggle"}
5. POST /prompt             {"prompt":"say OK","site":"gemini"}
```

### Execution Steps

**Step 1 — Start daemon**
```bash
cd /home/me/Documents/projects/ui2api
setsid nohup env DISPLAY=:99 XAUTHORITY=/tmp/xvfb-run.p1iHwW/Xauthority \
  UI2API_HEADED=1 UI2API_POOL_MIN=1 \
  node --import tsx src/cli.ts promptd --port 9797 --site gemini \
  > /tmp/opencode/gemini-live.log 2>&1 &
```
Then poll `POST /capability/gemini {"capability":"gemini_model_list"}` every 5s up to 60s until it responds (or tail log on failure).

**Step 2 — Run 5 endpoint tests sequentially** using `curl -s -X POST` against `127.0.0.1:9797`, recording:
- HTTP status code
- `ok` field
- Key data fields (conversations array, model list, answer text, error message)

**Step 3 — Classify failures**
- **Session expired**: signed-out DOM, login redirect, no cookies loaded → valid finding, not a regression
- **Refactor regression**: import error, crash, wrong switch case, broken helper → regression
- **Transient**: timeout, network blip, Chrome startup race

**Step 4 — Cleanup**
```bash
pkill -f 'promptd --port 9797'
```

### Expected Results Table

| # | Endpoint | Capability | Key response fields |
|---|---|---|---|
| 1 | `POST /capability/gemini` | `gemini_list_conversations` | `ok`, `conversations[]`, `raw` |
| 2 | `POST /capability/gemini` | `gemini_model_list` | `ok`, model id strings |
| 3 | `POST /capability/gemini` | `gemini_chat` (prompt="say OK") | `ok`, answer contains "OK" |
| 4 | `POST /capability/gemini` | `gemini_search_toggle` | `ok`, toggle verdict |
| 5 | `POST /prompt` | prompt="say OK", site=gemini | `ok`, answer |

### Key Source References
- `src/capabilities/gemini.ts:177-188` — switch on `gemini_*` prefixed names
- `src/prompt/http.ts:143-161` — `/capability/gemini` handler
- `src/prompt/http.ts:126-133` — `/prompt` handler (field is `prompt`, not `text`)
- `src/prompt/pool.ts:67-69` — `UI2API_POOL_MIN` wiring

Shall I proceed with execution?
