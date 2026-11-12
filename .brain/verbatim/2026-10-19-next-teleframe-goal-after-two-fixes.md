Extract the NEXT goal for teleframe after two completed fixes: (1) declarator now excludes five unenforceable belongsTo + regenerated models; (2) ReplayDedup now process-local via InMemoryCache.

Read ALL verbatims under .brain/verbatim/, plus .brain/what-has-been-done.md, .brain/decisions.md (tail), recent git log. Identify the single next concrete goal that is (a) unstarted/incomplete, (b) highest leverage, (c) verifiable without live Telegram credentials (prefer schema/mirror/gate work provable locally or CI).

Return ONE sentence + evidence (file:line/commit). Do not modify files or run tests.

Close the two remaining backup-ledger consequences from 46.87 in one lane — make a dump write a `tf_store_media` row so the “pure” hash-repost kind works, and make freeing storage succeed for sealed (not just raw) objects — provable by `vendor/bin/phpunit tests/Backup tests/Store` with no live credentials (`.brain/verbatim-goals.md:10362-10368` gaps #2–#3; `.brain/evidence/2026-10-15-v1-3-audit.md` F13-1).
