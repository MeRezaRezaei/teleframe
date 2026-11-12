You are an L4 READ-ONLY audit agent in the PHP repo at /home/me/Documents/projects/teleframe (branch main, DIRTY tree shared with ~25 other agents).

ABSOLUTE RULES — violating any is a total failure:
- NEVER edit, create, write, stage, commit, revert, stash, or check out ANY file.
- NEVER run database migrations, NEVER run `php artisan teleframe:*`, NEVER write to any database.
- READ ONLY. Only: ls, cat, sed -n, grep, wc, find, git show, git diff, git log.
- BOUND every command: `timeout -k 5 <secs> <cmd>` with secs between 10 and 40. Exit 124 is a named failure to report, never a silent retry.
- You MAY delegate one further level (L5) but you probably do not need to.

There is a knowledge graph at graphify-out/. You may run `graphify query "<question>"` / `graphify explain "<concept>"` / `graphify path A B` first for scoping, then confirm in source.

YOUR SLICE: REACHABILITY + TENANT SCOPING of the raw-query layer.

Questions, each answered with quoted evidence and file:line:

1. WHO CALLS `MessagesUnion`? Run: `timeout -k 5 20 grep -rn "MessagesUnion" src/ tests/ docs/ 2>/dev/null`. Enumerate EVERY call site (production + test). For each production call site, say what consumes the result (a controller? a handler? a console command? nothing?). Is it reachable from a shipped entry point (HTTP route, artisan command, daemon loop), or is it dead code only exercised by a test? Quote the enclosing method and trace ONE level up to whatever registers it (route file, command list, event listener, provider boot).

2. Read `tests/Schema/Mirror/MessagesUnionTest.php` in full. Quote what it asserts. Does it assert on merged ORDER across both tables, or only on set membership? Does it assert account isolation? Does it ever seed a message and a service message with the SAME id? Report exactly.

3. TENANT ISOLATION, verify this claim yourself. The repo claims the global `AccountScope` is a NO-OP because `AccountContext::set()` / `::for()` / `::current()` have ZERO callers in `src/`. Run and report the actual output:
   `timeout -k 5 20 grep -rn 'AccountContext::' src/`
   `timeout -k 5 20 grep -rn 'AccountScope' src/`
   Find the AccountScope class (probably `src/Teleframe/AccountLifecycle/` or `src/Laravel/Models/`), read it, and quote what it actually does. State whether it is really a no-op, and what actually enforces tenant isolation in practice (the `PinsDeclaredForeignKeyLegs` trait? explicit where clauses? migrations with composite PKs?).

4. THE RAW-QUERY HOLE. Find every place in `src/` that builds a RAW query with `DB::table(` or `->join(` or `->leftJoin(` or `unionAll` / `->union(` / `fromSub` / `addSelect`, especially in `src/Teleframe/` and `src/Laravel/`. For each, report: file:line, the tables joined, and whether EVERY joined table's `account_id` leg is present in the WHERE or ON clause. Explicitly flag any join where `account_id` appears for one side but NOT the other, or where it appears in WHERE for the parent but the child is joined on `peer_id` WITHOUT `peer_type`. Quote the ON and WHERE clauses verbatim. Focus on `src/Teleframe/Repositories/`, `src/Teleframe/Ingest/Queries/`, and any `*Query*.php` / `*Repository*.php` / `*Union*.php` under `src/Teleframe/` and `src/Laravel/`.

5. `src/Teleframe/Ingest/MessageSearchIndexer.php` exists in the tree and is MODIFIED by another agent right now (`git status` shows ` M`). Read it and report whether it does raw joins across message tables and whether account scoping is complete on both sides of every join. Quote the join/where clauses. Do NOT modify it.

METHOD — REFUTE EVERYTHING. Much of this layer is generated; check for `@generated` markers. `git status` shows other agents' in-flight edits — do NOT trust the working tree to be stable and do NOT modify it. Distinguish REACHABLE-AND-SHIPPING from UNREACHABLE-OR-INERT.

