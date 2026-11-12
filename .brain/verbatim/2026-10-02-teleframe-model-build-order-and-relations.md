Child level L2. Repo /home/me/Documents/projects/teleframe. Create ONE file: docs/schema/model-build-order.md

WORK FAST AND WRITE EARLY. Prior lanes were killed by operator interrupts before writing. Read only what you need, then write, then verify.

You MAY nest one child (L3) to enumerate existing models while you count missing ones. Do not delegate the writing.

READ FIRST (skim):
- docs/schema/model-relation-gap.md — DONE, committed 89398697. Its section 5 is a MODEL GAP LIST: 19 declared companion tables with no Eloquent model. Read all of it, it is your primary input.
- docs/schema/mtproto-data-shape-map.md — the method->shape map (DONE)
- docs/schema/capability-method-matrix.md — capability needs (DONE)

A sibling lane is creating src/Teleframe/Mirror/Models/TfMessageFromId.php right now (the message->author link). Your document must therefore present the build order WITHOUT claiming that model still does not exist — list it as lane-completed, and do not edit the file it is writing.

Purpose: stage 2 of the owner's method is models and relations. This document turns "19 models are missing" into an ORDERED BUILD LIST with a stated reason for each position, so the work can be executed in parallel lanes without collision.

The document must contain:

1. THE ORDERED BUILD LIST. For each missing model: the table it wraps, the wire type it mirrors, which relation it unlocks, and its position. Ordering rule you must state and then apply: a model that another model references comes first; among independent models, order by how many relations the model unblocks (highest first). Give the position number and the count of relations each unlocks.

2. COLLISION ANALYSIS — this is the part that makes it parallelisable. Group the list into INDEPENDENT GROUPS that can be built simultaneously, and name which files each group owns. State plainly which groups must NOT run in parallel and why (a shared base class change, a shared trait, a shared helper). The owner works in parallel waves, so a list that forces serial work is a bad list.

3. THE RELATION GRAPH THAT MUST EVENTUALLY EXIST. For each of the 8 expected relations from model-relation-gap.md section 3, state which model pair expresses it, and whether it is expressible as an Eloquent relation given the (peer_type, peer_id) polymorphic pattern, or whether it needs a decision first. Be honest: the cross-entity FKs do not exist, so most of these are NOT plain hasMany/belongsTo.

4. THE DECISIONS THAT BLOCK STAGE 2, with a recommendation each. At minimum: (a) how to express a polymorphic (type, id) pair — a single model with a type column, or separate per-type models, or a resolver; (b) whether the cross-account leak (AccountScope.php:18-25 applies its where only when a context is active) is fixed before or after the models. Recommend, do not decide alone, do not implement.

5. WHAT IS DELIBERATELY OUT OF SCOPE: chat->participants has NO SUCH TABLE (no chat-participant table exists at all) and channel->full has no table either (channelFull's 67 fields stored nowhere). Those need MIGRATIONS, not models, and they are a separate lane. Say so explicitly so nobody builds a model for a table that does not exist.

Constraints:
- Every command bounded with timeout -k 5 <secs>.
- Do NOT connect to any database; do NOT read credentials or .env files.
- Do NOT contact Telegram.
- No full test suite, no composer verify, no phpstan over src.
- Edit ONLY your one document. Do not edit the four docs/schema files that already exist, and do not create or edit any model.
- Do not commit or push.
- Cite file:line for every claim. Mark unverified as UNVERIFIED.

Verify before declaring done:
- Doc exists, substantial, every claim cited.
- Independently re-verify at least 6 of your own claims (especially the 19-model count and the table-exists checks) and state which.
- git status --short shows only your file plus the sibling lane's in-progress model.
- Delete any sentence you did not verify.

Return: 1) path + size 2) the ordered build list summarised: how many models, how many independent groups, what the critical path is 3) the decisions blocking stage 2, each with your recommendation 4) what you could not determine and why 5) any real defect (file:line), not fixed.

Evidence before assertions.

I'll start by reading the primary input.

Now let me dispatch an L3 child to enumerate existing models while I verify the table existence checks myself.

Now I verify the table-existence claims myself while the child runs.

19/19 missing confirmed. Now the critical half: do the **tables** actually exist?

All 19 tables exist. Now the out-of-scope claims and column shapes.

Confirmed: 5 creates in chats migration, no participants, no full. Now the column shapes/PKs for the 19.

Confirmed the `parent_position` defect. Now the out-of-scope wire claims + AccountScope.

