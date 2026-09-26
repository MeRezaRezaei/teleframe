# Subagent report `ses_f38856bf6ffe8ZrWMXS02GVA2i`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extract goal 5 from verbatim (@general subagent)
- started: 2026-09-22T04:58:14Z
- messages: 3
- tokens in/out/reasoning: 61491/1355/0

---

**GOAL NAME:** Goal 5 — User vocabulary + SRS review flow (player-hosted)

**VERBATIM SLICE:** §10 "user vocabulary + **spaced-repetition SRS** (`user_vocabularies` → `srs_entries`)"; §9.1 "SRS / vocabulary / grammar / idioms: schema-only… no service/controller/endpoint/review logic"; §4.19 milestone "`srs_entries` status new→…, `next_review_at`, `interval_days`".

**OBJECTIVE:** Give the learner the first vocab-learning loop: add words/units from the player to their vocabulary (polymorphic `user_vocabularies` + 1:1 `srs_entries`) and run a real SM-2-ish review flow (due-queue, grade→interval/`next_review_at` update, status transitions new→learning/review).

**SUCCESS CRITERIA (verifiable via `php artisan test`):**
- Full suite GREEN — existing 52/189 stay green, no regression; new feature/unit tests added.
- Feature test: add-to-vocab action from the player context creates `user_vocabularies` (learnable Word|MeaningfulUnit) + 1:1 `srs_entries` (status `new`, `next_review_at` set), guarded against duplicate per (user, learnable).
- Unit test: grade-based review updates `interval_days`/`next_review_at` + status per SM-2-ish rules; due-review-queue returns only entries with `next_review_at <= now` in order.
- Feature test: `/vocab` review surface renders due entries and posts grades (Livewire or POST route); page + action exercised end to end.

**WHY THIS ONE NEXT:** Self-contained — schema, Eloquent morph models, and the player "host" all already exist (Goal 4), so this completes §10's most-central named learning feature with zero external dependency. LLM sentence correlation is bigger and env-bound (real provider/API design, `correlation_exceptions` table), blocks nothing downstream, so it belongs after. Grammar tagging can reuse the same sentence/word "annotate-from-player" interaction as a natural follow-on.
