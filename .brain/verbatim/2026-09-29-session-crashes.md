# Verbatim — 2026-09-29 session crashes and restarts (curated, not extracted)

> Source: NOT extracted from the chat store, and deliberately not merged into
> the byte-for-byte archive. Everything in `docs/verbatim/` is the operator's own
> words, stored verbatim. A crash is not the operator speaking, and putting one
> there would falsify the archive — so the crashes live here, in a curated file,
> and the archive stays exactly what it claims to be.
>
> This file exists because the crashes changed how the work had to be run, and a
> future session that reads only the verbatims would not know that.

## What crashed, and what it cost

Recorded from the session's own visible history, in order. Times are the
operator's own words where they spoke about it.

| # | What happened | Operator's words | What it actually cost |
|---|---|---|---|
| 1 | The delegation MCP went away mid-turn. `delegate_to_agent` and `get_delegation_status` returned `unavailable`, and no fallback existed in the tool set. | — | The audit fleet could not be spawned or collected at all. The work moved into-context, which is where the next four real fixes came from. |
| 2 | An orphaned test file from a dead agent **hung the whole test process**, three separate times. It registered a `stream_wrapper` and blocked. | — | Each hang aborted the session mid-command. The file was also largely tautological — it asserted `hash_equals()` works, not that the production code calls it — so it was deleted rather than fixed. |
| 3 | The operator restarted codeg. | *"i have to restart codegg all subagnets must be cancaled and resummon you was doing corret that was my side"* | Every in-flight agent died. Cancelling one sibling **cascaded to all of them**, so recovery meant re-dispatching the entire wave. |
| 4 | Same again, later. | *"i have to restart codegg all subagnets must be cancaled and resummon you was doing corret that was my side and i need you to just conitnue and make sure the goal is there and active"* | Second full re-dispatch. The agents had been nesting four levels deep, which is why they were still running when the restart landed. |
| 5 | A provider capacity error paused the goal. | *"Limits are near"* | The goal plugin moved to `paused`; it had to be resumed. |
| 6 | An automatic recovery after a 503, twice. | — | Context was rebuilt from the last state rather than restarted. |
| 7 | The operator objected to the low watermark. | *"you stoped at a lower end goal the verbatim i said tody is far more than what you just did i need you to get back and do what i asked"* | A budget stop was mistaken for the cycle's stop condition. It was not: real open work remained and was named. |
| 8 | The operator objected to serial work. | *"all your subagnets are broken mamange them with new subagnets"* / *"i expect you to get back to work and resume the goal with full power the brain demands"* | The wave was re-dispatched, and the briefs were rewritten to be **shallow and fast** (at most 2 subagents, no deep chains), which is what finally made agents return results. |

## What the crashes changed about how the work runs

- **Shallow beats deep.** The agents that nested four levels ran past 50 minutes
  and were killed before reporting. The ones briefed to spawn *at most two*
  narrow subagents returned in two to eight minutes, and produced the two largest
  findings of the whole cycle.
- **A goal that outlives its executor is the anti-stop mechanism that works.**
  The goal store survived every restart above; the agent fleet did not. That is
  the concrete argument for keeping the master goal in durable storage rather
  than in a running agent.
- **The working tree is the only trustworthy record.** After each crash the
  correct move was `git status` plus `php -l` on every dirty file — which is how
  one half-written migration and one unstaged `xrevrange` (a commit that did not
  contain its own change) were caught. Two CI failures in this session were
  invisible locally for exactly that reason.

## Operator directives that survived the crashes, in their order

These are quoted in full in `docs/verbatim/2026-09-27-notes.md` and
`docs/verbatim/2026-09-29-notes.md`; listed here only as a pointer, because the
instruction was to keep the archive authoritative and not to duplicate it.

1. `2026-09-27` — *"we must get ready for first version usage"*, and the
   Redis / RabbitMQ / Temporal directive for a large host application.
2. `2026-09-27` — *"start the firiction cycle do as many as subagnet nested
   possible and find any frictions and solve them i need full speed and power set
   goal to prevent stoping"*.
3. `2026-09-29` — *"i need you to get back to brain insturction and continue the
   work to spot and solve any remaining problem so this work works as all
   verbatims are intended"*.
4. `2026-09-29` — *"i need resume with full power"*, and *"set super goal
   activate it do the full speed the brain skill is demanding to do my verbatims
   we are out of time i need most fastest thing possible"*.
