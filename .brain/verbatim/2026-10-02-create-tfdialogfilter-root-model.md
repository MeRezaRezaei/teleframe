Child level L2, WAVE W0-c of the stage-2 model build. Repo /home/me/Documents/projects/teleframe.

You MAY nest children (L3) for reading and verification, up to depth 5. Nest to go fast. You still own and verify your final result yourself.

YOU ARE THE SINGLE OWNER OF THE NEW FILE src/Teleframe/Mirror/Models/TfDialogFilter.php THIS WAVE. Sibling lanes own TfMessage.php, TfMessageService.php and the Group-D roots concurrently; do not touch those.

READ FIRST:
- docs/schema/model-build-order.md — sections 1c (your 8 tf_dialog_filters tables), 2b (your row), 2c item 7 (TfDialogFilter vs TfDialog.php must NOT run together until a decision), and 1f-bis (naming rule).
- The migration declaring tf_dialog_filters and its children — find it with a glob first.
- src/Teleframe/Mirror/Models/TfMessage.php and TfMessageService.php — for the base-class and relation style, including the class-level PHPDoc convention (every union-payload sibling has one; the bare-pair ones do not).
- MirrorChildModel.php and TfMirrorModel.php — decide which base class fits a root table, and say why in your return.

YOUR TASK: create the ROOT model src/Teleframe/Mirror/Models/TfDialogFilter.php, with:
- correct base class, traits, table binding and casts, matching sibling style exactly;
- a class-level PHPDoc in the house style;
- relation stubs for the 7 child tables of the tf_dialog_filters family, pointing at the class names the naming rule yields — so W1 lanes fill them in;
- the 8th position (the parent itself) is this file.