RETURN FORMAT (dense, no preamble): numbered findings, each with SEVERITY (or "EVIDENCE"), file:line, quoted code, concrete trigger, reachable-or-not, confidence. Then direct answers to the 5 questions. Do not pad.

I'll start with scoping via the graph and then confirm in source.

The `AccountScope` grep is dominated by generated model files. Let me read the core classes directly.

The critical nuance: `AccountContext::current()` falls back to `config('teleframe.primary_account_id')`. Let me verify the config default and the ServiceProvider registration, then move to Q4/Q5.

Now the raw-query layer. Let me enumerate all raw query construction sites.

No `->join(` appeared in the non-generated Teleframe/Laravel tree. Let me confirm joins repo-wide and check the SafeDelete/ReindexSearch sites plus the in-flight diff.

Let me confirm MessagesUnion has zero dynamic/indirect callers, and read the fail-open proof test that corroborates the AccountScope claim.

I have complete evidence. Here is the audit.

---

## FINDINGS

**F1 — EVIDENCE / REACHABILITY: `MessagesUnion` is dead code exercised only by one test. Severity: MEDIUM (unreachable shipped surface).**
- `src/Teleframe/Repositories/MessagesUnion.php:61` `final class MessagesUnion` — the ONLY production symbol.
- Enumerated every hit of `grep -rn "MessagesUnion" src/ tests/ docs/`:
  - Docblock mentions only: `src/Laravel/Migrations/…create_tf_messages_tables.php:18,21`; `…drop_false_sibling_foreign_keys.php:87`; `src/Schema/Mirror/MirrorRelationPlan.php:593`; `src/Teleframe/Mirror/Models/TfMessage.php:17`; `TfMessageService.php:16,20`; `MessagesUnion.php` self-references (`:59,61`).
  - Real invocations: `tests/Schema/Mirror/MessagesUnionTest.php:66` and `:104` — `MessagesUnion::forPeer(7, 1, 42)->get()` / `->firstOrFail()`. **Both are tests.**
- Dynamic/indirect call check: `grep -rn 'Repositories\\MessagesUnion|"MessagesUnion"|class_exists.*MessagesUnion' src/ tests/ docs/ bin/` → **EXIT=1 (no matches)**. Not registered in any route, provider, command, or config. No `@generated` marker; hand-written.
- **Answer to Q1:** zero production call sites. The only consumer is `tests/Schema/Mirror/MessagesUnionTest.php`. It is **NOT reachable** from any HTTP route, artisan command, or daemon loop. Confidence: HIGH.

**F2 — EVIDENCE: `MessagesUnion::forPeer()` WHERE is tenant-complete on both union legs, despite the scope being a no-op.** `src/Teleframe/Repositories/MessagesUnion.php:104-115`:
```php
$base = fn () => DB::table('tf_messages')->select(...)->where('account_id', $accountId)->where('peer_type', $peerType)->where('peer_id', $peerId);
$service = fn () => DB::table('tf_messages_service')->select(...)->where('account_id', $accountId)->where('peer_type', $peerType)->where('peer_id', $peerId);
return $base()->unionAll($service())->orderByDesc('id');
```
Because this uses `DB::table()` (query builder) and not Eloquent, it bypasses the global `AccountScope` entirely — but it carries an **explicit `->where('account_id', $accountId)` on each of the two legs**, so scoping is complete by construction. The `->unionAll(...)` is the only such construct in all of `src/` (see F5). Not reachable, so severity of any defect here is nil; the scoping itself is correct.

