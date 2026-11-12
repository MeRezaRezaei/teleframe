READ-ONLY audit in the PHP repo /home/me/Documents/projects/teleframe (branch main). ABSOLUTELY NO WRITES: do not modify/create/delete any file, no git write commands, do NOT run `vendor/bin/phpunit` or `composer verify`. Read-only only: read/grep/glob/`git show`/`git log`. EVERY shell command wrapped in `timeout -k 5 <seconds> <cmd>`; exit 124 is a reportable failure.

GOAL: trace whether a FAILURE inside the notification transport is SWALLOWED (fail-open, notification silently vanishes) or PROPAGATED (fail-closed). Commit 4190089a added a config-selectable MTProto user transport (`UserScopeTransport`) selected by `teleframe.notify.transport`. Its claim is: "There is no value of this key, and no host setup, that produces a silent no-op — a watchdog alert that quietly vanished is the failure this module exists to prevent."

TRACE THE FULL SEND PATH and find every catch/try/silent-return that could swallow a failure. Start at these files and follow the calls:
- `src/Teleframe/Notify/UserScopeTransport.php` (dial() ~line 332; peer() ~line 295; sendDocument() ~line 260)
- `src/Teleframe/Notify/NotificationSender.php` — this is what the reachability test calls. Find where it invokes `$transport->call(...)`. Is it inside a try/catch? What does it do on catch — rethrow, log-and-return, or swallow?
- `src/Teleframe/Notify/NotifyService.php` — the service behind `NotifyCommand::SERVICE_KEY`. Its `handle()`/`log()`/`send()` methods. Does a transport exception get caught anywhere? Note there may be a `catch (Throwable)` that logs and returns.
- `src/Teleframe/Notify/MessageSegmenter.php` and `CapabilityCheck.php` — any swallowing?
- The QUEUE seams: `src/Teleframe/Notify/SyncNotificationQueue.php`, `src/Teleframe/Notify/LaravelQueueNotificationQueue.php`, `src/Teleframe/Notify/AmqpNotificationQueue.php`, and any `NotificationJob` class. With `teleframe.notify.queue=sync` the job runs inline — does an exception escape to the caller? With the Laravel queue, is a failing job left to fail visibly (failed_jobs) or caught?
- `src/Laravel/Notify/ExceptionReporter.php` and the `exceptionSink()`/`reportHostExceptions()` in `src/Laravel/NotifyServiceProvider.php` (around line 400-470): the config comment claims "A notification failure is logged and swallowed — an exception handler that itself throws would REPLACE the exception". Confirm whether the ExceptionReporter path swallows, and what that means for THIS question (it is arguably a deliberate exception, but report it precisely with line numbers).

ANSWER THESE PRECISELY with file:line and quoted lines:
(a) For `queue=sync` (inline), if the transport throws NotifyException, does it reach the application caller? Or is it caught somewhere and turned into a log line + silent return?
(b) Same question for the default `queue=auto` (Laravel queue) path.
(c) Is there ANY catch block on the notify send path that logs-and-returns (fail-open)? List every one you find, with file:line and the exact code, and classify each as (i) deliberate & documented, (ii) a genuine silent-drop bug, or (iii) upstream of the transport (e.g. only guards config/queue plumbing, so a transport throw is unaffected).
(d) Specifically: is a `NotifyException` thrown by the transport ever converted into a non-exception outcome? Look for `catch (NotifyException` separately from `catch (Throwable` — they may differ.

Use graphify if available (`graphify query "..."`), else grep/read freely.

DELIVERABLE: a per-hop table of the send path (hop → file:line → does it catch? → verdict) and a final verdict per (a) and (b): FAIL-CLOSED or FAIL-OPEN, with the strongest quoted evidence. Do NOT write any files. Report in your final message only.

I'll start by exploring the Notify module structure and the referenced files.
