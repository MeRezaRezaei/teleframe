# Subagent report `ses_f2d4f7e4cffeZvvmomjgz0G7xR`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2d543866ffeTxGNr5us0FSAuk`
- title: M5 word via web routes (@general subagent)
- started: 2026-09-24T09:12:58Z
- messages: 17
- tokens in/out/reasoning: 80262/17504/258

---

**FOUND** — braid word retrieved from the repo's own cited ground truth.

**Word** (`strands: 5`), 44 letters:
`[1,1,2,2,-1,-1,-2,-2,3,3,2,2,1,1,-2,-2,-1,-1,-3,-3, 4,4, 3,3,1,1,2,2,-1,-1,-2,-2,-3,-3,2,2,1,1,-2,-2,-1,-1, -4,-4]`

**Source:** Knot Atlas *"Rubberband" Brunnian Links* — https://katlas.org/wiki/%22Rubberband%22_Brunnian_Links (rev. 1720988), "Brunnian braids" section. The page publishes the `BrunnianBraid[n_]` recursion (`b0**BR[n,{n-1,n-1}]**Inverse[b0]**BR[n,{1-n,1-n}]`, `Inverse = reverse+negate`); the page draws `BrunnianBraid[4]` but does not print the n=5 letter list, so I transcribed the published program verbatim and executed it.

**Same-family proof:** the published recursion, executed for n=4, reproduces `examples/brunnian4.json` **bit-for-bit** — so this n=5 word is the next member of the identical family.

**Verified:** closure = 5 components (permutation identity), all pairwise lk = 0, `B5 == B4·σ4²·Inv(B4)·σ4⁻²`, `DeleteStrand[5]` → `B4·Inv(B4)` = identity. Length 44 **confirms** the repo's "44 letters" note. MathWorld and Wikipedia checked — neither prints an explicit word.

Full evidence: `gaps/refs_m5_web.md` (mine, no other agent writes it).
