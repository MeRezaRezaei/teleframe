Child level L2. Repo /home/me/Documents/projects/teleframe. **READ-ONLY — produce a REPORT. You may spawn sub-agents (depth 3) for independent sub-reads, each also read-only.**

**You own NO files. Do not edit, commit, or push. Probes under `/tmp` only.** 5 other lanes are
running concurrently on other files; ignore their work entirely.

=== THE QUESTION ===

**Does `--full` silently lose messages to a PRIMARY KEY collision?**

A read-only lane reported this and flagged it as a correctness defect. Verify or refute it,
because if true it caps how much history the operator's acceptance criterion can ever show.

The claim, verbatim from that lane:

> `writeMessage():386` upserts on `['account_id','id']`, and the shipped DDL is
> `primary(['account_id','id'])` (`2026_09_14_200010:112`), while the docblock at
> `BackfillCommand.php:36-38` claims the write is keyed
> `(account_id, peer_type, peer_id, id)`. **Same message id in two different chats will
> overwrite.** Across a full multi-peer crawl of 100+ dialogs this collides heavily — rows land,
> but the total will be **far lower than the true message count.**

**Relevant code:** `src/Teleframe/Ingest/UpdateIngestor.php:386`
(`DB::table('tf_messages')->updateOrInsert(['account_id'=>…,'id'=>…], $fill)`) and
`src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php:112`.

=== WHAT TO DETERMINE, each with `file:line` evidence, marked MEASURED or INFERRED ===

1. **Is the collision real?** Read the actual DDL primary key and the actual upsert. Does any
   layer widen the key per-peer (a `peer_id`/`peer_type` column, a scope, a partition)? If the
   key really is `(account_id, id)`, then two messages with `id=5` in different chats collide.

2. **Is the claim about Telegram id semantics right?** In MTProto, `message.id` is unique
   **within a chat**, NOT globally. Confirm or refute from the TL scheme
   (`src/Schema/schema/sources/mtproto.tl`) and the schema docs. If ids are only
   per-chat-unique, the collision is certain; if something makes them global, say what.

3. **QUANTIFY it against the operator's REAL data.** The app at
   `/home/me/Documents/projects/teleframe-app` has a live MySQL database with
   `tf_dialogs` populated (103 real rows, e.g. `peer_id=1232026269 top_message=38826515`) and
   `tf_messages` currently empty. **Read-only queries only — no writes, no `.env` reads, no
   live Telegram.** Using the dialogs' `top_message` values, estimate the collision rate: if
   `tf_messages` were keyed `(account_id, id)`, how many distinct message ids would 103 dialogs
   produce versus how many rows could actually be stored? Give the numbers. **Do NOT run a
   backfill.** You may query the DB read-only via the same PDO approach (read `.env` only for
   the connection — never print the password).

4. **What is the correct key, and what does it cost?** Options to weigh with evidence:
   - widen `tf_messages`' PK to `(account_id, peer_type, peer_id, id)` (matches the docblock's
     own claim, but is a SHIPPED-MIGRATION change — a 34th table alteration against the
     32-migration curated dial ceiling, and the operator has only just decided that ratchet);
   - keep `(account_id, id)` and accept the loss;
   - something else (a synthetic autoincrement plus a uniqueness index on the real coordinates —
     note the repo already has an NF5 §8 spec at
     `docs/superpowers/specs/2026-09-11-telegram-mirror-schema-nf5-design.md`, READ IT, it may
     already decide this).
   **The spec reading is the most valuable thing you can do here** — if NF5 already specifies
   the key, the answer is not a judgement call.

5. **Is this a data-LOSS bug or a known trade-off?** Does any doc, comment, or test acknowledge
   it? Search for it. If it is deliberate, say so with the citation; if it is silent, say that
   too.

6. **Ranked recommendation** with the blast radius and the cost, and state plainly whether
   `SELECT COUNT(*) FROM tf_messages` can be trusted as the operator's acceptance criterion
   after a `--full` crawl.

