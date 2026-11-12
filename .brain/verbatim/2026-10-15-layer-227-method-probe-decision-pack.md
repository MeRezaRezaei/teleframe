Repo: /home/me/Documents/projects/teleframe (PHP 8.3, Laravel 12, PHPUnit 12).

DO NOT COMMIT. This is a MEASUREMENT + DOCUMENTATION task. Do not change any production behaviour. Another session owns and is editing `bin/export-public-repo.sh`, `src/Teleframe/Store/*`, `tests/Support/FakeStoreApi.php`, `tests/Teleframe/Mirror/` — do NOT touch those. Write your output file EARLY; lanes here get cut off constantly, and a partial correct file beats a perfect unwritten one.

## Context
The wire speaks MTProto **Layer 227** (`EncryptedConnection::LAYER`) while the schema catalog is **Layer 229**. This gap is DELIBERATE — never "fix" it by editing the layer constant.

A committed file `tests/Live/LiveLayerGapReportTest.php` enumerates **23 methods** that cannot exist on a Layer-227 wire. Today they are refused before any I/O and reported without a verdict, because "widen the wire or accept the gap" is a PRODUCT decision for the operator.

Your job: turn that open question into a decision the operator can actually make.

## What probe-able means
A method is **probe-able** iff its declared RESPONSE TYPE exists at Layer 227. If the response type is absent at 227, no real account can ever exercise it, so no probe can settle it.

## Steps
1. Read `tests/Live/LiveLayerGapReportTest.php` to get the 23 method names. Confirm the count is 23.
2. For each, find its declared response type in the catalog: `src/Schema/schema/methods-mtproto.json` and/or `src/Schema/schema/sources/*.tl`.
3. Determine whether that response type is PRESENT at Layer 227. Find the authority: grep for `227` / `layer` / `LAYER` under `src/Schema/`. If the repo carries per-layer `.tl` sources or a machine-readable layer marker, use it. **If the repo does not record layer membership for types, say so explicitly and do not guess.**
4. Classify all 23 as PROBE-ABLE or NOT PROBE-ABLE, each with named evidence (file + the entry you read).
5. Prior claim to CHECK, not trust: `communities.*` and `ephemeral.*` do NOT exist at 227 (not probe-able), while `messages.*` and `auth.*FirebasePnv*` DO (probe-able). Verify or refute with evidence.
6. Write `docs/schema/layer-gap-decision-pack.md` containing: one-paragraph problem statement; a 23-row table (method | response type | probe-able yes/no | evidence); the two counts; and what each choice costs:
   - (a) ACCEPT the gap — documented, refused at runtime, no wire change.
   - (b) WIDEN the wire toward 229 — what it breaks: the deliberate 227-vs-229 split, `EncryptedConnection::LAYER`, and every existing Layer-227 deployment.
   End with the option the evidence supports, framed as a recommendation to the operator, not a decision you took.
7. Skip any test file. Do NOT add a test — the value here is the decision pack, and a contrived test is worse than none.

## Hard rules
- NEVER change `EncryptedConnection::LAYER`, any layer constant, or any production behaviour. Measurement and one markdown file only.
- NEVER hand-edit `@generated` files under `src/Schema/Generated/**`. Read only.
- Every command carries a real `timeout -k 5 <secs>` prefix, sized to real duration. `php bin/regenerate` is slow — give it `timeout -k 5 280` if you use it.
- NEVER run the full suite; never `composer verify`.
- Do not claim a method probe-able without naming the evidence showing its response type at 227. "The repo does not record this" is a correct and valuable answer.

## Return
Concise: the 23-row table; the two counts; whether the `communities.*`/`ephemeral.*` vs `messages.*`/`auth.*FirebasePnv*` split held up; the exact evidence source you used for layer membership; and the path to the decision pack.

I'll start by reading the report test and locating the layer authority.

23 confirmed (3 auth + 9 communities + 8 ephemeral + 3 messages). Now the layer authority:

Layer authority found. Now let me confirm the markers and extract response types for all 23.

Perfect — `api.tl:3117 // LAYER 229`, `api_full.tl:3039 // LAYER 227`. Now the measurement:

My type index returned 0 — script bug (`---types---` never precedes the types). Fixing:

Still 0 — my filter rejected `#`-bearing type lines, but types *do* carry ids. Rewriting with a correct type-declaration index:

Now the repo's own authority path (PHP), plus exact line numbers for all 23 evidence rows:

Everything measured. Writing the decision pack now:

Now falsifying my own table — direct grep on `api_full.tl` for each of the 6 claimed-absent and a sample of claimed-present types:

Table survives independent falsification. Confirming I touched nothing else:

Nowledge Mem server is down (connection refused) — skipped the save; the finding is durably written in the repo file, which is its right home anyway.

## Result

**Count confirmed: 23.** The 23 pinned names (`tests/Live/LiveLayerGapReportTest.php:66-98`, 3+9+8+3) match exactly the 23 `methods-mtproto.json` entries with `wire.blocked_by == "not-in-wire-mirror"`.

**Probe-able: 17 · Not probe-able: 6**

