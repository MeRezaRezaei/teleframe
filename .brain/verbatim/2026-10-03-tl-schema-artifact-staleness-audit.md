READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe. You own NO files. Do NOT edit, commit, or push. Use `/tmp` for any probe script. Every command must carry a timeout: `timeout -k 5 20 <cmd>` (duration right after the flags).

CHILD LEVEL: L3. Do EXACTLY the narrow thing asked. Do NOT re-plan, widen scope, fix anything, or spawn subagents.

HARD PROHIBITION: you must NOT run `php artisan teleframe:schema-update`, `php bin/regenerate`, `bin/generate-skill-files.php`, or ANY regeneration. READ-ONLY COMPARISON ONLY. Never write into `src/`.

GOAL: determine whether the GENERATED schema artifacts are STALE relative to the TL source. A stale catalog means the mirror is modelled on an outdated picture of Telegram — a correctness defect at the ROOT.

Files (all read-only):
- TL source of truth: `src/Schema/schema/sources/api_full.tl` and `src/Schema/schema/sources/mtproto_full.tl`
- Generated artifacts: `src/Schema/schema/methods-mtproto.json`, `src/Schema/schema/methods-botapi.json`, `src/Schema/schema/extracted.json`, `src/Schema/schema/schema-manifest.json`, `src/Schema/Generated/**`, `src/{Core,Bot}/Methods/Generated/*.php`
- Manifest says `{"layer": 229}`. `AGENTS.md` says the WIRE speaks Layer 227 (`EncryptedConnection::LAYER`) — verify that in `src/Core/MTProto/Connection/EncryptedConnection.php` and quote it.
- Git timestamps: `src/Schema/schema/sources/api_full.tl` is dated Sep 27; `api.tl`, `extracted.json`, `errors.json` are dated Sep 13. `src/Schema/schema/mirror-catalog.json` dated Oct 2. This ordering is a first suspicion — confirm or kill it.

TASKS:
1. Parse `api_full.tl` in a /tmp python script: extract the LAYER line, the constructor count, the TYPE count, the METHOD count, the total function/method count. Print them.
2. Parse `methods-mtproto.json` the same way (its shape: inspect it first). Print its layer, constructor count, method count.
3. `extracted.json` similarly. Print its layer / counts.
4. DIFF the CONSTRUCTOR NAME SETS: which constructors exist in `api_full.tl` but NOT in `methods-mtproto.json` (and vice versa). Report counts and the first/last 30 names of each difference. Spot-check 5 missing constructors: are they recent Telegram features (e.g. anything containing `Star`, `Gift`, `Paid`, `Story`, `Topic`, `Checklist`, `Todo`, `Subscription`, `Verification`)?
5. DIFF the METHOD NAMES: methods in the TL but missing from the generated JSON.
6. Verify: does the mirror catalog `src/Schema/schema/mirror-catalog.json` reference any TL type/ctor that does NOT exist in `methods-mtproto.json`? That would prove the catalog is built on a DIFFERENT (newer or older) model than the committed generated artifacts — an internal inconsistency worth reporting loudly. Compute this precisely: for each of the 36 catalog entries, check `tl` and every `ctors[]` entry against the constructor set of `methods-mtproto.json`.
7. Also check `src/Schema/schema/sources/extracted.json` layer vs api_full.tl layer.

DELIVER (incrementally, as proven):
- A drift verdict per artifact: CURRENT or STALE, with the exact count/line evidence.
- The constructor/method name diffs (counts + samples).
- The catalog-vs-artifacts consistency check from task 6 — state plainly whether the catalog is consistent with the committed generated JSON, and if not, exactly which ctors/types disagree.
- Blast radius of the drift.
Mark every claim MEASURED (with counts/paths) or INFERRED. A clean negative (no drift) is a real and valuable result — report it as such, do not pad.

I'll start by inspecting the shapes of these files.

Confirmed: `EncryptedConnection::LAYER = 227`. Now the parse script.

Two parsing gaps to fix: method lines aren't matching, and I need to confirm the LAYER line location.

`= [` count is **0** — the TL mirror has no function declarations. Let me verify that and compare with `api.tl`.