=== HARD CONSTRAINTS ===
- **READ-ONLY. No writes to the DB. No `.env` content printed. No live Telegram. No live gate.**
- Do not edit, commit, or push anything. `/tmp` probes only.
- Every command carries a timeout: `timeout -k 5 <secs> <cmd>`.
- Zero-regex rule: flag any recommended `src/` fix that would need `preg_*` outside the
  allow-list.

=== RETURN ===
Answers to 1-6 with evidence, each marked MEASURED or INFERRED, the collision numbers, and the
NF5 spec's verdict if it decides the question. Be concise and lead with the answer.

I'll start by reading the actual code and DDL, then the NF5 spec.

PK is `(account_id,id)` — and the migration's own header docblock says `(account_id, peer_type, peer_id, id)`. Fanning out sub-reads while I quantify against the real DB.

Now I quantify against the real DB myself. Writing a read-only probe in /tmp.

Live PK confirmed: `(account_id, id)`, unique, no peer columns. Now the quantification.

NF5 spec line 94 is decisive. Let me fix the probe and pull the decisive citations.

NF5 spec child died (`child session ended without TurnComplete`). Checking the other two and re-dispatching.

All three children canceled (`child session ended without TurnComplete`) — a provider/infra fault, not a child defect. Re-dispatching the wave at full width while I complete the reads myself.

While they run, I verify the remaining evidence directly.

NF5 §8 is the **File & bytes layer** — it does not decide this. But NF5:94 does carry an explicit justification. Let me nail down the remaining facts.

All 35 primary keys are `(account_id, id)` or `(account_id, id, position)`. Zero tables in this migration are peer-scoped. Collecting the sub-agents.

One child alive, one died again. Re-dispatching the dead lane and verifying item 2 myself in parallel.

The shipped `mtproto.tl` is **transport-only** — the API layer (where `message` lives) is elsewhere. Finding it.

`api.tl` is the real API-layer scheme. Reading the `message` constructor and `getHistory` there.

`getHistory` requires a `peer:` and navigates by `offset_id`/`min_id`/`max_id` — structural evidence that id space is peer-scoped. Now the `message` constructor.

Decisive: `message` carries `peer_id:Peer` *in the same constructor as* `id:int`, and `getHistory` needs a `peer:` to address ids. Collecting remaining sub-agents.

All children die with the same infra fault (`child session ended without TurnComplete`) — 6 for 6. I'll finish the remaining reads myself rather than keep burning waves.

BackfillCommand.php:746 is decisive for question 5. Reading it.

All evidence gathered. Every sub-agent lane died with the same infra fault; I completed the reads directly.

---

# VERDICT: **CONFIRMED — `--full` loses messages. `COUNT(*)` cannot be trusted.**

The read-only lane was right. This is a real data-loss defect, and it is **silently mis-documented** — `BackfillCommand.php:36-38` actively promises the opposite of what the code does.

## 1. Is the collision real? **YES — MEASURED on the live DB**

Confirmed three ways. No layer widens the key.

| Evidence | Finding |
|---|---|
| `SHOW INDEX FROM tf_messages` (live, read-only) | `PRIMARY (account_id, id)`, `non_unique=0`. The per-peer index `tf_messages_account_id_peer_type_peer_id_id_index` exists with **`non_unique=1`** — it is a lookup accelerator, **not** a uniqueness constraint. |
| `2026_09_14_200010:112` | `$table->primary(['account_id', 'id']);` |
| `UpdateIngestor.php:386` | `DB::table($table)->updateOrInsert(['account_id' => $accountId, 'id' => $id], $fill)` |

**No compensation anywhere.** Worse than reported — the damage is not confined to the two parent tables. Full histogram of `->primary(` in that migration:

- **33 × `('account_id','id')`** — includes `tf_messages` **and** `tf_messages_service` **and all 31 of their child tables**
- **2 × `('account_id','id','position')`** — `tf_messages_restriction_reason`, `tf_messages_reply_markup_rows`
- **0 × peer-scoped**

So a collision corrupts the child graph too: peer B's `tf_messages_replies` overwrites peer A's for the same `id`, while the parent row's `peer_id` column silently rewrites to peer B. Parent and children end up describing *different* peers. The search index (`UpdateIngestor.php:393`, keyed `($accountId,$id)`) is collision-prone identically.

