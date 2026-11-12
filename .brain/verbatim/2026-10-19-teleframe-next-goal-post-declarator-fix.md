Extract the NEXT goal for teleframe after the declarator fix just completed (HorizontalEntityRelations now excludes the five unenforceable belongsTo; regenerated TlUpdate/TfAdminLogEvents/TlChannelParticipant; gate still green).

Read ALL verbatims under .brain/verbatim/, plus .brain/what-has-been-done.md, .brain/decisions.md (tail), recent git log. Identify the single next concrete goal that is (a) unstarted/incomplete, (b) highest leverage, (c) verifiable without live Telegram credentials (prefer schema/mirror/gate work provable locally or CI).

Return ONE sentence + evidence (file:line/commit). Do not modify files or run tests.

The next goal is gap #6 from 46.87: make `ReplayDedup` process-local by binding its cache to `InMemoryCache` instead of the host's persistent PSR-16 cache, so a `DatabaseStore`-backed cache can no longer make dedup persist across processes/deploys and silently drop re-run, dedup-keyed dispatches (`.brain/verbatim-goals.md:10374`; `src/Laravel/Providers/TeleframeServiceProvider.php:108`).
