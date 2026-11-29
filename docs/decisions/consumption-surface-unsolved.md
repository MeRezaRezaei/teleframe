# The consumption surface is unsolved — three confirmed defects, and why this is not the first time

**Date:** 2026-10-17
**Status:** OPEN. Three defects confirmed in code. Design answer proposed, not built.
**Operator's words:** *"i have a problem with this app i cant get rid of and its how one developer
supposed to use the teleframe in its app … it will be lost due to state of user messages and the
handler might handle it again or is it going to be api call … since we made a lot of tools that was
the hard part now the easeir part is unsolved"*, and *"my pain is how to make a code that solves
telegram side of any app and lets dev focus on the actaul app"*.

## The framing, which is the important part

Teleframe promised, in the operator's own words (`.brain/verbatim/2026-09-24-…-bot-framework.md:74-77`):

> *"in fact it's a core package that is going to let me make programs of telegram using it — it
> supposed to have this concern to handle the telegram part for me and just give me a facade in codes
> to call for what i want from it."*

The machinery was built. The **guarantees were not**. A developer who installs this package to build a
bot is handed three jobs the package said it would handle:

| guarantee the package implies | what actually happens today |
|---|---|
| a message is not lost | a frameless update is keyed by content hash; two identical messages **overwrite each other** |
| a message is handled once | dedup exists and is wired into **nothing** |
| you never manage message state | the handler gets a lazy `array` + optional model and decides "is this new?" itself |

**The pattern is the diagnosis.** `UpdateDedup` is a fully-built, fully-tested Redis dedup whose own
docblock names the exact failure modes — *"Telegram retransmits (pts retransmit, gap recovery) or the
Redis stream redelivers on consumer crash"* — and `grep -rn UpdateDedup src/` returns only the class
itself. It is exercised by `tests/Bus/UpdateDedupTest.php` and by nothing else.

**A capability that is built and tested but not wired is worse than one that was never built**, because
the test suite reports green and the guarantee still does not exist. This repository has been bitten by
this shape repeatedly — the V1.3 score was marked **down** for replacing a loud refusal with a silent
green for a workflow nothing implemented.

## Defect 1 — LOSS: content-hash identity collides on identical messages

`src/Teleframe/Ingest/UpdateIngestor.php`

```php
private static function contentIdentity(array $payload): string
{
    return self::CONTENT_IDENTITY_PREFIX.hash('sha256', self::canonicalJson($payload));
}
```

`writeUpdate()` (`:1440`) then does `DB::table('tf_updates')->updateOrInsert($key, …)` where `$key` is
`(account_id, seq, position)`.

So when no producer frame identity is available, identity is derived from **payload content**. A user
who sends `"hi"` twice produces **one** key, and the second write overwrites the first along with its
~14 child tables. This is the operator's sentence, verbatim: *"it will be lost due to state of user
messages."*

Note what the existing comment claims. It says the constant `(0,0)` key was *"the original data-loss
defect"* because *"two DIFFERENT frameless updates of one account shared that one key"*. The fix made
two **different** updates distinct — and two **identical** updates indistinguishable. The defect was
narrowed, not closed, and the remaining case is the common one.

## Defect 2 — DOUBLE-HANDLING: dedup built, tested, unwired

`src/Teleframe/Bus/UpdateDedup.php` exists and is correct for its purpose. It is called from **no
production code path**. A Telegram retransmit, a gap-recovery re-fetch, or a Redis redelivery after a
consumer crash therefore reaches the handler again. This is the operator's sentence, verbatim:
*"the handler might handle it again."*

## Defect 3 — STATE: the developer owns "is this new?"

`src/Teleframe/Handler/Update.php` carries `public readonly array $array`, `$accountId`,
`$source`, `$ts`, `$selfOriginated`, and `?Model $model` which the class docblock says is
*"NOT hydrated here — handlers hydrate it via the dispatcher's DI in the handler body."* The same
logical update can arrive via `fromBus()` or `fromMirror()`. Nothing marks an update handled.

## The design answer

1. **Never key by content.** Every update must carry a producer frame identity (`frameId`, `pts`,
   `qts`, `date`). If none exists, **refuse** — the posture `AppDefinition::define()` already takes for
   unrepresentable names. Two identical messages then get two keys and both survive.
2. **Dedup at dispatch, keyed on the committed key, marked AFTER the handler returns.** Marking before
   loses the update when the handler throws; marking after gives at-least-once plus an idempotent
   handler. That pair is the only combination safe without distributed transactions.
3. **A one-call surface that hands the developer a hydrated object and its key**, so the handler is
   `function (IncomingMessage $m) { … }` — never computing identity, never querying state, never
   deciding what is new.

## Why external research is now required, not optional

The operator: *"it's not the first time i am facing such these problems it means we failed to predict
what is the telegram side of any app and we might mised a lot more"*.

That is the correct diagnosis and it generalises beyond these three defects. These were found by
**reading the code after the fact**. The class of problem is *not knowing what the Telegram side of an
app actually entails* — which is only closed by reading what practitioners have already been bitten by,
not by auditing a tree that has never met a real one.

So the next phase is a real research pass over published pain: delivery and ordering semantics,
auth/session/DC migration, rate limits and FloodWait and ban risk, content and media fidelity, and the
battle scars visible in mature frameworks. Its output is a requirements inventory to measure this
package against, so the next omission is found by **comparison against the industry** rather than by
the operator hitting it in production.

Tracked in `.brain/evidence/2026-10-17-telegram-pain-research.md` and, as the standing contract,
`docs/reference/telegram-side-contract.md`.