CRITICAL CONSTRAINTS:
- You create ONE file. Do NOT create the 7 child classes — W1 lanes do that.
- Do NOT add a filters() relation to TfDialog.php. Section 2c item 7 forbids it until a decision is made. Report the decision you think is needed instead.
- Do NOT edit src/Core/**, migrations, tests, docs, or any other model.
- src/Teleframe/** is strictly ZERO-REGEX: no preg_* anywhere you write.
- Follow the naming rule in 1f-bis.

Verify before declaring done:
- php -l clean on your new file.
- `timeout -k 5 400 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — real tail. This is a new src/Teleframe file so phpstan IS the gate.
- git status --short shows your one new file plus the other lanes' in-progress work; do not stage or clean anything of theirs.
- Read your own file once end to end against 2 siblings and confirm the style matches.

Return: 1) path 2) base class chosen and why 3) the relation stubs added and their class names 4) REAL phpstan tail 5) the §4(e) decision you recommend (does TfDialogFilter attach to TfDialog, or stand alone) 6) anything deliberately not done, and why 7) any real defect (file:line), not fixed.

Evidence before assertions.

I'll start by reading the required docs and finding the migration.

Now I have everything. Writing the root model, mirroring `TfMessage.php` (the closest shape: composite `(account_id,id)` with a real `id` column, `constructor` discriminator, hasOne/hasMany children on `id`).

All 14 phpstan errors are in my file (the raw list is exhaustive — zero other files). Let me read my file back and compare structurally against the two designated siblings.

**1) Path** — `src/Teleframe/Mirror/Models/TfDialogFilter.php` (new, 90 lines, untracked). Nothing else created or edited.

**2) Base class: `TfMirrorModel` + `AccountScoped`** — not `MirrorChildModel`. `tf_dialog_filters` is a *root* table (it holds the union discriminator `constructor` and the 9 inline `flags.?true` category booleans); `MirrorChildModel`'s own docblock scopes it to "hand-authored NF5 **child** (1:1 fact / 1:N vector) tables". Second reason, and the one that decides the whole file's shape: this table has a **real telegram `id` column**, so `TfMirrorModel`'s `primaryKey = 'id'` is genuine and the 7 children hang off that id as ordinary Eloquent relations. `TfDialog` had to override `$primaryKey = 'account_id'` and hand-write `Builder` accessors because a dialog's identity *is* its peer (no `id`); that is precisely the shape this table does **not** have. Hence no `$primaryKey` override, no `childKey()`, and `hasOne`/`hasMany` like `TfMessage`/`TfMessageService`.

**3) Relation stubs (7)** — all on `('id', 'id')`, names and targets from §1c, which is the class name the 1f-bis derivation yields (`tf_dialog_filters_*` → `TfDialogFilter*`):

| method | type | target class | table | PK |
|---|---|---|---|---|
| `title()` | HasOne | `TfDialogFilterTitle` | `tf_dialog_filters_title` | (account_id,id) |
| `titleEntities()` | HasMany | `TfDialogFilterTitleEntities` | `..._title_entities` | (account_id,id,position) |
| `pinnedPeers()` | HasMany | `TfDialogFilterPinnedPeers` | `..._pinned_peers` | (account_id,id,position) |
| `includePeers()` | HasMany | `TfDialogFilterIncludePeers` | `..._include_peers` | (account_id,id,position) |
| `excludePeers()` | HasMany | `TfDialogFilterExcludePeers` | `..._exclude_peers` | (account_id,id,position) |
| `emoticon()` | HasOne | `TfDialogFilterEmoticon` | `..._emoticon` | (account_id,id) |
| `color()` | HasOne | `TfDialogFilterColor` | `..._color` | (account_id,id) |

1f-bis collision check run before writing — all 8 names free (`test -e` × 8, plus a `grep -rn "class TfDialogFilter" src/ tests/` → no hits). Position ordering follows the catalog's own `base`/`children` sequence (`mirror-catalog.json:440`).

**4) REAL phpstan tail** — exit **1**, `[ERROR] Found 14 errors`. All 14 are in my file, 2 per child stub, and the raw list is exhaustive (**zero errors in any other file**, which is also the proof the rest of `src/` was green before I started):

```
TfDialogFilter.php:58:Class ...TfDialogFilterTitle not found. [identifier=class.notFound]
TfDialogFilter.php:58:Parameter #1 $related of method ...Model::hasOne() expects class-string<Illuminate\Database\Eloquent\Model>, string given. [identifier=argument.type]
… identical pairs at :63 (TitleEntities/hasMany), :68 (PinnedPeers/hasMany),
  :73 (IncludePeers/hasMany), :78 (ExcludePeers/hasMany),
  :83 (Emoticon/hasOne), :88 (Color/hasOne)
```

This is not a mistake in the file — it is the wave plan's gate hole, see item 7. `php -l` clean (exit 0), zero-regex self-check clean (no `preg_*`; also phpstan's `disallowedFunctionCalls` `preg_*` rule did not fire). `git status --short` = `?? src/Teleframe/Mirror/Models/TfDialogFilter.php` only — the sibling lanes' work is not in this worktree, so there was nothing of theirs to stage or clean, and I staged/cleaned nothing.

**5) §4(e) decision I recommend — stand alone, and I need you to know the doc's own reasoning is half-unverified.** A filter references *peers*, not dialogs: `_include_peers` / `_exclude_peers` / `_pinned_peers` all carry `chat_id/user_id/channel_id/msg_id`, and nothing in the 8 tables points at a dialog row. `tf_dialogs` has no `filter_id` either, so the reverse edge does not exist in the data. The family is self-contained under `(account_id, id)` and the root is fully useful with no cross-entity edge. **Recommend: `TfDialogFilter` stands alone; no `filters()` on `TfDialog`.** The edge, if ever added, is 1:N *filter → peers*, and it must resolve per peer_type (chat 2 / user 1 / channel 3) against the identity worktree — which is §4(a)+(b) territory, not a `TfDialog` edit. Two corrections to the doc while I'm here: its "UNVERIFIED: I did not read `TfDialog.php` in full" caveat is now closed (I read all 130 lines — `TfDialog`'s relations are `Builder` accessors by design, `:93-99`, and its PK genuinely has no `id`), and the true reason not to add the accessor is stronger than "speculative": the FK does not exist in either direction. I encoded the prohibition in the file's own docblock (`:30-32`) so the next lane cannot add it by accident.

**6) Deliberately not done**
- **No `TfDialog::filters()`** — §2c item 7 forbids it until §4(e) is decided, and `TfDialog.php` is a sibling-owned/live file.
- **No `$primaryKey` override, no `childKey()`, no `Builder` accessors** — see item 2; `id` is a real column.
- **No `@property` block** — `TfMessage`/`TfMessageService` (the two files I was pointed at, and the closest shapes) carry prose-only class PHPDoc. `TfDialog`/`TfChannelUpdate`/`TfTodoList` do carry `@property`; the house is genuinely split and I followed my designated siblings. Easy one-line follow-up if W0-a/b standardize the other way.
- **No children, no phpstan config edit, no ignore comments, no baseline** — all forbidden, and the phpstan banner in the output bans suppression outright.
- **No L3 nesting.** The reads were 6 files + 3 targeted greps; dispatching a child to re-read a file I then had to read myself would have been slower and would have cost me the content I needed. I also dispatched no L3 *verification* agent, so the sibling-style comparison in item 7 is my own read, not a second opinion.

**7) Real defect, not fixed — the W0 stub wave is structurally un-gateable by phpstan, and it will hit every stub lane, not just mine.**
- `docs/schema/model-build-order.md:306` asserts "Critical path: W0 → W1. Depth 2" and `:294` splits W0 (stubs, 0 model files) from W1 (47 model files), but the plan never checks that consequence against the gate. A W0 stub that forward-references a W1 class **cannot be phpstan-clean**, because PHPStan resolves `Foo::class` and `class.notFound` fires at level 5 (level is irrelevant — it is a level-0 check, always on). So W0-a/b/c/d/e, taken as a wave, all land red. The two "fixes" both available are ones I am not allowed to take: suppress (banned), or edit the shared `phpstan.neon.dist` (four other lanes are running that same gate concurrently — a write-write collision by construction).
- **My recommendation, for whoever owns the plan:** drop the W0/W1 split for stub waves and make each family **one lane** — root + its children in a single commit — which is green on arrival, keeps the naming rule collision-free (the reference is resolvable without reading the sibling), and removes a wave from the critical path (depth 2 → 1). Failing that, W0's contract has to say "red until W1 lands, do not gate on phpstan" explicitly, so no lane mistakes the 14 errors for its own bug. The stub wave buys very little: it only moves 7 `hasOne`/`hasMany` lines earlier, and it is the sole cause of the red gate.
