# Subagent report `ses_f30b70177ffe0KySVX7MjD4Y0f`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f31c28bd1ffeZf5zKiOzZv0qtc`
- title: Author bot unit tests (pinned contract) (@general subagent)
- started: 2026-09-23T17:21:02Z
- messages: 12
- tokens in/out/reasoning: 79864/30827/0

---

**Fixtures** (dec 0.005, base 10): doubling `[100,99.4,98.8,98.2]`→stakes `[10,20,40]`; win/reset `[100,99.4,98.8,98.2,97.6,120,119.5,119.0,118.5]`→`[10,20,40,80]`+sell@120+fresh buy 10/step0; cap (maxSteps 2) same 4-price series→buys `[10,20]`+cap.

**Coverage**: doubling escalation, win+net(≥5.0)+reset+cycle++, cap (cap event, stakes≤40, no buy after cap, count formula), live gate via in-file anonymous interface double (false→RuntimeException+0 orders, true→runs), default-config echo, exact result & event key shapes.

**Author-time run**: RED — `Tests: 7, Errors: 7`, all `Class MartingaleBot not found` (bot not landed); file lints clean, all other types resolve. Evidence written, status appended.

**Ambiguities pinned**: extends `Tests\TestCase` (a PHPUnit `TestCase`) for `config()` bootstrapping — no Pest; sell.stake asserted ≥ last-buy stake (not exact); net ≥ profitTarget only; cap emits exactly one event.
