You are lane `v11a-content-html`, a READ-ONLY measurement scout for an audit in the repo /home/me/Documents/projects/teleframe (PHP/Laravel MTProto package). Do NOT edit any file. Do NOT run the full test suite. No git add/commit/push. Wrap every command: `timeout -k 5 <secs> <cmd>`.

GOAL: measure, against HEAD, the notification core's CONTENT SHAPE and BROWSER-RENDERABLE REPORT, plus whether a file attachment actually ships on both transports.

REQUIREMENTS (operator verbatim 2026-09-24):
- "the log or whatever it is in shape separates into two sections one is long section that will be files and one is the message context and the metadata and a brief start of things gets into context the rest will be injected into files"
- "those files should contain way that lets browser renders them like if it is laravel exception the exception should be rendered and the final html gets there and so on"
- "it can notify it can log it can report"

FILES: src/Teleframe/Notify/NotifyService.php (the context/message assembly and the report/notify/log API surface), src/Teleframe/Notify/HtmlAttachment.php, src/Teleframe/Notify/AttachmentFile.php, src/Teleframe/Notify/MessageSegmenter.php, src/Teleframe/Notify/NotificationJob.php, src/Teleframe/Notify/PendingNotify.php, src/Teleframe/Notify/Psr3NotifyBridge.php, src/Teleframe/Notify/NotificationLogger.php, src/Laravel/Notify/ExceptionReporter.php, src/Laravel/Notify/ExceptionRedactor.php, src/Laravel/NotifyServiceProvider.php.

MEASURE AND ANSWER with file:line or pasted command output:
1. THE TWO-SECTION SPLIT: prove from the executing code what ends up INLINE (the context block: brief start of things + metadata) and what goes into the FILE. What fields are in the metadata/context block? What is the inline budget and what happens to content beyond it? Is the split real at HEAD, or does a long body silently get truncated instead of moving to the file? Cite the exact lines that decide it.
2. THE HTML FILE: is the produced file a genuinely browser-renderable HTML document (declare doctype/html/head/body, inline CSS so it opens with no assets)? Is it self-contained? What is the filename/extension, and is it written to disk via the `attachment_dir` seam or streamed? Cite. If it is HTML-in-a-message rather than a file, say so.
3. LARAVEL-EXCEPTION EQUIVALENCE: what exactly does ExceptionReporter render — the exception class, message, file:line, and what else? Is there a stack trace? Confirm or refute the config's claim that "Never a stack trace". Is the redaction (ExceptionRedactor) applied to the FILE and the inline message, or only one of them? Quote the redaction call sites. Flag any path where a secret-ish string could leave the process unredacted.
4. FILE ACTUALLY SHIPS: trace an end-to-end send with an attachment. BotApiTransport: does it perform a real multipart upload of the document (cite the HTTP call and its fields), or does it send only a caption/text? UserScopeTransport + MtProtoDocumentUploader: does it perform the upload.saveFilePart loop and then messages.sendMedia/inputDocument? Cite the concrete methods. Then name which paths would silently degrade to "no file".
5. THE FOUR FACES (notify/log/report/queue): list the public API the host calls (facade methods / class methods), with file:line, and map each to the operator's words. Note anything the operator asked for that has no public surface.
6. ANY DEFECT provable by reading: silent truncation, a metadata field that leaks a secret, an HTML file that cannot open in a browser, a doc comment claiming something the code does not do. Name each with file:line and how to demonstrate it.

RULES: verify the executing path, not the comments. Where a comment claims behaviour, confirm the branch. Evidence-dense markdown. If you cannot determine something, write UNPROVEN rather than guessing.

RETURN FORMAT:
## Content/HTML audit
### Findings (numbered: claim → VERDICT HOLDS/REFUTED/PARTIAL/UNPROVEN → file:line or pasted command → why)
### Frictions found
### Commands run (exact, with output)

I'll start by mapping the Notify module and reading the core files.

Reading the core content-assembly files.

Now the provider wiring — the ExceptionReporter sink, attachment_dir, inline_budget, and facade surface.

Now let me prove the split empirically — running the real classes outside the repo tree.

CASE B shows content loss. Let me check reachability and read the remaining files.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent session HTTP 400 canceled the child mid-run; the content/HTML measurement must be finished for the v11-audit evidence file.

Resuming. Remaining: Q4 mtproto end-to-end proof, the queue face (Q5), and final defect confirmation (Q6).

Now proving the end-to-end inline shape through `NotifyService::log()` → `handle()`.
