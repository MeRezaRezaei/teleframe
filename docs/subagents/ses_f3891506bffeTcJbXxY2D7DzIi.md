# Subagent report `ses_f3891506bffeTcJbXxY2D7DzIi`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: Fix Meilisearch book index (@general subagent)
- started: 2026-09-22T04:45:15Z
- messages: 10
- tokens in/out/reasoning: 65816/12044/0

---

Full suite green. Evidence gathered.

## Summary

**Root cause:** Not code, config, or deleted-index drift — a **stalled Meilisearch index-scheduler queue** during the baseline verification window. Task logs show `documentAdditionOrUpdate` tasks for `hotk_books` enqueued at 04:42:13–04:43:24 but not processed until 04:42:40/04:43:36 (**12–27 s queue delay**) while the daemon was concurrently handling a heavy law_chunks workload (29,808 docs). Both tests poll search for only **10 s**, so queries kept returning empty (`index_not_found` / empty result) → both book tests failed. By inspection time the backlog had drained, and `hotk_books` sat at 0 docs in its normal post-`tearDown` wiped state (tests delete their own index docs).

**Fix:** No unit/code/test changes were needed — environmental recovery only. Verified: health `{"status":"available"}`; indexes `hotk_books`/`hotk_exam_questions`/`law_chunks`, UIDs match `searchableAs()`, settings `searchableAttributes:["*"]`; 0 enqueued/processing tasks; no cron/timer reindex pending; live systemd unit config identical to `infra/systemd/meilisearch.service`.

**Evidence:**
- `curl :7700/health` → `{"status":"available"}`
- `php artisan test --filter='InfraMeiliTest|SearchHttpTest'` → `Tests: 5 passed (19 assertions)`
- Full suite → `Tests:    4 skipped, 356 passed (1797 assertions)`

**Durable change needed:** none.
