# Subagent report `ses_f3b261be8ffeqlfQH460MQP1rE`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal round 3 (@general subagent)
- started: 2026-09-21T16:43:29Z
- messages: 7
- tokens in/out/reasoning: 59894/4402/0

---

# Goal 5 — Resolve `patch_operations.py` leftover-operator hygiene

**Title:** Retire the `patch_operations.py` one-off source-rewriter (old-architecture leftover)

**Verbatim slice:** "then we are going to make more things in this project … let's start", bounded by "you must do it all in this server and it is a lab for you. The server seven node is the old one." — standing rule 3/4 (old reverse-portal architecture stays untouched).

**Reality it faces:**
- `patch_operations.py` is a committed one-off that regex-rewrites `_transform_to_portal` inside a live source file via a hardcoded absolute path; running it again is a self-modifying finalizer that can silently corrupt `operations.py`.
- Its target functions (`_transform_to_portal`/`_transform_to_simple_node`/`_get_unique_uuid`) are already fully baked into `operations.py` (commit c8d7c6f), still wired into `connect_node`/`restart_node` (operations.py:331/336/391/396) — the OLD Server Seven multi-node topology, zero test coverage.
- Goal 3 already flagged it: "one-off portal transformer — leftover hygiene risk."

**Success criteria (lab-only):**
1. Written decision in repo (docs): what it patches, call-sites (operations.py:10,331,336,391,396), current necessity verdict.
2. File removed from tree (git rm) with edit evidence; `operations.py` byte-unchanged by the action and `python -m py_compile` clean.
3. `.venv` pytest: all 8 suites still 38/38 passed, 0 app-code deprecation warnings.
4. `docs/verbatim-goals.md` Goal 5 marked `[x]` with evidence.

**Justification:** Dashboard build is already fresh (build 3h newer than newest src file), docs claims are fuzzy, and test coverage is already Phase-6-complete — leaving the self-rewriting one-off as the only genuinely concrete unchecked leftover. Removing it is safe (no test or caller depends on the script, only on its already-committed output), testable against the green gate, and strictly lab-local.
