# Subagent report `ses_f30b522f7ffeGtmI2vA9t4cG0Y`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f30ba4521ffeoSDEzPAo3msoJK`
- title: e49-verbatim-c cross-map (@general subagent)
- started: 2026-09-23T17:23:05Z
- messages: 6
- tokens in/out/reasoning: 109789/15631/0

---

**1. MAP (compressed).**

§4 milestones: all 21 closed except exclusions. 4.1→G1/2/13 · 4.2→G1/2 · 4.3→G3/24/25/35 · 4.4→G8/14/27 · 4.5 excl.(run#21: implemented+consumed) · 4.6 excl. · 4.7→G38/46 (+candidate) · 4.8→G3/23/36/37*(narrow-defect→candidate)/38/46 · 4.9-4.10→G2+R30-33 · 4.11→G9 · 4.12→G7/38/46 · 4.13→G18-20/40 · 4.14→G2/40 · 4.15→G18-20 · 4.16→G12/45 · 4.17→G10/29 · 4.18→G6/31 · 4.19→G5/30 · 4.20→G3/15 · 4.21→G4/13/26.

§9 gaps: 9.1→G5/6/12/13/30/31/45 · 9.2→G10 · 9.3→G17 · 9.4→G3/15 · 9.5→G4/44 · 9.6→G3/14/23/24/36/38/39/41/46 (**live residual = candidate**) · 9.7→G7 · 9.8→G9 · 9.9 excl. · 9.10→G8/16/17/19/20 · 9.11→G16 · 9.12→G24-46 (+excl. residue).

§10 clauses: convergence→G34 · byte-exact L1→G39/41/43/45 · L2 master+mutators→G3/24/25 · gaps/censorship→G8/14/27 · player experience→G4/13/15/26/30/31 · word lookup→G4/12/28/40/42 · translations→G10/29 · grammar→G6/31 · vocab+SRS→G5/30 · export-per-preset→G3/15/23/36-41. **Unmapped-in-code: only the candidate (plus a "play" clock, alt. below).**

**2. VERDICT: STRONG.**

§4.7 "Sound/caption separation"; §1 deep-aims "dialogue-vs-sounds separation (hearing-impaired captioning)"; §5 step-6 "find both languages' L1 dialogues `keyBy(global_dialogue_index)`… `textA+"\n"+textB`". Goal-37 note: "en sound/singing events must never claim a fa dialogue (honest placeholder)".

Goal 38 gated the **B slot only**: "a PURE band B row never translates a non-band A row (`isPureBandText`…)" + "`dialogue_type` must match the A row"; its criteria are fa-reference — "no line's `text_b` is a PURE band"; "only honest markers… may be pure bands in **the B slot**". With A=`[jauntily macabre music playing]` (typed `dialogue`, balanced — Goal 46: "still a dialogue row") and B=real fa `dialogue`: type matches, `isPureBandText(B)`=false → pair renders. Goal 46 reclassified only `]`-orphan rows to `sound_event`; balanced bands stay `dialogue` and stay reachable — Goal 46 pairs "like-for-like by `dialogue_type` only". Goal 38's own confirmed instance (band vs «دبیرستان نانسی ریگان») survives in the A direction; all packaged honesty tests are fa-reference, so the en-reference A-band case is masked. Fix = symmetric A-side pure-band gate → honest `text_b=null`/placeholder. Distinct, clause-portable, learner-visible, not in exclusion list.

**3. Alternatives.** (i) §10 "playable" + §8 "no JS playback": PlayerViewer lacks a play/scrub clock advancing the current line under `t′=t·f+o` (`lineAtMs` is service-only) — code-able, learner-visible; a real `<video>` player is *not* extractable (schema stores no media). (ii) Real-dialogue index mispairs (Goal-37 non-band class) — proven unimplementable deterministically; its honest fragment is the candidate itself.