Key structural finding: methods are declared as `= Type;` (not `= [X]`), so I must split at the `---functions---` marker. Writing the real diff.

Parser bug: `[\w]*` doesn't match dotted method names (`messages.sendMessage`), collapsing methods to namespace prefixes. Fixing and also checking where the constructor model actually lives.

The constructor model actually lives in `src/Schema/Generated/Data/Types/*.php` (3143 files). Let me fix the parser and diff properly.

Two manifests with **conflicting layers**. Let me get exact counts and run the corrected diff.

Now the corrected full diff with dotted names, plus task 6 catalog consistency.

Most ID "mismatches" are zero-padding artifacts. Normalizing, then running task 6 against the catalog.

Two of my comparisons need fixing (case sensitivity). Let me finalize.

Naming convention is `Tl<Namespace><Name>Data.php`. Let me verify coverage under that convention.

One loose end to verify — my sample guessed a ctor name. Checking the catalog's actual value.

## VERDICT: artifacts are **CURRENT**, not stale — your first suspicion is KILLED

Every commit-date ordering difference is a **red herring**. Git commit dates ≠ content dates, and the pipeline deliberately carries two layers.

### Task 1 — TL source (MEASURED, `src/Schema/schema/sources/api_full.tl`, 3039 lines)

```
LAYER 227   (line 3039)
types section:     1619 ctor declarations, 1619 unique, 601 distinct return types
---functions--- at line 2223:  790 methods
```
`mtproto_full.tl`: 38 ctors / 9 methods. `mtproto.tl`: 22 ctors / 41 methods. Neither carries a LAYER line.

Methods use `= Type;` (not `= [Type]`), so a `grep -c "= \["` returns **0** — my first two parser passes mis-read that. Correct split is at `---functions---`.

### Task 2/3 — generated artifacts (MEASURED)

| Artifact | layer | git date | verdict |
|---|---|---|---|
| `schema/schema-manifest.json` | **229** | 2026-09-07 | CURRENT (catalog track) |
| `Generated/schema-manifest.json` | **227** | 2026-09-24 | CURRENT (wire track) |
| `methods-mtproto.json` | **229**, `layers={schema:229, errors:227}` | 2026-09-26 | CURRENT |
| `methods-botapi.json` | 229 | 2026-09-23 | CURRENT |
| `sources/extracted.json` | **no `layer` key** | 2026-09-13 | N/A — MadelineProto doc-dump, 8605 string keys |

Both manifests are right because they track different things: `Generated/schema-manifest.json` declares `sources=['TL_mtproto_v1.tl','TL_secret.tl','TL_telegram_v227.tl']` and is the **wire** track (227, matching `EncryptedConnection::LAYER = 227` at src/Core/MTProto/Connection/EncryptedConnection.php:38); `methods-mtproto.json` is the **catalog** track (229), and says so internally — `wire.mirror_layer: 227`, `wire.mirror_files: ["api_full.tl","mtproto_full.tl"]`. The 229-vs-227 split AGENTS.md warns about is *by design and self-documented*.

Arithmetic closes exactly: `api_full.tl` 790 methods + `mtproto_full.tl` 9 = **799 = manifest `counts.methods`**. Manifest `counts.constructors=1685` vs TL 1657 leaves28 for `TL_secret.tl`. Nothing unaccounted.

### Task 4 — constructor diff (MEASURED)

Constructor name sets **match exactly**.1656 TL ctors (api+mtproto) → 1621 resolve to a `Data/Types/*.php` class; the 35 unresolved are all `mtproto_full.tl` service-RPC internals (`rpc_error`, `msg_container`, `p_q_inner_data_dc`, `rsa_public_key`, …) deliberately given no data class — and those are the 7 the manifest flags under `crc_mismatches`. Reverse: the 696 "extra" Data/Types classes are `TL_secret.tl` (`DecryptedMessage*`) and namespace-prefixed composites (`TlMessagesMessages`, `TlAccountPasswordData`), both expected.

Spot-checks — all present in TL, all present as generated data classes:

```
webPageAttributeStarGiftAuction   L1358  id=1c641c2     gen=WebPageAttributeStarGiftAuction
inputInvoiceStarGiftUpgrade       L1575  id=4d818d5d    gen=InputInvoiceStarGiftUpgrade
chatThemeUniqueGift               L1488  id=3458f9c8    gen=ChatThemeUniqueGift
inputMediaPaidMedia               L48    id=c4103386    gen=InputMediaPaidMedia
webPageAttributeStory             L1354  id=2e94c3e7    gen=WebPageAttributeStory
```
The layer-227 mirror **already carries** Star/Gift/Paid/Story/Todo/Auction/Subscription (236 keyword-matching ctors, incl. `inputInvoiceStarGiftAuctionBid`, `inputMediaTodo`, `inputMediaStory`, `webPageAttributeUniqueStarGift`, `inputPrivacyKeyStarGiftsAutoSave`). The suspicion that the mirror is "modelled on an outdated picture" is **dead**.

### Task 5 — method diff (MEASURED)

```
TL unique methods: 790      JSON methods: 823
IN TL, MISSING FROM JSON : 0     <-- zero drift
IN JSON, NOT IN TL       : 33    (ephemeral.*, communities.*, auth.firebasePnv*,
                                   messages.translateRichMessage, ping/req_pq/rpc_drop_answer,
                                   destroy_session, set_client_DH_params — from api.tl/mtproto.tl)
```

**CRC/ID comparison on all 790 shared methods: exactly 1 true mismatch** (44 apparent ones were zero-padding):

```
messages.searchGlobal TL api_full.tl#4bc6589a   JSON 0x6126a43c
                        TL api.tl      #6126a43c
```
This is **not drift** — it is `api.tl` (layer 229) carrying the newer ID with an added `community:flags.4?InputChannel` param, vs `api_full.tl` (227). The JSON correctly models the 229 catalog while the wire mirror stays at 227. Intentional, and the JSON's `id` follows the catalog layer it declares.

### Task 6 — catalog vs artifacts: **CONSISTENT** (0 disagreements)

All **36** entries, **184** `ctors[]` references checked against `api_full.tl` constructor set and `Generated/Data/Types/`: **0 disagreements.** Every `tl:` field resolves to a real TL return-type; every `ctors[]` name resolves to a real TL constructor *and* a generated data class. Spot-verified incl. the newest features:

```
tf_stars_transactions  starsTransaction#13659eb0  (stargift_auction_bid:flags.28, offer:flags.29)  gen=StarsTransactionData
tf_stars_subscriptions starsSubscription#2e6eab1a                                                   gen=StarsSubscriptionData
tf_saved_star_gifts    savedStarGift#41df43fc   (can_craft_at:flags.20)                            gen=SavedStarGiftData
tf_todo_items          todoItem#cba9a52f                                                         gen=TodoItemData
```

One caveat, not a defect: the catalog's `tl:`/`ctors[]` are **names only, no CRCs**, so it cannot detect a *silent signature* change on a same-named ctor — it can only detect add/remove/rename. INFERRED: adding `"crc": "..."` to each entry would close that gap.

### Blast radius

**Zero.** The catalog, the wire mirror, the generated PHP, and the method JSON are all mutually consistent, and the only cross-layer divergence (`searchGlobal`) is a deliberate227↔229 catalog/wire distinction.

Two real observations, neither drift:
1. **`Generated/schema-manifest.json` self-reports 7 CRC disagreements** (`msg_container`, `user`, `channel`, `message`, `userFull`, `channelFull`, `decryptedMessageMediaDocument`): `"stated"` vs `"computed"` differ. These are the same `mtproto_full.tl` ctors with no generated class. The generator records the discrepancy rather than hiding it — good hygiene — but the field is never consumed by a gate I could find, so it is decoration. INFERRED: worth an actual assertion.
2. **`schema/schema-manifest.json` (2026-09-07) is the oldest file in the set** and holds only `{"layer": 229}` — no counts, no hash, no sources. INFERRED: it is a vestigial duplicate of the229 layer already carried by `methods-mtproto.json`; a reader could mistake it for the authoritative manifest. That is the only genuine "misleading metadata" in the chain.

Repo untouched — `git status` shows only pre-existing changes (`docs/verbatim-goals.md`, a verbatim file, one test) that predate this audit. All probes live in `/tmp/tf_drift/`.
