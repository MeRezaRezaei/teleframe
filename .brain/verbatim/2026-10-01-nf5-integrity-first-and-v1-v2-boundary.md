# Verbatim — 2026-10-01 (NF5 schema intent and the v1/v2 boundary)

## Session: the operator restates why NF5 exists, and states the v1/v2 boundary for the official view

`2026-10-01`
> store the state of telegram oficial view its not for version two and must not work in this verson blocking by a flag and for shcma i intended to make the full telegram schema first in nf 5 to make sure aobut integrity then decreasing the schma level for actual indutrial use and what the schema must be is the standard schma decreased from nf 5 and then we must make it laravel models and all raltions between them so when aan update comes we can query it in fact the update from telegram is the incoming data that first comes to database and then its number of update plus other things gets passes to other places for doing the work and in this way they can get any data in place using all relations and data in any app that uses this package and the update gets into redis and so on i dont know what you did that you are sking me for taking schema back but its the way it designed

## Two directives, and why the second one is a correction rather than a request

**1. The official Telegram Web view belongs to VERSION TWO, and must not work in
this version. It is blocked by a flag.**

**2. The NF5 schema is not being taken back. It is the designed order, and asking
the operator to revert it is the agent losing the thread.**

The operator's words for the schema sequence, in their own order:

1. **Make the FULL Telegram schema first, in NF5**, to be sure about **integrity**.
2. **Then decrease the schema level** for actual industrial use.
3. **What the resulting schema must be is the standard schema, decreased from NF5.**
4. **Then make it Laravel models, with all relations between them**, so that when
   an update comes it can be queried in fact.
5. The **update from Telegram is the incoming data**: it arrives first into the
   database, and then its update number plus other things get passed to other
   places for doing the work.
6. That way a consuming app can **get any data in place, using all relations and
   data**, in any app that uses this package.
7. **The update gets into Redis and so on.**

The last sentence is a correction of the agent, not a design question: *"i dont
know what you did that you are sking me for taking schema back but its the way it
designed"*. The agent had been treating the NF5 schema as something to scale back
prematurely. The schema is the mechanism that PROVES integrity — a full mirror at
NF5 means any foreign key that fails during ingest is a clue that the ingest path
is wrong, which is the whole point of building it that way first. Decreasing the
level afterwards is the *plan*, not a retreat from it.

## The version model, and a second correction from the operator

Later the same day, correcting the agent's own framing:

> the web is not v 3 we have v1 and we want to relase v2 the v2 full requiremets
> are inside verbatims

**There are only two versions in this project, and v3 is not one of them.** The
agent had said "the official view belongs to version two, and v2 behaviour is
current in this app", implying a third version existed beyond it. It does not.
Verified rather than assumed: `grep -rniE "\bv3\b|version three" docs/` returns
only an unrelated subagent audit filename (`V3 verbatim QC audit`) and no version
statement anywhere in the project.

The real model, in the operator's words:

- **v1 is the six-capability "Version One readiness" set**, recorded in
  `docs/verbatim-goals.md` under *"ok i am going to add another verbatim for now
  i need a version of this package to be ready and it must only have these things
  that i am about to say and they are"*. Six rows, V1.1 through V1.6:
  notification/logger core, Telegram as permanent backup storage, Laravel DB
  auto-dump + hash backup, mtproto-all, Telegram Passport, and the bot/user app
  framework. The verbatim that scopes it: *"i want the package verson one to be
  ready as soon as posible"*.
- **The official Telegram Web view is v2**, and is blocked in v1 by the
  `TELEGRAM_WEB_ENABLED` flag. It is the first thing v2 turns on, not a v3 item.
- **v2's full requirements are the six capabilities, completed.** That is what
  "release v2" means: not a new feature list, but the v1 set finished — most of
  which is currently capped on evidence that no live Telegram run has yet
  produced.

So the sequencing the operator is holding is: finish the six capabilities with
real evidence, and the official view unlocks as part of that release rather than
before it.
