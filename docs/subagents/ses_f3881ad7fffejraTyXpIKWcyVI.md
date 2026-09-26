# Subagent report `ses_f3881ad7fffejraTyXpIKWcyVI`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Write pinning seam tests (@general subagent)
- started: 2026-09-22T05:02:19Z
- messages: 19
- tokens in/out/reasoning: 29415/16034/0

---

Done. 13 new tests green.

**Suite:** `.venv/bin/pytest -q tests_*.py test_e2e_samples.py` → `51 passed` = 38 + 13, 0 failed.

**Groups (`tests_pinning_seam.py`):**
- **A** (2): no `certificate` key with `allow_certificate=False` + inbound certs — share.py:394/402; real-link no `pcs` — v2ray.py:296-299
- **B** (2): explicit `certificate_pem` pins, beats inbound — share.py:395; real-link `pcs=sha256` present
- **C** (3): missing/blank `certificate_pem` → `inbound.certificates[0]` — share.py:395-396; no certs anywhere → no key
- **D** (3): host `tls=None` → effective inbound tls pins — share.py:371/394; host `none`/`reality` suppress pin and pop residual `certificate` — share.py:371-402
- **E** (2): xhttp forces `mux_enable=False` — share.py:406; non-xhttp keeps host value — share.py:384
- **F** (1): non-xhttp `extra` formatted into host — share.py:409-411

**Confirmation:** `git diff --name-only` shows no app/test edits — only pre-existing Goal 4/6/7 docs + session noise; my sole addition is `tests_pinning_seam.py`.

**Deviation:** "no pcs param" isn't produced by this seam; it lives downstream in `V2rayShareLink` (v2ray.py:296-299), gated on the `certificate` key — both layers asserted. Note: `V2rayShareLink` subclasses `str`, so an empty one is falsy (my first run silently swapped in the recording stub — fixed with `if conf is None`).