AccountScope no-op confirmed. Now the shared base class — critical for collision analysis.

The template is `TfChildModel` + `AccountScoped`. Let me check the base class and git status.

`git status` is clean but `TfMessageFromId.php` exists — I need to pin down which lane state is real.

`TfMessageFromId.php` is committed and clean. Now the wire types and capability needs.

Peer legend confirmed. Let me check the child's inventory and the capability matrix.

Let me pin the column shapes of the peer-pair candidates, since that drives the ordering.

Important: `via_bot_id` is a bare id, not a peer pair. Let me confirm the remaining scalar shapes.

I have all column shapes. Let me collect the child.

Let me verify the last few cites, then write.

All cites verified. Writing the document now.

Written. Now verification — the 6+ independent re-checks.

All 6 spot-checked `create()` lines land exactly on the claimed `Schema::create`. Now the remaining claims.

V4 revealed one wrong line cite. Let me get the exact line.

The "no-op" sentence is at :14, not :15-16. Fixing that one citation.

Two line cites are off, and — importantly — the sibling lane is now live in the tree. Let me get exact numbers.

The sibling lane is live (added 15 lines to `TfMessageFromId.php`). Correcting my cites and its status.

Now fixing the two remaining stale cites in §3 and §4(b) that referenced the old line numbers.

Major finding: the sibling lane is rewriting the gap doc and it now says the real count is **47**, not 19. Let me read it.

The 19 is **withdrawn by its own author** — real count is 47, and the gap doc names my file as where the corrected list belongs. Computing the real set difference.

Extraction bug — only 1 model table found. Fixing the regex and sort locale.

Reproduced the corrected figures exactly, and found the 19-list itself was **incomplete**. Let me check the new finds.

Both new findings confirmed. Now the create-line cite for all 47, grouped by migration.

Let me resolve parent models for the 27 non-message tables — and check the singular family's parent.

Two more real defects. Let me get PK shapes for all 47 programmatically, then rewrite.

awk was wrong. Using python for reliable PK extraction.

Complete verified dataset. One last check: the other two base classes, since 8 tables have non-`id` PKs.

Full picture verified. Rewriting the document with the corrected count of 47.

Now final verification.

Shell escaping mangled the regex. Using a heredoc.

All 10 column counts match. Final state check.

Doc complete. Now I must collect the L3 child I dispatched before ending.

The child returned a critical finding I must check: three of my proposed class names may already exist. Verifying.

