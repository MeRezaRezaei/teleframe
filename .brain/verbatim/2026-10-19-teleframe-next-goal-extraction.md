You are extracting the next goal for the teleframe project per the verbatim-goal-anchoring methodology.

Context: teleframe is at /home/codeh/Documents/projects/teleframe, branch main, HEAD e4b498d2. The master goal (V1) is to close every recorded friction on six Version One capabilities (backup, notification logger, bot framework, company-account hot-reload/listen-react, vault browser terminal, relay) until each is reachable from a real host install with live-run evidence.

Your task: read ALL verbatims under .brain/verbatim/ (the full archive, not just the latest), plus .brain/what-has-been-done.md, .brain/decisions.md (tail), .brain/SESSION_STATE.md, and the recent git log (last 30 commits). Identify the single next concrete goal that is (a) unstarted or incomplete, (b) has the most leverage, and (c) is verifiable without live Telegram credentials (prefer schema/mirror/gate work that can be proven locally or in CI).

Return a ONE-SENTENCE goal statement plus the evidence it rests on (file:line or commit). Do not modify any files. Do not run tests. Just report.

Goal: change the schema declarator so it no longer emits the five `belongsTo` relations the database cannot enforce (`tf_updates.user_id`/`chat_id`/`channel_id`, `tf_admin_log_events.user_id`, `tf_channel_participants.user_id`) and regenerate the affected `@generated` models, closing the declarator fix 46.89 left open.

Evidence: `.brain/verbatim-goals.md:11342-11350` (WHAT IS OWED AND NOT DONE — THE DECLARATOR FIX); `src/Schema/Generated/Models/TlUpdate.php:69,75,165`; `src/Schema/Generated/Models/TfAdminLogEvents.php:72`; `src/Schema/Generated/Models/TlChannelParticipant.php:98`; `src/Schema/Generator/HorizontalEntityRelations.php:248-290`.