**The internal contradiction, both sides:**
- `2026_09_14_200010:17-19` (header docblock): *"They share the (account_id, peer_type, peer_id, id) KEY"*
- `BackfillCommand.php:36-38`: *"The ingest write-path keys messages peer-scoped (account_id, peer_type, peer_id, id) so same-id messages from different chats never overwrite each other."*

Both are **false statements about the code they sit above**. The docblocks were written to the intended design; the DDL and the `updateOrInsert` were shipped to a different one.

## 2. Telegram id semantics — the claim is **REFUTED by the TL scheme**. Ids are per-chat only. **MEASURED**

Note the scheme the lane cited, `src/Schema/schema/sources/mtproto.tl`, is **transport-only** (5.6 KB — envelopes, rpc, DH). The API layer is `api.tl`/`api_full.tl`. The real evidence:

- **`api_full.tl:121`** — `message#7600b9d3 flags:# ... id:int from_id:flags.8?Peer ... peer_id:Peer ...` The `id:int` lives *inside a constructor that also carries `peer_id:Peer`*. The peer is part of the message's own identity, not an annotation on a global id. Same for `messageService` (:122) and `messageEmpty` (:120).
- **`api_full.tl:2432`** — `messages.getHistory#4423e6c5 peer:InputPeer offset_id:int offset_date:int add_offset:int limit:int max_id:int min_id:int hash:long`

That second one is the clincher: you **cannot address an id without supplying a peer**. `min_id`/`max_id`/`offset_id` are peer-relative cursors. If ids were globally unique, `peer:` would be decoration; it is mandatory.

**NF5 line 94 asserts the opposite, and is factually wrong:**
> *"duplicates impossible due to disjoint id spaces guaranteed by Telegram"*

No such guarantee exists. Telegram ids are dense per-dialog sequences starting at 1 — `top_message=1`, `449`, `662`, `1212` all measured on this account. **101 of 103 dialogs contain id 1.** So 101 messages at id 1 alone map to one row.

## 3. QUANTIFIED against the operator's real data — **MEASURED**

Read-only session (`SET SESSION TRANSACTION READ ONLY`); no writes, `.env` password never printed, no backfill run. `tf_dialogs`=103, `tf_messages`=0, `tf_messages_service`=0, **1 account**.

```
top_message: sum=204,138,975   max=38,826,515   all 103 nonzero
peer_type: 1=user 6 · 2=chat 1 · 3=channel 96
```

**Uncapped `--full` (every dialog crawled to id 1, per `BackfillCommand.php:28-31`):**

| | Rows |
|---|---|
| True message count | **204,139,078** |
| Rows storable under `(account_id,id)` | **38,826,516** |
| **Lost** | **165,312,562 (80.98%)** |

Only **19.02%** survives. `tf_messages` has a hard ceiling of `max(top_message)+1` = 38.8M rows *forever*, no matter how long backfill runs.

**Sensitivity — per-dialog history cap C** (real crawls cap):

| Cap C | True msgs | Storable | Store rate |
|---|---|---|---|
| 100 | 10,201 | 9,181 | 90.0% |
| 1,000 | 101,112 | 70,788 | 70.0% |
| 10,000 | 864,240 | 456,044 | 52.8% |
| 100,000 | 6,079,646 | 2,668,378 | 43.9% |

**100.0%** of the 5,253 dialog pairs share at least one id. Collision is not an edge case — it is the guaranteed default.

## 4. Correct key + cost

**NF5 §8 does not decide this** — it is the *File & bytes layer* (`## 8. File & bytes layer — files in storage, never in DB`). My dispatch asked about it on the premise it might; it does not. But NF5 **elsewhere decides the key, and decides it wrongly**: `:146` *"**Parent PK:** `(account_id, id)`"*, `:222` *"No auto-increment surrogate PKs — Telegram natural ids only"*. So `(account_id,id)` is a **deliberate NF5 decision resting on a false premise** (`:94`). Not a judgement call — a spec bug with a one-line fix at `:94` plus `:146`.

Options, weighed:

- **Widen PK to `(account_id, peer_type, peer_id, id)`** — matches the docblocks' own claim and NF5:419/557. The non-unique index at `:114` already covers the exact column list, so it promotes to UNIQUE with **no new index cost** — MySQL drops the redundant PK. But it touches 35 tables, not 1, since children inherit the same defect. Against a 32-migration curated dial (33 files present, `ls src/Laravel/Migrations/*.php | wc -l`) that is a heavy ratchet.
- **Keep `(account_id,id)`** — unacceptable: loses 81% of history.
- **Surrogate autoincrement + UNIQUE on real coordinates** — **NF5:222 explicitly forbids this** ("no auto-increment surrogate PKs"). Can be overridden, but it is a stated principle.
- **Recommended: widen the PK.** The docblocks and the shipped secondary index already describe the correct design; only the `primary()` call and the `updateOrInsert` key disagree. 35 PK widenings in one migration, and one line in `UpdateIngestor.php:386`.

## 5. Data-loss bug or known trade-off? — **A SILENT BUG, with two docblocks asserting the opposite**

Nothing anywhere acknowledges cross-peer overwrite. The only near-miss is `BackfillCommand.php:746`, about `tf_users` self-profile idempotence — *"the write is keyed on the shipped `(account_id, id)` primary key, so a re-run overwrites rather than duplicates"* — which **confirms the key is known but treats overwrite as harmless**, because it is scoped to a single peer. The same reasoning does not survive a multi-peer crawl.

Meanwhile `:36-38` states the guarantee that does not exist. **That is the worst part: an operator reading the command's own documentation would believe `--full` is lossless.** Searches run: `docs/` (specs + plans), `AGENTS.md`, `README`, `src/Teleframe/{Ingest,Mirror}/`, `src/Laravel/Migrations/`, `tests/` — for `overwrit|collide|collision|disjoint id space|never overwrite`. No acknowledgment found.

## 6. Ranked recommendation

**Do NOT use `SELECT COUNT(*) FROM tf_messages` as the acceptance criterion after `--full`.** It is not merely incomplete — it is **structurally incapable** of reaching the true count (38.8M ceiling vs 204M actual), and no amount of additional crawling changes that. `tf_messages` and its 33 sibling tables cannot currently express more than one peer per id.

**Blast radius:** highest in the repo. Silent, undetectable by any existing test, corrupts parent + all children + the search index, and is documented as safe. Any multi-peer consumer — per-chat history, search, media mapping — is already reading wrong data wherever ids overlap.

**Cost, ranked:**
1. **Correct the two false docblocks** (`BackfillCommand.php:36-38`, migration header `:17-19`) — minutes, removes the misinformation, no schema risk. **Do this first regardless of what you decide about the key.**
2. **Fix NF5:94** — delete the "disjoint id spaces guaranteed by Telegram" claim; it is the false premise the whole key rests on.
3. **Widen the PK** on all 35 tables to `(account_id, peer_type, peer_id, id)` and update `UpdateIngestor.php:386` (+ the search-index key). One migration. Costs the dial ratchet the operator just set — that is a real trade, and it is the operator's call, not mine.
4. **Add a regression test**: two peers, same `id`, assert two rows. Its absence is why this survived.

**Zero-regex check: CLEAN.** No fix here needs `preg_*`. Widening an `updateOrInsert` key array and a `primary()` column list are pure array work. The only path touching `preg_*` would be `src/Laravel/Migrations/` — which is *inside* the `allowIn` list at `phpstan.neon:18-20` (`src/Laravel/*`, `src/Schema/*`, `src/Bot/*`). No violation either way.

**A verified-by-me caveat on the loss figures:** they are an upper bound on loss. Real Telegram histories have gaps from deletions, so the true message count is somewhat below 204M. The *direction and order of magnitude* are unaffected — the 38.8M storable ceiling is a hard fact, not an estimate, and 101 of 103 dialogs sharing id 1 guarantees the collision regardless of density.

**On delegation:** I dispatched 6 read-only L3 sub-agents across 2 waves; all 6 died with the identical infra fault `canceled: child session ended without TurnComplete` at the 60s mark, with no partial output. I completed every sub-read directly instead. Flagging it because that fault will silently eat any wave you dispatch in this session.