**F3 — EVIDENCE: `MessagesUnionTest` DOES assert merged cross-table order, DOES assert account isolation, and NEVER seeds a same-id pair.** `tests/Schema/Mirror/MessagesUnionTest.php`:
- Merged ORDER across both tables — yes, asserted (`:70-75`): seed ids 1,5 (tf_messages) + 3 (tf_messages_service) → `self::assertSame([5, 3, 1], array_map(fn($r)=>(int)$r->id, $rows->all()))` and constructors `['message','messageService','message']`. This proves ordering is applied to the OUTER/union query, not per-leg.
- Account isolation — yes, asserted (`:61-64` seeds noise: same peer (99) same account, and `account_id=8, peer 42`; `:68 self::assertCount(3, $rows)` — the `account_id=8, id=10, peer_type=1, peer_id=42` row must be excluded, proving the account filter works).
- Same id in both tables — **NO.** `tf_messages` ids used: 1,5,9,10; `tf_messages_service` id used: 3. Disjoint. The class docblock's "id spaces are disjoint so UNION ALL cannot duplicate" premise (`:53-55`) is consistent with the test but is NOT independently tested (no same-id case). Low risk since Telegram does keep them disjoint, and a duplicate id would produce two rows (not an error) — but no test guards it.

**F4 — SEVERITY: MEDIUM. The tenant-scoping CLAIM is CORROBORATED but INCOMPLETE — `AccountScope` is a conditional no-op, and `AccountContext::current()` has a config fallback that keeps it OFF by default.** Actual grep outputs (as requested):
```
grep -rn 'AccountContext::' src/  →
 src/Laravel/Providers/TeleframeServiceProvider.php:118: $this->app->singleton(AccountContext::class, ... new AccountContext);
  src/Schema/Eloquent/AccountScope.php:20:             $accountId = AccountContext::current();
  src/Schema/Eloquent/PinsDeclaredForeignKeyLegs.php:53-55: (docblock claiming set()/for() have zero callers)
```
`AccountContext::set()` / `::for()` have **zero callers in `src/`** — confirmed. Only `AccountContext::current()` is called, by `AccountScope::apply()`.
- What `AccountScope` actually does — `src/Schema/Eloquent/AccountScope.php:18-25`:
```php
public function apply(Builder $builder, Model $model): void {
    $accountId = AccountContext::current();
    if ($accountId !== null) { $builder->where($model->qualifyColumn('account_id'), $accountId); }
}
```
It is a **no-op whenever `current()` is null**. And `current()` falls back to config (`src/Schema/Eloquent/AccountContext.php:24-28, 80-96`): `return $instance->current ?? self::configDefault();` where `configDefault()` reads `config('teleframe.primary_account_id')`, and that config key defaults to `env('TELEFRAME_PRIMARY_ACCOUNT_ID')` (`src/Laravel/config/teleframe.php:96`) → **null unless the host sets the env var.**
- **So: yes, in the default deployment the global AccountScope is a genuine no-op** — not only because `set()/for()` are uncalled, but because the one fallback (config) is null-by-default. `tests/Schema/AccountScopeFailOpenProofTest.php:104-147` empirically proves the fail-open: with no context, `ScopeBlastAnchor::query()->toSql()` contains no `account_id`, and tenant B's row leaks. `:190-209` proves the default config is null. This test is exactly the artifact the repo's claim references and it holds. Reachable? The test is real; the *runtime* leak is real on any default-configured host.
- **What actually enforces isolation in practice:** NOT the global scope. It is (a) **explicit `->where('account_id', …)` in every raw `DB::table()` query** (MessagesUnion, MessageSearchQuery, MessageSearchIndexer, SafeDelete, EloquentCursorStore, EloquentStoreIndex all carry it explicitly — see F4/F5), and (b) **declared composite foreign keys** in the DDL whose `account_id` leg is documented by the generated models as "enforced by AccountScope and the full constraint by the database" (e.g. `src/Schema/Generated/Models/*.php:58` comments). The `PinsDeclaredForeignKeyLegs` trait (`src/Schema/Eloquent/PinsDeclaredForeignKeyLegs.php`) pins the DB-side composite-FK legs; it is what actually blocks cross-tenant FK writes. The **ORM-level** global scope is the only mechanism that would be OFF by default — but since production reads go through raw `DB::table()` with explicit predicates (and Eloquent reads are the minority, used in Mirror/ models), the effective runtime isolation is the explicit where clauses + DB composite PK/FKs, NOT AccountScope. Confidence: HIGH.

