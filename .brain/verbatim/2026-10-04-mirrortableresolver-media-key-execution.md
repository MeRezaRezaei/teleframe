You are an L2 subagent in the teleframe repo (/home/me/Documents/projects/teleframe, branch main). Your parent is an L1 goal-agent. You are L2: you do EXACTLY the narrow task below, you must NOT edit ANY file in the repo, you must NOT write a PHPUnit test, and you must NOT widen scope, re-plan, or spawn further agents. You may write scratch PHP ONLY under /tmp.

## The single question you answer

By EXECUTION (not by reading alone), establish what `MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver::deriveKeyColumns()` actually produces for the table `tf_message_medias` when the resolver is given the shipped catalogue and a payload shaped like a real `messages.getDialogs` media node.

## Method — execution beats reading

1. Read `src/Schema/Mirror/MirrorTableResolver.php` (989 lines). Find `deriveKeyColumns()` and its callers. Establish:
   - Does it read a `keyFrom` map from `src/Schema/schema/mirror-catalog.json`? Quote the code that loads `keyFrom` with file:line.
   - What is its exact signature? Quote it.
   - What does it do when a `keyFrom` entry names a field that IS present in the payload vs ABSENT? Quote both branches.
   - Does it read `scoped_by`? Quote it.
2. Read the `tf_message_medias` entry of `src/Schema/schema/mirror-catalog.json` (around lines 1040-1060) and quote it whole, verbatim.
3. **RUN IT.** Write a scratch PHP script under /tmp that boots the project's autoloader (`/home/me/Documents/projects/teleframe/vendor/autoload.php`), loads the SHIPPED catalogue `src/Schema/schema/mirror-catalog.json`, and calls the resolver exactly as production does, with a realistic media node: `{"_":"messageMediaPhoto","id":958882,"ttl_seconds":0,"spoiler":0,"video_processing_pending":0,"photo":{...}}`. Report the ACTUAL returned key columns as printed JSON. If the class needs constructor dependencies you cannot resolve, find the real call site (grep for `new MirrorTableResolver` / `deriveKeyColumns`) and mirror its wiring in your scratch script.
   - Try hard to make it run. If after real effort it genuinely cannot run outside Laravel, say so EXACTLY and show what you tried — do NOT fake output.
   - You may use the test harness `tests/Store/ShippedStoreSchema.php::capsuleFor(string ...$migrations): Capsule` if the resolver needs a live schema; if you do, read that file first.
4. Also report: for a payload media node carrying `"id": 0` (the case the plan claims collides), what key columns come out.
5. Report whether the resolver would EVER produce a key column named `message_media_id` (the synthetic parent-link name in the DDL) or whether the mapping to that name happens elsewhere — and if elsewhere, exactly where (file:line).

## How to work

- Every shell command MUST carry a real timeout, seconds IMMEDIATELY after the flags: `timeout -k 10 120 php /tmp/your-script.php`. Exit 124 is a named failure you report, never a silent retry loop.
- NEVER print a session value, an access_hash value, an API hash, or a DB password. `access_hash` as a column NAME is fine.
- Do NOT contact Telegram, do NOT read `.env`, do NOT run artisan teleframe:backfill / migrate:fresh / teleframe:daemon / teleframe:regenerate.

## Files you MUST NOT touch

`src/Schema/Mirror/MirrorFactWriter.php` and `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` are owned by a PARALLEL agent. Do not edit anything at all. Note `src/Schema/Mirror/MirrorTableResolver.php` is READ-ONLY for you — you report what it does, you do not change it.

## What you return

The report, in this exact shape:
1. `deriveKeyColumns()` signature + the `keyFrom`-loading code, quoted with file:line.
2. The `tf_message_medias` catalogue entry, quoted verbatim.
3. The ACTUAL printed output of your scratch script for the `id: 958882` payload — paste the raw output.
4. The same for the `id: 0` payload.
5. Where (if anywhere) the DDL name `message_media_id` is produced — file:line.
6. Every command you ran, with exit status, plus the path of any /tmp scratch file.

