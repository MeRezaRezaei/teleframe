You are a CHILD AGENT at level L2. You OWN exactly one slice: a READ-ONLY evidence-gathering investigation that produces a DECISION RECOMMENDATION about decision D-028 in this repo. You must NOT edit, create, or delete ANY file in the repo. You must NOT run migrations, regenerate, or commit/push. You may spawn your own subagents (L3) if the research splits — e.g. one lane mining the TL source and one lane mining the repo/migrations/tests — and that is encouraged.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## The open question (D-028)
The mirror schema has a shared tenant/owner table `telegram_accounts`. It has (at least) two candidate columns that tenant foreign keys across ~263 mirror tables could point at:
- `telegram_accounts.ID`
- `telegram_accounts.USER_ID`

The repo is inconsistent. Some migrations create tenant FKs targeting `.ID`; others target `.USER_ID`. In particular src/Laravel/Migrations/2026_10_04_000200_retarget_tenant_foreign_keys.php was written to retarget selected tables to `.USER_ID`, while other migrations still point at `.ID`. The Postgres test fixtures were recently changed to seed BOTH columns (see tests/Pg/PgTestCase.php `seedPgTenants()`) specifically so that this disagreement is EXPOSED rather than hidden.

So: what is the correct canonical tenant key for the Teleframe mirror, and why?

## Authority rules (this matters more than repo convention)
- The specification of record is schema/sources/TL_telegram_v227.tl — Telegram's own layer-227 schema.
- Then real-world relational database-design facts (what a tenant/account key must satisfy: uniqueness, width, signedness, nullability, whether it is the natural key Telegram itself uses).
- The project's existing preference is NEVER authoritative. If the repo is wrong, the recommendation must say so.
- The fix direction is TOWARD Telegram's shape. Never recommend weakening an assertion or working around a constraint.