**F5 — EVIDENCE / refutation of the "raw-query hole": there are NO `->join()` / `->leftJoin()` / `fromSub()` anywhere in `src/`, and exactly ONE `unionAll`.** Repo-wide:
```
grep -rn '\->join(|->leftJoin(|->rightJoin(|->crossJoin(|->union(|->unionAll(|fromSub(' src/  (incl. Generated/)
  → src/Teleframe/Repositories/MessagesUnion.php:115 (the only hit)
```
`->join(`/union-style patterns: **only MessagesUnion.php:115.** There is no join across message tables anywhere — so the hypothesized defect ("join where account_id is on one side but not the other", "child joined on peer_id without peer_type") **has no site to occur at** in the current tree. The multi-table behavior lives in (i) the `unionAll` (F2, scoped on both legs) and (ii) single-table `DB::table()` queries with explicit `account_id` predicates. Refutation confirmed. Confidence: HIGH.

**F6 — EVIDENCE: enumerated every non-generated raw-query site and each carries an explicit `account_id` predicate.** (Files, with the predicate present in each):
- `src/Teleframe/Ingest/UpdateIngestor.php` — lines 615, 830, 1128, 1151, 1162, 1172, 1183, 1189, 1197, 1210 (all `updateOrInsert` keyed with account legs; `:1172 tf_updates_messages`, `:1183/1189 tf_updates_message`, `:1197 tf_updates_status`, `:1210 tf_updates_action`).
- `src/Teleframe/Ingest/Queries/MessageSearchQuery.php:150,170` — both `->where('account_id', $accountId)` (`:152`, `:171`).
- `src/Teleframe/Ingest/SafeDelete.php:194-243` — one `$scope` closure `->where('account_id', $accountId)` applied to parents/children/tokens, plus the `tf_messages_media` special case using `message_peer_type`/`message_peer_id` (`:220`) with the same account predicate — the peer-scoping rationale is documented at `:212-219`.
- `src/Teleframe/Ingest/RouteIdempotency.php:113,135,153`, `TtlJanitor.php:64`, `EloquentCursorStore.php:49,63,79,89,106`, `EloquentStoreIndex.php:24-144`, `RoutingModeCommand.php:200` — account-keyed.
- `src/Laravel/Console/ReindexSearchCommand.php:129` — `DB::table('tf_messages')->select('account_id')->groupBy('account_id')`; a per-account listing, cross-account by design (it lists which accounts have messages); not a tenant-data leak.
No unaccounted join found. Severity: informational. Confidence: HIGH.