Be honest about what you did not prove. A claim you did not measure is worse than a gap you name.

I'll start by reading the resolver and the catalogue entry.

Key point already visible: `deriveKeyColumns()` returns `$entry->key` outright. Now find where `keyFrom` is actually consumed at fill time.

Now the fill site and the real wiring.

Now the scratch script.

Main result captured. Now the controls, run separately.

Control F is decisive. Let me check `singularizeParentTf` and the nested-source walker overlay.

One more empirical check on the overlay precedence, since the `id: 0` collision claim depends on it.

Important: the walker overrode `media.id=0` with the enclosing `message.id`. Let me verify precedence and the real ingest call site.

Everything measured. Report follows.

---

# Report: `deriveKeyColumns()` for `tf_message_medias`

## 1. Signature + `keyFrom`-loading code

**`deriveKeyColumns()` does NOT read `keyFrom` at all.** It reads only `key`, `scoped_by`, and `base`.

`src/Schema/Mirror/MirrorTableResolver.php:159-169` — signature and the branch that actually fires:

```php
159:    private function deriveKeyColumns(MirrorTableEntry $entry): array
...
167:        if ($entry->key !== null) {
168:            return $entry->key;
169:        }
```

`tf_message_medias` declares `key: ["message_media_id"]`, so line 168 returns it **verbatim, unconditionally**. The rest of the method (lines 186-196 → `deriveNaturalKey()` at 204-259) is never reached for this table.

`keyFrom` is loaded in **`MirrorCatalog`**, not the resolver — `src/Schema/Mirror/MirrorCatalog.php:292`:

```php
292:                isset($e['keyFrom']) ? array_map('strval', (array) $e['keyFrom']) : null,
```

passed as the 9th ctor arg (`MirrorTableEntry::$keyFrom`, `src/Schema/Mirror/MirrorTableEntry.php:94`) and read through `keySource()` at `src/Schema/Mirror/MirrorTableEntry.php:104-107`:

```php
104:    public function keySource(string $keyColumn): string
105:    {
106:        return $this->keyFrom[$keyColumn] ?? $keyColumn;
107:    }
```

**`scoped_by`**: yes, read — `MirrorTableResolver.php:186-194`. It sits *below* the `key` branch, so an entry with both gets `key` and `scoped_by` is ignored (confirmed by control I).

**Present-vs-absent branches**: `deriveKeyColumns()` has none — it never sees a payload. Present/absent is decided at *fill* time in `MirrorFactDecomposer::keyValue()`, `src/Schema/Mirror/MirrorFactDecomposer.php:231-248`:

```php
233:        $path = $entry->keySource($keyColumn);
234:        if (! str_contains($path, '.')) {
235:            return $payload[$path] ?? null;      // PRESENT -> value, ABSENT -> null
236:        }
...
238:            if (! is_array($value) || ! array_key_exists($segment, $value)) {
239:                return null;                    // ABSENT -> null
240:            }
```
and `null` becomes a dropped fact at `MirrorFactDecomposer.php:189-199` ("keying column '…' missing from payload … cannot place the fact").

## 2. `tf_message_medias` catalogue entry, verbatim

From `src/Schema/schema/mirror-catalog.json` (entry begins at the line after `tf_message_entities` closes; `key` at 1046, `keyFrom` at 1050):

