# Subagent report `ses_f366963b4ffepqL6j1tYsS0T8k`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal round 29 (@general subagent)
- started: 2026-09-22T14:48:05Z
- messages: 11
- tokens in/out/reasoning: 39697/5773/0

---

**Goal 29 — Fix the username rejection error-text so it matches the real `USERNAME_REGEXP`**

**Verbatim slice:** "we are going to make more things in this project … let's start" (bounded by "you must do it all in this server and it is a lab for you").

**Reality:** `USERNAME_REGEXP` (app/models/user.py:16) actually allows `a-zA-Z0-9-_@.` with a `\w{3,32}` lookahead, but the rejection message at :105 claims only "a-z, 0-9, and underscores in between" — every invalid-username `POST /api/user` returns a lying detail. Route docstring (app/routers/user.py:41) repeats it. tests_model_validation.py:122 locks only the prefix "Username only can be 3 to 32 characters". Suite 440/440 green.

**Success criteria:**
1. models/user.py:105 message corrected to state the true charset (letters/digits/`-`/`_`/`@`/`.`, 3–32 via the lookahead); user.py:41 docstring corrected likewise; `py_compile` clean.
2. tests_model_validation.py updated to lock the corrected message (allowed charset explicitly asserted); suite → 440+N passed, 0 failed, 0 app-code warnings.
3. app/ delta = models/user.py + the docstring line only; no git/node/remote ops; Goal 29 `[x]` + ledger finding marked resolved.

**Justification:** Highest-value surviving ledger item — a wrong user-facing message fires on every rejected username (frequent admin flow), whereas `get_x25519 {}`/`modify_core_config` are edge/upstream-design footguns and `UserTemplate.name` is trivial. Surgical string+test fix, provable under the 440-gate (G26/27 precedent for the locking-assertion flip).
