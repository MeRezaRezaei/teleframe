You are a READ-ONLY measurement lane in the repo /home/me/Documents/projects/teleframe (PHP/Laravel package, namespace MeRezaRezaei\Teleframe\*). Do NOT edit, create, or delete ANY file. Do NOT run the test suite. Every bash command MUST be wrapped: `timeout -k 5 <SECONDS> <cmd>`.

GOAL: measure whether three obligations from an operator's verbatim spec are implemented in shipped code, with exact evidence.

The verbatim words (the specification):
"first the notification system its more like logger system but no one uses telegram for high rate of notifications it can happen inside a channel using a bot or inside bot session or inside a supergroup managing by the bot so it can use different topics as different predefined log levels so things are more managed and it's just like using a queue to queue sending that message into that channel with the way it should get there"

Measure these three, separately:
(O1) DIFFERENT TOPICS AS PREDEFINED LOG LEVELS — a topic id per level is a first-class, shipped mapping (e.g. src/Teleframe/Notify/Topic.php, Level.php). Is the mapping to REAL Telegram forum topic ids (integers), configurable, or just an enum with no wire meaning? Is it wired into the actual send (does the topic id get into the send params on both the Bot API transport and the MTProto/user transport)?
(O2) TARGET SURFACES — the send can target (a) a channel using a bot, (b) a bot session / private chat, (c) a supergroup managed by the bot. Find the code that resolves a chat id for each; note anything only documented and not implemented (e.g. topics require a forum-enabled supergroup — is that checked, or does a topic send to a non-forum chat silently become a plain message?).
(O3) QUEUE-SHAPED SENDING — "just like using a queue to queue sending that message into that channel". Find the queue abstraction (src/Teleframe/Notify/NotificationQueueContract.php, SyncNotificationQueue, AmqpNotificationQueue, LaravelQueueNotificationQueue), how it binds to Laravel's queue in a real host app (service provider + config), retry/backoff behaviour, and whether an offline/failed queue is durable (survives process exit) or only in-memory. Note explicitly whether the AMQP and Laravel queue paths are real or stubs, and what install configuration each requires.

METHOD REQUIREMENTS:
- For every obligation, give: VERDICT (implemented / partial / missing), the exact `path/File.php:LINE` for each material fact, and the smallest named install configuration that makes it work or makes it break.
- Use grep/read. Quote the decisive lines (a few lines each), not file summaries.
- If a claim cannot be evidenced in code, say UNPROVEN rather than assuming.
- Note any place where a doc (docs/notify*.md, README) claims something the code does not do.

RETURN (final message, this exact structure, no preamble):
## O1 topics-as-levels — verdict + file:line evidence + config note
## O2 target surfaces — verdict + file:line evidence + what breaks per surface
## O3 queue-shaped sending — verdict + file:line evidence + durability + which config each path needs
## CONTRADICTED DOC CLAIMS — doc claim vs code reality, each with file:line
## GAPS — anything a reader must not assume is done

I'll start by mapping the Notify module.
