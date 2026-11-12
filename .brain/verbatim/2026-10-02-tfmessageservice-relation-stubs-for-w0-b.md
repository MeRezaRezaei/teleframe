Child level L2, WAVE W0-b of the stage-2 model build. Repo /home/me/Documents/projects/teleframe.

You MAY nest children (L3) for reading and verification, up to depth 5. Nest to go fast. You still own and verify your final result yourself.

YOU ARE THE SINGLE OWNER OF src/Teleframe/Mirror/Models/TfMessageService.php THIS WAVE. A sibling lane (W0-a) owns TfMessage.php concurrently; do not touch it.

READ FIRST:
- docs/schema/model-build-order.md — read sections 1b (Group A positions that attach to TfMessageService), 2b (your row), 2c (your collision constraints), and 1f-bis (the naming rule).
- src/Teleframe/Mirror/Models/TfMessageService.php — read it fully; its existing relations are your byte-for-byte template.
- The migration that declares the service-message domain: search src/Laravel/Migrations for the table family that attaches here (the plan mentions tf_messages_service* and a mirrored service family).

YOUR TASK: append to TfMessageService.php the relation stub(s) for the companion tables that have NO model yet and whose attach point is this file, so W1 lanes can fill them in.

CRITICAL CONSTRAINTS:
- Do NOT create any new class file. Stubs only. W1 lanes create the classes.
- Do NOT edit TfMessage.php, TfMessage.php's siblings in other lanes' scope, migrations, tests, or docs.
- src/Teleframe/** is strictly ZERO-REGEX: no preg_* anywhere you write.
- Follow the naming rule in 1f-bis: table-to-class derivation is NOT safe on its own; TfMessageMedia, TfMessageEntity and TfMessageAction already exist with different bindings and use a Singular infix.
- If this file's domain turns out to have NO missing models, that is a perfectly good finding: verify it, report the count you checked and the evidence, and change nothing. Do not invent work.

Verify before declaring done:
- php -l clean on TfMessageService.php.
- `timeout -k 5 400 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — real tail.
- `git diff --stat` shows ONLY TfMessageService.php (or nothing at all if your finding was that no change was needed).
- Read your own diff once.

Return: 1) how many stubs added, or the evidence that none were needed 2) class names referenced 3) REAL phpstan tail 4) anything deliberately not done, and why 5) any real defect (file:line), not fixed.

Evidence before assertions.

I'll start by reading the plan and the target file.

Plan read. From §1b, only position #3 (`tf_messages_service_saved_peer_id`) is Group-A-rowed to attach here. I'll nest L3 readers to verify the service-table family exhaustively.

Three L3 readers out. Collecting them.

Child 2 found the gap: `tf_messages_service_saved_peer_id` — migrated, no model, no relation. Collecting the other two.

Both readers agree independently. Now my own verification.

Name is FREE; the naive `TfMessageSavedPeerId` is TAKEN by the non-service table — exactly the 1f-bis hazard. Checking §1d myself for the attach-point ambiguity.

§1d confirms Group D is different tables — the "see §1d" note is about the id space, not a redirect. §1b row #3 explicitly says "on `TfMessageService`". Collecting the last reader.

Child 3 is still reading the plan; I've read §1b row #3 and §1d myself, so the decision is already grounded. Writing the stub.

My diff is isolated (+5). `TfMessage.php`/`TfDialogFilter.php` are the sibling lanes W0-a/W0-c, not mine. Running phpstan.

52 errors, all `class.notFound` on not-yet-created W1 classes — my stub produces exactly 2 at line 74, the same signature as every sibling W0 stub. Confirming the attribution precisely.

Precise attribution confirmed. Collecting the last reader before I close.

It's been ~14 min on a read-only doc read whose purpose I already served directly. Cancelling it — read-only, so nothing is lost — and reporting that honestly.

W0-b done.

**1) Stubs added: 1.** `savedPeer(): HasOne` at `src/Teleframe/Mirror/Models/TfMessageService.php:72-75`.

Evidence it was needed, not invented: the service family is 7 migrated tables. Six already had models reachable from this file (`tf_messages_service`→self, `_action`→`TfMessageAction`, `_from_id`, `_reactions`, `_reply_to`, `_ttl_period`). The 7th, `tf_messages_service_saved_peer_id` (`2026_09_14_200010_create_tf_messages_tables.php:448`, 4 cols, PK `(account_id,id)`, peer-pair holder), had **no model file and no relation reaching it**. Two independent L3 readers found this separately; I confirmed both directly. Plan §1b position #3 assigns it here and says explicitly "on **`TfMessageService`**, not `TfMessage`". I read §1d myself: Group D is six *different* singular tables, so the "see §1d" note is about the disjoint id space, not a redirect of the attach point.

**2) Class names referenced:** `TfMessageServiceSavedPeerId` — **FREE**, verified. The naive name is TAKEN: `TfMessageSavedPeerId` already exists bound to `tf_messages_saved_peer_id` (non-service), and `TfMessage.php:63` already declares `savedPeer()` on it. This is exactly the 1f-bis hazard, so the stub uses the Singular/`Service` infix. Relation named `savedPeer()` to match the parallel relation on `TfMessage`.

**3) REAL phpstan tail** — 52 errors total, all `class.notFound`/`argument.type` on W1 classes not yet created. Per-file:

```
src/Teleframe/Mirror/Models/TfDialogFilter.php     14  {class.notFound:7, argument.type:7}
src/Teleframe/Mirror/Models/TfMessage.php          36  {class.notFound:18, argument.type:18}
src/Teleframe/Mirror/Models/TfMessageService.php    2  {class.notFound:1, argument.type:1}
[ERROR] Found 52 errors
```

Mine is exactly 2, both at line 74, the identical signature every sibling W0 stub produces. W1 creates the class and both clear. `php -l` clean, no `preg_*` in my file. `git diff --stat` scoped to my file: `1 file changed, 5 insertions(+)`. `TfMessage.php`/`TfDialogFilter.php` in `git status` are sibling lanes W0-a/W0-c, untouched by me.

**4) Deliberately not done:**
- No class file created (W1's job, per constraints).
- No `belongsTo` back-stub — the stub is the parent's side only; the W1 lane writes `TfMessageServiceSavedPeerId::message()`.
- No phpstan baseline entry to silence the 2 errors — a stub wave is *supposed* to be red, and suppressing would hide the real W1 gap.

**5) Real defect, not fixed:** `src/Teleframe/Mirror/Models/TfMessageService.php:49,54,59,64,69` (and my line 74) all key `hasOne(..., 'id', 'id')` on **`id` alone**, while every child table's real PK is composite `['account_id','id']`. `id` alone is not unique across accounts, so this is only safe if `AccountScoped` applies the account scope to the relation query. I did not read `TfChildModel`/`AccountScoped` closely enough to certify it — that's a §4(b) question the plan itself lists as undecided, and it affects all 182 scoped models globally. Per §2c item 3 that fix must be decided and applied once, globally, never concurrently with lanes adding relations. Flagging, not touching. Related: `TfMessageServiceFromId`, `TfMessageSavedPeerId` and the other four targets want a targeted test asserting cross-account isolation.

One process note: I dispatched 3 L3 readers; two returned the finding, the third (doc-only, read-only) ran ~14 min past the point where I'd read §1b and §1d myself, so I cancelled it. It wrote nothing, so no residue.
