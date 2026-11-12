You are a Level L2 narrow-check agent in /home/me/Documents/projects/teleframe. You own ONE deliverable: an exhaustive inventory of a specific false claim across the repository. You must NOT edit, create, or delete ANY file. Read-only work only. You may nest further (depth cap L5); a nested agent must also be read-only.

## The claim to hunt for
A comment or docblock asserting that **none** of the 19 `messageMedia*` constructors carry an `id` parameter. Variants to search for include, but are not limited to:
- "carry NO `id`"
- "carry no `id`"
- "no `id` parameter" / "no id parameter"
- "none of the" ... "id"
- "19 constructors"
- "19 messageMedia"
- assertions that `message_media_id` cannot come from the media itself / must come from the enclosing message / from the message's own id
- assertions that `messageMediaStory` has no id, or that it is "id-less" / "idless"

The claim is FALSE. `messageMediaStory#68cb6283 flags:# via_mention:flags.1?true peer:Peer id:int story:flags.0?StoryItem = MessageMedia;` at `src/Schema/schema/sources/api_full.tl:137` DOES carry a bare `id:int` (a StoryItem id).

## Scope of the search
Search the WHOLE repository, tracked and untracked, for any file asserting this. Include, but do not limit to:
- `src/Laravel/Migrations/`
- `src/Schema/Mirror/`
- `tests/`
- `docs/`

Use ripgrep (`rg`) for speed, with sensible patterns, plus case-insensitive and looser variants. Try patterns like:
  rg -n -i 'carry no|carries no|no .id. param|19 constructor|19 messageMedia|messageMediaStory' -g '!vendor' -g '!node_modules' -g '!.git'
  rg -n -i 'message_media_id' -g '!vendor'
and then READ the surrounding context of each hit to decide whether it actually carries the claim versus merely mentioning the name.

Be careful to distinguish:
- a file that merely mentions `messageMediaStory` or `message_media_id` (not a false claim) — label it CLEAR
- a file that asserts the false claim — label it CLAIM
- a file that is a GENERATED artifact and must never be hand-edited — label it GENERATED

## Specifically confirm or refute these four locations
Read each of these files and report, with exact `file:line` and the exact quoted text, whether that location actually carries the claim:
1. `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`
2. `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php` (expected near lines 67-68)
3. `src/Schema/Mirror/MirrorTableResolver.php` (expected near lines 183-184)
4. `tests/Schema/Mirror/FabricatedMediaKeyTest.php` (expected near lines 32-34)

For each: CLAIM or CLEAR, with the verbatim text and the real line numbers.

## Also report
- Any file containing a quoted shell command like `grep -c '^messageMedia#'` — report `file:line` and the verbatim quoted command. Note that this form returns 0 because no constructor is named `messageMedia#<hash>`; the working form is `grep -c '^messageMedia'`. Confirm the actual return of both forms.
- Any other file whose comment contradicts the actual schema in a way related to this same area.

## Constraints
- Read-only. No edits. No writes. Not even scratch files inside the repo; use /tmp if needed.
- Never print a session value, an `access_hash` value, an API hash credential, or a DB password.
- Do not contact Telegram, do not read `.env`, do not run artisan commands.
- Every command bounded: `timeout -k 5 <secs> <cmd>`.

## Return format
1. A table of every hit: `file:line` | verdict (CLAIM / CLEAR / GENERATED) | verbatim quoted snippet (keep short).
2. The four confirm/refute results with real line numbers.
3. Every quoted `grep -c` command found, with its real output.
4. Anything else false or self-contradictory you noticed in this area, with `file:line`.
Be exhaustive on the search but concise in prose.

I'll start with the four specified locations, then fan out into the exhaustive search.

Two CLAIMs confirmed. Now the migrations plus the broad sweep.

Schema fact confirmed. Migration #1 is CLEAR. Now the exhaustive sweep.

Strong new leads. Let me confirm the `grep -c` forms and read each candidate.