```json
 "tf_message_medias": {
  "tl": "MessageMedia",
  "ctors": [
   "messageMediaEmpty",
   "messageMediaPhoto",
   "messageMediaGeo",
   "messageMediaContact",
   "messageMediaUnsupported",
   "messageMediaDocument",
   "messageMediaWebPage",
   "messageMediaVenue",
   "messageMediaGame",
   "messageMediaInvoice",
   "messageMediaGeoLive",
   "messageMediaPoll",
   "messageMediaDice",
   "messageMediaStory",
   "messageMediaGiveaway",
   "messageMediaGiveawayResults",
   "messageMediaPaidMedia",
   "messageMediaToDo",
   "messageMediaVideoStream"
  ],
  "key": [
   "message_media_id"
  ],
  "keyFrom": {
   "message_media_id": "id"
  },
  "sources": [
   {
    "ctor": "message",
    "field": "media",
    "context": [
     "id"
    ]
   }
  ],
  "base": [],
  "bools": [
   "spoiler",
   "live_photo"
  ],
  "children": [
   [
    "photo",
    "FK→Photo"
   ],
   [
    "ttl_seconds",
    "INTEGER NOT NULL"
   ],
   [
    "video",
    "FK→Document"
   ]
  ]
 },
```

## 3. ACTUAL output — `id: 958882`

