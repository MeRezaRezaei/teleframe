READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe (PHP package). You are an L2 agent, depth 2. You own ONE narrow question. Do NOT edit/write ANY file. Do NOT git add/commit/checkout/stash. Do NOT run the full test suite or `composer verify`. Do NOT start redis/docker/background processes. EVERY bash command must be wrapped in a real timeout, e.g. `timeout -k 5 60 grep -rn ... `. You MAY spawn your own L3 subagents if the question splits.

QUESTION: Is the update path from a live Telegram account to a user's registered handler closure ALIVE END TO END, in a real (non-test) process, on a stock Laravel host? Trace it and name every place it can stop SILENTLY (no exception surfaces to the host).

Specifically answer, each with `file:line` and quoted code:

1. BUS PATH: who constructs `MeRezaRezaei\Teleframe\Handler\HandlerSink` and wires it as a bus consumer/sink? grep for `HandlerSink`, `UpdateSinkInterface`, `onRouted`, route-table targets. If NO production caller wires HandlerSink, say so — that means `Teleframe::on('updateNewMessage', ...)` can only ever be reached via the EVENT path, and everything bus-side is dead.

2. DAEMON: read `src/Teleframe/Daemon/Daemon.php` and the bus consumer it uses. Confirm it actually reads from the `tg:stream:updates` stream with group `teleclient` and dispatches each entry. Which class receives each entry, and what does it do with it? Does it reach HandlerSink/UpdateDispatcher, or does it stop at IngestConsumer?

3. `src/Teleframe/Bus/UpdateDedup.php` — grep ALL of src/ for callers. Report the exact count of production call sites (an earlier audit claimed ZERO). Is it wired anywhere (provider, daemon, consumer)?

4. ROUTING: `src/Teleframe/Bus/UpdateRouter.php` and the `teleframe:routing` command / `MODE_ACT_ON` — which constant/class defines the "act on" mode, who SETS the route's mode, and who READS it. Does anything in the consumer path actually branch on it and forward the update onward? Name the line.

5. EVENT PATH: read `src/Laravel/Providers/TeleframeServiceProvider.php` boot() and confirm `UpdateStoredHandler` is registered as a listener for `MeRezaRezaei\Teleframe\Ingest\Events\UpdateStored`. Quote the line. Also confirm who DISPATCHES that Laravel event (`UpdateIngestor`?) and under what conditions — if it is gated behind a config flag or a bus mode, say what the default is (`src/Laravel/config/teleframe.php`).

6. For EACH of the two intake rows, does `Update::constructor()` receive a non-empty constructor name? (see `Update::fromBus` / `Update::fromMirror`). If one path yields '', then only a `*` catch-all can match there — state which path.

Report format, terse: a numbered list, each item `file:line` + one quoted line + one sentence of verdict. End with one line: `PATH VERDICT: ALIVE / DEAD at <file:line>`. No praise, no speculation without a quote.

I'll trace this path. Starting with parallel searches.

HandlerSink IS wired in DaemonCommand, and UpdateDedup appears to have zero callers. Reading the key files.