Let me read the remaining candidates: decisions.md, the plan doc, and check generated/derived surfaces.

Search complete. All four locations resolved, plus five additional sites in the same error family.

## 1. Hit table

| file:line | verdict | verbatim snippet |
|---|---|---|
| `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php:67-69` | **CLAIM** | ``* `message_media_id` STAYS, and it is not a fabricated column: `MessageMedia` is`` / ``* a pure union whose 19 constructors (`api_full.tl:124-142`) carry NO `id``` |
| `src/Schema/Mirror/MirrorTableResolver.php:183-185` | **CLAIM** | `// message's `id`, which `MessageMedia` itself never carries (all 19` // `messageMedia*` constructors in `api_full.tl:124-142` have no `id` // parameter…` |
| `tests/Schema/Mirror/FabricatedMediaKeyTest.php:30-36` | **CLAIM** | `` * `messageMedia` is a PURE UNION and carries no identity of its own:`` … `` * constructors and NOT ONE `id` parameter between them (api_full.tl:124-142`` / `` * There is no `messageMedia#4cf4d72d` and no per-media `id` in any TL file in`` |
| `tests/Schema/Mirror/FabricatedMediaKeyTest.php:31` | **CLAIM** + broken command | ``grep -c '^messageMedia#' src/Schema/schema/sources/api_full.tl` finds 19`` |
| `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:131` | CLAIM (narrow form) | ``  `message_media_id` is still not a `MessageMedia` constructor parameter,`` |
| `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:413-414` | CLAIM (narrow form) | ``column (`message_media_id`, `message_action_id`) that no `MessageMedia``` |
| `tests/Ingest/MessageMediaReachesTheWriterTest.php:43-44` | CLAIM (narrow form) | ``message_media_id` is a fabricated parent-link / column no `MessageMedia` constructor carries.`` |
| `docs/verbatim-goals.md:4700` | CLAIM (narrow form) | `` `message_media_id` exists on no `MessageMedia` ctor, so the decomposer dropped the row with`` |
| `docs/superpowers/plans/2026-10-04-mirror-writer-integrity.md:387` | CLAIM (narrow form) | `'tf_message_medias keys on message_media_id, which no constructor carries. '` |
| `docs/superpowers/plans/2026-10-04-mirror-writer-integrity.md:448` | CLAIM (narrow form) | `message_media_id is fabricated, no` / `constructor carries it, so two messages resolving media id 0 collide.` |
| `src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php:18-19` | **CLEAR (contradicts the CLAIMs)** | `messageMediaStory.id collides with the parent FK column id (plain-name collision under the flat path) → dropped` |
| `docs/decisions.md:44-46, 115, 132-135` | **CLEAR (the correction record)** | `"a derived name for the ctor's own `id`" — read off … **without reading the code**` / ``The column is unfillable *from `messageMedia` itself`* `` |
| `docs/schema/model-build-order.md:68, 203-204` | CLEAR | `own id space (`message_media_id`, …)` / `own id space; **not** `tf_messages.id`` |
| `docs/schema/mirror-relation-graph.md:578-579` | CLEAR | PK `account_id, peer_type, peer_id, message_media_id` |
| `docs/superpowers/extractions/2026-09-12-family-messages.md:57` | CLEAR | `discriminator `constructor` (19 ctors)` |
| `src/Schema/schema/mirror-catalog.json:1040,1048,1051` | GENERATED | `"messageMediaStory"`, `"key": [... "message_media_id"]`, `"keyFrom": {"message_media_id": "id"}` |
| `src/Schema/Generated/Data/Types/MessageMediaStoryData.php:11-13` | **GENERATED** | `/** DTO for messageMediaStory of MessageMedia.` |
| `src/Schema/schema/sources/extracted.json:845` | **GENERATED** | `"object_messageMediaStory_param_id_type_int": "Story ID"` |
| `src/Schema/schema/sources/{api.tl,api_full.tl}:137`, `schema/sources/TL_telegram_v227.tl:137`, `src/Core/MTProto/TL/Schema/UserScopeSchema.php:417` | GENERATED / schema truth | `messageMediaStory#68cb6283 flags:# via_mention:flags.1?true peer:Peer id:int story:flags.0?StoryItem = MessageMedia;` |
| `src/Teleframe/Mirror/Models/{TfMessageMedia,ResolvesMessagePeerScope}.php` | CLEAR | ``(`messageMediaWebPage.peer`, `messageMediaStory.peer`, …)`` — cites only `.peer` |

## 2. The four locations

1. **`2026_09_14_200010_create_tf_messages_tables.php` — CLEAR.** Zero hits for `messageMedia`/`message_media`. It does not declare `tf_message_medias` at all; the test itself concedes this at `FabricatedMediaKeyTest.php:118-122`.
2. **`2026_09_29_000100_create_tf_mirror_gap_tables.php` — CLAIM, lines 67-69** (not 67-68): `MessageMedia is a pure union whose 19 constructors (api_full.tl:124-142) carry NO `id` parameter between them`.
3. **`src/Schema/Mirror/MirrorTableResolver.php` — CLAIM, lines 183-185** (not 183-184): ``message's `id`, which `MessageMedia` itself never carries (all 19 `messageMedia*` constructors in `api_full.tl:124-142` have no `id` parameter, so there is no bare `message_media_id` to fall back to)``.
4. **`tests/Schema/Mirror/FabricatedMediaKeyTest.php` — CLAIM, lines 30-36** (not 32-34), plus the broken `grep -c` at line 31.

## 3. The quoted `grep -c` command — measured

`FabricatedMediaKeyTest.php:31` quotes `grep -c '^messageMedia#' src/Schema/schema/sources/api_full.tl` and asserts it "finds 19".

```
grep -c '^messageMedia#' api_full.tl  => 0 ← the quoted form, as claimed "19"
grep -c '^messageMedia'    api_full.tl => 19    ← the working form
ctors matching ^messageMedia AND having id:int  => 1
  → messageMediaStory#68cb6283 ... peer:Peer id:int story:flags.0?StoryItem
```

So the quoted command returns **0**, not 19 — no constructor is named `messageMedia#<hash>`, the bare union is `MessageMedia`. And once the corrected form is used, the count is 19 but the corollary is still false: **1 of the 19 does carry `id:int`.**

No other quoted `grep -c` in the repo targets `messageMedia`. The remaining 40+ `grep -c` occurrences are unrelated.

## 4. Other findings in this area

- **Self-contradiction between two shipped migrations.** `2026_09_14_200012_create_tf_message_medias_tables.php:18-19` explicitly documents `messageMediaStory.id` colliding with a parent FK column — i.e. the repo's own DDL knows a `messageMedia*` constructor carries `id`. `2026_09_29_000100_create_tf_mirror_gap_tables.php:67-69`, dated one day later, asserts the opposite as measured fact. One of the two is wrong; the schema is the tiebreaker and it sides with `:18-19`.
- **The claim's own conclusion is unimpaired.** `message_media_id` is still correct to source from the enclosing message's `id` for 18 of 19 constructors, and the widened key `(account_id, peer_type, peer_id, message_media_id)` is still right for the shipped catalog. What is false is the universal quantifier used to justify it — and it was used as a *gate*: `MirrorTableResolver.php:181-185` reasons that because no bare `message_media_id` exists, `key` must name the enclosing message's id and be prefix-scoped.
- **`messageMediaGiveawayResults#ceaa3ea1`** (same line range) additionally carries `launch_msg_id:int`, a second id-shaped field the "NOT ONE" phrasing also overlooks.
- **The generated artifacts already record the truth** and contradict the hand-written comments: `extracted.json:845` carries `"object_messageMediaStory_param_id_type_int": "Story ID"` — so the doc generator saw an id on a `messageMedia*` constructor that three hand-written comments deny.
