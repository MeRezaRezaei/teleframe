# PLAN LOG — SUMMARY: Version Two end to end

**Plan:** `.brain/plans/2026-10-13-v2-end-to-end.md`
**Companion logs:** `…-changelog.md` · `…-risks.md` · `…-considerations.md`

## What this plan is

v2 is not a feature list. In the operator's words the official view is *"not v3 we have v1 and we
want to relase v2"*, and *"v2's full requirements are the six capabilities, COMPLETED"* — so the
work is finishing what exists and making it usable from a host app, not adding capability.

## How it was produced

Seven read-only lanes in parallel, one per capability plus one for the consumption contract, each
returning file:line evidence and a verdict per obligation. Every figure below carries the command
that produced it. Nothing was carried forward from a plan or a doc — which mattered, because two of
the lane's findings **refuted** earlier recorded beliefs.

## The headline, and it is not what the brief suggested

**`bin/prove-host-install.php` PASSES** — the package installs and boots in a fresh Laravel host.
PHP `^8.3`, `laravel/framework: ^13.0`, 14 `ext-*` declared, PSR-4 correct, **zero routes
registered by the package itself**, and `docs/scaling.md:13` states the horizon/polling-job friction
is gone. The operator's *"usable inside another app"* is substantially true already.

**V1.1 is 6 of 6 BUILT.** Premium-aware caps (nine data-driven rows, live `user.premium` probe),
two-section split, browser-renderable HTML with an embedded stylesheet, three queue drivers, and a
durable absence detector with an hourly schedule. This is the most complete capability in the
package, and the brief did not know it.

**V1.4 is 96.4% covered** — 972 of 1008 methods resolve and all 787 encodable mtproto methods have a
TL signature; the 36 refusals each name a reason, and bot-over-MTProto parity is clean because
`BotAccountScope extends UserAccountScope`. The riskiest axis is the clean one.

## What is actually broken, and it is two things, not twenty

1. **The flow runs backwards.** `AccountWorker.php:107` is handed a `RedisStreamSink` and
   `RedisStreamSink.php:43` `xadd`s to `tg:stream:updates` **before any DB write**. The DB ingest
   is a *later, separate consumer* (`IngestConsumer.php:266`). `ShouldDispatchAfterCommit` is proven
   for Centrifugo and tstore, never for the Redis stream — because the stream is not downstream of
   the commit. Redis is the system of record; Postgres is a consumer. The operator's design is the
   inverse.

2. **The bus carries a payload, not an id.** `StreamSchema.php:50-52` inlines the entire decoded
   update. There is no `update_id` in the schema. Clause 9 of the mission says handlers carry
   *"single id of update"*.

These are one defect with two faces, and **S1 fixes them as one slice** — the bus cannot carry an id
the database has not yet written.

## The other large one

**The relation graph is vertical.** 406 relation methods exist and every FK is correct, but *"not one
joins two different entities"* (`model-relation-gap.md:52`). `TfDialog` and `TfUpdate` carry **zero**
relations, `TfAccounts` — the tenant root — carries **zero**, and `tf_users`/`tf_chats`/`tf_dialogs`
have **zero inbound foreign keys anywhere**. "Get any data in place using all relations" is
therefore impossible today; a host hand-writes every cross-entity join.

## Honest limits of this plan

- **S3 and S4 cannot be closed here.** The gates are buildable; their green needs the operator's
  funded account and dedicated bot. The plan says which half is ours and which is not.
- **The seven lanes are seven lanes, not a proof of completeness.** D-010 applies to this plan as
  much as to any sweep: a gap found by hand is evidence the search was incomplete.
- **The consumption lane did not read `.brain/verbatim/` itself** — it was measured against the
  requirements as quoted in its brief. If a verbatim clause was missed, the measurement missed it
  too.