| # | Method | Response type | Probe? | Evidence |
|---|---|---|---|---|
| 1 | `auth.finishFirebasePnvLogin` | `auth.Authorization` | YES | `auth.authorization` — `api_full.tl:232` |
| 2 | `auth.firebasePnvSignUp` | `auth.Authorization` | YES | `auth.authorization` — `api_full.tl:232` |
| 3 | `auth.initFirebasePnvLogin` | `auth.FirebasePnvIntent` | **NO** | absent@227; `auth.firebasePnvIntent` — `api.tl:2274` |
| 4 | `communities.create` | `Updates` | YES | `updatesTooLong` — `api_full.tl:482` |
| 5 | `communities.getJoinedCommunities` | `messages.Chats` | YES | `messages.chats` — `api_full.tl:288` |
| 6 | `communities.getParticipantJoinedChats` | `communities.ParticipantJoinedChats` | **NO** | absent@227; `api.tl:2236` |
| 7 | `communities.getPeerLinkRequests` | `communities.PeerLinkRequests` | **NO** | absent@227; `api.tl:2232` |
| 8 | `communities.toggleAllPeerLinkRequestApproval` | `Bool` | YES | `boolFalse` — `api_full.tl:1` |
| 9 | `communities.toggleCommunityCollapsedInDialogs` | `Updates` | YES | `api_full.tl:482` |
| 10 | `communities.toggleParticipantBanned` | `Bool` | YES | `api_full.tl:1` |
| 11 | `communities.togglePeerLink` | `Bool` | YES | `api_full.tl:1` |
| 12 | `communities.togglePeerLinkRequestApproval` | `Bool` | YES | `api_full.tl:1` |
| 13 | `ephemeral.deleteAllWelcomeMessages` | `Bool` | YES | `api_full.tl:1` |
| 14 | `ephemeral.deleteMessage` | `Bool` | YES | `api_full.tl:1` |
| 15 | `ephemeral.deleteWelcomeMessage` | `Bool` | YES | `api_full.tl:1` |
| 16 | `ephemeral.editMessage` | `Updates` | YES | `api_full.tl:482` |
| 17 | `ephemeral.getCallbackAnswer` | `messages.BotCallbackAnswer` | YES | `api_full.tl:843` |
| 18 | `ephemeral.getWelcomeMessages` | `ephemeral.WelcomeMessages` | **NO** | absent@227; `api.tl:2271` |
| 19 | `ephemeral.reportMessage` | `ReportResult` | YES | `reportResultChooseOption` — `api_full.tl:1982` |
| 20 | `ephemeral.sendMessage` | `Updates` | YES | `api_full.tl:482` |
| 21 | `messages.composeRichMessageWithAI` | `messages.ComposedRichMessageWithAI` | **NO** | absent@227; `api.tl:2240` |
| 22 | `messages.requestChatJoinWebView` | `WebViewResult` | YES | `webViewResultUrl` — `api_full.tl:1544` |
| 23 | `messages.translateRichMessage` | `messages.TranslatedRichMessage` | **NO** | absent@227; `api.tl:2238` |

Per namespace: `auth` 2/3 probe · `communities` 7/9 · `ephemeral` 7/8 · `messages` 1/3.

**The prior claim is REFUTED in both directions.** `communities.*`/`ephemeral.*` are *mostly probe-able* (7 of 9, 7 of 8 — `Bool` at `api_full.tl:1`, `Updates` at `:482`), not "absent at 227 at all." `messages.*` is *mostly NOT* (2 of 3 229-only) — the opposite of "DO exist at 227." The split tracks the **response type**, not the namespace, and cuts across every boundary. The load-bearing method `auth.initFirebasePnvLogin` is in the not-probe-able 6, so the Firebase-PNV pair is unreachable as a unit.

**Layer-membership source:** `// LAYER 229` at `src/Schema/schema/sources/api.tl:3117`, `// LAYER 227` at `src/Schema/schema/sources/api_full.tl:3039`, read through the shipped `WireSchemaCoverage::layerOf()` (`src/Schema/WireSchemaCoverage.php:470`) — which returned 229/227/0/0. Corroborated by `src/Schema/schema/schema-manifest.json` (`layer: 229`), `src/Schema/Generated/schema-manifest.json` (`layer: 227`, `TL_telegram_v227.tl`), and `methods-mtproto.json` (`layer: 229`, `wire.mirror_layer: 227`). **The repo records layer at FILE granularity, not per type** — each `.tl` is a single-layer snapshot, so "type X at 227" = "X declared in the LAYER-227 file". No per-type layer table exists, and none is needed.

The 6 absences were re-falsified by direct grep: 0 hits each in `api_full.tl`, ≥2 hits each in `api.tl`; every claimed-present type has hits in `api_full.tl`.

**Decision pack:** `docs/schema/layer-gap-decision-pack.md` — recommends (a) ACCEPT, on the evidence that widening buys the least: all 6 not-probe-able remain unanswerable even on a 229 wire, so the 227-vs-229 split, `EncryptedConnection::LAYER`, and live deployments would be risked for nothing. Framed as a recommendation, not a decision.

Nothing committed, no production behaviour touched, no test added, no full suite run. `git status` shows only my one new file (`tests/Teleframe/Mirror/` is the other lane's, untouched).