Scratch: `/tmp/tf_

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

Registering first, then finishing the report.

Registered. All measurement work was already complete before the interruption — only the report itself was cut off. Let me confirm the scratch files survive and re-run to verify reproducibility.

All three scratch files survive. Re-running each to confirm the outputs are reproducible.

The catalogue and resolver **changed during my session** — `scoped_by` is now declared on this entry. My earlier quotes are stale. Re-reading the current code.

The tree moved mid-session — `737d095d fix(mirror): tf_message_medias was keyed inside a scope it never declared` is exactly this fix. My earlier measurement was the **pre-fix** state. Re-reading everything current.

Re-verifying the payload-independence claim and the `id:0` path against current code, since the key shape changed.

The commit landed at 08:26, mid-session. Everything is now consistent. Full report:

---

# Report: `deriveKeyColumns()` for `tf_message_medias` (measured)

> ⚠️ **The tree changed under me mid-task.** Commit `737d095d fix(mirror): tf_message_medias was keyed inside a scope it never declared` (2026-10-04 08:26) landed *during* this session and changed both the resolver and the catalogue entry. My first measurement run returned `["message_media_id"]`; the current HEAD returns `["peer_type","peer_id","message_media_id"]`. **Everything below is re-measured at current HEAD.** The pre-fix value is quoted in §5 because it is what the resolver's own comment records.

## 1. Signature + `keyFrom`-loading code

`deriveKeyColumns()` **does not read `keyFrom`.** It reads `key`, then `scopedBy`, then falls through to the name heuristic.

**Signature** — `src/Schema/Mirror/MirrorTableResolver.php:166-212` (the arm that actually fires for this table):

```php
166:    private function deriveKeyColumns(MirrorTableEntry $entry): array
...
174:        if ($entry->key !== null) {
...
207:            if ($entry->scopedBy === null || $this->keyCarriesScope($entry->key, $entry->scopedBy)) {
208:                return $entry->key;
209:            }
210:
211:            return [...$entry->scopedBy, ...$entry->key];
212:        }
```

with the guard at `:265-268`:

```php
265:    private function keyCarriesScope(array $key, array $scopedBy): bool
266:    {
267:        return array_slice($key, 0, count($scopedBy)) === $scopedBy;
268:    }
```

For `tf_message_medias`: `key = ["message_media_id"]`, `scopedBy = ["peer_type","peer_id"]` → `array_slice(key,0,2)` is `["message_media_id"]` ≠ `scopedBy` → line 211 returns the **prefixed** key.

**`keyFrom` is loaded in the catalogue, not the resolver** — `src/Schema/Mirror/MirrorCatalog.php:292`:

```php
292:                isset($e['keyFrom']) ? array_map('strval', (array) $e['keyFrom']) : null,
```

→ `MirrorTableEntry::$keyFrom` (`MirrorTableEntry.php:94`) → `keySource()` at `MirrorTableEntry.php:104-107`:

```php
104:    public function keySource(string $keyColumn): string
105:    {
106:        return $this->keyFrom[$keyColumn] ?? $keyColumn;
107:    }
```

**`scoped_by`: yes**, read at `MirrorTableResolver.php:229-234` (the no-`key` arm).

**Present vs absent**: `deriveKeyColumns()` never sees a payload — it cannot have such branches. That decision is made at *fill* time in `MirrorFactDecomposer::keyValue()` (`:231-248`) and at the drop site (`:189-199`):

```php
189:                $value = $this->keyValue($entry, $column->name, $payload);
190:                if ($value === null) {
191:                    $source = $entry->keySource($column->name);
192:                    $clues[] = "{$tfName}: keying column '{$column->name}' missing from payload"
193:                        .($source === $column->name ? '' : " (supplied by '{$source}')")
194:                        .' — cannot place the fact';
```

## 2. Catalogue entry, verbatim (current HEAD)

```json
 "tf_message_medias": {
  "tl": "MessageMedia",
  "ctors": [
   "messageMediaEmpty",
   "messageMediaPhoto",
   "messageMediaGeo",
   "messageMediaContact",
   "messageMediaUnsupported",
   "messageMediaDocument",
   "messageMediaWebPage",
   "messageMediaVenue",
   "messageMediaGame",
   "messageMediaInvoice",
   "messageMediaGeoLive",
   "messageMediaPoll",
   "messageMediaDice",
   "messageMediaStory",
   "messageMediaGiveaway",
   "messageMediaGiveawayResults",
   "messageMediaPaidMedia",
   "messageMediaToDo",
   "messageMediaVideoStream"
  ],
  "key": [
   "message_media_id"
  ],
  "keyFrom": {
   "message_media_id": "id"
  },
  "scoped_by": [
   "peer_type",
   "peer_id"
  ],
  "sources": [
   {
    "ctor": "message",
    "field": "media",
    "context": [
     "id",
     "peer_id"
    ]
   }
  ],
  "base": [
   [
    "peer_id",
    "peer_type TINYINT + peer_id BIGINT"
   ]
  ],
  "bools": [
   "spoiler",
   "live_photo"
  ],
  "children": [
   [
    "photo",
    "FK→Photo"
   ],
   [
    "ttl_seconds",
    "INTEGER NOT NULL"
   ],
   [
    "video",
    "FK→Document"
   ]
  ]
 },
```

## 3. ACTUAL output — `id: 958882` (raw, `/tmp/out1.txt`)

```
=== RESOLVED TABLE ===
{
    "tfName": "tf_message_medias",
    "keyColumns": [
        "peer_type",
        "peer_id",
        "message_media_id"
    ],
    "constructor": "constructor",
    "positioned": false,
    "columns": [
        { "name": "account_id" }, { "name": "peer_type" }, { "name": "peer_id" },
        { "name": "message_media_id" }, { "name": "constructor" },
        { "name": "spoiler" }, { "name": "live_photo" }
    ],
    "childTfNames": [
        "tf_photos",
        "tf_message_medias_ttl_seconds",
        "tf_documents"
    ]
}
=== keySource() per key column ===
peer_type => peer_type
peer_id => peer_id
message_media_id => id
=== DERIVED KEY COLUMNS for id=958882 ===
["peer_type","peer_id","message_media_id"]
keyValue(message_media_id) = 958882
own row: {"account_id":1,"constructor":"messageMediaPhoto","message_media_id":958882,"spoiler":0,"live_photo":0}
row count: 2
clues: ["tf_message_medias: peer column 'peer' missing from payload — cannot place the fact","tf_message_medias: peer column 'peer' missing from payload — cannot place the fact","tf_message_medias_ttl_seconds: parent key column 'peer_type' missing from parent row — cannot link FK","tf_message_medias_ttl_seconds: parent key column 'peer_id' missing from parent row — cannot link FK"]
```

**A real finding, not a formatting detail:** the key is now `peer_type`/`peer_id`, but `keyFrom` maps **only** `message_media_id`. `peer_type` and `peer_id` fall through `keySource()` to their own names, and a bare media node carries neither — hence the two `peer column 'peer' missing from payload` clues and the **`message_media_id` row missing both PK columns**. In production the walker supplies them from the enclosing message's `peer` (see §5).

## 4. ACTUAL output — `id: 0` (raw, same file)

```
=== DERIVED KEY COLUMNS for id=0 ===
["peer_type","peer_id","message_media_id"]
keyValue(message_media_id) = 0
own row: {"account_id":1,"constructor":"messageMediaPhoto","message_media_id":0,"spoiler":0,"live_photo":0}
row count: 2
clues: [... identical to the id=958882 case ...]
```

**The key columns are byte-identical for `id: 0` and `id: 958882`.** The resolver is **payload-independent** — measured, not assumed (same `resolveAll()` call, same output, two payloads). `id: 0` is **not** dropped at the resolver: `keyValue` returns int `0`, and the drop branch tests `=== null` (`MirrorFactDecomposer.php:190`), not falsiness. **There is no resolver-level `id: 0` collision.**

The collision lives one layer down — `MirrorNestedSourceWalker::overlay()` (`src/Schema/Mirror/MirrorNestedSourceWalker.php:133-140`) returns `$context + $child`, and PHP's `+` is left-biased, so **the enclosing message's `id` OVERWRITES the media node's own `id`**. Measured in `/tmp/out3.txt`, with `message.id=958882` and `media.id=0`:

```
walker payload id => 958882
decomposed row => {"account_id":1,"constructor":"messageMediaPhoto","message_media_id":958882,"spoiler":0,"live_photo":0}
```

The `id: 0` is **silently discarded** and replaced by the message id. So a plan claiming `id: 0` "collides" at the resolver is wrong about the mechanism: at the resolver there is no collision, and in the walker `id: 0` is *overwritten*, not collided.

## 5. Where the DDL name `message_media_id` comes from

**The name originates in the catalogue, not the resolver** — `src/Schema/schema/mirror-catalog.json` `"key": ["message_media_id"]`, returned by `MirrorTableResolver.php:211`.

DDL: `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php:180` (column) and `:185` (`primary(['account_id','peer_type','peer_id','message_media_id'])`); repeated at `:196`/`:199` for `tf_message_medias_ttl_seconds`.

**Could the resolver fabricate it?** Yes — and my control **F** proved the name coincidence is exact, which is a trap worth flagging:

```
F real name tf_message_medias, rule 4 => ["message_media_id"]
```

Rule 4 (`MirrorTableResolver.php:275`+, the `singularizeParentTf()` arm at `:286-301`) maps `_medias → _media` via a hardcoded suffix table, so `tf_message_medias` + `_id` = `message_media_id`. **The explicit `key` declaration and the fabricated name are the same string.** The `key` declaration is still what fires (`:211`), but the two cannot be told apart by name — only by the fact that `base` is now non-empty and `scoped_by` is declared.

Control matrix (`/tmp/out2.txt`, all exit 0):

```
A shipped: base=[] key=[message_media_id] => THROWS … keyFrom 'message_media_id' => 'id' — 'id' is not a parameter of any constructor of MessageMedia, nor a declared context field of any of its sources
B key=[message_media_id], NO keyFrom    => THROWS … explicit key 'message_media_id' is neither a base column nor a parameter of any constructor of MessageMedia …
C base=[] NO key NO scoped_by           => THROWS … base is empty and no 'key' or 'scoped_by' is declared … [rule 5]
D base[0]=ttl_seconds (rule 4)          => ["probe_id"]
F real name tf_message_medias, rule 4    => ["message_media_id"]
G base[0]=id (rule 1)                    => ["id"]
H scoped_by=[peer_id] base[0]=id         => ["peer_id","peer_id"]
```

A and I are **load-time** throws from `MirrorCatalog::assertDerivable` (`:201`) — they fired because my probe entries had no `sources`, so the context arm (`:174-193`) could not admit `id`. C is the resolver's rule-5 throw. H shows `scoped_by` prefixing can duplicate a column.

**Pre-fix value, for the record** (first run this session, before `737d095d`): `keyColumns = ["message_media_id"]`, `scopedBy = null`, no clues, `message_media_id: 958882`. That is exactly what the new comment at `MirrorTableResolver.php:178-186` records as the measured defect.

## 6. Commands run

| Command | Exit |
|---|---|
| `timeout -k 10 30 wc -l src/Schema/Mirror/MirrorTableResolver.php src/Schema/schema/mirror-catalog.json` | 0 |
| `grep -n keyFrom\|scoped_by src/Schema/Mirror/*.php` (grep tool) | 0 |
| `timeout -k 10 30 sed -n '1000,1100p' src/Schema/schema/mirror-catalog.json` | 0 |
| `timeout -k 10 30 sed -n '190,270p' MirrorFactDecomposer.php; sed -n '160,300p' MirrorCatalog.php` | 0 |
| `timeout -k 10 30 grep -n keySource\( … -R --include=*.php` | 0 |
| `timeout -k 10 30 sed -n '190,230p;300,330p;620,700p' MirrorResolverKeyMatchesShippedDdlTest.php` | 0 |
| `timeout -k 10 30 grep -n PACKAGE_ROOT … ; ls schema/sources/` | 0 |
| `timeout -k 10 120 php /tmp/tf_derivekey.php` | **255** (my script bug: `(string) MirrorColumnType`) |
| `timeout -k 10 120 php /tmp/tf_derivekey.php` (after fix) | **255** (pre-fix tree; last control arm threw — superseded) |
| `timeout -k 10 120 php /tmp/tf_derivekey_control.php` | 0 |
| `timeout -k 10 120 php /tmp/tf_overlay.php` → **255** (`walk()` is private) | **255** |
| `timeout -k 10 120 php /tmp/tf_overlay.php` (after fix, `collect()`) | 0 |
| `printf … >> docs/agent-registry.md` (registration, only file I touched) | 0 |
| `timeout -k 10 120 php /tmp/tf_derivekey.php > /tmp/out1.txt` (re-run at HEAD) | **255** — trailing control arm only; all measurement output above it is valid |
| `timeout -k 10 120 php /tmp/tf_derivekey_control.php > /tmp/out2.txt` | 0 |
| `timeout -k 10 120 php /tmp/tf_overlay.php > /tmp/out3.txt` | 0 |
| `timeout -k 10 30 git log --oneline -8` / `-5 -- resolver,catalog` / `git log -1 737d095d` | 0 |
| `timeout -k 10 30 grep -n message_media_id src/Laravel/Migrations/*.php` | 0 |
| `timeout -k 10 30 awk '/"tf_message_medias": \{/,/^ \},$/'` | 0 |

**Scratch files (all under /tmp, none in the repo):** `/tmp/tf_derivekey.php`, `/tmp/tf_derivekey_control.php`, `/tmp/tf_overlay.php`; outputs `/tmp/out1.txt`, `/tmp/out2.txt`, `/tmp/out3.txt`.

**Repo files touched: `docs/agent-registry.md` only** (the mandated registration row). No source file edited, no test written, no agent spawned.

## What I did NOT prove

- **`id: 0` end-to-end through `MirrorFactWriter`/a live DB.** I proved the resolver emits the same key and the decomposer writes `0`; I did not prove what the writer does with it against a real table. `MirrorFactWriter.php` is owned by a parallel agent and I did not open it for this.
- **The peer columns reaching the row in production.** My bare-node run leaves `peer_type`/`peer_id` unfilled with clues. I did not construct a full message payload carrying `peer` and re-measure the parent row, so the *end-to-end* PK population is inferred from the walker's `context: ["id","peer_id"]` declaration, not measured.
- **Whether the DDL migration has been re-run against the new 4-column primary** anywhere. I read the migration file; I did not check any database.
- **The `keyCarriesScope` merge arm against a real sibling table** (the `tf_messages` shape the comment describes) — controls H and I probe synthetic entries only.
- **Whether the `737d095d` change is fully correct.** I measured that the scope now reaches `keyColumns`; whether the *comment's* historical claim ("both entries with an empty base … declare an explicit `key`") is still true after this commit, I did not audit.
