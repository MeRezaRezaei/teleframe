# Subagent report `ses_f27a2afaeffe7dNpiCt6KEoT1e`

- agent: `Code Reviewer`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27ac3bc6ffe4Eve45sJPPsoWl`
- title: Assess secondary auth candidates (@Code Reviewer subagent)
- started: 2026-09-25T11:39:49Z
- messages: 17
- tokens in/out/reasoning: 10536/2782/12287

---

## Scoped dispositions

### 🔴 Candidate 1 — **Include: token can remain valid indefinitely after revocation**

**Evidence**
- Issuance rounds the token timestamp **forward** to the next second: `/home/me/Documents/projects/Marzban/app/utils/jwt.py:61`.
- Parsing interprets it as whole-second `created_at`: `/home/me/Documents/projects/Marzban/app/utils/jwt.py:115-120`.
- Revocation records a higher-precision current timestamp: `/home/me/Documents/projects/Marzban/app/db/crud.py:677`, using `/home/me/Documents/projects/Marzban/app/db/models.py:36-37`.
- Validation rejects only when `sub_revoked_at > created_at`: `/home/me/Documents/projects/Marzban/app/dependencies.py:83-84`.

**Expected contract:** Once revocation commits at `/home/me/Documents/projects/Marzban/app/db/crud.py:685`, every token issued before that revocation must fail validation.

**Reachability:** Normal issuance occurs at `/home/me/Documents/projects/Marzban/app/models/user.py:332-338`. No concurrency or secret knowledge is required. For example:

- Token issued at `12:00:00.100` records `12:00:01`.
- Revocation at `12:00:00.200` records `12:00:00.200`.
- `12:00:00.200 > 12:00:01` is false.

Because validation compares stored values rather than current time, this does not self-correct when the wall clock reaches `12:00:01`; the token remains accepted until another later revocation updates `sub_revoked_at`.

**Impact:** A successful, committed subscription revocation can be silently bypassed permanently for tokens minted earlier in the same wall-clock second. This is a user-visible correctness/security defect.

**Novelty:** It is independent of secret forgery and concerns revocation ordering, not account status or usage-expiry semantics. **Include.**

---

### 💭 Candidate 2 — **Discard from audit: malformed signed payload handling is gated by valid signature**

**JWT branch**
- Signature verification precedes payload interpretation: `/home/me/Documents/projects/Marzban/app/utils/jwt.py:80-83`.
- A signed payload such as `{"access":"subscription"}` can raise `KeyError` at `/home/me/Documents/projects/Marzban/app/utils/jwt.py:86` or `:88`; non-datetime timestamp values can also fail at `:87-89`.
- Only `PyJWTError` is caught at `/home/me/Documents/projects/Marzban/app/utils/jwt.py:91` and `:123`.

**Legacy branch**
- Payload splitting and timestamp conversion occur only after signature acceptance: `/home/me/Documents/projects/Marzban/app/utils/jwt.py:113-120`.
- Missing commas or invalid signed timestamp strings can raise `IndexError`, `ValueError`, or timestamp conversion errors, none caught by the outer `PyJWTError` handler.

**Expected contract:** Invalid semantic payloads should become `None`, leading to the 404 behavior at `/home/me/Documents/projects/Marzban/app/dependencies.py:71-73`.

**Reachability:** These exceptions require possession of a valid signing signature. Normal legacy issuance supplies a numeric timestamp and validated usernames without commas: `/home/me/Documents/projects/Marzban/app/models/user.py:119-125` and `/home/me/Documents/projects/Marzban/app/utils/jwt.py:60-69`. The reviewed issuer only creates legacy subscription tokens; its JWT issuer creates `admin`/`sudo`, not subscription, claims: `/home/me/Documents/projects/Marzban/app/utils/jwt.py:22-33`.

**Impact:** If a validly signed malformed token exists, dependent requests can return 500 rather than 404. Under the stated exclusions, however, that is a latent robustness issue behind static-secret forgery, not a novel reportable vulnerability. **Discard.**