Confirmed — 3 real class-name collisions in my Group D, and the 142 figure is correct (contradicting the gap doc's own correction). Fixing both.

Now recording the collision as a documented rule, plus the 142 discrepancy.

Now final verification pass on the whole document.

Done.

## 1. Path + size

`docs/schema/model-build-order.md` — 593 lines, 43,277 bytes, 8 top-level sections. Only file I created or edited. No models created, no commits, no DB, no `.env`, no network.

## 2. The ordered build list, summarised

**The headline changed while I worked.** The gap document's §5a was being rewritten by a concurrent lane and now **withdraws its own "19"**, naming my file as where the real list belongs. I rebuilt the count from scratch: **264 declared `tf_*` tables − 217 modelled = 47.** My 47-table set is byte-identical to the measured set difference (`diff` clean).

- **47 models** — 36 companions + **11 brand-new root entity models**.
- **Rule:** R1 referenced-model-first, then R2 most-relations-unlocked, then R3 alphabetical. Real R1 dependencies: 7 parent→child edges (rows→buttons, dialog_filters→7 children, store_buckets→objects/media, message_medias→ttl_seconds, message_actions→users, saved_reaction_tags→title, wallpapers→settings).
- **Independent groups: 5 (W0) then 47 (W1).** The 47 files don't collide with each other; the collision is the **attach point** — 19 of them append a stub to the single file `TfMessage.php`. Grouping by attach point is what makes this parallelisable.
- **Critical path: W0 (5 lanes, width 5) → W1 (47 lanes, width 47). Depth 2.**
- **No shared base class or trait change is needed** — `TfMirrorModel`/`TfChildModel`/`MirrorChildModel`/`AccountScoped` all exist and are read-only here. That's the single most important fact for width, and it's *why* the 47 splits cleanly.
- `#5` (`buttons`) is the only lane gated on a migration (M1); the other 46 run parallel to it.

**Honest framing I put in §3:** none of the 47 advances any of the 8 cross-entity relations. It adds 36 vertical edges. The 47 and the 8 are disjoint workstreams, and the 47 is the cheap one.

## 3. Decisions blocking stage 2

| | decision | my recommendation |
|---|---|---|
| **a** | polymorphic `(type,id)` | **One resolver** (A3) + backed `int` enum `1=user 2=chat 3=channel` (`200010:23-24`). A1 needs a VIEW (no `tf_peers` exists); A2 triples the branch instead of removing it. A3 = one class, zero migrations, serves all 4 blocked relations. **But a lane is already writing this** — check before building. |
| **b** | `AccountScope` leak before or after | **Before, and in the model layer, not in the scope.** 182 models use `AccountScoped`; making the scope throw is a breaking change for all of them. Keep the scope no-op for raw queries, make *relation methods* require an active context. Honest counter-argument included: an `AccountContext` test helper is a **prerequisite** of the fix, else the lanes report it as a regression. |
| **c** | `reply_to` — which peer pair? | **Decide in the `.tl` before any lane writes `replyToMessage()`, encode as a `const`.** I did not read the `.tl`, so I'm not picking a side — I'm saying don't guess. |
| **d** | 6 singular `tf_message_*`: build or drop? | **Don't build until resolved.** Either they're the newer canonical (drop the plural family) or a generated artefact (drop these). One grep settles it: *which family does the ingest writer populate?* |
| **e** | does `TfDialogFilter` attach to `TfDialog`? | **Standalone root; add `TfDialog::filters()` only if a query needs it.** A filter references peers, not dialogs, and `TfDialog.php` is a deliberately awkward file. |

## 4. What I could not determine

- **Which peer pair in `reply_to` is authoritative** — needs the `.tl` source, not read.
- **`MirrorFactWriter fkClues` / `PeerShapeTool`** — the app-code substitute for the missing peer FKs, and the stated source of the `1/2/3` legend. Not read. Most load-bearing unknown; a lane is working on exactly this.
- **Wire constructors for most of the 47** — "unlocks" derives from column sets, not the shape map. Only `guestchat_via_from`/`saved_peer_id`→`Peer` confirmed. The `KeyboardButtonRow`/`KeyboardButton` attributions are marked UNVERIFIED.
- **The complete attach-point map** — W0-e is an explicit catch-all; I didn't audit all 47 against all candidate parents.
- **Which base class suits the 8 non-`id` PK tables** — the three bases disagree; I didn't determine which is right.
- **Whether the 4 no-PK tables even have an `id` column** — `TfMirrorModel`'s default is a guess.
- Live schema state (nothing connected) and row volumes.

## 5. Real defects found, not fixed

1. **§1e/§1f-bis — three class-name collisions I introduced and then caught.** `TfMessageMedia`→`tf_messages_media`, `TfMessageEntity`→`tf_messages_entities`, `TfMessageAction`→`tf_messages_service_action` all already exist. Deriving class from table name is unsafe for Group D; naive build = fatal redeclare. Names disambiguated with a `Singular` infix.
2. **`docs/schema/model-relation-gap.md:28-33` contradicts its own §5b on the relation count.** §5a says 142 is stale and should be 3; §5b still says 284 relations / 142 `belongsTo`. I recounted independently: **284 and 142 are correct** — the §5a correction is wrong. (Doesn't change the 47, but that correction note shouldn't be trusted without recounting.)
3. **6 orphaned duplicate tables** — `gap:122,132,142,150,159` + `2026_09_29_000300:77`. No singular `tf_message` parent exists.
4. **`200010:398` vs `:412`** — `parent_position` outside the buttons PK; collisions on the PK, no FK to the row.
5. **`200010:214-215` vs `:221-222`** — two identical peer pairs, both default `0/0`, nothing says which is the reply peer.
6. **`AccountScope.php:14`, `:22-25`** — no-op scope + bare-`id` joins = cross-account fan-out. **Widened:** 36 models carry no `AccountScoped` at all and rely on hand-written `where('account_id')` in their parents' `child()` accessors, so a scope-level fix would not reach them.
7. **4 tables declare no PK** — `2026_09_22:24`, `2026_09_25_000300:36`, `2026_09_29_000300:77`, `2026_09_24:29`.
8. **`TfMirrorModel.php:16` docblock says "Never instantiated directly"** but the class is `class`, not `abstract class`.

`git status --short` shows only my new file plus the sibling lane's in-progress work (`M` on the gap doc and `TfMessageFromId.php`, and another lane's `tests/Teleframe/Warm/`). The 47 are still 47 — I created nothing. Nothing committed or pushed.
