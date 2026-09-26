# Subagent report `ses_f360d7d9cffeHQn4LFTjnZt273`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: Extraction pass 1 retry (@general subagent)
- started: 2026-09-22T16:28:28Z
- messages: 16
- tokens in/out/reasoning: 255346/20329/2951

---

## Verdict: **NEW GOAL — restore the broken Course Hub launch-protocol action (`CourseHub::startSession`)**

**(a) Verbatim quote.** C26 (2026-09-22): *"this app is big and needs continuous double check and making sure all logics and codes are sound and documented clean coded"*; C19 (2026-09-16): *"you missed all I said and probably a lot more so fucking investigate the repository"*; C27 (2026-09-22): *"you must continue and do its backend for me in full."*

**(b) Verified-reality gap (NOT covered by G1–G13).** The exact G13 defect-class "flag-notice ≠ ruling" survives:

- `app/Livewire/CourseHub.php:81` calls `$starter->execute(Auth::id(), $mode, null, $examId)` against `StartExamSession::execute(User $user, Exam $exam, string $rawMode, array $config = [])` (line 18) — int as `User`, string as `Exam`, null as string, int as array. The `catch (\Exception)` at line 88 does **not** catch it (TypeError extends `\Error`, not `\Exception`), so the wired **Arena/Gym launch buttons** on routed `/hq/course/{id}` (`routes/web.php:38`, buttons at `course-hub.blade.php:162,168`) throw a live error / always fail.
- Flagged in `docs/research/02_core_engine.md:202` ("argument-order bug … will fatal … looks broken/unused") and `docs/PROJECT_MASTER_GUIDE.md:141` (§7 #13) — but **never FIXED or RULED** in any 11a–11f RESOLVED record, absent from G12's backlog, and no test pins the action (`rg "startSession|hq/course" tests/` = 0 hits; `touches` G4 only proves the GET render). G11's "removed or RULED with evidence" criterion is unmet for this straggler, exactly as it was for the two G13 items.

**(c) Minimum success criteria (verbatim's own terms).** (1) `CourseHub::startSession` either FIXED — resolve the real `User` + `Exam` and call `execute($user, $exam, $rawMode, $config)` correctly so the Arena/Gym buttons start a real session and redirect to `lab.session` — or RETIRED with an explicit dead-stacks ruling + the buttons removed; (2) an automated test proves the chosen behavior over the Livewire/HTTP seam ("prove they are working … using automated tests only"); (3) `02_core_engine.md` + PMG row #13 updated to RESOLVED/RULED ("documented"); (4) full suite stays green (>=438/4/2856), no test weakened, Pint clean on touched files.