## What to investigate and report
1. What does Telegram's own schema say an "account" / "user" / "account owner" identity IS? Search the .tl file for the relevant constructors (e.g. the long-user/user id type, the account-related types, the peer-id variants). Quote the TL definitions verbatim with line numbers. What is the natural, canonical, stable identifier in Telegram's model, and what are its type/width constraints in the TL?
2. What do the mirror's own migrations actually declare for `telegram_accounts` — full column list, types, nullability, uniqueness, primary key? Find every migration that touches `telegram_accounts` and reconcile their declarations. Note any conflicts.
3. Enumerate, quantitatively, which mirror tables currently point their tenant FK at `.ID` vs `.USER_ID`. Give real counts, produced by reading the migration files / catalog, not by estimating. Use bounded, read-only commands (e.g. grep-style searches and short PHP one-liners that only READ files — never connect to a database).
4. Read tests/MySql/CuratedDialMigratesOnMysqlTest.php, tests/Schema/Mirror/TenantAccountForeignKeyTest.php and tests/Pg/* to establish what the current gates actually assert about this, and what would have to change if the canonical key moves.
5. Look for any existing written reasoning in docs/decisions.md, docs/plans/, docs/schema/, .brain/ about D-028 or about tenant keys. Quote what is already recorded and say whether it is still sound.
6. Give a clear RECOMMENDATION with: the canonical key, the evidence for it, the alternatives considered, the concrete migration ordering/strategy to converge every tenant FK onto it (respecting that migrations are already-shipped history — a new migration must move it forward, and `down()` behavior matters), and WHAT EVIDENCE WOULD MAKE THE RECOMMENDATION WRONG.

## Hard constraints
- READ-ONLY on the repo. No file writes at all, not even scratch files inside the repo. Use /tmp for any scratch work.
- NEVER read .env or any file containing credentials, session strings, or access hashes. NEVER run anything that dials Telegram.
- Never run: teleframe:backfill, migrate:fresh, teleframe:daemon, teleframe:regenerate, any `php artisan migrate`.
- Every command bounded with `timeout -k 5 <seconds>`. Exit 124 is a named failure you report, never a silent retry loop.
- If a command fails or a provider error hits you, RETRY THE SAME CALL roughly every 10 seconds. An external error is never a reason to stop or narrow scope.

## What to return
A decision brief, no padding:
1. Recommended canonical tenant key (one line, unambiguous).
2. TL evidence (verbatim quotes + line numbers).
3. Repo evidence: real counts of FKs pointing at .ID vs .USER_ID, plus the `telegram_accounts` column declarations with the migration file each came from.
4. What existing gates assert and exactly which would need to change.
5. Existing recorded reasoning, quoted, with a verdict on whether it survives.
6. Alternatives considered and rejected, with reasons.
7. Concrete convergence strategy (ordered steps, forward-only migration, down() behavior).
8. "What would make this wrong" — the falsifying evidence.
Say plainly if any part is unresolved rather than guessing.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Interruption: the whole wave was killed together by the upstream provider failure (all three siblings returned the identical `canceled: parent canceled` signature). Working tree is clean — `git diff` is empty, so you left no residue and lost nothing on disk. Your ORIGINAL task is unchanged and still in force. Pick up exactly where you stopped; do not re-plan and do not trust residue.

Working tree is clean (`git diff` empty) — the wave kill lost nothing on disk. Re-running the investigation. Dispatching three L3 lanes in parallel (all read-only, zero write-collision).

Three L3 lanes dispatched (TL schema, migration census, tests+docs). Collecting now.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Interruption: the wave was killed together by the upstream provider failure (`canceled: parent canceled`). Working tree shows no residue from you (you are read-only), so nothing was lost on disk. Your ORIGINAL task is unchanged and still in force. Pick up exactly where you stopped.

Resumed. My three L3 lanes were dispatched; the kill likely took them out too. Checking status before deciding whether to resume or re-dispatch.

All three lanes died with the identical `canceled: parent canceled` signature. Per doctrine, I resume the **same** task_ids — their sessions retain the context they already gathered, which is cheaper and more accurate than re-running.

All three resumed with session context intact. Collecting — waiting on the migration census lane first since it's the longest quantitative job.

Strong quantitative lane. Two critical findings worth flagging: the effective state is already **264 → `user_id`**,0 → `.ID`; and `user_id` is **nullable with no FK**, while `.ID` is an auto-increment surrogate. Let me collect the other two lanes.

Decisive: `account_id` occurs **0 times** in the schema; canonical identity is bare `long` on `user#31774388 id:long`. Collecting the last lane.

MCP layer timeout, not a lane failure. Retrying the same call.

All three lanes collected. Three findings materially contradict my task brief, so I'll verify the load-bearing ones myself before writing the recommendation.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: The wave was killed together again by the upstream provider failure (`canceled`). You are read-only, so there is nothing of yours on disk to salvage. HEAD is still 8b478962. Your ORIGINAL task is unchanged and still in force; pick up exactly where you stopped and do not re-plan.

All three lanes collected and I independently verified the load-bearing facts. I have everything; writing the brief.

Note: three premises in my task brief turned out to be **factually wrong**, and that changes the shape of the answer — I've verified each myself rather than passing the brief through.

---

# DECISION BRIEF — D-028: canonical tenant key for the Teleframe mirror

## 1. Recommendation (one line)

**`telegram_accounts.user_id` — the bare64-bit `long` Telegram user id — is the canonical tenant key, and it is already the effective target of all 264 tenant FKs.** The key question is therefore settled in the direction the fix went; the real remaining defects are a fixture that cannot test the answer, a dangling authority citation, and the two-registry problem D-028 itself names.

## 2. TL evidence

**File of record correction:** `src/Schema/schema/sources/TL_telegram_v227.tl` **does not exist**. The layer-227 schema in this repo is `src/Schema/schema/sources/api_full.tl` (3039 lines, self-identifying `// LAYER 227` at line 3039). `api.tl` is layer 229. Findings below are from `api_full.tl`.

```
api_full.tl:89
user#31774388 flags:# self:flags.10?true ... bot:flags.14?true ... premium:flags.28?true
  ... id:long access_hash:flags.0?long first_name:flags.1?string ... = User;
```
```
api_full.tl:88
userEmpty#d3bc4b7a id:long = User;
```
```
api_full.tl:22
inputUser#f21158c6 user_id:long access_hash:long = InputUser;
```
```
api_full.tl:73
peerUser#59511722 user_id:long = Peer;
```
```
mtproto.tl:4
long ? = Long;
```

Five facts, each load-bearing:

1. **Canonical user identity is a bare `long`, unconditional.** `id:long` has no `flags.N?` qualifier, so every `user` — including `userEmpty` — carries it. It is the only unconditional numeric field in the constructor.
2. **`account_id` occurs 0 times** in `api_full.tl`, `api.tl`, `mtproto.tl`, `mtproto_full.tl`. **Telegram has no concept of an "account id" that differs from a user id.** This is the single most important line of evidence for D-028 and it is independent of any repo convention.
3. **`longUserId` / `LongUserId` / `UserId` occur 0 times** in all four `.tl` files. There is no box type. `LongUserId` is a red herring — it does not exist in layer 227.
4. **`Authorization` carries no user id at all** (`authorization#ad01d61d … hash:long … = Authorization;`, line 656) — `hash` is a per-authorization-session hash, not an identity. An account's identity reaches the client only nested in a `User`: `auth.authorization#2ea2c0d4 … user:User = auth.Authorization;` (line 232). MTProto `auth_key` is likewise keyed by no user id (`bind_auth_key_inner#75a3f765 … perm_auth_key_id:long …`, mtproto.tl:24). **The auth-key layer and the user-identity layer are disjoint in the schema.**
5. **A bot is a user, not a separate entity.** `bot:flags.14?true` is a *flag on `user`*, and `id:long` is unconditional alongside it. Telegram gives bots the same id space.

**Firm negative finding:** `api_full.tl` contains **exactly one comment line in3039** (`// LAYER 227`). No comment anywhere explains *why* user ids are 64-bit. Any rationale must come from outside the TL files, which were out of scope for this slice.

## 3. Repo evidence

### `telegram_accounts` effective shape (verified)

| column | type | null | unique | PK | source |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AI | no | — | **YES** | `2026_09_09_000201:24` (`$table->id()`) |
| `user_id` | BIGINT **UNSIGNED** | **YES** | **YES** (`telegram_accounts_user_id_unique`) | no | create `…000201:28`; unsigned+unique `2026_10_04_000100:133,142` |
| `label` / `type` | VARCHAR(255) / VARCHAR(16) | no | composite w/ `app_id` | no | `…000201:26-27,35` |
| `app_id` | BIGINT UNSIGNED | yes | — | — | `…000201:25` (FK→`telegram_apps`, nullOnDelete) |
| `owner_type`/`owner_id` | VARCHAR/BIGINT | yes | — | — | `…000201:29-30,38` |
| `revoked_at` | TIMESTAMP | yes | — | — | `2026_09_27_000100:76` |

Four decisive facts:
- `id` is an **auto-increment surrogate**, unsigned BIGINT, never altered after creation.
- `user_id` is **nullable, has no default, and carries NO outgoing FK** (`grep 'foreign('user_id')'` across migrations → zero hits).
- `id` and `user_id` are **populated independently** — nothing back-fills one from the other. A row can be `id=1, user_id=NULL`.
- Signedness coupling is real: create ships `user_id` **signed** while all 264 `tf_*.account_id` are **unsigned**; MySQL rejects that pairing at DDL (**ERROR 3780**). This forces the shipped order `000100` (unsigned) → `000200` (retarget) → `000700` (bulk add).

### FK census (counts I verified myself)

I ran the grep directly. **All 8 occurrences of `on('telegram_accounts')`:**

```
2026_09_14_200030_create_tf_updates_tables.php:46    references('id')
2026_09_14_200030_create_tf_updates_tables.php:248   references('id')
2026_09_14_200030_create_tf_updates_tables.php:301   references('id')
2026_09_14_200031_create_tf_channel_participants_tables.php:84   references('id')
2026_09_14_200031_create_tf_channel_participants_tables.php:157  references('id')
2026_09_14_200031_create_tf_channel_participants_tables.php:197  references('id')
2026_10_05_000100_fold_saved_star_gift_num…php:359   references('user_id')
2026_10_04_000200_retarget…php:23                   (docblock quote only, not code)
```

| target | as shipped | **effective (post-all-migrations)** |
|---|---|---|
| `.ID` | **6** | **0** |
| `.USER_ID` | 0 | **264** |
| other / no column list | 0 | 0 |
| total | 6 | **264** |

Derivation: the 6 `.ID` declarations are neutralized by `2026_10_04_000200`, which retargets exactly those six (`tf_updates`, `tf_update_routing`, `tf_update_state`, `tf_channel_participants`, `tf_channel_updates`, `tf_update_differences`) to `user_id` as `{table}_tenant_fk`. `2026_10_04_000700` then adds `{table}_acc_tenant_fk → user_id` for the remaining 258 via a runtime `tf_*`-discovery loop asserting `EXPECTED_TENANT_TABLES = 264`. Independent corroboration: `TenantAccountForeignKeyTest.php:119` sets `MEASURED_TENANT_TABLES = 264`. 6 + 258 = 264. ✓

**Correction to the brief:** it said "~263 tables" and that "other migrations still point at `.ID`". Both are wrong. The count is **264**, and **no effective FK points at `.ID`** — the six `.ID` declarations exist only as shipped history, already overridden. The 264/263/266 history in the plans is three successive correct values across `tf_message_entities` deletion and the C5 fold.

## 4. What the gates assert, and what would change

| Gate | Runs | Asserts | Blast radius if key moved to `.ID` |
|---|---|---|---|
| `TenantForeignKeyTargetTest.php:402-408` | always (sqlite) | `foreign_columns === ['user_id']` | **fails**, and `:445-449` fails (it asserts the vault row id is *refused*) |
| `TenantAccountForeignKeyTest.php:393`, `:597-602` | always (sqlite) | `legs === ['user_id']` | **fails** |
| `RelationIntegrityTest.php:260` | always (sqlite) | `['user_id']` | **fails** |
| `Pg/DeferredFkTest.php:188-192` | opt-in `TELEFRAME_PG=1` | substring `REFERENCES telegram_accounts(user_id)` | **fails** (one substring) |
| `MySql/ForeignKeysAreEnforcedOnMysqlTest.php:156-161` | opt-in | seeds **only `user_id`** | **fails** at child insert |
| `MySql/CuratedDialMigratesOnMysqlTest.php:34-38` | opt-in | **COUNT only** — no `REFERENCED_COLUMN_NAME` filter | **passes either way** — target-agnostic |
| `TelegramAccount