**F7 — EVIDENCE: `src/Teleframe/Ingest/MessageSearchIndexer.php` (in-flight, ` M`, +119 lines) does NO cross-table joins; all its `DB::table()` calls are single-table with explicit `account_id`.** Scoped full-file scan: `grep -n 'join(|union|fromSub|account_id'` returns only `account_id` predicates/comments — **zero join/union/fromSub in the file.** Raw sites (all carry `->where('account_id', $accountId)`):
- `:404-409` `tf_message_search` delete — `->where('account_id',...)->where('peer_type',...)->where('peer_id',...)->where('id',...)` — peer-scoped delete, complete.
- `:441-446` `forget()` — same four-part peer key incl. account.
- `:467-475` `forgetMany()` — `->where('account_id',...)` + conditional peer (`:472-473`) + `whereIn('id',...)`; docblock `:469-471` justifies the "NULL peer = every dialog" widening as the safe direction for deletes.
- `:527-548` `reindexAccount()` — `DB::table('tf_messages')->...->where('account_id',$accountId)` keyset pagination; single table, no join.
**No join across message tables in this file; account scoping complete on the (single) table it touches.** The +119 in-flight diff is NFC-normalization of the tokenizer (Unicode UAX #15, `Normalizer` import, `mb_strtolower` ordering), plus `TelegramException` — it does not alter any WHERE/JOIN or account scoping. I did NOT modify it. Severity: none. Confidence: HIGH.

---

## DIRECT ANSWERS

**Q1 (Who calls MessagesUnion?):** Only `tests/Schema/Mirror/MessagesUnionTest.php:66,104`. Zero production callers; zero dynamic/string callers (`class_exists` grep EXIT=1). Not registered in routes, commands, or providers. **Dead code, test-only, NOT reachable from any shipped entry point.** The class carries no `@generated` marker (hand-written). Its own `forPeer()` is correctly tenant-scoped on both union legs via explicit `account_id` where clauses.

**Q2 (MessagesUnionTest assertions):** Asserts **merged cross-table ORDER** (`assertSame([5,3,1], …ids)`, `:71`, and constructor order `:72-75`) — yes, order is asserted. Asserts **account isolation** (noise row `account_id=8, peer 42` excluded, `:63` + `assertCount(3,:68)`). **Never** seeds a message and service message with the same id (ids 1/5/9/10 vs 3 — disjoint).

**Q3 (Tenant isolation / AccountScope no-op):** Claim **verified and refined.** `AccountContext::set()/for()` have zero callers in `src/` (confirmed). `AccountScope::apply()` is a no-op whenever `AccountContext::current()` is null (`AccountScope.php:20-24`), and `current()` falls back to `config('teleframe.primary_account_id')`, which defaults to `env('TELEFRAME_PRIMARY_ACCOUNT_ID')` → **null by default** (`teleframe.php:96`; `AccountContext.php:24-28,80-96`). So the scope is genuinely OFF in a default deployment (proved empirically by `tests/Schema/AccountScopeFailOpenProofTest.php:104-147,190-209`). Actual isolation is enforced by **explicit `->where('account_id',…)` in every production raw query** + the **declared composite-FK/PK `account_id` legs in the DDL** (the `PinsDeclaredForeignKeyLegs` trait pins those), not by the ORM global scope. (The bare `grep -rn 'AccountScope' src/` returns hundreds of generated-model `use AccountScoped;` lines — those are the trait, not the scope class; I read the scope class directly to avoid that noise.)

**Q4 (Raw-query hole):** **Refuted.** There are **no `->join`/`->leftJoin`/`->rightJoin`/`->crossJoin`/`fromSub` anywhere in `src/`** and exactly one `unionAll` (`MessagesUnion.php:115`), which is explicitly `account_id`-scoped on both legs. The hypothesized join defect (account_id on one side but not the other; child joined on `peer_id` without `peer_type`) **has no site to occur at**. All non-generated `DB::table()`/`DB::raw()` sites are enumerated in F6 and each carries an explicit `account_id` predicate (plus peer-scoping where relevant). The migrations' many `DB::raw("('')")` are DDL column defaults, not queries — not part of the read/write query surface.

**Q5 (MessageSearchIndexer, in-flight):** Does **no cross-table joins**; every `DB::table()` site is single-table with an explicit `->where('account_id', $accountId)` (plus `peer_type`/`peer_id`/`id` where the operation is peer/message-scoped, `:404,441,467,527`). The +119-line uncommitted diff is NFC token normalization (adds `Normalizer`, `TelegramException`) and touches no WHERE/JOIN or account-scoping. Not modified by me. **Reachability:** this file IS reachable (search indexing is wired into ingest and the `teleframe:reindex-search` command), but it is **correct** on scoping.

**Confidence:** HIGH on all points (each backed by direct source quotation; F4 nuance about the config fallback is the one place I refined the repo's stated claim rather than just confirming it).
