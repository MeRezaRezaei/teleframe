You are an L2 audit subagent. READ-ONLY. Repo /home/me/Documents/projects/teleframe. Surface: DEDUP on the ingest/handler path.

An earlier audit found `src/Teleframe/Bus/UpdateDedup.php` had ZERO production callers. Your job: determine whether that is STILL true, and whether at-least-once redelivery is actually handled anywhere.

Investigate fully:
- src/Teleframe/Bus/ (list it, read every file: UpdateDedup, IngestConsumer, the bus publisher, the stream schema, dead-letter, ack/reclaim paths)
- src/Teleframe/Handler/Middleware/ReplayDedup.php (the other dedup: is it the same concern or different? who installs it?)
- src/Teleframe/Handler/HandlerSink.php and src/Teleframe/Handler/Subscriptions/UpdateStoredHandler.php
- src/Teleframe/Daemon/ (does the daemon drain path dedup?)

Answer definitively:
1. `grep -rn "UpdateDedup" src/ tests/ bin/` — name every call site. Is it reachable from a real entry point (a console command, a service provider, the daemon, the bus consumer) or is it only exercised by its own test?
2. At-least-once means a crash mid-batch redelivers. Trace the ack point in IngestConsumer: is the message acked before or after the handler pipeline runs? If the pipeline throws, is the message redelivered (good) or acked-and-lost (data loss)? Quote the lines.
3. What happens if the SAME update is delivered twice to a registered handler? Does it fire twice? Is there any id-based guard on the DISPATCH path (as opposed to a middleware)? Name the field (update_id? pts?).
4. Is there a dedup on the Postgres ingest (TfUpdate / mirror) side — i.e. an upsert with a unique key? Check the migration and the Ingest writer. If a duplicate insert would throw, that is a data-loss/stop path; say so.
5. Any TTL/expiry on the dedup key that could expire while a slow batch is still being retried, re-firing a handler?

METHOD: grep + read. Prove every claim by quoting file:line.

CONSTRAINTS: read-only, no edits, no git add/commit/stash. Never read or print .env values or session strings. NEVER run the full suite or composer verify; one focused test at most, `timeout -k 5 120 vendor/bin/phpunit <single-file>`. Every command needs a timeout. Never ask a question whose answer is in the repo.

REPORT (terse, no praise): DEDUP VERDICT (reachable yes/no + proving line) / ACK ORDER (with the lines, and whether a throw loses or redelivers) / DOUBLE-FIRE (can a handler fire twice for one Telegram update? yes/no + mechanism) / INGEST UNIQUE KEY (or its absence) / DEAD / NUGGETS (2-3 one-liners). Rank by blast radius.

I'll start by mapping the surface.

Confirmed the headline. Now the ack path and dispatch.
