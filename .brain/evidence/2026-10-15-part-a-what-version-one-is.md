# PART A — what the operator asked for "version one", answered from the verbatim archive

Source of the question: `.brain/verbatim/2026-10-15-v1-what-i-asked-for-version-one.md`
> "read verbatims and tell me what i asked for version one which is using this package indie another app of mine?"

This file exists because the answer was asked for and NOT given. The milestone is
`.brain/verbatim-goals.md:1332` — "Version One — the umbrella milestone the whole cycle serves
(declared 2026-09-24, never indexed until 2026-09-26)".

## THE QUESTION NAMING IT

`.brain/verbatim-goals.md:1334`
> "ok i am going to add another verbatim for now i need a version of this package to be ready and
> it must only have these things that i am about to say and they are"
— `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:7-9`

## WHY IT EXISTS — integration into another project

`.brain/verbatim-goals.md:1338`
> "i want the package verson one to be ready as soon as posible"
— `docs/verbatim/2026-09-25-notes.md:5949`

`.brain/verbatim-goals.md:1339`
> "we need to make package ready as I explained in the verbatims and since I need it to get
> integrated into other project i need you to organize task to reach that state"
— `docs/verbatim/2026-09-25-notes.md:7794`

**So Version One is a READINESS GATE for one reason: the operator needs to integrate this package
into another project of his.** Not "the library is nice" — it is blocked on being integrable.

## THE SIX THINGS, in the operator's own order

| # | Capability | Declared at | Score at last re-score |
|---|---|---|---|
| V1.1 | **Notification / logger core** — topic-per-log-level in a channel/group, queue-shaped sending, Telegram's message-length and file limits managed, long content split into file + message context, files rendered in a browser like a Laravel exception | `2026-09-24-notification-logger-backup-and-bot-framework.md:10-36` | 93 → **96**/100 |
| V1.2 | **Telegram as permanent backup storage** — s3 external tier (partial), chunks of 2097152000 bytes (1.953125 GiB) default / 4194304000 (3.90625 GiB) with `premium: true` (NEVER 4 GiB), password-protected, metadata as the message context, channel/group targets | `:38-47` | 84 → **88**/100 |
| V1.3 | **Laravel DB auto-dump + hash backup** — scheduled dump of the Laravel database to a channel, plus the *pure* kind: keep the hash Telegram gives for media in a private channel, post by hash in a public channel, so hot and cold data stay intact | `:49-60` | 91 → **90**/100 (went DOWN) |
| V1.4 | **mtproto-all** — "this app must be able to do whatever telegram activity needed using mtproto call both for user and bot" | `:62-63` | 90 → **89**/100 (went DOWN) |
| V1.5 | **Telegram Passport** — "it must be able to let laravel users login using it when one configures them" | `:65-66` | 70 → **82**/100 (70 SUPERSEDED, replaced not carried) |
| V1.6 | **Bot/user app framework** — apps that respond to updates and schedule Telegram calls, using data models, database observers, Redis hot reload, so "if i want to connect my ai to read my telegram messages and answer them i should be able to"; "its supposed to have this concern to handle the telegram part for me and just give me a facade in codes" | `:68-77` | 90 → **88**/100 (went DOWN) |

Counting rule (`.brain/verbatim-goals.md:1363`): an earlier dispatch summary compressed these to
"five capabilities", folding V1.2 into V1.3 and DROPPING V1.6. The operator's own text names SIX,
and the curated file's own title lists the app framework separately. **The six above follow the text.**

## WHY THE SCORES CANNOT BE CARRIED FORWARD

`.brain/plans/2026-10-15-v1-full-friction-close-worktree.md` — the ledger was stale at BOTH
re-scores: 2026-10-12 found 3 recorded claims that current code contradicts; the 2026-10-13 cycle
then closed 9 further items. **A lane dispatched against the ledger's text is dispatched against a
document already known to be behind the code.** The six audit lanes re-derive each score against
HEAD; a lane that restates a recorded score without measuring is a failed lane.

Scoring basis (`.brain/verbatim-goals.md:1371`): "if the owner read the docs and ran the code, would
the thing they asked for work?" — not "is most of it there".

## THE STANDING ORDER THAT FOLLOWS

`just do them full and slove all their frictions using brain methodology`

Not "finish the easy parts". All six, in full, every friction, brain methodology end to end.
